<?php
// Employee: day-off requests and weekly availability
class RequestController
{
    private LeaveRequest $requests;
    private Availability $availability;
    private WorkflowSecurityService $workflow;

    public function __construct(private PDO $db)
    {
        $this->requests     = new LeaveRequest($db);
        $this->availability = new Availability($db);
        $this->workflow     = new WorkflowSecurityService($db);
    }

    // Day-off page: the form plus the requests already made.
    public function dayOff(): void
    {
        $this->dayOffPage([], []);
    }

    // Store a day-off request.
    public function saveDayOff(): void
    {
        check_csrf();

        $values = [
            'start_date' => trim($_POST['start_date'] ?? ''),
            'end_date'   => trim($_POST['end_date'] ?? ''),
            'reason'     => trim($_POST['reason'] ?? ''),
        ];

        $token = $_POST['csrf'] ?? null;

        $checked = $this->workflow->validateDayOffRequest(
            $values['start_date'],
            $values['end_date'],
            $values['reason'],
            is_string($token) ? $token : null
        );

        if (! $checked['valid']) {
            $this->dayOffPage($values, [$checked['error']]);
            return;
        }

        if ($this->requests->overlaps((int) user_id(), $checked['start_date'], $checked['end_date'])) {
            $this->dayOffPage($values, ['You already asked for (some of) these days.']);
            return;
        }

        $this->db->beginTransaction();

        $id = $this->requests->create(
            (int) user_id(),
            $checked['start_date'],
            $checked['end_date'],
            $checked['reason']
        );

        (new AuditLog($this->db))->write(user_id(), 'day off requested', 'request', $id);

        $days = day_label($checked['start_date'])
            . ($checked['end_date'] !== $checked['start_date'] ? ' – ' . day_label($checked['end_date']) : '');

        (new Notification($this->db))->add_for_store_managers(
            (int) ($_SESSION['store_id'] ?? 0),
            'New day-off request',
            ($_SESSION['name'] ?? 'An employee') . ' asked for ' . $days . '.',
            '/review'
        );

        $this->db->commit();

        flash('Your day-off request was sent to your manager.');
        redirect('/requests');
    }

    // Availability page: the form plus the slots already sent in.
    public function availability(): void
    {
        $this->availabilityPage([], []);
    }

    // Store an availability slot.
    public function saveAvailability(): void
    {
        check_csrf();

        $values = [
            'weekday'    => (int) ($_POST['weekday'] ?? 0),
            'start_time' => trim($_POST['start_time'] ?? ''),
            'end_time'   => trim($_POST['end_time'] ?? ''),
        ];

        $token = $_POST['csrf'] ?? null;

        $checked = $this->workflow->validateAvailabilitySlot(
            $values['weekday'],
            $values['start_time'],
            $values['end_time'],
            is_string($token) ? $token : null
        );

        if (! $checked['valid']) {
            $this->availabilityPage($values, [$checked['error']]);
            return;
        }

        if ($this->availability->overlaps((int) user_id(), $checked['weekday'], $checked['start_time'], $checked['end_time'])) {
            $this->availabilityPage($values, ['These hours overlap with hours you already sent for that day.']);
            return;
        }

        $this->db->beginTransaction();

        $id = $this->availability->create(
            (int) user_id(),
            $checked['weekday'],
            $checked['start_time'],
            $checked['end_time']
        );

        (new AuditLog($this->db))->write(user_id(), 'availability sent', 'availability', $id);

        (new Notification($this->db))->add_for_store_managers(
            (int) ($_SESSION['store_id'] ?? 0),
            'New availability',
            ($_SESSION['name'] ?? 'An employee') . ' can work ' . weekday_label($checked['weekday']) . ' '
                . hhmm($checked['start_time']) . '–' . hhmm($checked['end_time']) . '.',
            '/review'
        );

        $this->db->commit();

        flash('Your availability was sent to your manager.');
        redirect('/availability');
    }

    // The day-off page, with the posted values and any errors.
    private function dayOffPage(array $values, array $errors): void
    {
        $defaults = [
            'start_date' => date('Y-m-d'),
            'end_date'   => date('Y-m-d'),
            'reason'     => '',
        ];

        view('staff/requests', [
            'requests' => $this->requests->for_user((int) user_id()),
            'values'   => array_merge($defaults, $values),
            'errors'   => $errors,
            'shell'    => 'employee',
        ], 'Day off requests');
    }

    // The availability page, with the posted values and any errors.
    private function availabilityPage(array $values, array $errors): void
    {
        $defaults = [
            'weekday'    => 1,
            'start_time' => '09:00',
            'end_time'   => '17:00',
        ];

        view('staff/availability', [
            'slots'  => $this->availability->for_user((int) user_id()),
            'values' => array_merge($defaults, $values),
            'errors' => $errors,
            'shell'  => 'employee',
        ], 'My availability');
    }
}

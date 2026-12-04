<?php
// Manager: approve or reject day-off requests and availability for their own store
class ReviewController
{
    private LeaveRequest $requests;
    private Availability $availability;
    private WorkflowSecurityService $workflow;
    private Store $stores;
    private User $users;
    private Shift $shifts;
    private ShiftPost $posts;
    private Notification $notifications;

    public function __construct(private PDO $db)
    {
        $this->requests      = new LeaveRequest($db);
        $this->availability  = new Availability($db);
        $this->workflow      = new WorkflowSecurityService($db);
        $this->stores        = new Store($db);
        $this->users         = new User($db);
        $this->shifts        = new Shift($db);
        $this->posts         = new ShiftPost($db);
        $this->notifications = new Notification($db);
    }

    // The two pending lists for this manager's store.
    public function index(): void
    {
        $storeId  = $this->storeId();
        $requests = $storeId > 0 ? $this->requests->pending_for_store($storeId) : [];

        // so the manager sees how many shifts an approval would free up
        foreach ($requests as $i => $request) {
            $requests[$i]['shift_count'] = count($this->shifts->for_employee(
                (int) $request['user_id'],
                $request['start_date'],
                $request['end_date']
            ));
        }

        view('manager/review', [
            'requests' => $requests,
            'slots'    => $storeId > 0 ? $this->availability->pending_for_store($storeId) : [],
            'store'    => $storeId > 0 ? $this->stores->find($storeId) : null,
            'shell'    => 'niya',
            'niyaCss'  => 'requests.css',
        ], 'Employee day off requests');
    }

    // Approve or reject one day-off request. A rejection needs a reason.
    public function request(): void
    {
        check_csrf();

        $id       = (int) ($_POST['request_id'] ?? 0);
        $decision = $this->decision();
        $note     = trim((string) ($_POST['note'] ?? ''));

        if (! $this->workflow->canManagerReviewRequest($id)) {
            flash('That request is not yours to review.', 'danger');
            redirect('/review');
        }

        if ($decision === 'rejected' && $note === '') {
            flash('Write a reason when you reject a request.', 'danger');
            redirect('/review');
        }

        if (mb_strlen($note) > 255) {
            flash('The reason can be 255 characters at most.', 'danger');
            redirect('/review');
        }

        $request = $this->requests->find($id);
        $freed   = 0;

        $this->db->beginTransaction();

        try {
            if ($this->requests->review($id, $decision, (int) user_id(), $note === '' ? null : $note) === 0) {
                $this->db->rollBack();
                flash('That request was already reviewed.', 'warning');
                redirect('/review');
            }

            if ($decision === 'approved') {
                $freed = $this->freeShifts($request);
            }

            (new AuditLog($this->db))->write(user_id(), 'day off ' . $decision, 'request', $id, $note);

            $days = day_label($request['start_date'])
                . ($request['end_date'] !== $request['start_date'] ? ' – ' . day_label($request['end_date']) : '');

            $this->notifications->add(
                (int) $request['user_id'],
                'Day off ' . $decision,
                'Your request for ' . $days . ' was ' . $decision . ($note !== '' ? ': ' . $note : '.'),
                '/requests'
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $message = 'Day-off request ' . $decision . '.';
        if ($freed > 0) {
            $message .= ' ' . $freed . ' ' . ($freed === 1 ? 'shift was' : 'shifts were') . ' moved to the open shifts.';
        }

        flash($message);
        redirect('/review');
    }

    // Approve or reject one availability slot.
    public function availability(): void
    {
        check_csrf();

        $id       = (int) ($_POST['availability_id'] ?? 0);
        $decision = $this->decision();

        if (! $this->workflow->canManagerReviewAvailability($id)) {
            flash('That availability is not yours to review.', 'danger');
            redirect('/review');
        }

        $slot = $this->availability->find($id);

        $this->db->beginTransaction();

        if ($this->availability->review($id, $decision, (int) user_id()) === 0) {
            $this->db->rollBack();
            flash('That availability was already reviewed.', 'warning');
            redirect('/review');
        }

        (new AuditLog($this->db))->write(user_id(), 'availability ' . $decision, 'availability', $id);

        $this->notifications->add(
            (int) $slot['user_id'],
            'Availability ' . $decision,
            weekday_label((int) $slot['weekday']) . ' ' . hhmm($slot['start_time']) . '–' . hhmm($slot['end_time'])
                . ' was ' . $decision . '.',
            '/availability'
        );

        $this->db->commit();

        flash('Availability ' . $decision . '.');
        redirect('/review');
    }

    // The employee's shifts on the approved days become open shifts, so the store can fill them.
    private function freeShifts(array $request): int
    {
        $shifts = $this->shifts->for_employee((int) $request['user_id'], $request['start_date'], $request['end_date']);
        $audit  = new AuditLog($this->db);

        foreach ($shifts as $shift) {
            $postId = $this->posts->create([
                'store_id'   => (int) $shift['store_id'],
                'work_date'  => $shift['work_date'],
                'start_time' => $shift['start_time'],
                'end_time'   => $shift['end_time'],
                'needed'     => 1,
                'created_by' => (int) user_id(),
            ]);

            $this->shifts->delete((int) $shift['id']);

            $audit->write(user_id(), 'shift freed for day off', 'shift', (int) $shift['id']);
            $audit->write(user_id(), 'shift post created', 'shift_post', $postId);
        }

        return count($shifts);
    }

    // Only "approved" or "rejected" may be written; anything else is a rejection.
    private function decision(): string
    {
        return ($_POST['decision'] ?? '') === 'approved' ? 'approved' : 'rejected';
    }

    // Manager's store, from the session or else from the account
    private function storeId(): int
    {
        if (isset($_SESSION['store_id'])) {
            return (int) $_SESSION['store_id'];
        }

        $user = $this->users->find((int) user_id());

        return (int) ($user['store_id'] ?? 0);
    }
}
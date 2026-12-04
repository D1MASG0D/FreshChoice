<?php
// Shift change requests: a manager proposes a new time, the employee accepts or declines.
// The shift itself only changes when the employee accepts.
class ShiftChangeController
{
    private ShiftChange $changes;
    private Shift $shifts;
    private ConflictChecker $checker;

    public function __construct(private PDO $db)
    {
        $this->changes = new ShiftChange($db);
        $this->shifts  = new Shift($db);
        $this->checker = new ConflictChecker($db);
    }

    // Employee: open requests and the ones already answered.
    public function index(): void
    {
        view('staff/shift_changes', [
            'changes' => $this->changes->for_user((int) user_id()),
            'shell'   => 'employee',
        ], 'Shift changes');
    }

    // Employee: accept or decline one request.
    public function respond(): void
    {
        check_csrf();

        $id     = (int) ($_POST['change_id'] ?? 0);
        $answer = ($_POST['answer'] ?? '') === 'accept' ? 'accepted' : 'declined';

        $this->db->beginTransaction();

        try {
            $change = $this->changes->lock($id);

            $isOpen = $change !== null
                && (int) $change['user_id'] === user_id()
                && (int) $change['shift_user_id'] === user_id()
                && $change['status'] === 'pending';

            if (! $isOpen) {
                $this->db->rollBack();
                flash('That request is not open any more.', 'warning');
                redirect('/shift-changes');
            }

            if ($answer === 'accepted') {
                $problem = $this->acceptProblem($change);

                if ($problem !== null) {
                    $this->db->rollBack();
                    flash($problem, 'danger');
                    redirect('/shift-changes');
                }

                $this->shifts->update((int) $change['shift_id'], [
                    'store_id'   => (int) $change['store_id'],
                    'user_id'    => (int) $change['user_id'],
                    'work_date'  => $change['new_date'],
                    'start_time' => $change['new_start'],
                    'end_time'   => $change['new_end'],
                ]);
            }

            $this->changes->close($id, $answer);
            (new AuditLog($this->db))->write(user_id(), 'shift change ' . $answer, 'shift_change', $id);

            (new Notification($this->db))->add(
                (int) $change['requested_by'],
                'Shift change ' . $answer,
                ($_SESSION['name'] ?? 'The employee') . ' ' . $answer . ' the move to '
                    . day_label($change['new_date']) . ' ' . hhmm($change['new_start']) . '–' . hhmm($change['new_end']) . '.',
                '/changes'
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        flash($answer === 'accepted'
            ? 'You accepted the change. Your schedule is updated.'
            : 'You declined the change. Your shift stays the same.');
        redirect('/shift-changes');
    }

    // Manager: the form plus the requests sent so far.
    public function manage(): void
    {
        $this->managerPage([], []);
    }

    // Manager: send a request to the employee of the chosen shift.
    public function send(): void
    {
        check_csrf();

        $values = [
            'shift_id'  => (int) ($_POST['shift_id'] ?? 0),
            'new_date'  => trim((string) ($_POST['new_date'] ?? '')),
            'new_start' => trim((string) ($_POST['new_start'] ?? '')),
            'new_end'   => trim((string) ($_POST['new_end'] ?? '')),
            'note'      => trim((string) ($_POST['note'] ?? '')),
        ];

        $errors = [];
        $shift  = $this->shifts->find($values['shift_id']);

        if ($shift === null || $shift['work_date'] < date('Y-m-d')) {
            $errors[] = 'Choose an upcoming shift.';
        }

        $dateProblem = date_error($values['new_date']);
        if ($dateProblem !== null) {
            $errors[] = $dateProblem;
        }

        $timeProblem = time_error($values['new_start'], $values['new_end']);
        if ($timeProblem !== null) {
            $errors[] = $timeProblem;
        }

        if (mb_strlen($values['note']) > 255) {
            $errors[] = 'The note can be 255 characters at most.';
        }

        if ($errors === [] && $this->changes->has_pending((int) $shift['id'])) {
            $errors[] = 'This shift already has an open change request.';
        }

        if ($errors === []
            && $shift['work_date'] === $values['new_date']
            && hhmm($shift['start_time']) === $values['new_start']
            && hhmm($shift['end_time']) === $values['new_end']) {
            $errors[] = 'The new time is the same as the current one.';
        }

        $warnings = [];
        if ($errors === []) {
            $result = $this->checker->check([
                'user_id'    => $shift['user_id'],
                'store_id'   => $shift['store_id'],
                'work_date'  => $values['new_date'],
                'start_time' => $values['new_start'],
                'end_time'   => $values['new_end'],
            ], (int) $shift['id']);

            $errors   = $result['errors'];
            $warnings = $result['warnings'];
        }

        if ($errors !== []) {
            $this->managerPage($values, $errors);
            return;
        }

        $this->db->beginTransaction();
        $id = $this->changes->create($shift, $values, (int) user_id());
        (new AuditLog($this->db))->write(user_id(), 'shift change sent', 'shift_change', $id, $values['note']);

        (new Notification($this->db))->add(
            (int) $shift['user_id'],
            'Shift change request',
            'Your manager wants to move your ' . day_label($shift['work_date']) . ' shift to '
                . day_label($values['new_date']) . ' ' . $values['new_start'] . '–' . $values['new_end'] . '.',
            '/shift-changes'
        );

        $this->db->commit();

        if ($warnings !== []) {
            flash('Request sent. Heads up: ' . implode(' ', $warnings), 'warning');
        } else {
            flash('Request sent. The shift changes once the employee accepts.');
        }

        redirect('/changes');
    }

    // Manager: take back a request nobody answered yet.
    public function cancel(): void
    {
        check_csrf();

        $id = (int) ($_POST['change_id'] ?? 0);

        $this->db->beginTransaction();

        if ($this->changes->close($id, 'cancelled') === 0) {
            $this->db->rollBack();
            flash('That request was already answered.', 'warning');
            redirect('/changes');
        }

        (new AuditLog($this->db))->write(user_id(), 'shift change cancelled', 'shift_change', $id);
        $this->db->commit();

        flash('Request cancelled.');
        redirect('/changes');
    }

    // Why the change can't go through right now, or null if it can.
    private function acceptProblem(array $change): ?string
    {
        $today = date('Y-m-d');

        if ($change['old_date'] < $today || $change['new_date'] < $today) {
            return 'This change is about a day that has already passed.';
        }

        $result = $this->checker->check([
            'user_id'    => $change['user_id'],
            'store_id'   => $change['store_id'],
            'work_date'  => $change['new_date'],
            'start_time' => $change['new_start'],
            'end_time'   => $change['new_end'],
        ], (int) $change['shift_id']);

        if ($result['errors'] !== []) {
            return 'You can\'t accept this one: ' . $result['errors'][0] . ' Decline it or talk to your manager.';
        }

        return null;
    }

    private function managerPage(array $values, array $errors): void
    {
        $defaults = [
            'shift_id'  => 0,
            'new_date'  => date('Y-m-d'),
            'new_start' => '09:00',
            'new_end'   => '17:00',
            'note'      => '',
        ];

        view('manager/shift_changes', [
            'shifts'  => $this->changes->upcoming_shifts(),
            'changes' => $this->changes->recent(),
            'values'  => array_merge($defaults, $values),
            'errors'  => $errors,
            'minDate' => date('Y-m-d'),
            'maxDate' => date('Y-m-d', strtotime('+' . MAX_WEEKS_AHEAD . ' weeks')),
        ], 'Shift change requests');
    }
}

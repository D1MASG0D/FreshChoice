<?php
/**
 * The manager's review page: pending day-off requests and availability slots
 * for the manager's own store.
 *
 * Both approve/reject actions go through Fatima's WorkflowSecurityService
 * first, so a manager cannot act on a row from another store even by posting
 * its id by hand.
 */
class ReviewController
{
    private LeaveRequest $requests;
    private Availability $availability;
    private WorkflowSecurityService $workflow;
    private Store $stores;
    private User $users;

    public function __construct(private PDO $db)
    {
        $this->requests     = new LeaveRequest($db);
        $this->availability = new Availability($db);
        $this->workflow     = new WorkflowSecurityService($db);
        $this->stores       = new Store($db);
        $this->users        = new User($db);
    }

    /** The two pending lists for this manager's store. */
    public function index(): void
    {
        $storeId = $this->storeId();

        view('manager/review', [
            'requests' => $storeId > 0 ? $this->requests->pending_for_store($storeId) : [],
            'slots'    => $storeId > 0 ? $this->availability->pending_for_store($storeId) : [],
            'store'    => $storeId > 0 ? $this->stores->find($storeId) : null,
            'shell'    => 'niya',
            'niyaCss'  => 'requests.css',
        ], 'Employee day off requests');
    }

    /** Approve or reject one day-off request. */
    public function request(): void
    {
        check_csrf();

        $id       = (int) ($_POST['request_id'] ?? 0);
        $decision = $this->decision();

        if (! $this->workflow->canManagerReviewRequest($id)) {
            flash('That request is not yours to review.', 'danger');
            redirect('/review');
        }

        $req = $this->requests->find($id);
        $this->requests->review($id, $decision, (int) user_id());
        (new AuditLog($this->db))->write(user_id(), 'day off ' . $decision, 'request', $id);

        if ($req !== null) {
            $range = day_label($req['start_date'])
                . ($req['end_date'] !== $req['start_date'] ? ' – ' . day_label($req['end_date']) : '');
            (new Notification($this->db))->add(
                (int) $req['user_id'],
                'Day-off request ' . $decision,
                'Your day-off request (' . $range . ') was ' . $decision . '.',
                '/requests'
            );
        }

        flash('Day-off request ' . $decision . '.');
        redirect('/review');
    }

    /** Approve or reject one availability slot. */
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
        $this->availability->review($id, $decision, (int) user_id());
        (new AuditLog($this->db))->write(user_id(), 'availability ' . $decision, 'availability', $id);

        if ($slot !== null) {
            (new Notification($this->db))->add(
                (int) $slot['user_id'],
                'Availability ' . $decision,
                weekday_label((int) $slot['weekday']) . ' ' . hhmm($slot['start_time']) . '–' . hhmm($slot['end_time'])
                    . ' was ' . $decision . '.',
                '/availability'
            );
        }

        flash('Availability ' . $decision . '.');
        redirect('/review');
    }

    /** Only "approved" or "rejected" may be written; anything else is a rejection. */
    private function decision(): string
    {
        return ($_POST['decision'] ?? '') === 'approved' ? 'approved' : 'rejected';
    }

    /**
     * The manager's store, from the session when it is there and from the
     * account row when an older session predates it.
     */
    private function storeId(): int
    {
        if (isset($_SESSION['store_id'])) {
            return (int) $_SESSION['store_id'];
        }

        $user = $this->users->find((int) user_id());

        return (int) ($user['store_id'] ?? 0);
    }
}

<?php
/**
 * Open shifts: a manager posts a shift nobody is assigned to yet,
 * and employees see and claim the open ones for their own store.
 *
 * A manager can also turn an existing shift into a cover request: the shift
 * is broadcast to the store, and the first colleague who claims the post
 * takes the shift over. There is no approval step: first come, first served.
 */
class ShiftPostController
{
    private ShiftPost $posts;
    private Store $stores;
    private User $users;
    private Shift $shifts;
    private ConflictChecker $checker;
    private WorkflowSecurityService $security;

    public function __construct(private PDO $db)
    {
        $this->posts    = new ShiftPost($db);
        $this->stores   = new Store($db);
        $this->users    = new User($db);
        $this->shifts   = new Shift($db);
        $this->checker  = new ConflictChecker($db);
        $this->security = new WorkflowSecurityService($db);
    }

    /** Manager page: the posting form plus every post. */
    public function create(): void
    {
        $this->page([], []);
    }

    /** Save a post. */
    public function store(): void
    {
        check_csrf();

        $values = [
            'store_id'   => (int) ($_POST['store_id'] ?? 0),
            'work_date'  => trim($_POST['work_date'] ?? ''),
            'start_time' => trim($_POST['start_time'] ?? ''),
            'end_time'   => trim($_POST['end_time'] ?? ''),
            'needed'     => max(1, (int) ($_POST['needed'] ?? 1)),
        ];

        $errors = [];

        if ($this->stores->find($values['store_id']) === null) {
            $errors[] = 'Choose a store.';
        }

        $dateProblem = date_error($values['work_date']);
        if ($dateProblem !== null) {
            $errors[] = $dateProblem;
        }

        $timeProblem = time_error($values['start_time'], $values['end_time']);
        if ($timeProblem !== null) {
            $errors[] = $timeProblem;
        }

        if ($errors !== []) {
            $this->page($values, $errors);
            return;
        }

        $postId = $this->posts->create($values + ['created_by' => user_id()]);
        (new AuditLog($this->db))->write(user_id(), 'shift post created', 'shift_post', $postId);

        flash('Open shift posted for ' . day_label($values['work_date']) . '.');
        redirect('/posts');
    }

    /**
     * Ask for cover on a shift that already has an employee.
     * The shift itself is not changed yet: it is only broadcast, and the
     * first employee who claims the post takes the shift over.
     */
    public function postCover(): void
    {
        check_csrf();

        $shiftId = (int) ($_POST['shift_id'] ?? 0);
        $shift   = $this->shifts->find($shiftId);

        if ($shift === null) {
            flash('That shift does not exist any more.', 'danger');
            redirect('/calendar');
        }

        if (! $this->security->canPostShiftSwap($shiftId)) {
            flash('You cannot ask for cover on that shift.', 'danger');
            redirect('/calendar');
        }

        if ($this->posts->find_by_shift($shiftId) !== null) {
            flash('That shift is already posted for cover.', 'info');
            redirect('/shift/edit?id=' . $shiftId);
        }

        $postId = $this->posts->create([
            'shift_id'   => $shiftId,
            'store_id'   => (int) $shift['store_id'],
            'work_date'  => $shift['work_date'],
            'start_time' => $shift['start_time'],
            'end_time'   => $shift['end_time'],
            'needed'     => 1,
            'created_by' => user_id(),
        ]);

        (new AuditLog($this->db))->write(user_id(), 'cover requested', 'shift_post', $postId);

        flash('Everybody in the store can now claim ' . day_label($shift['work_date']) . '.');
        redirect('/shift/edit?id=' . $shiftId);
    }

    /**
     * FR-06: an employee takes an open shift. First come, first served:
     * there is no manager approval step, the shift is theirs immediately.
     */
    public function claim(): void
    {
        check_csrf();

        $postId = (int) ($_POST['post_id'] ?? 0);
        $post   = $this->posts->find($postId);

        if ($post === null) {
            flash('That open shift does not exist any more.', 'danger');
            redirect('/open-shifts');
        }

        if (! $this->security->canClaimShiftPost($postId)) {
            flash('You cannot claim that shift.', 'danger');
            redirect('/open-shifts');
        }

        // The same checks as the assign form. An approved day off or an
        // overlap blocks the claim; rest time and availability only warn.
        $result = $this->checker->check([
            'user_id'    => user_id(),
            'store_id'   => (int) $post['store_id'],
            'work_date'  => $post['work_date'],
            'start_time' => $post['start_time'],
            'end_time'   => $post['end_time'],
        ]);

        if ($result['errors'] !== []) {
            flash('You cannot take ' . day_label($post['work_date']) . ': '
                . implode(' ', $result['errors']), 'danger');
            redirect('/open-shifts');
        }

        $reason = implode(' ', $result['warnings']);

        $this->db->beginTransaction();

        try {
            // The guarded UPDATE decides the race: only one claim can win it.
            if ($this->posts->take_slot($postId, (int) user_id()) === 0) {
                $this->db->rollBack();
                flash('Someone else claimed that shift first. Nothing was changed.', 'danger');
                redirect('/open-shifts');
            }

            $slot = [
                'store_id'   => (int) $post['store_id'],
                'user_id'    => (int) user_id(),
                'work_date'  => $post['work_date'],
                'start_time' => $post['start_time'],
                'end_time'   => $post['end_time'],
            ];

            if ($post['shift_id'] !== null) {
                // A cover post: the shift moves from its old employee to this one.
                $shiftId = (int) $post['shift_id'];
                $this->shifts->update($shiftId, $slot);
                $action = 'shift covered';
            } else {
                // A blank slot: the shift row is created now.
                $shiftId = $this->shifts->create($slot);
                $action  = 'open shift claimed';
            }

            (new AuditLog($this->db))->write((int) user_id(), $action, 'shift', $shiftId, $reason);

            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        flash('You now work ' . day_label($post['work_date']) . ', '
            . hhmm($post['start_time']) . '-' . hhmm($post['end_time']) . '.');
        redirect('/my-schedule?week=' . monday_of($post['work_date']));
    }

    /** Staff page: open posts for the employee's own store. */
    public function index(): void
    {
        $user = $this->users->find(user_id());

        view('staff/posts', [
            'posts' => $this->posts->open_for_store((int) $user['store_id']),
            'store' => $this->stores->find((int) $user['store_id']),
        ], 'Open shifts');
    }

    /** The manager page, with the form values and any error list. */
    private function page(array $values, array $errors): void
    {
        $defaults = [
            'store_id'   => 0,
            'work_date'  => date('Y-m-d'),
            'start_time' => '09:00',
            'end_time'   => '17:00',
            'needed'     => 1,
        ];

        view('manager/shiftposts', [
            'stores' => $this->stores->all(),
            'posts'  => $this->posts->all(),
            'errors' => $errors,
            'values' => array_merge($defaults, $values),
        ], 'Shift posts');
    }
}

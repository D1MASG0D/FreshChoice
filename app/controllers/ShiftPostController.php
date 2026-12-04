<?php
/**
 * Open shifts: a manager posts a shift nobody is assigned to yet,
 * and employees see the open ones for their own store.
 */
class ShiftPostController
{
    private ShiftPost $posts;
    private Store $stores;
    private User $users;

    public function __construct(private PDO $db)
    {
        $this->posts  = new ShiftPost($db);
        $this->stores = new Store($db);
        $this->users  = new User($db);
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
        $this->notifyStoreStaff(
            (int) $values['store_id'],
            'New open shift available',
            day_label($values['work_date']) . ' · ' . hhmm($values['start_time']) . '–' . hhmm($values['end_time']) . ' is open to claim.',
            '/open-shifts'
        );

        flash('Open shift posted for ' . day_label($values['work_date']) . '.');
        redirect('/posts');
    }

    /** Ask for cover on an existing shift: broadcasts it to Open Shifts for the store. */
    public function postCover(): void
    {
        check_csrf();

        $shiftId = (int) ($_POST['shift_id'] ?? 0);
        $shifts  = new Shift($this->db);
        $shift   = $shifts->find($shiftId);

        if ($shift === null) {
            flash('That shift does not exist any more.', 'danger');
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
        $this->notifyStoreStaff(
            (int) $shift['store_id'],
            'Cover shift available',
            day_label($shift['work_date']) . ' · ' . hhmm($shift['start_time']) . '–' . hhmm($shift['end_time']) . ' needs cover.',
            '/open-shifts',
            (int) $shift['user_id']
        );

        flash('Posted for cover: employees in this store can now claim ' . day_label($shift['work_date']) . '.');
        redirect('/shift/edit?id=' . $shiftId);
    }

    /** Staff page: open posts for the employee's own store. */
    public function index(): void
    {
        $user = $this->users->find(user_id());

        view('staff/posts', [
            'posts' => $this->posts->open_for_store((int) $user['store_id']),
            'store' => $this->stores->find((int) $user['store_id']),
            'shell' => 'employee',
        ], 'Open shifts');
    }

    /** FR-06: Employee claims an open shift (first-come, first-served with conflict check). */
    public function claim(): void
    {
        check_csrf();

        $postId = (int) ($_POST['post_id'] ?? 0);
        $post   = $this->posts->find($postId);
        $user   = $this->users->find((int) user_id());

        if ($post === null || $user === null || $post['status'] !== 'open') {
            flash('That open shift is no longer available.', 'danger');
            redirect('/open-shifts');
        }

        if ((int) $post['store_id'] !== (int) $user['store_id']) {
            flash('You can only claim open shifts for your own store.', 'danger');
            redirect('/open-shifts');
        }

        $checker = new ConflictChecker($this->db);
        $result  = $checker->check([
            'user_id'    => (int) user_id(),
            'store_id'   => (int) $post['store_id'],
            'work_date'  => $post['work_date'],
            'start_time' => $post['start_time'],
            'end_time'   => $post['end_time'],
        ]);

        if ($result['errors'] !== []) {
            flash('Cannot claim ' . day_label($post['work_date']) . ': ' . implode(' ', $result['errors']), 'danger');
            redirect('/open-shifts');
        }

        $shifts = new Shift($this->db);
        $this->db->beginTransaction();

        try {
            if ($this->posts->take_slot($postId, (int) user_id()) === 0) {
                $this->db->rollBack();
                flash('Someone else claimed that shift first.', 'danger');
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
                $shiftId = (int) $post['shift_id'];
                $shifts->update($shiftId, $slot);
            } else {
                $shiftId = $shifts->create($slot);
            }

            (new AuditLog($this->db))->write(user_id(), 'open shift claimed', 'shift', $shiftId);

            $claimer = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            (new Notification($this->db))->add_for_store_managers(
                (int) $post['store_id'],
                'Open shift claimed',
                ($claimer !== '' ? $claimer : 'An employee') . ' claimed ' . day_label($post['work_date'])
                    . ' (' . hhmm($post['start_time']) . '–' . hhmm($post['end_time']) . ').',
                '/calendar?week=' . monday_of($post['work_date'])
            );

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        flash('Shift claimed for ' . day_label($post['work_date']) . ' (' . hhmm($post['start_time']) . '–' . hhmm($post['end_time']) . ')!');
        redirect('/my-schedule?week=' . monday_of($post['work_date']));
    }

    /** Notify all employees in a store about a new open/cover shift. */
    private function notifyStoreStaff(int $storeId, string $title, string $message, string $link, int $excludeUserId = 0): void
    {
        $stmt = $this->db->prepare("SELECT user_id FROM user WHERE role = 'employee' AND store_id = :store");
        $stmt->execute(['store' => $storeId]);
        $notifications = new Notification($this->db);

        foreach ($stmt->fetchAll() as $row) {
            $uid = (int) $row['user_id'];
            if ($uid > 0 && $uid !== $excludeUserId) {
                $notifications->add($uid, $title, $message, $link);
            }
        }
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

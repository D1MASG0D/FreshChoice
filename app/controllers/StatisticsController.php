<?php
// FR-08: late and sick days per employee (Niya's statistics page), plus a form to record them
class StatisticsController
{
    private Attendance $attendance;
    private User $users;

    public function __construct(private PDO $db)
    {
        $this->attendance = new Attendance($db);
        $this->users      = new User($db);
    }

    public function index(): void
    {
        $storeId   = (int) ($_SESSION['store_id'] ?? 0);
        $employees = $this->attendance->employees();

        // the shape statistics.js expects
        $days = [];
        foreach ($this->attendance->late_and_sick() as $row) {
            $type = $row['type'] === 'late' ? 'late' : 'absent';
            $days[$row['user_id']][$type][] = $row['attendance_date'];
        }

        $chartData = [
            'stores'    => array_map(fn ($s) => ['id' => (int) $s['id'], 'name' => $s['name']], (new Store($this->db))->all()),
            'employees' => array_map(fn ($e) => [
                'id'      => (int) $e['id'],
                'name'    => $e['first_name'] . ' ' . $e['last_name'],
                'storeId' => (int) $e['store_id'],
            ], $employees),
            'days'      => (object) $days,
        ];

        view('manager/statistics', [
            'chartData' => $chartData,
            'staff'     => array_filter($employees, fn ($e) => (int) $e['store_id'] === $storeId),
            'recent'    => $this->attendance->recent_for_store($storeId),
            'shell'     => 'niya',
            'niyaCss'   => 'statistics.css',
        ], 'Statistics');
    }

    // Record late / sick / present for someone in the manager's own store.
    public function record(): void
    {
        check_csrf();

        $userId  = (int) ($_POST['user_id'] ?? 0);
        $date    = trim((string) ($_POST['date'] ?? ''));
        $type    = (string) ($_POST['type'] ?? '');
        $minutes = (int) ($_POST['minutes_late'] ?? 0);

        $employee = $this->users->find($userId);
        $parsed   = DateTimeImmutable::createFromFormat('Y-m-d', $date);

        $error = null;
        if ($employee === null || $employee['role'] !== 'employee'
            || (int) $employee['store_id'] !== (int) ($_SESSION['store_id'] ?? 0)) {
            $error = 'Choose an employee from your store.';
        } elseif ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            $error = 'Choose a valid date.';
        } elseif ($date > date('Y-m-d') || $date < date('Y-m-d', strtotime('-1 year'))) {
            $error = 'The date must be in the last year, not in the future.';
        } elseif (! in_array($type, ['present', 'late', 'sick'], true)) {
            $error = 'Choose present, late or sick.';
        } elseif ($type === 'late' && ($minutes < 1 || $minutes > 600)) {
            $error = 'Fill in how many minutes late (1 to 600).';
        }

        if ($error !== null) {
            flash($error, 'danger');
            redirect('/statistics');
        }

        $this->db->beginTransaction();
        $id = $this->attendance->record($userId, $date, $type, $type === 'late' ? $minutes : null, (int) user_id());
        (new AuditLog($this->db))->write(user_id(), 'attendance ' . $type, 'attendance', $id);
        $this->db->commit();

        flash('Saved: ' . $employee['first_name'] . ' ' . $employee['last_name'] . ' was ' . $type . ' on ' . day_label($date) . '.');
        redirect('/statistics');
    }
}
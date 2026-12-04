<?php
// Shift change requests (table: shift_change)
class ShiftChange extends Model
{
    // Everything sent to one employee, open ones first.
    public function for_user(int $userId): array
    {
        return $this->rows(
            "SELECT c.change_id AS id, c.shift_id, c.old_date, c.old_start, c.old_end,
                    c.new_date, c.new_start, c.new_end, c.note, c.status, c.created_at,
                    st.name AS store_name
             FROM shift_change c
             JOIN shift s  ON s.shift_id = c.shift_id
             JOIN store st ON st.store_id = s.store_id
             WHERE c.user_id = :user
             ORDER BY c.status = 'pending' DESC, c.created_at DESC
             LIMIT 50",
            ['user' => $userId]
        );
    }

    // What managers sent lately, for the manager page.
    public function recent(): array
    {
        return $this->rows(
            "SELECT c.change_id AS id, c.old_date, c.old_start, c.old_end,
                    c.new_date, c.new_start, c.new_end, c.note, c.status, c.created_at,
                    u.first_name, u.last_name, st.name AS store_name
             FROM shift_change c
             JOIN user u   ON u.user_id = c.user_id
             JOIN shift s  ON s.shift_id = c.shift_id
             JOIN store st ON st.store_id = s.store_id
             ORDER BY c.status = 'pending' DESC, c.created_at DESC
             LIMIT 50"
        );
    }

    // One request with its shift, locked until the transaction ends so it can't be answered twice.
    public function lock(int $id): ?array
    {
        return $this->row(
            'SELECT c.change_id AS id, c.shift_id, c.user_id, c.status, c.old_date,
                    c.new_date, c.new_start, c.new_end, c.requested_by,
                    s.store_id, s.user_id AS shift_user_id
             FROM shift_change c
             JOIN shift s ON s.shift_id = c.shift_id
             WHERE c.change_id = :id
             FOR UPDATE',
            ['id' => $id]
        );
    }

    public function has_pending(int $shiftId): bool
    {
        return $this->scalar(
            "SELECT 1 FROM shift_change WHERE shift_id = :shift AND status = 'pending' LIMIT 1",
            ['shift' => $shiftId]
        ) !== false;
    }

    public function create(array $shift, array $change, int $managerId): int
    {
        $this->execute(
            'INSERT INTO shift_change
                (shift_id, user_id, old_date, old_start, old_end, new_date, new_start, new_end, note, requested_by)
             VALUES (:shift, :user, :old_date, :old_start, :old_end, :new_date, :new_start, :new_end, :note, :manager)',
            [
                'shift'     => $shift['id'],
                'user'      => $shift['user_id'],
                'old_date'  => $shift['work_date'],
                'old_start' => $shift['start_time'],
                'old_end'   => $shift['end_time'],
                'new_date'  => $change['new_date'],
                'new_start' => $change['new_start'],
                'new_end'   => $change['new_end'],
                'note'      => $change['note'] === '' ? null : $change['note'],
                'manager'   => $managerId,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    // accepted / declined / cancelled, only while pending
    public function close(int $id, string $status): int
    {
        return $this->execute(
            "UPDATE shift_change SET status = :status, answered_at = NOW()
             WHERE change_id = :id AND status = 'pending'",
            ['status' => $status, 'id' => $id]
        );
    }

    public function pending_count(int $userId): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM shift_change WHERE user_id = :user AND status = 'pending'",
            ['user' => $userId]
        );
    }

    // Shifts from today on, for the dropdown on the manager page.
    public function upcoming_shifts(): array
    {
        return $this->rows(
            'SELECT s.shift_id AS id, s.shift_date AS work_date, s.start_time, s.end_time,
                    u.first_name, u.last_name, st.name AS store_name
             FROM shift s
             JOIN user u   ON u.user_id = s.user_id
             JOIN store st ON st.store_id = s.store_id
             WHERE s.shift_date >= :today
             ORDER BY s.shift_date, s.start_time
             LIMIT 300',
            ['today' => date('Y-m-d')]
        );
    }
}

<?php
// Weekly availability (table: availability), one row per weekday block
class Availability extends Model
{
    // One employee's blocks, Monday first
    public function for_user(int $userId): array
    {
        return $this->rows(
            'SELECT availability_id AS id, weekday, start_time, end_time, status
             FROM availability
             WHERE user_id = :user
             ORDER BY weekday, start_time',
            ['user' => $userId]
        );
    }

    // Pending blocks in one store
    public function pending_for_store(int $storeId): array
    {
        return $this->rows(
            "SELECT a.availability_id AS id, a.user_id, a.weekday, a.start_time, a.end_time,
                    u.first_name, u.last_name
             FROM availability a
             JOIN user u ON u.user_id = a.user_id
             WHERE u.store_id = :store AND a.status = 'pending'
             ORDER BY a.weekday, a.start_time, u.last_name",
            ['store' => $storeId]
        );
    }

    // One block plus the store of the employee
    public function find(int $id): ?array
    {
        return $this->row(
            'SELECT a.availability_id AS id, a.user_id, a.weekday, a.start_time, a.end_time,
                    a.status, u.store_id
             FROM availability a
             JOIN user u ON u.user_id = a.user_id
             WHERE a.availability_id = :id',
            ['id' => $id]
        );
    }

    public function create(int $userId, int $weekday, string $startTime, string $endTime): int
    {
        $this->execute(
            'INSERT INTO availability (user_id, weekday, start_time, end_time) VALUES (:user, :weekday, :start, :end)',
            ['user' => $userId, 'weekday' => $weekday, 'start' => $startTime, 'end' => $endTime]
        );

        return (int) $this->db->lastInsertId();
    }

    // Does this block overlap one the employee already sent for that day?
    public function overlaps(int $userId, int $weekday, string $startTime, string $endTime): bool
    {
        return $this->scalar(
            "SELECT 1 FROM availability
             WHERE user_id = :user AND weekday = :weekday
               AND status IN ('pending', 'approved')
               AND start_time < :end_time AND end_time > :start_time
             LIMIT 1",
            ['user' => $userId, 'weekday' => $weekday, 'start_time' => $startTime, 'end_time' => $endTime]
        ) !== false;
    }

    // Approve or reject, only while it is still pending. Returns 0 if it was already reviewed.
    public function review(int $id, string $status, int $reviewerId): int
    {
        return $this->execute(
            "UPDATE availability
             SET status = :status, reviewed_by = :reviewer, reviewed_at = NOW()
             WHERE availability_id = :id AND status = 'pending'",
            ['status' => $status, 'reviewer' => $reviewerId, 'id' => $id]
        );
    }
}

<?php
// Weekly availability (table: availability)
class Availability extends Model
{
    // One employee's own slots, Monday first.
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

    // The pending slots of everybody in one store, Monday first.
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

    // One slot with the store of the person it belongs to.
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

    // Insert a slot and return its new id.
    public function create(int $userId, int $weekday, string $startTime, string $endTime): int
    {
        $this->execute(
            'INSERT INTO availability (user_id, weekday, start_time, end_time) VALUES (:user, :weekday, :start, :end)',
            ['user' => $userId, 'weekday' => $weekday, 'start' => $startTime, 'end' => $endTime]
        );

        return (int) $this->db->lastInsertId();
    }

    // true when the hours clash with a pending or approved slot on the same day
    public function overlaps(int $userId, int $weekday, string $startTime, string $endTime): bool
    {
        return $this->scalar(
            "SELECT 1 FROM availability
             WHERE user_id = :user AND weekday = :weekday AND status IN ('pending', 'approved')
               AND start_time < :end_time AND end_time > :start_time
             LIMIT 1",
            ['user' => $userId, 'weekday' => $weekday, 'start_time' => $startTime, 'end_time' => $endTime]
        ) !== false;
    }

    // Approve or reject a slot. Returns 0 when it was already reviewed.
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

<?php
/**
 * Weekly availability (table: availability).
 *
 * One row per weekday a person can work, with the hours. A manager approves
 * or rejects it, exactly like a day-off request.
 */
class Availability extends Model
{
    /** One employee's own slots, Monday first. */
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

    /** The pending slots of everybody in one store, Monday first. */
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

    /** One slot with the store of the person it belongs to. */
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

    /** Insert a slot and return its new id. */
    public function create(int $userId, int $weekday, string $startTime, string $endTime): int
    {
        $this->execute(
            'INSERT INTO availability (user_id, weekday, start_time, end_time) VALUES (:user, :weekday, :start, :end)',
            ['user' => $userId, 'weekday' => $weekday, 'start' => $startTime, 'end' => $endTime]
        );

        return (int) $this->db->lastInsertId();
    }

    /** Approve or reject a slot. Returns how many rows changed. */
    public function review(int $id, string $status, int $reviewerId): int
    {
        return $this->execute(
            'UPDATE availability SET status = :status, reviewed_by = :reviewer WHERE availability_id = :id',
            ['status' => $status, 'reviewer' => $reviewerId, 'id' => $id]
        );
    }
}

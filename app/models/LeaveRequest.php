<?php
/**
 * Day-off requests (table: request).
 *
 * The database calls the key request_id and the reviewer reviewed_by;
 * the rest of the app keeps using id and reviewed_by_user.
 */
class LeaveRequest extends Model
{
    /** One employee's own requests, newest first. */
    public function for_user(int $userId): array
    {
        return $this->rows(
            'SELECT request_id AS id, start_date, end_date, reason, status, created_at
             FROM request
             WHERE user_id = :user
             ORDER BY start_date DESC, request_id DESC',
            ['user' => $userId]
        );
    }

    /** The pending requests of everybody in one store, oldest first. */
    public function pending_for_store(int $storeId): array
    {
        return $this->rows(
            "SELECT r.request_id AS id, r.user_id, r.start_date, r.end_date, r.reason,
                    r.created_at, u.first_name, u.last_name
             FROM request r
             JOIN user u ON u.user_id = r.user_id
             WHERE u.store_id = :store AND r.status = 'pending'
             ORDER BY r.start_date, r.request_id",
            ['store' => $storeId]
        );
    }

    /** One request with the store of the person who made it. */
    public function find(int $id): ?array
    {
        return $this->row(
            'SELECT r.request_id AS id, r.user_id, r.start_date, r.end_date, r.reason,
                    r.status, u.store_id
             FROM request r
             JOIN user u ON u.user_id = r.user_id
             WHERE r.request_id = :id',
            ['id' => $id]
        );
    }

    /** Insert a request and return its new id. */
    public function create(int $userId, string $startDate, string $endDate, string $reason): int
    {
        $this->execute(
            'INSERT INTO request (user_id, start_date, end_date, reason) VALUES (:user, :start, :end, :reason)',
            ['user' => $userId, 'start' => $startDate, 'end' => $endDate, 'reason' => $reason]
        );

        return (int) $this->db->lastInsertId();
    }

    /** Approve or reject a request. Returns how many rows changed. */
    public function review(int $id, string $status, int $reviewerId): int
    {
        return $this->execute(
            'UPDATE request SET status = :status, reviewed_by = :reviewer WHERE request_id = :id',
            ['status' => $status, 'reviewer' => $reviewerId, 'id' => $id]
        );
    }
}

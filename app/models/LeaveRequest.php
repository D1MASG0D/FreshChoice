<?php
// Day-off requests (table: request)
class LeaveRequest extends Model
{
    // One employee's own requests, newest first.
    public function for_user(int $userId): array
    {
        return $this->rows(
            'SELECT request_id AS id, start_date, end_date, reason, status, review_note, created_at
             FROM request
             WHERE user_id = :user
             ORDER BY start_date DESC, request_id DESC',
            ['user' => $userId]
        );
    }

    // The pending requests of everybody in one store, oldest first.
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

    // One request with the store of the person who made it.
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

    // Insert a request and return its new id.
    public function create(int $userId, string $startDate, string $endDate, string $reason): int
    {
        $this->execute(
            'INSERT INTO request (user_id, start_date, end_date, reason) VALUES (:user, :start, :end, :reason)',
            ['user' => $userId, 'start' => $startDate, 'end' => $endDate, 'reason' => $reason]
        );

        return (int) $this->db->lastInsertId();
    }

    // true when a pending or approved request already covers one of these days
    public function overlaps(int $userId, string $startDate, string $endDate): bool
    {
        return $this->scalar(
            "SELECT 1 FROM request
             WHERE user_id = :user AND status IN ('pending', 'approved')
               AND start_date <= :end_date AND end_date >= :start_date
             LIMIT 1",
            ['user' => $userId, 'start_date' => $startDate, 'end_date' => $endDate]
        ) !== false;
    }

    // Approve or reject a request. Returns 0 when it was already reviewed.
    public function review(int $id, string $status, int $reviewerId, ?string $note = null): int
    {
        return $this->execute(
            "UPDATE request
             SET status = :status, reviewed_by = :reviewer, reviewed_at = NOW(), review_note = :note
             WHERE request_id = :id AND status = 'pending'",
            ['status' => $status, 'reviewer' => $reviewerId, 'note' => $note, 'id' => $id]
        );
    }
}

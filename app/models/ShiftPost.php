<?php
/**
 * Shifts that employees can claim (table: shift_post).
 * Supports both open shifts (shift_id NULL) and cover posts (shift_id set).
 */
class ShiftPost extends Model
{
    /** Every post, soonest first, for the manager page. */
    public function all(): array
    {
        return $this->rows(
            "SELECT p.post_id AS id, p.shift_id, p.store_id, p.shift_date AS work_date,
                    p.start_time, p.end_time, p.needed, p.status, p.claimed_by,
                    p.posted_by AS created_by, s.name AS store_name,
                    CONCAT_WS(' ', c.first_name, c.last_name) AS claimed_name
             FROM shift_post p
             JOIN store s ON s.store_id = p.store_id
             LEFT JOIN user c ON c.user_id = p.claimed_by
             ORDER BY p.shift_date, p.start_time"
        );
    }

    /** Open posts for one store, for the employee page. */
    public function open_for_store(int $storeId): array
    {
        return $this->rows(
            "SELECT p.post_id AS id, p.shift_id, p.store_id, p.shift_date AS work_date,
                    p.start_time, p.end_time, p.needed, p.status,
                    p.posted_by AS created_by, s.name AS store_name
             FROM shift_post p
             JOIN store s ON s.store_id = p.store_id
             WHERE p.store_id = :store AND p.status = 'open' AND p.needed >= 1
             ORDER BY p.shift_date, p.start_time",
            ['store' => $storeId]
        );
    }

    /** Open posts between two dates, for the scheduling alerts page. $storeId = 0 means all stores. */
    public function open_between(string $from, string $to, int $storeId = 0): array
    {
        $sql = "SELECT p.post_id AS id, p.shift_id, p.store_id, p.shift_date AS work_date,
                       p.start_time, p.end_time, p.needed, s.name AS store_name
                FROM shift_post p
                JOIN store s ON s.store_id = p.store_id
                WHERE p.status = 'open'
                  AND p.shift_date BETWEEN :from AND :to";

        $params = ['from' => $from, 'to' => $to];

        if ($storeId > 0) {
            $sql .= ' AND p.store_id = :store';
            $params['store'] = $storeId;
        }

        $sql .= ' ORDER BY p.shift_date, p.start_time';

        return $this->rows($sql, $params);
    }

    /** One post by id, or null when not found. */
    public function find(int $id): ?array
    {
        return $this->row(
            'SELECT post_id AS id, shift_id, store_id, shift_date AS work_date,
                    start_time, end_time, needed, status, posted_by AS created_by, claimed_by
             FROM shift_post
             WHERE post_id = :id',
            ['id' => $id]
        );
    }

    /** The open cover post for one shift, if the manager already asked for cover. */
    public function find_by_shift(int $shiftId): ?array
    {
        return $this->row(
            "SELECT post_id AS id, shift_id, store_id, shift_date AS work_date,
                    start_time, end_time, needed, status
             FROM shift_post
             WHERE shift_id = :shift AND status = 'open'
             LIMIT 1",
            ['shift' => $shiftId]
        );
    }

    /** Insert a post and return its new id. */
    public function create(array $post): int
    {
        $this->execute(
            'INSERT INTO shift_post (shift_id, store_id, shift_date, start_time, end_time, needed, posted_by)
             VALUES (:shift, :store, :date, :start, :end, :needed, :creator)',
            [
                'shift'   => $post['shift_id'] ?? null,
                'store'   => $post['store_id'],
                'date'    => $post['work_date'],
                'start'   => $post['start_time'],
                'end'     => $post['end_time'],
                'needed'  => $post['needed'],
                'creator' => $post['created_by'],
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Atomically claim one open slot (first-come, first-served).
     * Returns affected row count (1 on success, 0 if already taken).
     */
    public function take_slot(int $id, int $userId): int
    {
        return $this->execute(
            "UPDATE shift_post
             SET claimed_by = :user,
                 status = CASE WHEN needed <= 1 THEN 'claimed' ELSE 'open' END,
                 needed = needed - 1
             WHERE post_id = :id AND status = 'open' AND needed >= 1",
            ['user' => $userId, 'id' => $id]
        );
    }
}

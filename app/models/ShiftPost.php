<?php
/**
 * Shifts that employees can claim (table: shift_post).
 *
 * Two kinds live here:
 *   - an open shift nobody is assigned to yet (shift_id is NULL)
 *   - a shift that already has an employee but needs cover (shift_id is set)
 *
 * The database calls the key post_id, the date shift_date and the poster
 * posted_by; the rest of the app keeps using id, work_date and created_by.
 *
 * needed counts the places still free, so it goes down by one on every
 * claim and the post closes when it reaches zero.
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

    /** The open posts of one store, for the staff page. */
    public function open_for_store(int $storeId): array
    {
        return $this->rows(
            "SELECT p.post_id AS id, p.shift_id, p.store_id, p.shift_date AS work_date,
                    p.start_time, p.end_time, p.needed, p.status,
                    p.posted_by AS created_by, s.name AS store_name
             FROM shift_post p
             JOIN store s ON s.store_id = p.store_id
             WHERE p.store_id = :store AND p.status = 'open'
             ORDER BY p.shift_date, p.start_time",
            ['store' => $storeId]
        );
    }

    /**
     * The open posts inside a date range, for the alert page.
     * $storeId = 0 means all three stores.
     */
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

    /** One post by id, or null when it was removed. */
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

    /** The post made for one shift, if the manager already asked for cover. */
    public function find_by_shift(int $shiftId): ?array
    {
        return $this->row(
            'SELECT post_id AS id, shift_id, store_id, shift_date AS work_date,
                    start_time, end_time, needed, status
             FROM shift_post
             WHERE shift_id = :shift',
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
     * Take one place on an open post.
     *
     * The WHERE clause is what makes the claim first come, first served:
     * MariaDB locks the row, so of two employees claiming at the same moment
     * only one UPDATE changes a row. The other gets 0 back and must stop.
     * status is set before needed so it still sees the old count.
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

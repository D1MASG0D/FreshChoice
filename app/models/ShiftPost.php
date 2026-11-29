<?php
/**
 * Shifts with no employee yet (table: shift_post).
 * Managers post them; employees see the open ones for their own store.
 *
 * The database calls the key post_id, the date shift_date and the poster
 * posted_by; the rest of the app keeps using id, work_date and created_by.
 */
class ShiftPost extends Model
{
    /** Every post, newest week first, for the manager page. */
    public function all(): array
    {
        return $this->rows(
            'SELECT p.post_id AS id, p.store_id, p.shift_date AS work_date,
                    p.start_time, p.end_time, p.needed, p.status,
                    p.posted_by AS created_by, s.name AS store_name
             FROM shift_post p
             JOIN store s ON s.store_id = p.store_id
             ORDER BY p.shift_date, p.start_time'
        );
    }

    /** The open posts of one store, for the staff page. */
    public function open_for_store(int $storeId): array
    {
        return $this->rows(
            "SELECT p.post_id AS id, p.store_id, p.shift_date AS work_date,
                    p.start_time, p.end_time, p.needed, p.status,
                    p.posted_by AS created_by, s.name AS store_name
             FROM shift_post p
             JOIN store s ON s.store_id = p.store_id
             WHERE p.store_id = :store AND p.status = 'open'
             ORDER BY p.shift_date, p.start_time",
            ['store' => $storeId]
        );
    }

    /** Insert a post and return its new id. */
    public function create(array $post): int
    {
        $this->execute(
            'INSERT INTO shift_post (store_id, shift_date, start_time, end_time, needed, posted_by)
             VALUES (:store, :date, :start, :end, :needed, :creator)',
            [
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
}

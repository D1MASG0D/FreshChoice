<?php
/**
 * FR-18 and FR-19: the scheduling problems a manager should hear about
 * before the week starts.
 *
 * This class only reads. The alert page turns these rows into sentences,
 * so the wording lives with the page and the SQL stays here.
 */
class ScheduleAlert extends Model
{
    /**
     * How many people are booked per day and store.
     * $storeId = 0 means all three stores.
     */
    public function coverage(string $from, string $to, int $storeId = 0): array
    {
        $sql = 'SELECT sh.shift_date AS work_date, sh.store_id, COUNT(*) AS people
                FROM shift sh
                WHERE sh.shift_date BETWEEN :from AND :to';

        $params = ['from' => $from, 'to' => $to];

        if ($storeId > 0) {
            $sql .= ' AND sh.store_id = :store';
            $params['store'] = $storeId;
        }

        $sql .= ' GROUP BY sh.shift_date, sh.store_id';

        return $this->rows($sql, $params);
    }

    /**
     * Shifts booked on a date that falls inside an approved day off.
     * These should not exist: the assign form blocks them. They appear here
     * when leave was approved after the shift was already planned.
     */
    public function shifts_on_leave(string $from, string $to, int $storeId = 0): array
    {
        $sql = 'SELECT sh.shift_id AS id, sh.shift_date AS work_date, sh.start_time, sh.end_time,
                       sh.store_id, u.user_id, u.first_name, u.last_name,
                       r.start_date, r.end_date
                FROM shift sh
                JOIN user u    ON u.user_id = sh.user_id
                JOIN request r ON r.user_id = sh.user_id
                              AND r.status = \'approved\'
                              AND sh.shift_date BETWEEN r.start_date AND r.end_date
                WHERE sh.shift_date BETWEEN :from AND :to';

        $params = ['from' => $from, 'to' => $to];

        if ($storeId > 0) {
            $sql .= ' AND sh.store_id = :store';
            $params['store'] = $storeId;
        }

        $sql .= ' ORDER BY sh.shift_date, u.last_name';

        return $this->rows($sql, $params);
    }
}

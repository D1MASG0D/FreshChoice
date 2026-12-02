<?php
/**
 * FR-17: contracted hours against scheduled hours.
 *
 * contract_hours on the account is the number of hours an employee is
 * contracted for in one week. This class adds up the shifts booked in a week
 * and compares the two, so a manager can see who is short and who is over
 * before the schedule is published.
 */
class HoursReport extends Model
{
    /**
     * Every employee with their contract and the minutes booked that week.
     * $storeId = 0 means all three stores.
     */
    public function weekly(string $from, string $to, int $storeId = 0): array
    {
        $sql = "SELECT u.user_id AS id, u.first_name, u.last_name, u.contract_hours,
                       u.store_id, st.name AS store_name,
                       COALESCE(SUM(TIMESTAMPDIFF(MINUTE, sh.start_time, sh.end_time)), 0) AS minutes
                FROM user u
                LEFT JOIN store st ON st.store_id = u.store_id
                LEFT JOIN shift sh ON sh.user_id = u.user_id
                                   AND sh.shift_date BETWEEN :from AND :to
                WHERE u.role = 'employee'";

        $params = ['from' => $from, 'to' => $to];

        if ($storeId > 0) {
            $sql .= ' AND u.store_id = :store';
            $params['store'] = $storeId;
        }

        $sql .= ' GROUP BY u.user_id, u.first_name, u.last_name, u.contract_hours,
                         u.store_id, st.name
                  ORDER BY st.name, u.last_name, u.first_name';

        return $this->rows($sql, $params);
    }

    /** One employee's booked minutes between two dates. */
    public function minutes_for_user(int $userId, string $from, string $to): int
    {
        return (int) $this->scalar(
            'SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, start_time, end_time)), 0)
             FROM shift
             WHERE user_id = :user AND shift_date BETWEEN :from AND :to',
            ['user' => $userId, 'from' => $from, 'to' => $to]
        );
    }

    /** The account's weekly contract, in hours. */
    public function contract_hours(int $userId): float
    {
        return (float) $this->scalar(
            'SELECT contract_hours FROM user WHERE user_id = :id',
            ['id' => $userId]
        );
    }
}

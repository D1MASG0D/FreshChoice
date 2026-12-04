<?php
// Present / late / sick per day (table: attendance), used by the statistics page
class Attendance extends Model
{
    // Late and sick days of the last year, for the charts.
    public function late_and_sick(): array
    {
        return $this->rows(
            "SELECT user_id, attendance_date, type
             FROM attendance
             WHERE type IN ('late', 'sick') AND attendance_date >= :from",
            ['from' => date('Y-m-d', strtotime('-1 year'))]
        );
    }

    public function employees(): array
    {
        return $this->rows(
            "SELECT user_id AS id, first_name, last_name, store_id
             FROM user
             WHERE role = 'employee'
             ORDER BY first_name, last_name"
        );
    }

    public function recent_for_store(int $storeId): array
    {
        return $this->rows(
            'SELECT a.attendance_id AS id, a.attendance_date, a.type, a.minutes_late,
                    u.first_name, u.last_name
             FROM attendance a
             JOIN user u ON u.user_id = a.user_id
             WHERE u.store_id = :store
             ORDER BY a.attendance_date DESC, a.attendance_id DESC
             LIMIT 10',
            ['store' => $storeId]
        );
    }

    // One row per person per day, so recording the same day again overwrites it.
    public function record(int $userId, string $date, string $type, ?int $minutesLate, int $recordedBy): int
    {
        $this->execute(
            'INSERT INTO attendance (user_id, attendance_date, type, minutes_late, recorded_by)
             VALUES (:user, :date, :type, :minutes, :by)
             ON DUPLICATE KEY UPDATE attendance_id = LAST_INSERT_ID(attendance_id),
                 type = VALUES(type), minutes_late = VALUES(minutes_late),
                 recorded_by = VALUES(recorded_by), recorded_at = NOW()',
            ['user' => $userId, 'date' => $date, 'type' => $type, 'minutes' => $minutesLate, 'by' => $recordedBy]
        );

        return (int) $this->db->lastInsertId();
    }
}
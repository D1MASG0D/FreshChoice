<?php
// FR-11: an employee's pay for one month, worked out from their shifts
class Salary extends Model
{
    public function rate(int $userId): float
    {
        return (float) $this->scalar('SELECT hourly_rate FROM user WHERE user_id = :id', ['id' => $userId]);
    }

    // $month is "2026-12"
    public function month(int $userId, string $month): array
    {
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from));
        $now  = date('Y-m-d H:i:s');
        $rate = $this->rate($userId);

        $shifts = (new Shift($this->db))->for_employee($userId, $from, $to);

        $planned = 0.0;
        $worked  = 0.0;

        foreach ($shifts as $i => $shift) {
            $hours = (strtotime($shift['end_time']) - strtotime($shift['start_time'])) / 3600;
            $done  = $shift['work_date'] . ' ' . $shift['end_time'] <= $now;

            $shifts[$i]['hours'] = $hours;
            $shifts[$i]['done']  = $done;

            $planned += $hours;
            if ($done) {
                $worked += $hours;
            }
        }

        return [
            'rate'    => $rate,
            'shifts'  => $shifts,
            'planned' => $planned,
            'worked'  => $worked,
            'earned'  => round($worked * $rate, 2),
            'total'   => round($planned * $rate, 2),
        ];
    }
}
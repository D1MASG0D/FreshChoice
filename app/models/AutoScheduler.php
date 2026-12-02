<?php
/**
 * Smart shift assignment helper (availability-based auto-suggestion).
 *
 * Ranks employees who are eligible to work a given store/date/time slot:
 *   1. Approved weekly availability covering the full shift window
 *   2. No approved day-off request on that date
 *   3. No hard shift conflict (overlap, second store same day, or < 11h rest)
 *   4. Ranked by home-store match, contract hours headroom, and fewest hours this week
 */
class AutoScheduler extends Model
{
    private ConflictChecker $checker;
    private Shift $shifts;

    public function __construct(PDO $db)
    {
        parent::__construct($db);
        $this->checker = new ConflictChecker($db);
        $this->shifts  = new Shift($db);
    }

    /**
     * Return ranked eligible employees for one shift slot.
     *
     * @return array{candidates: array<int, array<string, mixed>>, total_employees: int}
     */
    public function suggest(int $storeId, string $date, string $startTime, string $endTime, int $exceptShiftId = 0): array
    {
        $weekday    = (int) date('N', strtotime($date));
        $monday     = monday_of($date);
        $sunday     = date('Y-m-d', strtotime($monday . ' +6 days'));
        $shiftHours = $this->hoursBetween($startTime, $endTime);

        $employees = $this->rows(
            'SELECT u.user_id AS id, u.store_id, u.first_name, u.last_name,
                    u.contract_hours, s.name AS store_name
             FROM user u
             LEFT JOIN store s ON s.store_id = u.store_id
             WHERE u.role = :role
             ORDER BY u.first_name, u.last_name',
            ['role' => 'employee']
        );

        $candidates = [];

        foreach ($employees as $emp) {
            $userId = (int) $emp['id'];

            // 1. Must have approved availability covering the entire shift window.
            $available = (int) $this->scalar(
                "SELECT COUNT(*)
                 FROM availability
                 WHERE user_id = :user
                   AND weekday = :weekday
                   AND status = 'approved'
                   AND start_time <= :start
                   AND end_time >= :end",
                [
                    'user'    => $userId,
                    'weekday' => $weekday,
                    'start'   => $startTime,
                    'end'     => $endTime,
                ]
            );

            if ($available === 0) {
                continue;
            }

            // 2. Must not have an approved day-off request covering this date.
            $onLeave = (int) $this->scalar(
                "SELECT COUNT(*)
                 FROM request
                 WHERE user_id = :user
                   AND status = 'approved'
                   AND start_date <= :day1
                   AND end_date >= :day2",
                [
                    'user' => $userId,
                    'day1' => $date,
                    'day2' => $date,
                ]
            );

            if ($onLeave > 0) {
                continue;
            }

            // 3. Must pass ConflictChecker with zero blocking errors and no rest-time violation.
            $check = $this->checker->check([
                'user_id'    => $userId,
                'store_id'   => $storeId,
                'work_date'  => $date,
                'start_time' => $startTime,
                'end_time'   => $endTime,
            ], $exceptShiftId);

            if ($check['errors'] !== []) {
                continue;
            }

            $restViolation = false;
            foreach ($check['warnings'] as $w) {
                if (str_contains($w, 'hours of rest')) {
                    $restViolation = true;
                    break;
                }
            }
            if ($restViolation) {
                continue;
            }

            // 4. Calculate scheduled hours in this ISO week for fair distribution.
            $weekShifts  = $this->shifts->for_employee($userId, $monday, $sunday, $exceptShiftId);
            $weeklyHours = 0.0;
            foreach ($weekShifts as $s) {
                $weeklyHours += $this->hoursBetween($s['start_time'], $s['end_time']);
            }

            $contractHours  = (int) ($emp['contract_hours'] ?? 16);
            $projectedHours = $weeklyHours + $shiftHours;
            $withinContract = $projectedHours <= $contractHours;
            $isHomeStore    = (int) $emp['store_id'] === $storeId;

            $score = 0.0;
            if ($isHomeStore) {
                $score += 100.0;
            }
            $score += $withinContract ? 50.0 : -30.0;
            $score -= $weeklyHours;

            $candidates[] = [
                'id'              => $userId,
                'name'            => $emp['first_name'] . ' ' . $emp['last_name'],
                'store_name'      => $emp['store_name'] ?? 'No store',
                'is_home_store'   => $isHomeStore,
                'weekly_hours'    => $weeklyHours,
                'contract_hours'  => $contractHours,
                'projected_hours' => $projectedHours,
                'within_contract' => $withinContract,
                'score'           => $score,
            ];
        }

        usort($candidates, static function (array $a, array $b): int {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }
            if ($a['weekly_hours'] !== $b['weekly_hours']) {
                return $a['weekly_hours'] <=> $b['weekly_hours'];
            }
            return strcmp($a['name'], $b['name']);
        });

        return [
            'candidates'      => $candidates,
            'total_employees' => count($employees),
        ];
    }

    /**
     * Automatically fill understaffed days in a week (up to each store's min_staff)
     * using approved employee availabilities, leave checks, and conflict rules.
     *
     * @return array{created: int, skipped_days: int}
     */
    public function autoFillWeek(string $monday, int $storeId = 0, int $actorUserId = 0): array
    {
        $storesModel = new Store($this->db);
        $stores      = $storeId > 0
            ? array_filter([$storesModel->find($storeId)])
            : $storesModel->all();

        $days      = week_days($monday);
        $today     = date('Y-m-d');
        $templates = [
            ['09:00', '17:00'],
            ['12:00', '20:00'],
            ['10:00', '18:00'],
            ['08:00', '16:00'],
        ];

        $created     = 0;
        $skippedDays = 0;
        $audit       = new AuditLog($this->db);

        foreach ($days as $dayIndex => $day) {
            if ($day < $today) {
                $skippedDays++;
                continue;
            }

            foreach ($stores as $store) {
                $sid       = (int) $store['id'];
                $wanted    = max(1, (int) ($store['min_staff'] ?? 2));
                $scheduled = $this->shifts->count_in_store($sid, $day);

                while ($scheduled < $wanted) {
                    $picked = null;

                    // Rotate template order so stores get a realistic mix of morning/afternoon shifts.
                    $offset = ($dayIndex + $scheduled) % count($templates);
                    for ($t = 0; $t < count($templates); $t++) {
                        [$start, $end] = $templates[($offset + $t) % count($templates)];
                        $res = $this->suggest($sid, $day, $start, $end);
                        if ($res['candidates'] !== []) {
                            $picked = [
                                'user_id'    => (int) $res['candidates'][0]['id'],
                                'store_id'   => $sid,
                                'work_date'  => $day,
                                'start_time' => $start,
                                'end_time'   => $end,
                            ];
                            break;
                        }
                    }

                    if ($picked === null) {
                        break;
                    }

                    $newId = $this->shifts->create($picked);
                    if ($actorUserId > 0) {
                        $audit->write($actorUserId, 'shift auto-filled', 'shift', $newId, 'Auto-filled by availability');
                    }

                    $scheduled++;
                    $created++;
                }
            }
        }

        return [
            'created'      => $created,
            'skipped_days' => $skippedDays,
        ];
    }

    /** Duration in hours between two HH:MM or HH:MM:SS times on the same day. */
    private function hoursBetween(string $start, string $end): float
    {
        return max(0.0, (strtotime($end) - strtotime($start)) / 3600);
    }
}

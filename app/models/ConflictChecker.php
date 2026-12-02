<?php
/**
 * The five checks that run before a shift is saved.
 *
 * Three answers block the save (data that cannot be right) and three warn
 * (a judgement call the manager may override with a written reason):
 *
<<<<<<< Updated upstream
 *   1. overlap with another shift on the same day      -> blocks
 *   2. a second store on the same day                  -> blocks
 *   3. less than 11 hours of rest around the shift     -> warns
 *   4. the employee marked the day unavailable         -> warns
 *   5. the store is left with too few people that day  -> warns
=======
 *   1. an approved day off that covers this date     -> blocks
 *   2. overlap with another shift on the same day      -> blocks
 *   3. a second store on the same day                  -> blocks
 *   4. less than 11 hours of rest around the shift     -> warns
 *   5. the employee has not marked that time available -> warns
 *   6. the store is left with too few people that day  -> warns
>>>>>>> Stashed changes
 */
class ConflictChecker extends Model
{
    private Shift $shifts;
    private Store $stores;

    public function __construct(PDO $db)
    {
        parent::__construct($db);
        $this->shifts = new Shift($db);
        $this->stores = new Store($db);
    }

    /**
     * $shift holds user_id, store_id, work_date, start_time and end_time.
     * $exceptId is the id of the shift being edited (0 for a new shift).
     *
     * Returns ['errors' => [...], 'warnings' => [...]] as readable sentences.
     */
    public function check(array $shift, int $exceptId = 0): array
    {
        $errors   = [];
        $warnings = [];

        $userId  = (int) $shift['user_id'];
        $storeId = (int) $shift['store_id'];
        $date    = $shift['work_date'];

        // One day back and one day forward is enough for every check below.
        $from = date('Y-m-d', strtotime($date . ' -1 day'));
        $to   = date('Y-m-d', strtotime($date . ' +1 day'));

        $nearby = $this->shifts->for_employee($userId, $from, $to, $exceptId);

        $newStart = new DateTimeImmutable($date . ' ' . $shift['start_time']);
        $newEnd   = new DateTimeImmutable($date . ' ' . $shift['end_time']);

        // 1. A day off a manager approved blocks the assignment outright.
        //    This is a rule, not a preference: no reason overrides it.
        $dayOff = $this->row(
            "SELECT start_date, end_date
             FROM request
             WHERE user_id = :user
               AND status = 'approved'
               AND start_date <= :date_from
               AND end_date >= :date_to
             LIMIT 1",
            ['user' => $userId, 'date_from' => $date, 'date_to' => $date]
        );

        if ($dayOff !== null) {
            $errors[] = $dayOff['start_date'] === $date && $dayOff['end_date'] === $date
                ? 'This employee has an approved day off on ' . day_label($date) . '.'
                : 'This employee is on approved leave from ' . day_label($dayOff['start_date'])
                    . ' to ' . day_label($dayOff['end_date'])
                    . ', so ' . day_label($date) . ' is not available.';
        }

        foreach ($nearby as $other) {
            $otherStart = new DateTimeImmutable($other['work_date'] . ' ' . $other['start_time']);
            $otherEnd   = new DateTimeImmutable($other['work_date'] . ' ' . $other['end_time']);
            $sameDay    = $other['work_date'] === $date;

            // 2. Overlap on the same day, in any store.
            if ($sameDay && $otherStart < $newEnd && $otherEnd > $newStart) {
                $errors[] = 'This employee already works '
                    . hhmm($other['start_time']) . '-' . hhmm($other['end_time'])
                    . ' on ' . day_label($date) . '.';
                continue;
            }

            // 3. A second store on the same day.
            if ($sameDay && (int) $other['store_id'] !== $storeId) {
                $errors[] = 'This employee is already scheduled in another store on '
                    . day_label($date) . '.';
                continue;
            }

            // 4. Rest time around the new shift.
            if ($otherEnd <= $newStart) {
                $hours = ($newStart->getTimestamp() - $otherEnd->getTimestamp()) / 3600;
                if ($hours < SHIFT_MIN_REST) {
                    $warnings[] = sprintf(
                        'Only %.1f hours of rest after the shift on %s (the rule is %d).',
                        $hours,
                        day_label($other['work_date']),
                        SHIFT_MIN_REST
                    );
                }
            } elseif ($otherStart >= $newEnd) {
                $hours = ($otherStart->getTimestamp() - $newEnd->getTimestamp()) / 3600;
                if ($hours < SHIFT_MIN_REST) {
                    $warnings[] = sprintf(
                        'Only %.1f hours of rest before the shift on %s (the rule is %d).',
                        $hours,
                        day_label($other['work_date']),
                        SHIFT_MIN_REST
                    );
                }
            }
        }

<<<<<<< Updated upstream
        // 4. A day the employee marked as unavailable and a manager approved.
        $unavailableDays = (int) $this->scalar(
            "SELECT COUNT(*) FROM availability
             WHERE user_id = :user AND work_date = :date
               AND is_available = 0 AND status = 'approved'",
            ['user' => $userId, 'date' => $date]
=======
        // 5. Availability is a weekly window: weekday 1 = Monday ... 7 = Sunday,
        //    with the hours the employee said they can work on that weekday.
        //    An approved window that covers this shift means the time was marked.
        $weekday = (int) date('N', strtotime($date));

        $windows = $this->row(
            "SELECT COUNT(*) AS declared,
                    COALESCE(SUM(start_time <= :start AND end_time >= :end), 0) AS covering
             FROM availability
             WHERE user_id = :user
               AND weekday = :weekday
               AND status = 'approved'",
            [
                'user'    => $userId,
                'weekday' => $weekday,
                'start'   => $shift['start_time'],
                'end'     => $shift['end_time'],
            ]
>>>>>>> Stashed changes
        );

        if ($unavailableDays > 0) {
            $warnings[] = 'The employee marked this day as unavailable.';
        }

        // 6. Enough people in that store on that day.
        $store = $this->stores->find($storeId);

        if ($store !== null) {
            $scheduled = $this->shifts->count_in_store($storeId, $date, $exceptId) + 1;

            if ($scheduled < (int) $store['min_staff']) {
                $warnings[] = sprintf(
                    '%s has %d of the %d people it wants scheduled on %s.',
                    $store['name'],
                    $scheduled,
                    (int) $store['min_staff'],
                    day_label($date)
                );
            }
        }

        return [
            'errors'   => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }
}

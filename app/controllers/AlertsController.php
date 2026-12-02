<?php
/**
 * FR-18 and FR-19: scheduling alerts for the manager.
 *
 * One page, one week, four kinds of problem:
 *
 *   - a store has fewer people booked on a day than it wants (min_staff)
 *   - someone has a shift on a date inside an approved day off
 *   - someone is booked over their weekly contract hours
 *   - a posted shift is still open inside that week
 *
 * Nothing here changes data; every alert links to the page that can fix it.
 */
class AlertsController
{
    private Store $stores;
    private HoursReport $hours;
    private ScheduleAlert $alerts;
    private ShiftPost $posts;

    public function __construct(private PDO $db)
    {
        $this->stores = new Store($db);
        $this->hours  = new HoursReport($db);
        $this->alerts = new ScheduleAlert($db);
        $this->posts  = new ShiftPost($db);
    }

    public function index(): void
    {
        $monday  = planning_week();
        $days    = week_days($monday);
        $from    = $days[0];
        $to      = $days[6];
        $storeId = (int) ($_GET['store'] ?? 0);

        $stores = $this->stores->all();
        $alerts = [];

        // 1. A store with fewer people than it wants on a day.
        $coverage = [];

        foreach ($this->alerts->coverage($from, $to, $storeId) as $row) {
            $coverage[$row['work_date']][(int) $row['store_id']] = (int) $row['people'];
        }

        foreach ($stores as $store) {
            $id = (int) $store['id'];

            if ($storeId > 0 && $storeId !== $id) {
                continue;
            }

            foreach ($days as $day) {
                $scheduled = $coverage[$day][$id] ?? 0;
                $wanted    = (int) $store['min_staff'];

                if ($scheduled < $wanted) {
                    $alerts[] = [
                        'level'   => 'warning',
                        'title'   => $store['name'] . ' is short on ' . day_label($day),
                        'detail'  => $scheduled . ' of the ' . $wanted . ' people it wants are scheduled.',
                        'link'    => url('/calendar?week=' . $monday . '&store=' . $id),
                        'action'  => 'Open the calendar',
                    ];
                }
            }
        }

        // 2. A shift booked inside an approved day off.
        foreach ($this->alerts->shifts_on_leave($from, $to, $storeId) as $row) {
            $alerts[] = [
                'level'  => 'danger',
                'title'  => $row['first_name'] . ' ' . $row['last_name'] . ' works during approved leave',
                'detail' => day_label($row['work_date']) . ' ' . hhmm($row['start_time'])
                    . '-' . hhmm($row['end_time']) . ', but leave was approved from '
                    . day_label($row['start_date']) . ' to ' . day_label($row['end_date']) . '.',
                'link'   => url('/shift/edit?id=' . (int) $row['id']),
                'action' => 'Change the shift',
            ];
        }

        // 3. Someone booked over the hours in their contract.
        foreach ($this->hours->weekly($from, $to, $storeId) as $row) {
            $contract  = (float) $row['contract_hours'];
            $scheduled = (int) $row['minutes'] / 60;

            if ($scheduled > $contract) {
                $alerts[] = [
                    'level'  => 'info',
                    'title'  => $row['first_name'] . ' ' . $row['last_name'] . ' is over contract hours',
                    'detail' => number_format($scheduled, 1) . ' h scheduled, contract is '
                        . number_format($contract, 1) . ' h.',
                    'link'   => url('/hours?week=' . $monday . '&store=' . (int) ($row['store_id'] ?? 0)),
                    'action' => 'See the hours',
                ];
            }
        }

        // 4. A posted shift that nobody has claimed yet.
        foreach ($this->posts->open_between($from, $to, $storeId) as $post) {
            $alerts[] = [
                'level'  => 'info',
                'title'  => 'An open shift is still unclaimed on ' . day_label($post['work_date']),
                'detail' => $post['store_name'] . ', ' . hhmm($post['start_time']) . '-'
                    . hhmm($post['end_time']) . ', ' . (int) $post['needed']
                    . ((int) $post['needed'] === 1 ? ' place left.' : ' places left.'),
                'link'   => url('/posts'),
                'action' => 'Open the posts',
            ];
        }

        // Dangerous first, then warnings, then the rest.
        $order = ['danger' => 0, 'warning' => 1, 'info' => 2];

        usort($alerts, fn (array $a, array $b): int => $order[$a['level']] <=> $order[$b['level']]);

        view('manager/alerts', [
            'alerts'   => $alerts,
            'stores'   => $stores,
            'storeId'  => $storeId,
            'monday'   => $monday,
            'days'     => $days,
            'previous' => date('Y-m-d', strtotime($monday . ' -7 days')),
            'next'     => date('Y-m-d', strtotime($monday . ' +7 days')),
        ], 'Alerts');
    }
}

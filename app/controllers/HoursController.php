<?php
/**
 * FR-17: help with contracted hours.
 *
 * One week, one row per employee: the hours in the contract, the hours
 * actually scheduled, and the difference. The manager uses it before
 * publishing, so nobody ends up far over or far under their contract.
 */
class HoursController
{
    private Store $stores;
    private HoursReport $report;

    public function __construct(private PDO $db)
    {
        $this->stores = new Store($db);
        $this->report = new HoursReport($db);
    }

    public function index(): void
    {
        $monday  = planning_week();
        $days    = week_days($monday);
        $from    = $days[0];
        $to      = $days[6];
        $storeId = (int) ($_GET['store'] ?? 0);

        $rows = $this->report->weekly($from, $to, $storeId);

        // The page reads in hours, and a negative difference means short.
        $contractTotal = 0.0;
        $scheduledTotal = 0.0;

        foreach ($rows as $index => $row) {
            $contract  = (float) $row['contract_hours'];
            $scheduled = (int) $row['minutes'] / 60;

            $rows[$index]['contract']  = $contract;
            $rows[$index]['scheduled'] = $scheduled;
            $rows[$index]['difference'] = round($scheduled - $contract, 1);

            $contractTotal  += $contract;
            $scheduledTotal += $scheduled;
        }

        view('manager/hours', [
            'rows'          => $rows,
            'stores'        => $this->stores->all(),
            'storeId'       => $storeId,
            'monday'        => $monday,
            'days'          => $days,
            'contractTotal' => $contractTotal,
            'scheduledTotal' => $scheduledTotal,
            'previous'      => date('Y-m-d', strtotime($monday . ' -7 days')),
            'next'          => date('Y-m-d', strtotime($monday . ' +7 days')),
        ], 'Contract hours');
    }
}

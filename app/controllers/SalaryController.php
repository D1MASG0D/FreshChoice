<?php
// FR-11: the employee's estimated pay for a month
class SalaryController
{
    public function __construct(private PDO $db)
    {
    }

    public function index(): void
    {
        $month = (string) ($_GET['month'] ?? date('Y-m'));

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = date('Y-m');
        }

        $first = $month . '-01';

        view('staff/salary', [
            'pay'      => (new Salary($this->db))->month((int) user_id(), $month),
            'label'    => date('F Y', strtotime($first)),
            'previous' => date('Y-m', strtotime($first . ' -1 month')),
            'next'     => date('Y-m', strtotime($first . ' +1 month')),
            'shell'    => 'employee',
        ], 'My salary');
    }
}
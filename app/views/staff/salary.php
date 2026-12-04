<?php
// FR-11: estimated pay for one month
$money   = fn (float $amount) => '€ ' . number_format($amount, 2, ',', '.');
$flashes = take_flashes();
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>My Salary</h1>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <div class="week">
            <a href="<?= url('/salary?month=' . $previous) ?>" aria-label="Previous month">
                <i class="bi bi-chevron-left"></i>
            </a>
            <strong><?= e($label) ?></strong>
            <a href="<?= url('/salary?month=' . $next) ?>" aria-label="Next month">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="notification unread">
            <i class="bi bi-cash-coin"></i>
            <div>
                <h3>Earned so far: <?= e($money($pay['earned'])) ?></h3>
                <p><?= e(number_format($pay['worked'], 1)) ?> h worked × <?= e($money($pay['rate'])) ?> per hour</p>
            </div>
        </div>

        <div class="notification">
            <i class="bi bi-calendar-check"></i>
            <div>
                <h3>Whole month: <?= e($money($pay['total'])) ?></h3>
                <p><?= e(number_format($pay['planned'], 1)) ?> h in your schedule</p>
            </div>
        </div>

        <p style="font-size:12px; color:#5a6b60;">Gross estimate based on scheduled shifts before tax (sick or unpaid absences are not deducted). The final amount is on your payslip.</p>

        <h2 class="history-title">Shifts</h2>

        <?php if ($pay['shifts'] === []): ?>
            <div class="notification">
                <i class="bi bi-calendar-x"></i>
                <div>
                    <h3>No shifts</h3>
                    <p>You have no shifts in this month.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($pay['shifts'] as $shift): ?>
            <div class="notification <?= $shift['done'] ? 'completed' : '' ?>">
                <i class="bi bi-clock"></i>
                <div>
                    <h3><?= e(day_label($shift['work_date'])) ?> · <?= e(hhmm($shift['start_time'])) ?>–<?= e(hhmm($shift['end_time'])) ?></h3>
                    <p><?= e($shift['store_name']) ?> · <?= e(number_format($shift['hours'], 1)) ?> h · <?= e($money($shift['hours'] * $pay['rate'])) ?></p>
                    <p>
                        <span class="emp-badge emp-badge-<?= $shift['done'] ? 'approved' : 'pending' ?>">
                            <?= $shift['done'] ? 'worked' : 'planned' ?>
                        </span>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    </main>

</div>
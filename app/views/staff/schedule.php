<?php
/** FR-03: Employee My Schedule (Alya's schedule.html wired live to freshchoice_db.shift + store). */
$employeeName = (string) ($_SESSION['name'] ?? 'Employee');
$flashes      = take_flashes();
?>
<div class="phone">

    <header>
        <div class="page-heading">
            <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1>My Schedule</h1>
        </div>

        <div class="employee">
            <div class="avatar">
                <i class="bi bi-person"></i>
            </div>
            <div>
                <strong class="employee-name"><?= e($employeeName) ?></strong>
                <p>Hours this week: <strong><?= e(number_format($totalHours, 1)) ?> h</strong></p>
            </div>
        </div>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <div class="week">
            <a href="<?= url('/my-schedule?week=' . $previous) ?>" aria-label="Previous week">
                <i class="bi bi-chevron-left"></i>
            </a>

            <strong><?= e(day_label($days[0])) ?> – <?= e(day_label($days[6])) ?></strong>

            <a href="<?= url('/my-schedule?week=' . $next) ?>" aria-label="Next week">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <?php if ($shifts === []): ?>
            <div class="notification">
                <i class="bi bi-calendar-x"></i>
                <div>
                    <h3>No shifts scheduled</h3>
                    <p>You have no shifts assigned for this week.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($shifts as $shift): ?>
                <div class="notification">
                    <i class="bi bi-calendar-week"></i>
                    <div>
                        <h3><?= e(day_label($shift['work_date'])) ?></h3>
                        <p><strong><?= e(hhmm($shift['start_time'])) ?>–<?= e(hhmm($shift['end_time'])) ?></strong></p>
                        <p><?= e($shift['store_name'] ?? ('Store #' . (int) $shift['store_id'])) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

</div>

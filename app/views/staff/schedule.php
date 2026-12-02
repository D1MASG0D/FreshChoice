<?php /** FR-03: the signed-in employee's own shifts for one week. */ ?>

<div class="page-head">
    <h1>My schedule</h1>
    <div class="page-sub">
        Week of <?= e(day_label($days[0])) ?> &ndash; <?= e(day_label($days[6])) ?>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-center gap-2 mb-3 week-nav">
    <a class="fc-button" href="<?= url('/my-schedule?week=' . $previous) ?>">&larr; Previous</a>
    <a class="fc-button" href="<?= url('/my-schedule?week=' . $next) ?>">Next &rarr;</a>
</div>

<div class="fc-banner">
    <span>Hours this week</span>
    <strong><?= e(number_format($totalHours, 1)) ?> h</strong>
</div>

<?php if (($contractHours ?? 0) > 0): ?>
    <div class="text-muted small mb-3 text-center">
        Contracted for <?= e(number_format($contractHours, 1)) ?> h a week
        <?php if ($totalHours > $contractHours): ?>
            &middot; <span class="text-warning"><?= e(number_format($totalHours - $contractHours, 1)) ?> h over</span>
        <?php elseif ($totalHours < $contractHours): ?>
            &middot; <?= e(number_format($contractHours - $totalHours, 1)) ?> h still to come
        <?php else: ?>
            &middot; exactly on contract
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($shifts === []): ?>
    <div class="card">
        <div class="card-body text-muted">No shifts scheduled for you this week.</div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($shifts as $shift): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card day-card h-100">
                    <div class="card-body">
                        <div class="text-muted small"><?= e(day_label($shift['work_date'])) ?></div>
                        <div class="h5 mb-1"><?= e(hhmm($shift['start_time'])) ?>–<?= e(hhmm($shift['end_time'])) ?></div>
                        <div class="text-muted small"><?= e($shift['store_name'] ?? '') ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

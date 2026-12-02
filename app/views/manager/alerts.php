<?php /** FR-18 and FR-19: the scheduling problems in one week, with a link to fix each. */ ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h3 mb-0">Alerts</h1>
        <div class="text-muted small week-label">
            Week of <?= e(day_label($days[0])) ?> &ndash; <?= e(day_label($days[6])) ?>
        </div>
    </div>

    <div class="d-flex gap-2 week-nav">
        <a class="btn btn-outline-success btn-sm" href="<?= url('/alerts?week=' . $previous . '&store=' . $storeId) ?>">&larr; Previous</a>
        <a class="btn btn-outline-success btn-sm" href="<?= url('/alerts?week=' . $next . '&store=' . $storeId) ?>">Next &rarr;</a>
    </div>
</div>

<form class="row g-2 align-items-end mb-3" method="get" action="<?= url('/alerts') ?>">
    <input type="hidden" name="week" value="<?= e($monday) ?>">
    <div class="col-auto">
        <label class="form-label small mb-1" for="store">Store</label>
        <select class="form-select form-select-sm" id="store" name="store" onchange="this.form.submit()">
            <option value="0">All three stores</option>
            <?php foreach ($stores as $store): ?>
                <option value="<?= (int) $store['id'] ?>" <?= $storeId === (int) $store['id'] ? 'selected' : '' ?>>
                    <?= e($store['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<?php if ($alerts === []): ?>
    <div class="card border-success-subtle">
        <div class="card-body">
            <h2 class="h6 text-success mb-1">Nothing to fix this week</h2>
            <p class="text-muted small mb-0">
                Every store has enough people, nobody is over their contract, no shift falls on
                approved leave and every posted shift has been claimed.
            </p>
        </div>
    </div>
<?php else: ?>
    <p class="text-muted small">
        <?= count($alerts) ?> <?= count($alerts) === 1 ? 'alert' : 'alerts' ?> for this week,
        most serious first.
    </p>

    <div class="d-flex flex-column gap-2">
        <?php foreach ($alerts as $alert): ?>
            <div class="card border-start border-4 border-<?= e($alert['level']) ?>">
                <div class="card-body py-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold">
                                <span class="badge bg-<?= e($alert['level']) ?>-subtle text-<?= e($alert['level']) ?> me-1">
                                    <?= e(match ($alert['level']) {
                                        'danger'  => 'Blocking',
                                        'warning' => 'Warning',
                                        default   => 'For information',
                                    }) ?>
                                </span>
                                <?= e($alert['title']) ?>
                            </div>
                            <div class="text-muted small"><?= e($alert['detail']) ?></div>
                        </div>

                        <a class="btn btn-sm btn-outline-success" href="<?= e($alert['link']) ?>">
                            <?= e($alert['action']) ?>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<p class="text-muted small mt-3 mb-0">
    The page only reads the schedule. Every alert links to the page where the shift,
    the post or the contract can be changed.
</p>

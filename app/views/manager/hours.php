<?php /** FR-17: contracted hours next to the hours actually scheduled in a week. */ ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h1 class="h3 mb-0">Contract hours</h1>
        <div class="text-muted small week-label">
            Week of <?= e(day_label($days[0])) ?> &ndash; <?= e(day_label($days[6])) ?>
        </div>
    </div>

    <div class="d-flex gap-2 week-nav">
        <a class="btn btn-outline-success btn-sm" href="<?= url('/hours?week=' . $previous . '&store=' . $storeId) ?>">&larr; Previous</a>
        <a class="btn btn-outline-success btn-sm" href="<?= url('/hours?week=' . $next . '&store=' . $storeId) ?>">Next &rarr;</a>
    </div>
</div>

<form class="row g-2 align-items-end mb-3" method="get" action="<?= url('/hours') ?>">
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

<div class="row g-3 mb-3">
    <div class="col-sm-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small">Contracted this week</div>
                <div class="h4 mb-0"><?= e(number_format($contractTotal, 1)) ?> h</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small">Scheduled this week</div>
                <div class="h4 mb-0"><?= e(number_format($scheduledTotal, 1)) ?> h</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="text-muted small">Difference</div>
                <div class="h4 mb-0 <?= $scheduledTotal > $contractTotal ? 'text-warning' : '' ?>">
                    <?= e(number_format($scheduledTotal - $contractTotal, 1)) ?> h
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if ($rows === []): ?>
            <p class="text-muted mb-0">No employees match this store.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Store</th>
                        <th class="text-end">Contract</th>
                        <th class="text-end">Scheduled</th>
                        <th class="text-end">Difference</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= e($row['store_name'] ?? '—') ?></td>
                            <td class="text-end"><?= e(number_format((float) $row['contract'], 1)) ?> h</td>
                            <td class="text-end"><?= e(number_format((float) $row['scheduled'], 1)) ?> h</td>
                            <td class="text-end <?= $row['difference'] > 0 ? 'text-warning' : '' ?>">
                                <?= $row['difference'] > 0 ? '+' : '' ?><?= e(number_format((float) $row['difference'], 1)) ?> h
                            </td>
                            <td>
                                <?php if ((float) $row['contract'] <= 0): ?>
                                    <span class="badge bg-light text-muted">No contract set</span>
                                <?php elseif ($row['difference'] > 0): ?>
                                    <span class="badge bg-warning text-dark">
                                        Over by <?= e(number_format((float) $row['difference'], 1)) ?> h
                                    </span>
                                <?php elseif ($row['difference'] < 0): ?>
                                    <span class="badge bg-secondary-subtle text-secondary">
                                        <?= e(number_format(abs((float) $row['difference']), 1)) ?> h short
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success">On contract</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<p class="text-muted small mt-3 mb-0">
    "Contract" is the weekly number of hours on the account; "Scheduled" is everything
    booked for this week, in any store. A warning badge means someone is over their contract.
</p>

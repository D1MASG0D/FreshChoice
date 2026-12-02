<?php /** Open shifts in the employee's own store. */ ?>

<h1 class="h3 mb-1">Open shifts</h1>
<p class="text-muted">
    Shifts posted at <?= e($store['name'] ?? 'your store') ?> that need somebody —
    an empty slot, or a colleague who needs cover. The first to claim one gets it.
</p>

<?php if ($posts === []): ?>
    <div class="card">
        <div class="card-body text-muted">There are no open shifts at the moment.</div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($posts as $post): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card day-card h-100">
                    <div class="card-body">
                        <div class="text-muted small"><?= e(day_label($post['work_date'])) ?></div>
                        <div class="h5 mb-1"><?= e(hhmm($post['start_time'])) ?>–<?= e(hhmm($post['end_time'])) ?></div>
                        <div class="text-muted small mb-2"><?= e($post['store_name']) ?></div>
                        <div class="mb-3">
                            <?php if ($post['shift_id'] !== null): ?>
                                <span class="badge bg-warning-subtle text-warning">Cover needed</span>
                            <?php endif; ?>
                            <span class="badge bg-success-subtle text-success">
                                <?= (int) $post['needed'] ?> <?= (int) $post['needed'] === 1 ? 'place left' : 'places left' ?>
                            </span>
                        </div>

                        <form method="post" action="<?= url('/open-shifts/claim') ?>"
                              onsubmit="return confirm('Take this shift? It is yours straight away.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                            <button class="btn btn-success btn-sm" type="submit">Claim this shift</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

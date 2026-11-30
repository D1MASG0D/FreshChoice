<h1 class="h3 mb-1">Shift changes</h1>
<p class="text-muted">Your manager asked to move these shifts. Your schedule stays the same until you accept.</p>

<?php if ($changes === []): ?>
    <div class="card">
        <div class="card-body text-muted">No change requests.</div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($changes as $change): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 <?= $change['status'] === 'pending' ? 'border-success' : '' ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="small text-muted"><?= e($change['store_name']) ?></span>
                            <span class="badge <?= match ($change['status']) {
                                'accepted'  => 'bg-success-subtle text-success',
                                'declined'  => 'bg-danger-subtle text-danger',
                                'cancelled' => 'bg-secondary-subtle text-secondary',
                                default     => 'bg-warning-subtle text-warning',
                            } ?>"><?= e($change['status']) ?></span>
                        </div>

                        <div class="small text-muted">Current shift</div>
                        <div class="mb-2">
                            <?= e(day_label($change['old_date'])) ?>,
                            <?= e(hhmm($change['old_start'])) ?>–<?= e(hhmm($change['old_end'])) ?>
                        </div>

                        <div class="small text-muted">Proposed shift</div>
                        <div class="fw-semibold mb-2">
                            <?= e(day_label($change['new_date'])) ?>,
                            <?= e(hhmm($change['new_start'])) ?>–<?= e(hhmm($change['new_end'])) ?>
                        </div>

                        <?php if ($change['note'] !== null && $change['note'] !== ''): ?>
                            <p class="small mb-2">"<?= e($change['note']) ?>"</p>
                        <?php endif; ?>

                        <?php if ($change['status'] === 'pending'): ?>
                            <form class="d-flex gap-2" method="post" action="<?= url('/shift-changes/respond') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="change_id" value="<?= (int) $change['id'] ?>">
                                <button class="btn btn-success flex-fill" name="answer" value="accept" type="submit">Accept</button>
                                <button class="btn btn-outline-danger flex-fill" name="answer" value="decline" type="submit">Decline</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
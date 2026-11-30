<?php // Day-off form and my requests ?>

<h1 class="h3 mb-1">Day off requests</h1>
<p class="text-muted">Ask for days you cannot work. Your manager approves or rejects them.</p>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">Ask for a day off</h2>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= url('/requests/save') ?>">
                    <?= csrf_field() ?>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label" for="start_date">First day</label>
                            <input class="form-control" type="date" id="start_date" name="start_date"
                                   min="<?= e(date('Y-m-d')) ?>"
                                   max="<?= e(date('Y-m-d', strtotime('+1 year'))) ?>"
                                   value="<?= e($values['start_date']) ?>" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label" for="end_date">Last day</label>
                            <input class="form-control" type="date" id="end_date" name="end_date"
                                   min="<?= e(date('Y-m-d')) ?>"
                                   max="<?= e(date('Y-m-d', strtotime('+1 year'))) ?>"
                                   value="<?= e($values['end_date']) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="reason">Reason</label>
                        <textarea class="form-control" id="reason" name="reason" rows="3"
                                  maxlength="255" required><?= e($values['reason']) ?></textarea>
                    </div>

                    <button class="btn btn-success" type="submit">Send the request</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">Your requests</h2>

                <?php if ($requests === []): ?>
                    <p class="text-muted mb-0">You have not asked for a day off yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                            <tr>
                                <th>Dates</th>
                                <th>Reason</th>
                                <th>Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td>
                                        <?= e(day_label($request['start_date'])) ?>
                                        <?php if ($request['end_date'] !== $request['start_date']): ?>
                                            – <?= e(day_label($request['end_date'])) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small"><?= e($request['reason']) ?></td>
                                    <td>
                                        <span class="badge <?= match ($request['status']) {
                                            'approved' => 'bg-success-subtle text-success',
                                            'rejected' => 'bg-danger-subtle text-danger',
                                            default    => 'bg-warning-subtle text-warning',
                                        } ?>">
                                            <?= e($request['status']) ?>
                                        </span>
                                        <?php if (! empty($request['review_note'])): ?>
                                            <div class="small text-muted"><?= e($request['review_note']) ?></div>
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
    </div>
</div>

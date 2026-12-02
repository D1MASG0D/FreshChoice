<h1 class="h3 mb-1">Shift change requests</h1>
<p class="text-muted">Ask an employee to move a shift. It only changes when they accept.</p>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">New request</h2>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($shifts === []): ?>
                    <p class="text-muted mb-0">There are no upcoming shifts.</p>
                <?php else: ?>
                    <form method="post" action="<?= url('/changes/send') ?>">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label class="form-label" for="shift_id">Shift</label>
                            <select class="form-select" id="shift_id" name="shift_id" required>
                                <option value="">Choose a shift</option>
                                <?php foreach ($shifts as $shift): ?>
                                    <option value="<?= (int) $shift['id'] ?>" <?= (int) $values['shift_id'] === (int) $shift['id'] ? 'selected' : '' ?>>
                                        <?= e(day_label($shift['work_date'])) ?>
                                        <?= e(hhmm($shift['start_time'])) ?>–<?= e(hhmm($shift['end_time'])) ?>
                                        · <?= e($shift['first_name'] . ' ' . $shift['last_name']) ?>
                                        · <?= e($shift['store_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="new_date">New date</label>
                            <input class="form-control" type="date" id="new_date" name="new_date"
                                   min="<?= e($minDate) ?>" max="<?= e($maxDate) ?>"
                                   value="<?= e($values['new_date']) ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label" for="new_start">From</label>
                                <input class="form-control" type="time" id="new_start" name="new_start"
                                       value="<?= e($values['new_start']) ?>" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label" for="new_end">To</label>
                                <input class="form-control" type="time" id="new_end" name="new_end"
                                       value="<?= e($values['new_end']) ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="note">Message to the employee (optional)</label>
                            <textarea class="form-control" id="note" name="note" rows="2" maxlength="255"><?= e($values['note']) ?></textarea>
                        </div>

                        <button class="btn btn-success" type="submit">Send request</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">Sent requests</h2>

                <?php if ($changes === []): ?>
                    <p class="text-muted mb-0">Nothing sent yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                            <tr>
                                <th>Employee</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($changes as $change): ?>
                                <tr>
                                    <td>
                                        <?= e($change['first_name'] . ' ' . $change['last_name']) ?>
                                        <div class="small text-muted"><?= e($change['store_name']) ?></div>
                                    </td>
                                    <td class="small">
                                        <?= e(day_label($change['old_date'])) ?><br>
                                        <?= e(hhmm($change['old_start'])) ?>–<?= e(hhmm($change['old_end'])) ?>
                                    </td>
                                    <td class="small">
                                        <?= e(day_label($change['new_date'])) ?><br>
                                        <?= e(hhmm($change['new_start'])) ?>–<?= e(hhmm($change['new_end'])) ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= match ($change['status']) {
                                            'accepted'  => 'bg-success-subtle text-success',
                                            'declined'  => 'bg-danger-subtle text-danger',
                                            'cancelled' => 'bg-secondary-subtle text-secondary',
                                            default     => 'bg-warning-subtle text-warning',
                                        } ?>"><?= e($change['status']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($change['status'] === 'pending'): ?>
                                            <form method="post" action="<?= url('/changes/cancel') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="change_id" value="<?= (int) $change['id'] ?>">
                                                <button class="btn btn-sm btn-outline-secondary" type="submit">Cancel</button>
                                            </form>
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

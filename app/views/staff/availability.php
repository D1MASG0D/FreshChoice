<?php /** Weekly availability: a form to add a slot, and the ones already sent. */ ?>

<h1 class="h3 mb-1">My availability</h1>
<p class="text-muted">Tell your manager which hours you can work each week.</p>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">Add a block of hours</h2>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= url('/availability/save') ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="weekday">Day of the week</label>
                        <select class="form-select" id="weekday" name="weekday" required>
                            <?php for ($day = 1; $day <= 7; $day++): ?>
                                <option value="<?= $day ?>" <?= (int) $values['weekday'] === $day ? 'selected' : '' ?>>
                                    <?= e(weekday_label($day)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label" for="start_time">From</label>
                            <input class="form-control" type="time" id="start_time" name="start_time"
                                   value="<?= e($values['start_time']) ?>" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label" for="end_time">To</label>
                            <input class="form-control" type="time" id="end_time" name="end_time"
                                   value="<?= e($values['end_time']) ?>" required>
                        </div>
                    </div>

                    <button class="btn btn-success" type="submit">Send my availability</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">Your weekly availability</h2>

                <?php if ($slots === []): ?>
                    <p class="text-muted mb-0">You have not sent any availability yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                            <tr>
                                <th>Day</th>
                                <th>Hours</th>
                                <th>Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($slots as $slot): ?>
                                <tr>
                                    <td><?= e(weekday_label((int) $slot['weekday'])) ?></td>
                                    <td><?= e(hhmm($slot['start_time'])) ?>–<?= e(hhmm($slot['end_time'])) ?></td>
                                    <td>
                                        <span class="badge <?= match ($slot['status']) {
                                            'approved' => 'bg-success-subtle text-success',
                                            'rejected' => 'bg-danger-subtle text-danger',
                                            default    => 'bg-warning-subtle text-warning',
                                        } ?>">
                                            <?= e($slot['status']) ?>
                                        </span>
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

<?php // Manager: pending requests of this store ?>

<h1 class="h3 mb-1">Review requests</h1>
<p class="text-muted">
    Pending day-off requests and availability<?= $store !== null ? ' for ' . e($store['name']) : '' ?>.
</p>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">Day off requests</h2>

                <?php if ($requests === []): ?>
                    <p class="text-muted mb-0">No day-off requests are waiting.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Dates</th>
                                <th>Reason</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td><?= e($request['first_name'] . ' ' . $request['last_name']) ?></td>
                                    <td>
                                        <?= e(day_label($request['start_date'])) ?>
                                        <?php if ($request['end_date'] !== $request['start_date']): ?>
                                            – <?= e(day_label($request['end_date'])) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <?= e($request['reason']) ?>
                                        <?php if ($request['shift_count'] > 0): ?>
                                            <div class="text-warning-emphasis">
                                                Has <?= (int) $request['shift_count'] ?> shift(s) on these days, approving turns them into open shifts.
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form class="mb-1" method="post" action="<?= url('/review/request') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                                            <input type="hidden" name="decision" value="approved">
                                            <button class="btn btn-sm btn-success w-100" type="submit">Approve</button>
                                        </form>
                                        <form class="d-flex gap-1" method="post" action="<?= url('/review/request') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                                            <input type="hidden" name="decision" value="rejected">
                                            <input class="form-control form-control-sm" name="note" maxlength="255"
                                                   placeholder="Reason" aria-label="Reason for rejecting" required>
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                        </form>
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

    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">Availability</h2>

                <?php if ($slots === []): ?>
                    <p class="text-muted mb-0">No availability is waiting.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Hours</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($slots as $slot): ?>
                                <tr>
                                    <td>
                                        <?= e($slot['first_name'] . ' ' . $slot['last_name']) ?>
                                        <div class="text-muted small">
                                            <?= e(weekday_label((int) $slot['weekday'])) ?>
                                            <?= e(hhmm($slot['start_time'])) ?>–<?= e(hhmm($slot['end_time'])) ?>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <form class="d-inline" method="post" action="<?= url('/review/availability') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="availability_id" value="<?= (int) $slot['id'] ?>">
                                            <input type="hidden" name="decision" value="approved">
                                            <button class="btn btn-sm btn-success" type="submit">Approve</button>
                                        </form>
                                        <form class="d-inline" method="post" action="<?= url('/review/availability') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="availability_id" value="<?= (int) $slot['id'] ?>">
                                            <input type="hidden" name="decision" value="rejected">
                                            <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                        </form>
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

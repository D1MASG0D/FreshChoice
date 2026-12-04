<?php
// FR-02: day-off requests (Alya's design)
$flashes = take_flashes();
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>Request a Day Off</h1>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <?php if ($errors !== []): ?>
            <div class="emp-flash emp-flash-danger" style="margin:0 0 14px;">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2>New Request</h2>
        <p>Choose your dates and send a request to your manager.</p>

        <form method="post" action="<?= url('/requests/save') ?>" style="margin:14px 0 24px;">
            <?= csrf_field() ?>

            <div class="emp-form-field">
                <label for="start_date">Start Date</label>
                <input type="date" id="start_date" name="start_date" value="<?= e($values['start_date']) ?>" required>
            </div>

            <div class="emp-form-field">
                <label for="end_date">End Date</label>
                <input type="date" id="end_date" name="end_date" value="<?= e($values['end_date']) ?>" required>
            </div>

            <div class="emp-form-field">
                <label for="reason">Reason</label>
                <textarea id="reason" name="reason" rows="3" maxlength="255" placeholder="Briefly explain your request..." required><?= e($values['reason']) ?></textarea>
            </div>

            <button class="green-button" type="submit">Submit Request</button>
        </form>

        <h2 class="history-title">My Requests</h2>

        <?php if ($requests === []): ?>
            <div class="notification">
                <i class="bi bi-inbox"></i>
                <div>
                    <h3>No requests yet</h3>
                    <p>Your submitted day-off requests will appear here.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($requests as $req): ?>
                <?php $st = $req['status'] ?? 'pending'; ?>
                <div class="notification completed">
                    <i class="bi bi-calendar-event"></i>
                    <div>
                        <h3><?= e(day_label($req['start_date'])) ?><?= $req['end_date'] !== $req['start_date'] ? ' – ' . e(day_label($req['end_date'])) : '' ?></h3>
                        <p><?= e($req['reason']) ?></p>
                        <p><span class="emp-badge emp-badge-<?= e($st) ?>"><?= e($st) ?></span></p>
                        <?php if (! empty($req['review_note'])): ?>
                            <p><strong>Manager:</strong> <?= e($req['review_note']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

</div>

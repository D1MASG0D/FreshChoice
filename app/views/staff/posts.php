<?php
/** FR-06 / FR-14: Employee Open Shifts / Alerts (Alya's UI + Diogo's Claim Shift). */
$flashes = take_flashes();
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>Open Shifts</h1>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <h2>Available Shifts</h2>
        <p>Open shifts posted for <strong><?= e($store['name'] ?? 'your store') ?></strong>.</p>

        <?php if ($posts === []): ?>
            <div class="notification">
                <i class="bi bi-check-circle"></i>
                <div>
                    <h3>All caught up</h3>
                    <p>No open shifts are posted for your store right now.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($posts as $post): ?>
                <div class="notification unread" style="flex-direction:column; align-items:stretch; gap:10px;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <i class="bi bi-calendar-check"></i>
                        <div style="flex:1;">
                            <h3><?= e(day_label($post['work_date'])) ?></h3>
                            <p><strong><?= e(hhmm($post['start_time'])) ?>–<?= e(hhmm($post['end_time'])) ?></strong></p>
                            <p><?= e($store['name'] ?? '') ?> · <?= (int) ($post['needed'] ?? 1) ?> spot(s) open</p>
                        </div>
                        <span class="dot"></span>
                    </div>
                    <form method="post" action="<?= url('/open-shifts/claim') ?>" style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                        <button type="submit" class="green-button" style="margin:0; padding:8px 14px;">Claim Shift</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

</div>

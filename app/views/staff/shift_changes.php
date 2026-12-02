<?php
/** Employee Shift Change Requests (Alya's mobile .phone UI wired to Sebi's ShiftChangeController). */
$flashes = take_flashes();
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>Shift Changes</h1>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <h2>Proposed Changes</h2>
        <p>Review shift changes proposed by your manager and accept or decline them.</p>

        <?php if ($changes === []): ?>
            <div class="notification">
                <i class="bi bi-check-circle"></i>
                <div>
                    <h3>No shift change requests</h3>
                    <p>When your manager proposes a change to one of your shifts, it will appear here.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($changes as $c): ?>
                <?php $st = $c['status'] ?? 'pending'; ?>
                <div class="notification <?= $st === 'pending' ? 'unread' : 'completed' ?>" style="flex-direction:column; align-items:stretch; gap:8px;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <strong><?= e($c['store_name'] ?? 'FreshChoice') ?></strong>
                        <span class="emp-badge emp-badge-<?= $st === 'accepted' ? 'approved' : ($st === 'declined' || $st === 'cancelled' ? 'rejected' : 'pending') ?>">
                            <?= e($st) ?>
                        </span>
                    </div>
                    <div style="font-size:13px; color:#395142;">
                        <div><strong>From:</strong> <?= e(day_label($c['old_date'])) ?> · <?= e(hhmm($c['old_start'])) ?>–<?= e(hhmm($c['old_end'])) ?></div>
                        <div><strong>To:</strong> <?= e(day_label($c['new_date'])) ?> · <?= e(hhmm($c['new_start'])) ?>–<?= e(hhmm($c['new_end'])) ?></div>
                        <?php if (! empty($c['note'])): ?>
                            <div style="margin-top:4px; font-style:italic;">"<?= e($c['note']) ?>"</div>
                        <?php endif; ?>
                    </div>

                    <?php if ($st === 'pending'): ?>
                        <form method="post" action="<?= url('/shift-changes/respond') ?>" style="display:flex; gap:8px; margin-top:4px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="change_id" value="<?= (int) $c['id'] ?>">
                            <button type="submit" name="answer" value="accept" class="green-button" style="flex:1; margin:0; padding:8px;">Accept</button>
                            <button type="submit" name="answer" value="decline" style="flex:1; padding:8px; border-radius:10px; border:1px solid #d9534f; background:#fff; color:#c9302c; font-weight:600; cursor:pointer;">Decline</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

</div>

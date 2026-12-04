<?php
// Day-off and availability requests to review (Niya's design)
$flashes    = take_flashes();
$activePage = 'requests';
?>
<header class="page-header">
    <a href="<?= url('/overview') ?>" class="back-button" aria-label="Back to overview">&#8592;</a>
    <h1>EMPLOYEE DAY OFF REQUESTS</h1>
</header>

<div class="layout">
    <?php require BASE_PATH . '/app/views/partials/niya_sidebar.php'; ?>

    <main class="content" style="flex-direction:column; align-items:stretch;">
        <?php foreach ($flashes as $f): ?>
            <div class="niya-flash niya-flash-<?= e($f['type'] ?? 'success') ?>" style="margin:12px 16px;"><?= e($f['message'] ?? '') ?></div>
        <?php endforeach; ?>

        <div class="table-wrap" style="display:block; flex:0 0 auto;">
            <table class="requests-table">
                <caption class="visually-hidden">Employee day off requests</caption>
                <thead>
                    <tr>
                        <th scope="col">Number</th>
                        <th scope="col">Employee name</th>
                        <th scope="col">Period</th>
                        <th scope="col">Reason</th>
                        <th scope="col">State</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($requests === []): ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding:24px; color:#5a6b60;">
                                No pending day-off requests for <?= e($store['name'] ?? 'your store') ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $i => $req): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($req['first_name'] . ' ' . $req['last_name']) ?></td>
                                <td>
                                    <?= e(day_label($req['start_date'])) ?><?= $req['end_date'] !== $req['start_date'] ? ' – ' . e(day_label($req['end_date'])) : '' ?>
                                    <?php if ((int) $req['shift_count'] > 0): ?>
                                        <small style="display:block; color:#5a6b60;"><?= (int) $req['shift_count'] ?> shift(s) become open shifts if approved</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span><?= e(mb_strimwidth($req['reason'], 0, 36, '...')) ?></span>
                                    <button type="button" class="view-reason-btn"
                                            data-reason="<?= e($req['reason']) ?>"
                                            style="display:block; margin-top:4px; background:none; border:none; color:#28752b; text-decoration:underline; cursor:pointer; padding:0; font-size:13px;">
                                        View full reason
                                    </button>
                                </td>
                                <td>
                                    <form method="post" action="<?= url('/review/request') ?>" style="display:flex; gap:8px; flex-wrap:wrap; margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                                        <input type="text" name="note" maxlength="255" placeholder="Reason (needed to reject)"
                                               style="flex-basis:100%; padding:6px 12px; border-radius:999px; border:1px solid #28752b; background:#eaf6e6; font-size:13px; font-family:inherit;">
                                        <button type="submit" name="decision" value="approved"
                                                style="padding:6px 12px; border-radius:999px; border:none; background:#28752b; color:#fff; font-weight:600; cursor:pointer; font-size:13px;">
                                            Approve
                                        </button>
                                        <button type="submit" name="decision" value="rejected"
                                                style="padding:6px 12px; border-radius:999px; border:1px solid #c9302c; background:#fff; color:#c9302c; font-weight:600; cursor:pointer; font-size:13px;">
                                            Reject
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($slots !== []): ?>
            <h2 style="margin:28px 16px 12px; color:#153f30; font-size:18px;">Pending Availability Submissions</h2>
            <div class="table-wrap" style="display:block; flex:0 0 auto;">
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th scope="col">Number</th>
                            <th scope="col">Employee name</th>
                            <th scope="col">Day</th>
                            <th scope="col">Hours</th>
                            <th scope="col">State</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($slots as $j => $slot): ?>
                            <tr>
                                <td><?= $j + 1 ?></td>
                                <td><?= e($slot['first_name'] . ' ' . $slot['last_name']) ?></td>
                                <td><?= e(weekday_label((int) $slot['weekday'])) ?></td>
                                <td><?= e(hhmm($slot['start_time'])) ?>–<?= e(hhmm($slot['end_time'])) ?></td>
                                <td>
                                    <form method="post" action="<?= url('/review/availability') ?>" style="display:flex; gap:8px; flex-wrap:wrap; margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="availability_id" value="<?= (int) $slot['id'] ?>">
                                        <button type="submit" name="decision" value="approved"
                                                style="padding:6px 12px; border-radius:999px; border:none; background:#28752b; color:#fff; font-weight:600; cursor:pointer; font-size:13px;">
                                            Approve
                                        </button>
                                        <button type="submit" name="decision" value="rejected"
                                                style="padding:6px 12px; border-radius:999px; border:1px solid #c9302c; background:#fff; color:#c9302c; font-weight:600; cursor:pointer; font-size:13px;">
                                            Reject
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>

<dialog class="reason-dialog" id="reasonDialog" aria-labelledby="reasonLabel">
    <div class="reason-popup">
        <span class="reason-label" id="reasonLabel">Reason:</span>
        <div class="reason-box" id="reasonText" tabindex="0"></div>
        <button type="button" class="close-button" id="closeReasonButton" aria-label="Close">&times;</button>
    </div>
</dialog>

<script>
(function () {
    const dialog   = document.getElementById('reasonDialog');
    const textBox  = document.getElementById('reasonText');
    const closeBtn = document.getElementById('closeReasonButton');

    document.querySelectorAll('.view-reason-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            textBox.textContent = btn.getAttribute('data-reason') || '';
            dialog.showModal();
        });
    });

    closeBtn.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => {
        if (e.target === dialog) dialog.close();
    });
})();
</script>

<?php
/** Niya's overview2.htm wired live to FreshChoice Manager routes & pending request badge. */
$flashes   = take_flashes();
$avatarUrl = ! empty($profileImage) ? BASE_URL . '/' . ltrim($profileImage, '/') : '';
?>
<header class="header">
    <h1>OVERVIEW</h1>

    <div class="header-icons">
        <a href="<?= url('/notifications') ?>" class="header-icon notification-icon" aria-label="Notifications" style="text-decoration:none;">
            <i class="bi bi-bell"></i>
            <?php if (($unreadNotices ?? 0) > 0): ?>
                <span class="notification-count"><?= (int) $unreadNotices ?></span>
            <?php endif; ?>
        </a>

        <a href="<?= url('/manager-account') ?>" class="header-icon account-icon" aria-label="Manager account" style="text-decoration:none;<?= $avatarUrl !== '' ? ' overflow:hidden; border:3px solid #EAF6E6;' : '' ?>">
            <?php if ($avatarUrl !== ''): ?>
                <img src="<?= e($avatarUrl) ?>" alt="Manager account" style="width:100%; height:100%; object-fit:cover; object-position:center; display:block;">
            <?php else: ?>
                <i class="bi bi-person-circle"></i>
            <?php endif; ?>
        </a>
    </div>
</header>

<?php foreach ($flashes as $f): ?>
    <div class="niya-flash niya-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
<?php endforeach; ?>

<main class="overview-container">
    <div class="overview-grid">
        <a href="<?= url('/calendar') ?>" class="overview-button" style="text-decoration:none;">
            <span class="button-text">CALENDAR</span>
            <i class="bi bi-calendar"></i>
        </a>

        <a href="<?= url('/review') ?>" class="overview-button" style="text-decoration:none;">
            <span class="button-text">REQUESTS</span>
            <i class="bi bi-file-earmark-check"></i>
        </a>

        <a href="<?= url('/statistics') ?>" class="overview-button" style="text-decoration:none;">
            <span class="button-text">STATISTICS</span>
            <i class="bi bi-bar-chart"></i>
        </a>

        <a href="<?= url('/accounts') ?>" class="overview-button" style="text-decoration:none;">
            <span class="button-text">CREATE EMPLOYEE<br>ACCOUNT</span>
            <i class="bi bi-person-add"></i>
        </a>
    </div>

    <div style="display:flex; flex-wrap:wrap; justify-content:center; gap:12px; margin-top:26px;">
        <a href="<?= url('/shift/new') ?>" style="padding:10px 20px; border-radius:999px; background:#eaf6e6; border:1px solid #28752b; color:#153f30; text-decoration:none; font-weight:600; font-size:14px;">+ Assign a shift</a>
        <a href="<?= url('/posts') ?>" style="padding:10px 20px; border-radius:999px; background:#eaf6e6; border:1px solid #28752b; color:#153f30; text-decoration:none; font-weight:600; font-size:14px;">Shift posts</a>
        <a href="<?= url('/changes') ?>" style="padding:10px 20px; border-radius:999px; background:#eaf6e6; border:1px solid #28752b; color:#153f30; text-decoration:none; font-weight:600; font-size:14px;">Shift changes</a>
        <a href="<?= url('/chat') ?>" style="padding:10px 20px; border-radius:999px; background:#eaf6e6; border:1px solid #28752b; color:#153f30; text-decoration:none; font-weight:600; font-size:14px;">Group chat</a>
        <a href="<?= url('/messages') ?>" style="padding:10px 20px; border-radius:999px; background:#eaf6e6; border:1px solid #28752b; color:#153f30; text-decoration:none; font-weight:600; font-size:14px;">Private messages</a>
        <a href="<?= url('/hours') ?>" style="padding:10px 20px; border-radius:999px; background:#eaf6e6; border:1px solid #28752b; color:#153f30; text-decoration:none; font-weight:600; font-size:14px;">Hours report</a>
        <a href="<?= url('/alerts') ?>" style="padding:10px 20px; border-radius:999px; background:#eaf6e6; border:1px solid #28752b; color:#153f30; text-decoration:none; font-weight:600; font-size:14px;">Schedule alerts</a>
    </div>
</main>

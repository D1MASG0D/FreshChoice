<?php
/** Employee Dashboard (Alya's Employee/index.html wired live to PHP & freshchoice_db). */
$flashes   = take_flashes();
$avatarUrl = ! empty($profileImage) ? BASE_URL . '/' . ltrim($profileImage, '/') : '';
?>
<div class="phone dashboard">

    <header class="dashboard-header">
        <div class="top-bar">
            <button class="icon-button" type="button" onclick="openMenu()" aria-label="Open menu">
                <i class="bi bi-list"></i>
            </button>

            <div class="dashboard-profile">
                <a href="<?= url('/profile') ?>" class="dashboard-profile-link" aria-label="Profile">
                    <div class="profile-icon">
                        <?php if ($avatarUrl !== ''): ?>
                            <img src="<?= e($avatarUrl) ?>" alt="Profile photo">
                        <?php else: ?>
                            <i class="bi bi-person"></i>
                        <?php endif; ?>
                    </div>
                    <h3 class="employee-name"><?= e($employeeName) ?></h3>
                </a>

                <a href="<?= url('/notifications') ?>" class="icon-button notification-bell" aria-label="Notifications">
                    <i class="bi bi-bell"></i>
                    <?php if ($openShiftCount > 0): ?>
                        <span id="bellDot"></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="dashboard-main">
        <div class="navigation">
            <a href="<?= url('/my-schedule') ?>">
                <i class="bi bi-calendar-week"></i>
                My Schedule
                <i class="bi bi-chevron-right"></i>
            </a>

            <a href="<?= url('/open-shifts') ?>">
                <i class="bi bi-bell"></i>
                Open Shifts<?= $openShiftCount > 0 ? ' (' . (int) $openShiftCount . ')' : '' ?>
                <i class="bi bi-chevron-right"></i>
            </a>

            <a href="<?= url('/requests') ?>">
                <i class="bi bi-calendar-plus"></i>
                Request a Day Off
                <i class="bi bi-chevron-right"></i>
            </a>

            <a href="<?= url('/availability') ?>">
                <i class="bi bi-clock"></i>
                My Availability
                <i class="bi bi-chevron-right"></i>
            </a>

            <a href="<?= url('/chat') ?>">
                <i class="bi bi-chat-dots"></i>
                Group Chat
                <i class="bi bi-chevron-right"></i>
            </a>

            <a href="<?= url('/messages') ?>">
                <i class="bi bi-envelope"></i>
                Private Messages
                <i class="bi bi-chevron-right"></i>
            </a>

            <a href="<?= url('/shift-changes') ?>">
                <i class="bi bi-arrow-left-right"></i>
                Shift Changes
                <i class="bi bi-chevron-right"></i>
            </a>

            <a href="<?= url('/salary') ?>">
                <i class="bi bi-cash-coin"></i>
                My Salary
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <form method="post" action="<?= url('/logout') ?>" class="emp-inline-form">
            <?= csrf_field() ?>
            <button class="logout" type="submit" style="width:100%;">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </button>
        </form>
    </main>

    <div id="overlay" onclick="closeMenu()"></div>

    <aside id="sideMenu">
        <header class="menu-header">
            <h1>FreshChoice</h1>
            <button class="icon-button" type="button" onclick="closeMenu()" aria-label="Close menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </header>

        <div class="menu-profile">
            <div class="large-avatar" style="overflow:hidden;<?= $avatarUrl !== '' ? ' width:80px; height:80px; padding:0;' : '' ?>">
                <?php if ($avatarUrl !== ''): ?>
                    <img src="<?= e($avatarUrl) ?>" alt="Profile photo" style="width:100%; height:100%; object-fit:cover; display:block;">
                <?php else: ?>
                    <i class="bi bi-person"></i>
                <?php endif; ?>
            </div>
            <h3 class="employee-name"><?= e($employeeName) ?></h3>
            <p>Employee</p>
        </div>

        <a href="<?= url('/profile') ?>" class="menu-link">
            <i class="bi bi-person"></i>
            Personal Information
            <i class="bi bi-chevron-right"></i>
        </a>

        <a href="<?= url('/open-shifts') ?>" class="menu-link">
            <i class="bi bi-bell"></i>
            Open Shifts
            <i class="bi bi-chevron-right"></i>
        </a>

        <a href="<?= url('/password') ?>" class="menu-link">
            <i class="bi bi-shield-lock"></i>
            Change Password
            <i class="bi bi-chevron-right"></i>
        </a>

        <form method="post" action="<?= url('/logout') ?>" class="emp-inline-form">
            <?= csrf_field() ?>
            <button class="menu-link red" type="submit" style="width:calc(100% - 32px); box-sizing:border-box;">
                <i class="bi bi-box-arrow-right"></i>
                Log Out
            </button>
        </form>
    </aside>

</div>

<script>
function openMenu() {
    document.getElementById('sideMenu').classList.add('open');
    document.getElementById('overlay').classList.add('open');
}
function closeMenu() {
    document.getElementById('sideMenu').classList.remove('open');
    document.getElementById('overlay').classList.remove('open');
}
</script>

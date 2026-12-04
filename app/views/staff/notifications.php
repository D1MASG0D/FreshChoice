<?php
// Employee notifications (Alya's design)
$flashes = take_flashes();
$unread  = count(array_filter($notifications, fn ($n) => ! $n['is_read']));
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>Notifications</h1>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <h2>Notifications</h2>
        <p>Stay updated on your shifts and requests.</p>

        <?php if ($notifications === []): ?>
            <div class="notification">
                <i class="bi bi-check-circle"></i>
                <div>
                    <h3>Nothing new</h3>
                    <p>You have no notifications yet.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($notifications as $n): ?>
            <a href="<?= url('/notifications/open?id=' . (int) $n['id']) ?>"
               class="notification <?= $n['is_read'] ? 'completed' : 'unread' ?>"
               style="color:inherit; text-decoration:none;">
                <i class="bi <?= $n['title'] === 'Upcoming shift' ? 'bi-calendar-week' : 'bi-bell' ?>"></i>
                <div>
                    <h3><?= e($n['title']) ?></h3>
                    <p><?= e($n['message']) ?></p>
                    <p style="font-size:12px; color:#5a6b60;"><?= e(date('j M, H:i', strtotime($n['created_at']))) ?></p>
                </div>
                <?php if (! $n['is_read']): ?>
                    <span class="dot"></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>

        <?php if ($unread > 0): ?>
            <form method="post" action="<?= url('/notifications/read-all') ?>" class="emp-inline-form">
                <?= csrf_field() ?>
                <button class="green-button" type="submit">Mark all as read</button>
            </form>
        <?php endif; ?>
    </main>

</div>
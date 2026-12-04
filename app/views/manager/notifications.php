<?php
// Manager notifications (Niya's design)
$flashes    = take_flashes();
$activePage = 'notifications';
$unread     = count(array_filter($notifications, fn ($n) => ! $n['is_read']));
?>
<header class="page-header">
    <a href="<?= url('/overview') ?>" class="back-button" aria-label="Back to overview">&#8592;</a>
    <h1>NOTIFICATIONS</h1>
    <form method="post" action="<?= url('/notifications/read-all') ?>" style="margin-left:auto;">
        <?= csrf_field() ?>
        <button type="submit" class="mark-read-button" <?= $unread === 0 ? 'disabled' : '' ?>>Mark all<br>as read</button>
    </form>
</header>

<div class="layout">
    <?php require BASE_PATH . '/app/views/partials/niya_sidebar.php'; ?>

    <main class="content">
        <?php foreach ($flashes as $f): ?>
            <div class="niya-flash niya-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
        <?php endforeach; ?>

        <?php if ($notifications === []): ?>
            <p class="empty-message">You have no notifications.</p>
        <?php else: ?>
            <ul class="notification-list">
                <?php foreach ($notifications as $n): ?>
                    <li class="notification<?= $n['is_read'] ? ' is-read' : '' ?>">
                        <h2 class="notification-title"><?= e($n['title']) ?></h2>
                        <p class="notification-text"><?= e($n['message']) ?></p>
                        <div class="notification-footer">
                            <time class="notification-time" datetime="<?= e($n['created_at']) ?>">
                                <?= e(date('j M Y, H:i', strtotime($n['created_at']))) ?>
                            </time>
                            <?php if ($n['link'] !== null): ?>
                                <a class="view-request" href="<?= url('/notifications/open?id=' . (int) $n['id']) ?>">View &rarr;</a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</div>
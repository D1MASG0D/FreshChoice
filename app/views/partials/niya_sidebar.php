<?php
/** Shared left icon sidebar for Niya's new Manager screens. */
$activePage   = $activePage ?? '';
$storeId      = (int) ($_SESSION['store_id'] ?? 0);
$pendingBadge = $storeId > 0 ? count((new LeaveRequest(db()))->pending_for_store($storeId)) : 0;
?>
<nav class="sidebar" aria-label="Main navigation">
    <ul>
        <li>
            <a href="<?= url('/manager-account') ?>"<?= $activePage === 'account' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-person-circle" aria-hidden="true"></i>
                <span>Manager account</span>
            </a>
        </li>
        <li>
            <a href="<?= url('/notifications') ?>"<?= $activePage === 'notifications' ? ' aria-current="page"' : '' ?>>
                <span class="icon-wrap">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    <?php if ($pendingBadge > 0): ?>
                        <span class="badge"><?= (int) $pendingBadge ?></span>
                    <?php endif; ?>
                </span>
                <span>Notifications</span>
            </a>
        </li>
        <li>
            <a href="<?= url('/calendar') ?>"<?= $activePage === 'calendar' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-calendar" aria-hidden="true"></i>
                <span>Calendar</span>
            </a>
        </li>
        <li>
            <a href="<?= url('/review') ?>"<?= $activePage === 'requests' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-file-earmark-check" aria-hidden="true"></i>
                <span>Requests</span>
            </a>
        </li>
        <li>
            <a href="<?= url('/statistics') ?>"<?= $activePage === 'statistics' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-bar-chart" aria-hidden="true"></i>
                <span>Statistics</span>
            </a>
        </li>
        <li>
            <a href="<?= url('/chat') ?>"<?= $activePage === 'chat' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-chat-dots" aria-hidden="true"></i>
                <span>Group chat</span>
            </a>
        </li>
        <li>
            <a href="<?= url('/messages') ?>"<?= $activePage === 'messages' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-envelope" aria-hidden="true"></i>
                <span>Messages</span>
            </a>
        </li>
        <li>
            <a href="<?= url('/accounts') ?>"<?= $activePage === 'accounts' ? ' aria-current="page"' : '' ?>>
                <i class="bi bi-person-add" aria-hidden="true"></i>
                <span>Create employee account</span>
            </a>
        </li>
    </ul>
</nav>

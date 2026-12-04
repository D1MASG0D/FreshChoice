<?php
// FR-07: group chat, manager side (Niya's design)
$activePage = 'chat';
?>
<header class="page-header">
    <a href="<?= url('/overview') ?>" class="back-button" aria-label="Back to overview">&#8592;</a>
    <h1>GROUP CHAT</h1>
</header>

<div class="layout">
    <?php require BASE_PATH . '/app/views/partials/niya_sidebar.php'; ?>

    <main class="content" style="flex-direction:column; align-items:stretch; padding:22px 26px;">
        <?php if ($groups === []): ?>
            <p style="color:#5a6b60;">You are not in a chat group yet.</p>
        <?php else: ?>
            <?php $lastId = $messages === [] ? 0 : (int) $messages[count($messages) - 1]['id']; ?>

            <div class="nchat-wrap">
                <aside class="nchat-groups">
                    <div class="nchat-groups-title">Channels</div>
                    <?php foreach ($groups as $item): ?>
                        <a class="nchat-group-link <?= (int) $item['id'] === (int) $group['id'] ? 'active' : '' ?>"
                           href="<?= url('/chat?group=' . (int) $item['id']) ?>">
                            <i class="bi bi-people-fill"></i>
                            <span><?= e($item['name']) ?></span>
                        </a>
                    <?php endforeach; ?>
                    <a class="nchat-group-link" href="<?= url('/messages') ?>">
                        <i class="bi bi-envelope"></i>
                        <span>Private messages</span>
                    </a>
                </aside>

                <section class="nchat-panel">
                    <div class="nchat-panel-head"><?= e($group['name']) ?></div>

                    <div class="nchat-box" id="chat-box"
                         data-group="<?= (int) $group['id'] ?>"
                         data-poll-url="<?= url('/chat/messages') ?>"
                         data-last="<?= $lastId ?>">
                        <?php if ($messages === []): ?>
                            <p id="chat-empty" style="color:#6c7d72; font-size:14px; text-align:center; margin:auto 0;">No messages yet. Say hi!</p>
                        <?php endif; ?>

                        <?php foreach ($messages as $message): ?>
                            <div class="chat-msg <?= (int) $message['user_id'] === user_id() ? 'mine' : '' ?>">
                                <div class="chat-meta">
                                    <?= e($message['first_name'] . ' ' . $message['last_name']) ?><?= $message['role'] === 'manager' ? ' · manager' : '' ?>
                                    · <?= e(substr($message['created_at'], 11, 5)) ?>
                                </div>
                                <div class="chat-body"><?= e($message['body']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form id="chat-form" class="nchat-form" method="post" action="<?= url('/chat/send') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">
                        <input class="nchat-input" name="body" maxlength="1000" autocomplete="off"
                               placeholder="Type a message..." required>
                        <button class="nchat-send" type="submit">Send</button>
                    </form>
                </section>
            </div>

            <script src="<?= BASE_URL ?>/js/chat.js"></script>
        <?php endif; ?>
    </main>
</div>

<link rel="stylesheet" href="<?= BASE_URL ?>/css/chat.css">

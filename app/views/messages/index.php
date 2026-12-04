<?php
// Private messages, manager side
$flashes    = take_flashes();
$activePage = 'messages';
$lastId     = $thread === [] ? 0 : (int) $thread[count($thread) - 1]['id'];
?>
<header class="page-header">
    <a href="<?= url('/overview') ?>" class="back-button" aria-label="Back to overview">&#8592;</a>
    <h1>MESSAGES</h1>
</header>

<div class="layout">
    <?php require BASE_PATH . '/app/views/partials/niya_sidebar.php'; ?>

    <main class="content" style="flex-direction:column; align-items:stretch; padding:22px 26px;">
        <?php foreach ($flashes as $f): ?>
            <div class="niya-flash niya-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
        <?php endforeach; ?>

        <div class="nchat-wrap">
            <aside class="nchat-groups pm-contacts">
                <div class="nchat-groups-title">People</div>
                <?php foreach ($contacts as $contact): ?>
                    <a class="nchat-group-link <?= $other !== null && (int) $contact['id'] === (int) $other['id'] ? 'active' : '' ?>"
                       href="<?= url('/messages?with=' . (int) $contact['id']) ?>">
                        <i class="bi <?= $contact['role'] === 'manager' ? 'bi-person-badge' : 'bi-person' ?>"></i>
                        <span class="pm-name">
                            <?= e($contact['first_name'] . ' ' . $contact['last_name']) ?>
                            <small><?= e($contact['role'] === 'manager' ? 'Manager · ' . $contact['store_name'] : $contact['store_name']) ?></small>
                        </span>
                        <?php if ((int) $contact['unread'] > 0): ?>
                            <span class="pm-unread"><?= (int) $contact['unread'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </aside>

            <section class="nchat-panel">
                <?php if ($other === null): ?>
                    <div class="nchat-panel-head">Private messages</div>
                    <p class="pm-pick">Pick someone on the left to start a conversation.</p>
                <?php else: ?>
                    <div class="nchat-panel-head"><?= e($other['first_name'] . ' ' . $other['last_name']) ?></div>

                    <div class="nchat-box" id="chat-box"
                         data-poll-url="<?= url('/messages/poll?with=' . (int) $other['id']) ?>"
                         data-last="<?= $lastId ?>">
                        <?php if ($thread === []): ?>
                            <p id="chat-empty" class="pm-pick">No messages yet. Say hi!</p>
                        <?php endif; ?>

                        <?php foreach ($thread as $message): ?>
                            <div class="chat-msg <?= (int) $message['user_id'] === user_id() ? 'mine' : '' ?>">
                                <div class="chat-meta">
                                    <?= e($message['first_name'] . ' ' . $message['last_name']) ?> · <?= e(substr($message['created_at'], 11, 5)) ?>
                                </div>
                                <div class="chat-body"><?= e($message['body']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form id="chat-form" class="nchat-form" method="post" action="<?= url('/messages/send') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="to" value="<?= (int) $other['id'] ?>">
                        <input class="nchat-input" name="body" maxlength="1000" autocomplete="off"
                               placeholder="Type a message..." required>
                        <button class="nchat-send" type="submit">Send</button>
                    </form>

                    <script src="<?= BASE_URL ?>/js/chat.js"></script>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<link rel="stylesheet" href="<?= BASE_URL ?>/css/chat.css">
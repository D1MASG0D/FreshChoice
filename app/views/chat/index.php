<?php
/** FR-07: Manager Group Chat styled in Niya's NEW Manager Design (sidebar + green theme). */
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

<style>
.nchat-wrap {
    display: flex;
    gap: 18px;
    align-items: stretch;
    min-height: 520px;
}
.nchat-groups {
    width: 220px;
    flex-shrink: 0;
    background: var(--green-100);
    border: 2px solid var(--grid-line);
    border-radius: 14px;
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.nchat-groups-title {
    font-size: 13px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: var(--green-900);
    padding: 4px 8px;
}
.nchat-group-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    border-radius: 999px;
    text-decoration: none;
    color: var(--green-900);
    font-weight: 600;
    font-size: 14px;
    background: #fff;
    border: 1.5px solid var(--grid-line);
}
.nchat-group-link:hover, .nchat-group-link.active {
    background: var(--green-700);
    border-color: var(--green-700);
    color: #fff;
}
.nchat-panel {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    border: 2px solid var(--green-700);
    border-radius: 14px;
    background: #fff;
    overflow: hidden;
}
.nchat-panel-head {
    background: var(--pill-bg);
    color: var(--green-900);
    font-weight: 700;
    font-size: 16px;
    padding: 14px 18px;
    border-bottom: 2px solid var(--green-700);
}
.nchat-box {
    flex: 1;
    height: 400px;
    overflow-y: auto;
    background: #f7fbf5;
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.chat-msg {
    max-width: 75%;
    padding: 9px 14px;
    border: 1.5px solid var(--grid-line);
    border-radius: 14px;
    background: #fff;
    align-self: flex-start;
}
.chat-msg.mine {
    align-self: flex-end;
    background: #dff3dc;
    border-color: #9fd4ad;
}
.chat-meta {
    font-size: 12px;
    color: #5a6b60;
    margin-bottom: 3px;
}
.chat-body {
    font-size: 14px;
    color: var(--green-900);
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.nchat-form {
    display: flex;
    gap: 10px;
    padding: 12px 16px;
    border-top: 1.5px solid var(--grid-line);
    background: #fff;
}
.nchat-input {
    flex: 1;
    padding: 10px 16px;
    border-radius: 999px;
    border: 1.5px solid var(--green-700);
    background: var(--green-100);
    color: var(--green-900);
    font-size: 14px;
    font-family: inherit;
}
.nchat-send {
    padding: 10px 24px;
    border-radius: 999px;
    border: none;
    background: var(--green-700);
    color: #fff;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
}
.nchat-send:hover { background: var(--green-900); }
@media (max-width: 760px) {
    .nchat-wrap { flex-direction: column; }
    .nchat-groups { width: 100%; flex-direction: row; flex-wrap: wrap; }
}
</style>

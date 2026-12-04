<?php
// Private messages, employee side
$flashes = take_flashes();
$lastId  = $thread === [] ? 0 : (int) $thread[count($thread) - 1]['id'];
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url($other === null ? '/overview' : '/messages') ?>" aria-label="Back">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1><?= $other === null ? 'Messages' : e($other['first_name'] . ' ' . $other['last_name']) ?></h1>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <?php if ($other === null): ?>
            <p>Send a private message to someone in your store or to a manager.</p>

            <div class="navigation">
                <?php foreach ($contacts as $contact): ?>
                    <a href="<?= url('/messages?with=' . (int) $contact['id']) ?>" class="pm-contact">
                        <i class="bi <?= $contact['role'] === 'manager' ? 'bi-person-badge' : 'bi-person' ?>"></i>
                        <span class="pm-name">
                            <?= e($contact['first_name'] . ' ' . $contact['last_name']) ?>
                            <small><?= e($contact['role'] === 'manager' ? 'Manager · ' . $contact['store_name'] : $contact['store_name']) ?></small>
                        </span>
                        <?php if ((int) $contact['unread'] > 0): ?>
                            <span class="pm-unread"><?= (int) $contact['unread'] ?></span>
                        <?php endif; ?>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div id="chat-box" class="pm-box"
                 data-poll-url="<?= url('/messages/poll?with=' . (int) $other['id']) ?>"
                 data-last="<?= $lastId ?>">
                <?php if ($thread === []): ?>
                    <p id="chat-empty" class="pm-empty">No messages yet. Say hi!</p>
                <?php endif; ?>

                <?php foreach ($thread as $message): ?>
                    <div class="chat-msg <?= (int) $message['user_id'] === user_id() ? 'mine' : '' ?>">
                        <div class="chat-meta"><?= e($message['first_name']) ?> · <?= e(substr($message['created_at'], 11, 5)) ?></div>
                        <div class="chat-body"><?= e($message['body']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <form id="chat-form" class="pm-form" method="post" action="<?= url('/messages/send') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="to" value="<?= (int) $other['id'] ?>">
                <input name="body" maxlength="1000" autocomplete="off" placeholder="Type a message..." required>
                <button type="submit" class="green-button">Send</button>
            </form>

            <script src="<?= BASE_URL ?>/js/chat.js"></script>
        <?php endif; ?>
    </main>

</div>

<style>
.pm-contact { display: flex !important; align-items: center; gap: 12px; color: inherit; text-decoration: none; }
.pm-contact .bi-chevron-right { margin-left: auto; }
.pm-name { display: flex; flex-direction: column; line-height: 1.3; }
.pm-name small { font-size: 12px; color: #5a6b60; }
.pm-unread { margin-left: auto; min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background: #28752b; color: #fff; font-size: 12px; line-height: 22px; text-align: center; }
.pm-unread + .bi-chevron-right { margin-left: 0; }
.pm-box { height: 400px; overflow-y: auto; background: #f7faf6; border: 1px solid #d5e6d3; border-radius: 14px; padding: 12px; display: flex; flex-direction: column; gap: 8px; }
.pm-empty { margin: auto 0; color: #6c7d72; font-size: 13px; text-align: center; }
.pm-form { display: flex; gap: 8px; margin-top: 12px; }
.pm-form input[name="body"] { flex: 1; padding: 10px 12px; border: 1px solid #c5dcc9; border-radius: 10px; font-size: 14px; }
.pm-form .green-button { width: auto; margin: 0; padding: 10px 18px; }
.chat-msg { max-width: 82%; padding: 8px 12px; border-radius: 12px; border: 1px solid #d9e7d6; align-self: flex-start; background: #fff; }
.chat-msg.mine { align-self: flex-end; background: #dff3dc; }
.chat-meta { font-size: 11px; color: #5a6b60; margin-bottom: 2px; }
.chat-body { font-size: 14px; color: #1c2b21; white-space: pre-wrap; overflow-wrap: anywhere; }
</style>
<?php
// FR-07: group chat, employee side (Alya's design)
$lastId = $messages === [] ? 0 : (int) $messages[count($messages) - 1]['id'];
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1><?= e($group['name'] ?? 'Group Chat') ?></h1>
    </header>

    <main class="page-content" style="display:flex; flex-direction:column; gap:12px;">
        <a href="<?= url('/messages') ?>" style="align-self:flex-end; font-size:13px; font-weight:600; color:#28752b;">
            <i class="bi bi-envelope"></i> Private messages
        </a>

        <?php if (count($groups) > 1): ?>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <?php foreach ($groups as $item): ?>
                    <a href="<?= url('/chat?group=' . (int) $item['id']) ?>"
                       style="padding:6px 12px; border-radius:999px; font-size:13px; text-decoration:none; font-weight:600;
                              <?= (int) $item['id'] === (int) $group['id'] ? 'background:#28752b; color:#fff;' : 'background:#eaf6e6; color:#153f30;' ?>">
                        <?= e($item['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div id="chat-box"
             data-group="<?= (int) $group['id'] ?>"
             data-poll-url="<?= url('/chat/messages') ?>"
             data-last="<?= $lastId ?>"
             style="height:380px; overflow-y:auto; background:#f7faf6; border:1px solid #d5e6d3; border-radius:14px; padding:12px; display:flex; flex-direction:column; gap:8px;">
            <?php if ($messages === []): ?>
                <p id="chat-empty" style="color:#6c7d72; font-size:13px; text-align:center; margin:auto 0;">No messages yet. Say hi!</p>
            <?php endif; ?>

            <?php foreach ($messages as $message): ?>
                <?php $mine = (int) $message['user_id'] === user_id(); ?>
                <div class="chat-msg <?= $mine ? 'mine' : '' ?>"
                     style="max-width:82%; padding:8px 12px; border-radius:12px; border:1px solid #d9e7d6;
                            <?= $mine ? 'align-self:flex-end; background:#dff3dc;' : 'align-self:flex-start; background:#fff;' ?>">
                    <div class="chat-meta" style="font-size:11px; color:#5a6b60; margin-bottom:2px;">
                        <?= e($message['first_name'] . ' ' . $message['last_name']) ?><?= $message['role'] === 'manager' ? ' · manager' : '' ?>
                        · <?= e(substr($message['created_at'], 11, 5)) ?>
                    </div>
                    <div class="chat-body" style="font-size:14px; color:#1c2b21; white-space:pre-wrap; overflow-wrap:anywhere;"><?= e($message['body']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <form id="chat-form" method="post" action="<?= url('/chat/send') ?>" style="display:flex; gap:8px;">
            <?= csrf_field() ?>
            <input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">
            <input name="body" maxlength="1000" autocomplete="off" placeholder="Type a message..." required
                   style="flex:1; padding:10px 12px; border:1px solid #c5dcc9; border-radius:10px; font-size:14px;">
            <button type="submit" class="green-button" style="width:auto; padding:10px 18px; margin:0;">Send</button>
        </form>
    </main>

</div>

<style>
.chat-msg { max-width: 82%; padding: 8px 12px; border-radius: 12px; border: 1px solid #d9e7d6; align-self: flex-start; background: #fff; }
.chat-msg.mine { align-self: flex-end; background: #dff3dc; }
.chat-meta { font-size: 11px; color: #5a6b60; margin-bottom: 2px; }
.chat-body { font-size: 14px; color: #1c2b21; white-space: pre-wrap; overflow-wrap: anywhere; }
</style>
<script src="<?= BASE_URL ?>/js/chat.js"></script>

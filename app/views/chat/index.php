<h1 class="h3 mb-3">Chat</h1>

<?php if ($groups === []): ?>
    <p class="text-muted">You are not in a chat group yet.</p>
<?php else: ?>
    <?php $lastId = $messages === [] ? 0 : (int) $messages[count($messages) - 1]['id']; ?>

    <div class="row g-3">
        <div class="col-md-3">
            <div class="list-group">
                <?php foreach ($groups as $item): ?>
                    <a class="list-group-item list-group-item-action <?= (int) $item['id'] === (int) $group['id'] ? 'active' : '' ?>"
                       href="<?= url('/chat?group=' . (int) $item['id']) ?>"><?= e($item['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-md-9">
            <div class="card">
                <div class="card-header fw-semibold"><?= e($group['name']) ?></div>

                <div class="card-body chat-box" id="chat-box"
                     data-group="<?= (int) $group['id'] ?>"
                     data-poll-url="<?= url('/chat/messages') ?>"
                     data-last="<?= $lastId ?>">
                    <?php if ($messages === []): ?>
                        <p class="text-muted small mb-0" id="chat-empty">No messages yet. Say hi!</p>
                    <?php endif; ?>

                    <?php foreach ($messages as $message): ?>
                        <div class="chat-msg <?= (int) $message['user_id'] === user_id() ? 'mine' : '' ?>">
                            <div class="chat-meta">
                                <?= e($message['first_name'] . ' ' . $message['last_name']) ?><?= $message['role'] === 'manager' ? ' · manager' : '' ?>
                                <?= e(substr($message['created_at'], 11, 5)) ?>
                            </div>
                            <div class="chat-body"><?= e($message['body']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card-footer">
                    <form id="chat-form" class="d-flex gap-2" method="post" action="<?= url('/chat/send') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="group_id" value="<?= (int) $group['id'] ?>">
                        <input class="form-control" name="body" maxlength="1000" autocomplete="off"
                               placeholder="Type a message" required>
                        <button class="btn btn-success" type="submit">Send</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= BASE_URL ?>/js/chat.js"></script>
<?php endif; ?>

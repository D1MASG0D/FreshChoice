<?php $messages = take_flashes(); ?>
<div class="auth-logo">Fresh<span>Choice</span></div>

<h1>Forgot password</h1>
<p class="auth-subtitle">We'll mail you a link</p>

<form class="auth-form" method="post" action="<?= url('/forgot') ?>">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="email">Email Address:</label>
        <input type="email" id="email" name="email" required autofocus>
    </div>

    <?php foreach ($messages as $message): ?>
        <p class="<?= $message['type'] === 'danger' ? 'error-message' : 'info-message' ?>"><?= e($message['message']) ?></p>
    <?php endforeach; ?>

    <button type="submit">SEND LINK</button>
</form>

<p class="auth-hint"><a href="<?= url('/login') ?>">Back to log in</a></p>

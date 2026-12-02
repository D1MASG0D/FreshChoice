<?php $messages = take_flashes(); ?>
<div class="auth-logo">Fresh<span>Choice</span></div>

<h1>New password</h1>
<p class="auth-subtitle">At least 8 characters, with an uppercase letter, a lowercase letter and a number</p>

<form class="auth-form" method="post" action="<?= url('/reset') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <div class="form-group">
        <label for="password">New password:</label>
        <input type="password" id="password" name="password" minlength="8" maxlength="72" required autofocus>
    </div>

    <div class="form-group">
        <label for="password_confirm">Repeat it:</label>
        <input type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" required>
    </div>

    <?php foreach ($messages as $message): ?>
        <p class="<?= $message['type'] === 'danger' ? 'error-message' : 'info-message' ?>"><?= e($message['message']) ?></p>
    <?php endforeach; ?>

    <button type="submit">SAVE</button>
</form>

<?php
// Login page (styling in css/login.css)
$messages = take_flashes();
?>
<div class="auth-logo">Fresh<span>Choice</span></div>

<h1>WELCOME!</h1>
<p class="auth-subtitle">Log in</p>

<form class="auth-form" method="post" action="<?= url('/login') ?>">
    <?= csrf_field() ?>

    <div class="form-group">
        <label for="email">Email Address:</label>
        <input type="email" id="email" name="email"
               value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
    </div>

    <div class="form-group">
        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>
    </div>

    <?php foreach ($messages as $message): ?>
        <p class="<?= $message['type'] === 'danger' ? 'error-message' : 'info-message' ?>"><?= e($message['message']) ?></p>
    <?php endforeach; ?>

    <button type="submit">LOG IN</button>
</form>

<p class="auth-hint">
    <a href="<?= url('/forgot') ?>">Forgot your password?</a><br><br>
    Demo accounts, password <strong>Password123!</strong><br>
    manager: emma.manager@freshchoice.nl<br>
    employee: lucas@freshchoice.nl
</p>

<?php
/**
 * FR-01: the sign-in page, laid out as Niya designed it.
 *
 * The shell is 'auth', so the layout leaves out the nav and the container and
 * public/css/login.css does the styling.
 */

$errors = [];
foreach (take_flashes() as $flash) {
    $errors[] = $flash['message'];
}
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

    <?php foreach ($errors as $error): ?>
        <p class="error-message"><?= e($error) ?></p>
    <?php endforeach; ?>

    <button type="submit">LOG IN</button>
</form>

<p class="auth-hint">
    Demo accounts, password <strong>Password123!</strong><br>
    manager: emma.manager@freshchoice.nl<br>
    employee: lucas@freshchoice.nl
</p>

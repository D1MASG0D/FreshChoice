<?php
/** Niya's login2.htm wired live to Fatima's AuthService (POST /login + CSRF). */
$flashes = take_flashes();
?>
<div class="wave">
    <svg viewBox="0 0 1200 245" preserveAspectRatio="none">
        <path
            d="M0,126
               C120,45 235,0 355,0
               C540,0 700,150 900,170
               C1030,185 1120,150 1200,110
               L1200,245 L0,245 Z"
            fill="#B8D9AE"
            stroke="#28752B"
            stroke-width="1"
        />
    </svg>
</div>

<main class="login-container">
    <img
        src="https://www.image2url.com/r2/default/images/1795166308881-26564c8f-e634-43af-8a6f-45750596c68a.png"
        alt="FreshChoice logo"
        class="logo"
    >

    <h1>WELCOME!</h1>
    <p>Log In</p>

    <form id="loginForm" action="<?= url('/login') ?>" method="POST">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" autocomplete="email" required>
        </div>

        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
        </div>

        <?php foreach ($flashes as $f): ?>
            <p class="error-message" role="alert" style="display:block;"><?= e($f['message'] ?? '') ?></p>
        <?php endforeach; ?>

        <button type="submit">LOG IN</button>

        <div style="margin-top:12px; text-align:center;">
            <a href="<?= url('/forgot') ?>" style="color:#153f30; font-size:14px; text-decoration:underline;">Forgot password?</a>
        </div>
    </form>
</main>

<?php
/** Employee Change Password (Alya's mobile .phone UI wired to POST /password/save). */
$flashes = take_flashes();
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>Change Password</h1>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <h2>Update Password</h2>
        <p>Use at least 8 characters with uppercase, lowercase, and a number.</p>

        <form method="post" action="<?= url('/password/save') ?>" style="margin-top:16px;">
            <?= csrf_field() ?>

            <div class="emp-form-field">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
            </div>

            <div class="emp-form-field">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" autocomplete="new-password" required>
            </div>

            <button type="submit" class="green-button">Save New Password</button>
        </form>
    </main>

</div>

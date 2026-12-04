<?php
/** Niya's manager-account.htm wired live to freshchoice_db.user & POST /logout. */
$fullName   = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$initials   = strtoupper(substr($user['first_name'] ?? 'M', 0, 1) . substr($user['last_name'] ?? '', 0, 1));
$avatarUrl  = ! empty($user['profile_image']) ? BASE_URL . '/' . ltrim($user['profile_image'], '/') : '';
$flashes    = take_flashes();
$activePage = 'account';
?>
<header class="page-header">
    <a href="<?= url('/overview') ?>" class="back-button" aria-label="Back to overview">&#8592;</a>
    <h1>MANAGER ACCOUNT</h1>
</header>

<div class="layout">
    <?php require BASE_PATH . '/app/views/partials/niya_sidebar.php'; ?>

    <main class="content">
        <?php foreach ($flashes as $f): ?>
            <div class="niya-flash niya-flash-<?= e($f['type'] ?? 'success') ?>" style="margin:0 0 16px;"><?= e($f['message'] ?? '') ?></div>
        <?php endforeach; ?>

        <div class="account">
            <div class="profile">
                <div class="avatar" aria-hidden="true" style="display:flex; align-items:center; justify-content:center; font-size:44px; font-weight:700; color:#153f30; overflow:hidden;">
                    <?php if ($avatarUrl !== ''): ?>
                        <img src="<?= e($avatarUrl) ?>" alt="Profile photo" style="width:100%; height:100%; object-fit:cover;">
                    <?php else: ?>
                        <?= e($initials) ?>
                    <?php endif; ?>
                </div>
                <p class="profile-name"><?= e($fullName) ?></p>
                <p class="profile-role">Manager · <?= e($store['name'] ?? '') ?></p>

                <form method="post" action="<?= url('/profile/photo') ?>" enctype="multipart/form-data" style="margin-top:12px; display:flex; flex-direction:column; align-items:center; gap:8px;">
                    <?= csrf_field() ?>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required style="font-size:12px; max-width:210px;">
                    <button type="submit" style="padding:7px 16px; border-radius:999px; border:none; background:#2e7d32; color:#fff; font-weight:600; font-size:13px; cursor:pointer;">Upload Photo</button>
                </form>
            </div>

            <section class="info-card" aria-labelledby="personal-title">
                <h2 class="section-title" id="personal-title">Personal Information:</h2>

                <div class="info-grid">
                    <div class="info-field info-field--name">
                        <label for="fullName">Full Name:</label>
                        <input type="text" id="fullName" value="<?= e($fullName) ?>" readonly>
                    </div>

                    <div class="info-field info-field--id">
                        <label for="managerId">Manager ID:</label>
                        <input type="text" id="managerId" value="MGR-<?= str_pad((string) ($user['id'] ?? 0), 3, '0', STR_PAD_LEFT) ?>" readonly>
                    </div>

                    <div class="info-field info-field--email">
                        <label for="email">Email Address:</label>
                        <input type="email" id="email" value="<?= e($user['email'] ?? '') ?>" readonly>
                    </div>

                    <div class="info-field info-field--phone">
                        <label for="phone">Phone number:</label>
                        <input type="tel" id="phone" value="<?= e($user['phone_number'] ?: 'Not provided') ?>" readonly>
                    </div>
                </div>
            </section>
        </div>

        <div class="actions" style="display:flex; gap:14px; justify-content:flex-end; align-items:center;">
            <a href="<?= url('/password') ?>" style="color:#153f30; font-weight:600; text-decoration:underline; font-size:15px;">Change password</a>
            <form method="post" action="<?= url('/logout') ?>" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="logout-button">LOG OUT</button>
            </form>
        </div>
    </main>
</div>

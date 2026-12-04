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
                <form method="post" action="<?= url('/profile/photo') ?>" enctype="multipart/form-data" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="file" id="managerPhotoInput" name="photo" accept="image/jpeg,image/png,image/webp" hidden onchange="this.form.submit()">
                    <label for="managerPhotoInput" class="avatar-picker" title="Change profile photo">
                        <div class="avatar" aria-hidden="true" style="position:relative; width:10.5rem; height:10.5rem; padding:0; display:flex; align-items:center; justify-content:center; font-size:44px; font-weight:700; color:#153f30; overflow:hidden;">
                            <?php if ($avatarUrl !== ''): ?>
                                <img src="<?= e($avatarUrl) ?>" alt="Profile photo" style="width:100%; height:100%; object-fit:cover; object-position:center; display:block;">
                            <?php else: ?>
                                <?= e($initials) ?>
                            <?php endif; ?>
                            <span class="avatar-hover-overlay" aria-hidden="true">
                                <i class="bi bi-pencil-fill"></i>
                            </span>
                        </div>
                    </label>
                </form>
                <style>
                    .avatar-picker { position: relative; display: inline-block; cursor: pointer; }
                    .avatar-hover-overlay {
                        position: absolute; inset: 0; border-radius: 50%;
                        background: rgba(21, 63, 48, 0.55); color: #fff;
                        display: flex; align-items: center; justify-content: center;
                        font-size: 26px; opacity: 0; transition: opacity .2s ease;
                    }
                    .avatar-picker:hover .avatar-hover-overlay,
                    .avatar-picker:focus-within .avatar-hover-overlay { opacity: 1; }
                </style>
                <p class="profile-name"><?= e($fullName) ?></p>
                <p class="profile-role">Manager · <?= e($store['name'] ?? '') ?></p>
                <?php if ($avatarUrl !== ''): ?>
                    <form method="post" action="<?= url('/profile/photo/delete') ?>" style="margin-top:6px;">
                        <?= csrf_field() ?>
                        <button type="submit" style="background:none; border:none; color:#c9302c; font-size:13px; font-weight:600; cursor:pointer; text-decoration:underline;">
                            <i class="bi bi-trash3"></i> Remove photo
                        </button>
                    </form>
                <?php endif; ?>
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

<?php
/** FR-15: Employee Personal Information (Alya's personal-info.html wired live to freshchoice_db). */
$fullName  = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$avatarUrl = ! empty($user['profile_image']) ? BASE_URL . '/' . ltrim($user['profile_image'], '/') : '';
$flashes   = take_flashes();
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>Personal Information</h1>
    </header>

    <?php foreach ($flashes as $f): ?>
        <div class="emp-flash emp-flash-<?= e($f['type'] ?? 'success') ?>"><?= e($f['message'] ?? '') ?></div>
    <?php endforeach; ?>

    <main class="page-content">
        <div class="profile-summary" style="text-align:center; margin-bottom:20px;">
            <form method="post" action="<?= url('/profile/photo') ?>" enctype="multipart/form-data" style="margin:0;">
                <?= csrf_field() ?>
                <input type="file" id="employeePhotoInput" name="photo" accept="image/jpeg,image/png,image/webp" hidden onchange="this.form.submit()">
                <label for="employeePhotoInput" class="avatar-picker" title="Change profile photo">
                    <div class="large-avatar" style="position:relative; margin:0; overflow:hidden;">
                        <?php if ($avatarUrl !== ''): ?>
                            <img src="<?= e($avatarUrl) ?>" alt="Profile photo" style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <i class="bi bi-person"></i>
                        <?php endif; ?>
                        <span class="avatar-hover-overlay" aria-hidden="true">
                            <i class="bi bi-pencil-fill"></i>
                        </span>
                    </div>
                </label>
            </form>
            <style>
                .avatar-picker { position: relative; display: inline-block; cursor: pointer; margin-bottom: 10px; }
                .avatar-hover-overlay {
                    position: absolute; inset: 0; border-radius: 50%;
                    background: rgba(21, 63, 48, 0.55); color: #fff;
                    display: flex; align-items: center; justify-content: center;
                    font-size: 24px; opacity: 0; transition: opacity .2s ease;
                }
                .avatar-picker:hover .avatar-hover-overlay,
                .avatar-picker:focus-within .avatar-hover-overlay { opacity: 1; }
            </style>
            <h2 class="employee-name"><?= e($fullName) ?></h2>
            <p><?= e(ucfirst($user['role'] ?? 'employee')) ?></p>
            <?php if ($avatarUrl !== ''): ?>
                <form method="post" action="<?= url('/profile/photo/delete') ?>" style="margin-top:6px;">
                    <?= csrf_field() ?>
                    <button type="submit" style="background:none; border:none; color:#c9302c; font-size:13px; font-weight:600; cursor:pointer; text-decoration:underline;">
                        <i class="bi bi-trash3"></i> Remove photo
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="information">
            <div class="info-row">
                <p>Full Name</p>
                <strong><?= e($fullName) ?></strong>
            </div>

            <div class="info-row">
                <p>Employee ID</p>
                <strong>EMP-<?= str_pad((string) ($user['id'] ?? 0), 3, '0', STR_PAD_LEFT) ?></strong>
            </div>

            <div class="info-row">
                <p>Email Address</p>
                <strong><?= e($user['email'] ?? '') ?></strong>
            </div>

            <div class="info-row">
                <p>Phone Number</p>
                <strong><?= e($user['phone_number'] ?: 'Not provided') ?></strong>
            </div>

            <div class="info-row">
                <p>Home Store</p>
                <strong><?= e($store['name'] ?? ('Store #' . (int) ($user['store_id'] ?? 0))) ?></strong>
            </div>

            <div class="info-row">
                <p>Contract Hours</p>
                <strong><?= (int) ($user['contract_hours'] ?? 16) ?> h / week</strong>
            </div>

            <div class="info-row">
                <p>Position</p>
                <strong><?= e(ucfirst($user['role'] ?? 'employee')) ?></strong>
            </div>
        </div>

        <p class="request-info">
            Contact your manager if your personal information needs to be updated.
        </p>
    </main>

</div>

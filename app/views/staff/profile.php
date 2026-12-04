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
            <div class="large-avatar" style="margin:0 auto 10px; overflow:hidden;">
                <?php if ($avatarUrl !== ''): ?>
                    <img src="<?= e($avatarUrl) ?>" alt="Profile photo" style="width:100%; height:100%; object-fit:cover;">
                <?php else: ?>
                    <i class="bi bi-person"></i>
                <?php endif; ?>
            </div>
            <h2 class="employee-name"><?= e($fullName) ?></h2>
            <p><?= e(ucfirst($user['role'] ?? 'employee')) ?></p>

            <form method="post" action="<?= url('/profile/photo') ?>" enctype="multipart/form-data" style="margin-top:12px; display:flex; flex-direction:column; align-items:center; gap:8px;">
                <?= csrf_field() ?>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required style="font-size:13px; max-width:250px;">
                <button type="submit" class="green-button" style="width:auto; padding:8px 20px; margin:0;">Upload Profile Photo</button>
            </form>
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

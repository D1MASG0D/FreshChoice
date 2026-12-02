<?php
/** FR-15: Employee Personal Information (Alya's personal-info.html wired live to freshchoice_db). */
$fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
?>
<div class="phone">

    <header class="page-heading">
        <a href="<?= url('/overview') ?>" aria-label="Back to dashboard">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h1>Personal Information</h1>
    </header>

    <main class="page-content">
        <div class="profile-summary" style="text-align:center; margin-bottom:20px;">
            <div class="large-avatar" style="margin:0 auto 10px;">
                <i class="bi bi-person"></i>
            </div>
            <h2 class="employee-name"><?= e($fullName) ?></h2>
            <p><?= e(ucfirst($user['role'] ?? 'employee')) ?></p>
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

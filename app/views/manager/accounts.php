<?php
/** Niya's create-employee2.htm wired live to AccountController (POST /accounts/save). */
$flashes    = take_flashes();
$activePage = 'accounts';
?>
<header class="page-header">
    <a href="<?= url('/overview') ?>" class="back-button" aria-label="Back to overview">&#8592;</a>
    <h1>CREATE EMPLOYEE ACCOUNT</h1>
</header>

<div class="layout">
    <?php require BASE_PATH . '/app/views/partials/niya_sidebar.php'; ?>

    <main class="content">
        <?php foreach ($flashes as $f): ?>
            <div class="niya-flash niya-flash-<?= e($f['type'] ?? 'success') ?>" style="margin:0 0 18px;"><?= e($f['message'] ?? '') ?></div>
        <?php endforeach; ?>

        <?php if ($errors !== []): ?>
            <div class="niya-flash niya-flash-danger" style="margin:0 0 18px;">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form id="employeeForm" method="post" action="<?= url('/accounts/save') ?>">
            <?= csrf_field() ?>

            <section class="form-section" aria-labelledby="personal-title">
                <h2 class="section-title" id="personal-title">Personal Information:</h2>

                <div class="row-2">
                    <div class="field">
                        <label for="first-name">First Name:</label>
                        <div class="control">
                            <input type="text" id="first-name" name="first_name" value="<?= e($values['first_name'] ?? '') ?>" autocomplete="given-name" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="last-name">Last Name:</label>
                        <div class="control">
                            <input type="text" id="last-name" name="last_name" value="<?= e($values['last_name'] ?? '') ?>" autocomplete="family-name" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="email">Email Address:</label>
                        <div class="control">
                            <input type="email" id="email" name="email" value="<?= e($values['email'] ?? '') ?>" autocomplete="email" required>
                        </div>
                    </div>

                    <div class="field">
                        <label for="phone">Phone number:</label>
                        <div class="control">
                            <input type="tel" id="phone" name="phone_number" value="<?= e($values['phone_number'] ?? '') ?>" autocomplete="tel">
                        </div>
                    </div>
                </div>
            </section>

            <section class="form-section" aria-labelledby="employment-title">
                <h2 class="section-title" id="employment-title">Employment Information:</h2>

                <div class="field">
                    <label for="role">Role:</label>
                    <div class="control">
                        <select id="role" name="role" required>
                            <option value="employee" <?= ($values['role'] ?? 'employee') === 'employee' ? 'selected' : '' ?>>Employee</option>
                            <option value="manager" <?= ($values['role'] ?? '') === 'manager' ? 'selected' : '' ?>>Manager</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="store">Assigned store:</label>
                    <div class="control">
                        <select id="store" name="store_id" required>
                            <option value="" disabled <?= empty($values['store_id']) ? 'selected' : '' ?>>Select a store</option>
                            <?php foreach ($stores as $store): ?>
                                <option value="<?= (int) $store['id'] ?>" <?= (int) ($values['store_id'] ?? 0) === (int) $store['id'] ? 'selected' : '' ?>>
                                    <?= e($store['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="contract-hours">Contract hours / week:</label>
                    <div class="control">
                        <input type="number" id="contract-hours" name="contract_hours" min="1" max="40" value="<?= (int) ($values['contract_hours'] ?? 16) ?>" required>
                    </div>
                </div>
            </section>

            <section class="form-section form-section--passwords" aria-label="Password">
                <div class="field field--wide">
                    <label for="password">Password:</label>
                    <div class="control">
                        <input type="password" id="password" name="password" autocomplete="new-password" placeholder="Min 8 chars, upper, lower, number" required>
                    </div>
                </div>

                <div class="field field--wide">
                    <label for="password-repeat">Repeat Password:</label>
                    <div class="control">
                        <input type="password" id="password-repeat" name="password_confirm" autocomplete="new-password" required>
                    </div>
                </div>

                <div class="actions">
                    <button type="submit" class="save-button">SAVE</button>
                </div>
            </section>
        </form>
    </main>
</div>

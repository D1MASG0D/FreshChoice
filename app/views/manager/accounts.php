<?php /** Manager view, in Niya's design: make an account, and see every account. */ ?>

<header class="account-header">
    <a href="<?= url('/') ?>" class="back-button" aria-label="Back to overview">&#8592;</a>
    <h1>Create employee account</h1>
</header>

<main class="account-container">

    <?php if ($errors !== []): ?>
        <div class="form-message error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= url('/accounts/save') ?>">
        <?= csrf_field() ?>

        <section class="personal-section">
            <h2>Personal info:</h2>

            <div class="personal-grid">
                <div class="form-group">
                    <label for="first_name">First name:</label>
                    <input type="text" id="first_name" name="first_name" maxlength="50"
                           value="<?= e($values['first_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="last_name">Last name:</label>
                    <input type="text" id="last_name" name="last_name" maxlength="50"
                           value="<?= e($values['last_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" maxlength="100"
                           value="<?= e($values['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone_number">Phone number:</label>
                    <input type="tel" id="phone_number" name="phone_number" maxlength="20"
                           value="<?= e($values['phone_number']) ?>">
                </div>
            </div>
        </section>

        <section class="employment-section">
            <h2>Employment info:</h2>

            <div class="employment-group">
                <label for="store_id">Assigned store:</label>
                <select id="store_id" name="store_id" required>
                    <option value="">Choose a store</option>
                    <?php foreach ($stores as $store): ?>
                        <option value="<?= (int) $store['id'] ?>"
                            <?= (int) $values['store_id'] === (int) $store['id'] ? 'selected' : '' ?>>
                            <?= e($store['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="employment-group">
                <label for="role">Role:</label>
                <select id="role" name="role" required>
                    <option value="employee" <?= $values['role'] === 'employee' ? 'selected' : '' ?>>Employee</option>
                    <option value="manager" <?= $values['role'] === 'manager' ? 'selected' : '' ?>>Manager</option>
                </select>
            </div>

            <div class="employment-group">
                <label for="contract_hours">Hours a week:</label>
                <input type="number" id="contract_hours" name="contract_hours"
                       min="1" max="40" value="<?= (int) $values['contract_hours'] ?>" required>
            </div>
        </section>

        <section class="password-section">
            <div class="password-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="72" required>
            </div>

            <div class="password-group">
                <label for="password_confirm">Repeat password:</label>
                <input type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" required>
            </div>
        </section>

        <button type="submit" class="save-button">SAVE</button>
    </form>

    <section class="account-list">
        <h2>Accounts:</h2>

        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>Name</th>
                    <th>E-mail</th>
                    <th>Store</th>
                    <th>Role</th>
                    <th>Temp. password</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($accounts as $account): ?>
                    <tr>
                        <td><?= e($account['first_name'] . ' ' . $account['last_name']) ?></td>
                        <td><?= e($account['email']) ?></td>
                        <td><?= e($account['store_name'] ?? '') ?></td>
                        <td><?= e($account['role']) ?></td>
                        <td>
                            <form method="post" action="<?= url('/accounts/reset') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $account['id'] ?>">
                                <input type="password" name="temporary_password" minlength="8" maxlength="72"
                                       placeholder="Set temporary" required>
                                <button type="submit">SET</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

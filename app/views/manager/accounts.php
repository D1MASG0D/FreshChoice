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

        <section class="staff-directory" aria-labelledby="directory-title">
            <div class="directory-header">
                <h2 class="section-title" id="directory-title" style="margin:0;">Staff Directory (<?= count($accounts) ?>)</h2>
                <div class="directory-filters">
                    <input type="search" id="staffSearch" placeholder="Search name, email or phone..." aria-label="Search staff">
                    <select id="staffStoreFilter" aria-label="Filter by store">
                        <option value="">All stores</option>
                        <?php foreach ($stores as $store): ?>
                            <option value="<?= (int) $store['id'] ?>"><?= e($store['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="directory-table-wrap">
                <table class="directory-table" id="staffDirectoryTable">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Role</th>
                            <th>Store</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Hours</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $myStoreId = (int) ($_SESSION['store_id'] ?? 0);
                        foreach ($accounts as $acc):
                            $name      = trim(($acc['first_name'] ?? '') . ' ' . ($acc['last_name'] ?? ''));
                            $initials  = strtoupper(substr($acc['first_name'] ?? 'U', 0, 1) . substr($acc['last_name'] ?? '', 0, 1));
                            $imgUrl    = ! empty($acc['profile_image']) ? BASE_URL . '/' . ltrim($acc['profile_image'], '/') : '';
                            $phone     = trim((string) ($acc['phone_number'] ?? ''));
                            $isSelf    = (int) $acc['id'] === (int) user_id();
                            $canReset  = ($acc['role'] === 'employee') && ((int) ($acc['store_id'] ?? 0) === $myStoreId);
                        ?>
                            <tr data-store="<?= (int) ($acc['store_id'] ?? 0) ?>"
                                data-search="<?= e(strtolower($name . ' ' . ($acc['email'] ?? '') . ' ' . $phone . ' ' . ($acc['store_name'] ?? ''))) ?>">
                                <td>
                                    <div class="dir-person">
                                        <span class="dir-avatar">
                                            <?php if ($imgUrl !== ''): ?>
                                                <img src="<?= e($imgUrl) ?>" alt="">
                                            <?php else: ?>
                                                <?= e($initials) ?>
                                            <?php endif; ?>
                                        </span>
                                        <strong><?= e($name) ?></strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="dir-badge dir-badge-<?= e($acc['role']) ?>"><?= e(ucfirst($acc['role'])) ?></span>
                                </td>
                                <td><?= e($acc['store_name'] ?? '—') ?></td>
                                <td><a class="dir-link" href="mailto:<?= e($acc['email']) ?>"><?= e($acc['email']) ?></a></td>
                                <td>
                                    <?php if ($phone !== ''): ?>
                                        <a class="dir-link" href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><?= e($phone) ?></a>
                                    <?php else: ?>
                                        <span style="color:#7a8b80;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int) ($acc['contract_hours'] ?? 16) ?> h/wk</td>
                                <td style="text-align:right; white-space:nowrap;">
                                    <?php if ($canReset): ?>
                                        <button type="button"
                                                class="dir-reset-btn"
                                                data-user-id="<?= (int) $acc['id'] ?>"
                                                data-user-name="<?= e($name) ?>"
                                                title="Set temporary password">
                                            <i class="bi bi-key"></i> Reset password
                                        </button>
                                    <?php endif; ?>
                                    <?php if (! $isSelf): ?>
                                        <a href="<?= url('/messages?with=' . (int) $acc['id']) ?>" class="dir-msg-btn" title="Send private message">
                                            <i class="bi bi-envelope"></i> Message
                                        </a>
                                        <form method="post"
                                              action="<?= url('/accounts/delete') ?>"
                                              style="display:inline;"
                                              onsubmit="return confirm('Delete account for <?= e(addslashes($name)) ?>? This will permanently remove their shifts and requests.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $acc['id'] ?>">
                                            <button type="submit" class="dir-del-btn" title="Delete account">
                                                <i class="bi bi-trash3"></i> Delete
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div id="resetPwdModal" class="dir-modal" hidden role="dialog" aria-modal="true" aria-labelledby="resetPwdTitle">
            <div class="dir-modal-card">
                <div class="dir-modal-head">
                    <h3 id="resetPwdTitle" style="margin:0; font-size:18px; color:#153f30;">Set temporary password</h3>
                    <button type="button" id="resetPwdClose" class="dir-modal-close" aria-label="Close">&times;</button>
                </div>
                <p id="resetPwdSubtitle" style="margin:8px 0 14px; font-size:14px; color:#455a4d;"></p>
                <form method="post" action="<?= url('/accounts/reset') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" id="resetPwdUserId" value="">
                    <label for="tempPasswordInput" style="display:block; font-size:13px; font-weight:600; color:#153f30; margin-bottom:6px;">
                        Temporary password
                    </label>
                    <div style="display:flex; gap:8px; margin-bottom:14px;">
                        <input type="text"
                               id="tempPasswordInput"
                               name="temporary_password"
                               placeholder="Min 8 chars, upper, lower, number"
                               autocomplete="new-password"
                               required
                               style="flex:1; padding:9px 12px; border:1px solid #9ab997; border-radius:8px; font-size:14px; color:#153f30;">
                        <button type="button" id="genTempPwd" class="dir-msg-btn" style="padding:8px 12px; cursor:pointer;">Generate</button>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:10px;">
                        <button type="button" id="resetPwdCancel" style="padding:8px 14px; border-radius:8px; border:1px solid #c9dec5; background:#fff; color:#153f30; cursor:pointer; font-weight:600;">Cancel</button>
                        <button type="submit" style="padding:8px 16px; border-radius:8px; border:none; background:#153f30; color:#fff; cursor:pointer; font-weight:600;">Save password</button>
                    </div>
                </form>
            </div>
        </div>

        <style>
            .staff-directory { margin-top: 38px; padding-top: 28px; border-top: 2px solid #c9dec5; }
            .directory-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 14px; margin-bottom: 16px; }
            .directory-filters { display: flex; flex-wrap: wrap; gap: 10px; }
            .directory-filters input, .directory-filters select {
                padding: 9px 12px; border: 1px solid #9ab997; border-radius: 8px; font-size: 14px; background: #fff; color: #153f30;
            }
            .directory-filters input { min-width: 240px; }
            .directory-table-wrap { overflow-x: auto; background: #fff; border: 1px solid #c9dec5; border-radius: 10px; }
            .directory-table { width: 100%; border-collapse: collapse; font-size: 14px; color: #153f30; }
            .directory-table th { text-align: left; padding: 12px 14px; background: #eaf6e6; border-bottom: 1px solid #c9dec5; font-weight: 600; white-space: nowrap; }
            .directory-table td { padding: 11px 14px; border-bottom: 1px solid #edf4ec; vertical-align: middle; }
            .directory-table tbody tr:last-child td { border-bottom: none; }
            .directory-table tbody tr:hover { background: #f7fbf6; }
            .dir-person { display: flex; align-items: center; gap: 10px; white-space: nowrap; }
            .dir-avatar {
                width: 34px; height: 34px; border-radius: 50%; overflow: hidden; flex-shrink: 0;
                background: #d2e5ca; color: #153f30; font-weight: 700; font-size: 13px;
                display: inline-flex; align-items: center; justify-content: center;
            }
            .dir-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
            .dir-badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 12px; font-weight: 600; }
            .dir-badge-manager { background: #153f30; color: #fff; }
            .dir-badge-employee { background: #eaf6e6; color: #28752b; border: 1px solid #b5d6b0; }
            .dir-link { color: #153f30; text-decoration: none; }
            .dir-link:hover { text-decoration: underline; color: #28752b; }
            .dir-msg-btn {
                display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px;
                border-radius: 6px; border: 1px solid #28752b; color: #28752b; background: #eaf6e6;
                text-decoration: none; font-size: 12px; font-weight: 600; white-space: nowrap;
            }
            .dir-msg-btn:hover { background: #28752b; color: #fff; }
            .dir-reset-btn {
                display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; margin-right: 6px;
                border-radius: 6px; border: 1px solid #153f30; color: #153f30; background: #fff;
                font-size: 12px; font-weight: 600; cursor: pointer; white-space: nowrap;
            }
            .dir-reset-btn:hover { background: #153f30; color: #fff; }
            .dir-del-btn {
                display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; margin-left: 6px;
                border-radius: 6px; border: 1px solid #c9302c; color: #c9302c; background: #fff;
                font-size: 12px; font-weight: 600; cursor: pointer; white-space: nowrap;
            }
            .dir-del-btn:hover { background: #c9302c; color: #fff; }
            .dir-modal {
                position: fixed; inset: 0; background: rgba(15, 35, 27, 0.48);
                display: flex; align-items: center; justify-content: center; z-index: 1000; padding: 16px;
            }
            .dir-modal[hidden] { display: none; }
            .dir-modal-card {
                background: #fff; border: 1px solid #c9dec5; border-radius: 12px;
                width: 100%; max-width: 420px; padding: 20px; box-shadow: 0 12px 32px rgba(0,0,0,0.18);
            }
            .dir-modal-head { display: flex; justify-content: space-between; align-items: center; }
            .dir-modal-close {
                background: none; border: none; font-size: 24px; line-height: 1; color: #5a6b60; cursor: pointer;
            }
        </style>
        <script>
        (function () {
            var search = document.getElementById('staffSearch');
            var store  = document.getElementById('staffStoreFilter');
            var rows   = document.querySelectorAll('#staffDirectoryTable tbody tr');
            function filter() {
                var q = (search.value || '').trim().toLowerCase();
                var s = store.value || '';
                rows.forEach(function (tr) {
                    var okStore  = !s || tr.getAttribute('data-store') === s;
                    var okSearch = !q || (tr.getAttribute('data-search') || '').indexOf(q) !== -1;
                    tr.style.display = (okStore && okSearch) ? '' : 'none';
                });
            }
            search.addEventListener('input', filter);
            store.addEventListener('change', filter);

            var modal   = document.getElementById('resetPwdModal');
            var userId  = document.getElementById('resetPwdUserId');
            var sub     = document.getElementById('resetPwdSubtitle');
            var pwdIn   = document.getElementById('tempPasswordInput');
            var closeFn = function () { modal.hidden = true; pwdIn.value = ''; };

            document.querySelectorAll('.dir-reset-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    userId.value = btn.getAttribute('data-user-id') || '';
                    sub.textContent = 'Set a new temporary password for ' + (btn.getAttribute('data-user-name') || 'this employee') + '.';
                    pwdIn.value = '';
                    modal.hidden = false;
                    pwdIn.focus();
                });
            });
            document.getElementById('resetPwdClose').addEventListener('click', closeFn);
            document.getElementById('resetPwdCancel').addEventListener('click', closeFn);
            modal.addEventListener('click', function (e) { if (e.target === modal) closeFn(); });
            document.getElementById('genTempPwd').addEventListener('click', function () {
                var num = Math.floor(1000 + Math.random() * 9000);
                pwdIn.value = 'Fresh' + num + '!';
                pwdIn.select();
            });
        })();
        </script>
    </main>
</div>

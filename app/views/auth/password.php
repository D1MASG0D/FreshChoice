<?php /** Change your own password. */ ?>

<h1 class="h3 mb-1">Change password</h1>
<p class="text-muted">Pick a password with an uppercase letter, a lowercase letter and a number.</p>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <form method="post" action="<?= url('/password/save') ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label" for="current_password">Current password</label>
                        <input class="form-control" type="password" id="current_password"
                               name="current_password" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="new_password">New password</label>
                        <input class="form-control" type="password" id="new_password"
                               name="new_password" minlength="8" maxlength="72" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="new_password_confirm">Repeat the new password</label>
                        <input class="form-control" type="password" id="new_password_confirm"
                               name="new_password_confirm" minlength="8" maxlength="72" required>
                    </div>

                    <button class="btn btn-success" type="submit">Change my password</button>
                </form>
            </div>
        </div>
    </div>
</div>

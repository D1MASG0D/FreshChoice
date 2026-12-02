<?php
/**
 * The page shell every view is rendered inside.
 *
 * $shell picks the wrapper:
 *   'app'      the normal pages, inside a Bootstrap container with the nav
 *   'auth'     the sign-in page, no nav and no container
 *   'overview' the tile page, which brings its own full-width header
 *   'account'  Niya's create-employee page, full width under the nav
 */
$shell = $shell ?? 'app';
if ($shell === 'employee'): ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/employee.css">
    <style>
        .emp-flash { margin: 12px 16px 0; padding: 10px 14px; border-radius: 10px; font-size: 14px; font-weight: 500; }
        .emp-flash-success { background: #dff3e4; color: #1b4d2e; border: 1px solid #9fd4ad; }
        .emp-flash-danger  { background: #fde4e4; color: #842029; border: 1px solid #f5b5b5; }
        .emp-flash-warning { background: #fff3cd; color: #664d03; border: 1px solid #ffe69c; }
        .emp-form-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
        .emp-form-field label { font-size: 13px; font-weight: 600; color: #2b4d37; }
        .emp-form-field input, .emp-form-field select, .emp-form-field textarea {
            padding: 10px 12px; border: 1px solid #c5dcc9; border-radius: 10px; font-size: 14px; background: #fff; font-family: inherit;
        }
        .emp-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; text-transform: capitalize; }
        .emp-badge-approved { background: #dff3e4; color: #1b5e20; }
        .emp-badge-pending  { background: #fff3cd; color: #856404; }
        .emp-badge-rejected { background: #fde4e4; color: #842029; }
        .week a { color: inherit; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; }
        .week a:hover { background: rgba(0,0,0,0.06); }
        form.emp-inline-form { margin: 0; width: 100%; }
    </style>
</head>
<body>
<?= $content ?>
</body>
</html>
<?php return; endif;
if ($shell === 'niya'): ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/<?= e($niyaCss ?? 'overview2.css') ?>">
    <style>
        .niya-flash { max-width: 780px; margin: 14px auto; padding: 12px 16px; border-radius: 12px; font-size: 14px; font-weight: 500; }
        .niya-flash-success { background: #dff3e4; color: #1b4d2e; border: 1px solid #9fd4ad; }
        .niya-flash-danger  { background: #fde4e4; color: #842029; border: 1px solid #f5b5b5; }
        .niya-flash-warning { background: #fff3cd; color: #664d03; border: 1px solid #ffe69c; }
    </style>
</head>
<body>
<?= $content ?>
</body>
</html>
<?php return; endif; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/app.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/css/overview.css" rel="stylesheet">
    <?php if ($shell === 'auth'): ?>
        <link href="<?= BASE_URL ?>/css/login.css" rel="stylesheet">
    <?php elseif ($shell === 'account'): ?>
        <link href="<?= BASE_URL ?>/css/create-employee.css" rel="stylesheet">
    <?php endif; ?>
</head>
<body class="<?= match ($shell) {
    'auth'    => 'auth-page',
    'account' => 'account-page',
    default   => 'app-page',
} ?>">
<?php if ($shell !== 'auth'): ?>
    <?php require BASE_PATH . '/app/views/partials/nav.php'; ?>

    <div class="container pt-3">
        <?php require BASE_PATH . '/app/views/partials/flashes.php'; ?>
    </div>
<?php endif; ?>

<?php if ($shell === 'auth'): ?>
    <main class="auth-main">
        <?= $content ?>
    </main>
<?php elseif ($shell === 'overview'): ?>
    <?= $content ?>
<?php elseif ($shell === 'account'): ?>
    <main class="account-main">
        <?= $content ?>
    </main>
<?php else: ?>
    <main class="container py-4">
        <?= $content ?>
    </main>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

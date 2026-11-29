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
?>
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

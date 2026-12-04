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
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/employee.css?v=<?= @filemtime(BASE_PATH . '/public/css/employee.css') ?: 1 ?>">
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
        .phone { padding-bottom: 72px; }
        .emp-bottom-nav {
            position: fixed; bottom: 0; left: 50%; transform: translateX(-50%);
            width: 100%; max-width: 430px; background: #fff; border-top: 1px solid #d5e6d3;
            display: flex; justify-content: space-around; align-items: center;
            padding: 8px 4px; z-index: 50; box-shadow: 0 -2px 10px rgba(0,0,0,0.06);
        }
        .emp-bottom-nav a {
            display: flex; flex-direction: column; align-items: center; gap: 2px;
            text-decoration: none; color: #395142; font-size: 11px; font-weight: 600;
            padding: 6px 10px; border-radius: 10px; transition: background .15s, color .15s;
        }
        .emp-bottom-nav a i { font-size: 20px; }
        .emp-bottom-nav a:hover,
        .emp-bottom-nav a.active { background: #E8F3E1; color: #28752b; }
    </style>
</head>
<body>
<?= $content ?>
<?php
$empPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$isTab   = static fn (string $suffix): bool => str_ends_with($empPath, $suffix);
?>
<nav class="emp-bottom-nav" aria-label="Mobile navigation">
    <a href="<?= url('/overview') ?>" class="<?= ($isTab('/overview') || $isTab('/public/') || $isTab('/public')) ? 'active' : '' ?>"><i class="bi bi-house-door"></i><span>Home</span></a>
    <a href="<?= url('/my-schedule') ?>" class="<?= $isTab('/my-schedule') ? 'active' : '' ?>"><i class="bi bi-calendar-week"></i><span>Schedule</span></a>
    <a href="<?= url('/open-shifts') ?>" class="<?= $isTab('/open-shifts') ? 'active' : '' ?>"><i class="bi bi-bell"></i><span>Shifts</span></a>
    <a href="<?= url('/requests') ?>" class="<?= $isTab('/requests') ? 'active' : '' ?>"><i class="bi bi-calendar-plus"></i><span>Requests</span></a>
    <a href="<?= url('/chat') ?>" class="<?= $isTab('/chat') ? 'active' : '' ?>"><i class="bi bi-chat-dots"></i><span>Chat</span></a>
</nav>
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
<?php if ($shell === 'app' && is_manager()): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body.app-page { margin: 0; background: #fff; min-height: 100vh; display: flex; flex-direction: column; }
        .nm-header { height: 96px; background: #17402d; color: #fff; display: flex; align-items: center; gap: 2rem; padding: 0 2rem 0 2.5rem; flex-shrink: 0; }
        .nm-header h1 { margin: 0; font-size: clamp(1.3rem, 2.5vw, 1.85rem); font-weight: 500; text-transform: uppercase; letter-spacing: .02em; }
        .nm-back { color: #fff; text-decoration: none; font-size: 2.2rem; line-height: 1; padding: 4px 10px; border-radius: 8px; }
        .nm-back:hover { background: rgba(255,255,255,0.12); color: #fff; }
        .nm-layout { display: flex; flex: 1; align-items: stretch; }
        .nm-layout .sidebar { width: 208px; flex-shrink: 0; background: #eaf5e4; border-right: 2px solid #2e7d32; padding: .5rem .25rem 1rem; }
        .nm-layout .sidebar ul { list-style: none; margin: 0; padding: 0; }
        .nm-layout .sidebar a { display: flex; flex-direction: column; align-items: center; gap: .2rem; padding: .55rem .4rem; color: #2e7d32; text-decoration: none; text-align: center; font-size: .75rem; text-transform: uppercase; letter-spacing: .02em; border-radius: 10px; }
        .nm-layout .sidebar a i { font-size: 2.6rem; line-height: 1; color: #17402d; }
        .nm-layout .sidebar a:hover, .nm-layout .sidebar a[aria-current="page"] { background: #c8dcc9; }
        .nm-layout .icon-wrap { position: relative; display: inline-block; }
        .nm-layout .icon-wrap .badge { position: absolute; top: -2px; right: -12px; min-width: 1.4rem; height: 1.4rem; padding: 0 .3rem; border-radius: 999px; background: #c8dcc9; color: #17402d; font-size: .75rem; line-height: 1.4rem; }
        .nm-main { flex: 1; min-width: 0; padding: 24px 28px; background: #fff; }
        @media (max-width: 768px) {
            .nm-layout { flex-direction: column; }
            .nm-layout .sidebar { width: 100%; border-right: none; border-bottom: 2px solid #2e7d32; }
            .nm-layout .sidebar ul { display: flex; flex-wrap: wrap; justify-content: space-around; }
        }
    </style>
    <header class="nm-header">
        <a href="<?= url('/calendar') ?>" class="nm-back" aria-label="Back to calendar">&#8592;</a>
        <h1><?= e($title) ?></h1>
    </header>
    <div class="nm-layout">
        <?php $activePage = 'calendar'; require BASE_PATH . '/app/views/partials/niya_sidebar.php'; ?>
        <main class="nm-main">
            <?php require BASE_PATH . '/app/views/partials/flashes.php'; ?>
            <?= $content ?>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php return; endif; ?>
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

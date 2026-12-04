<?php
// Single entry point: every request goes through the route table below

// Built-in server: serve real files (css, js, images) directly
if (PHP_SAPI === 'cli-server') {
    $requested = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($requested)) {
        return false;
    }
}

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';

// Session cookie: no JavaScript access, not sent from other sites
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Fatima's security helpers, sendHeaders() adds the security headers
require BASE_PATH . '/app/Security/Security.php';
require BASE_PATH . '/app/Security/AccessControl.php';
foreach (glob(BASE_PATH . '/app/Services/*.php') as $file) {
    require $file;
}

Security::sendHeaders();

require BASE_PATH . '/app/core/Model.php';
foreach (glob(BASE_PATH . '/app/models/*.php') as $file) {
    require $file;
}
foreach (glob(BASE_PATH . '/app/controllers/*.php') as $file) {
    require $file;
}

// Older sessions don't have store_id yet
if (user_id() !== null && ! isset($_SESSION['store_id'])) {
    $signedIn = (new User(db()))->find(user_id());
    $_SESSION['store_id'] = (int) ($signedIn['store_id'] ?? 0);
}

// Work out which page was asked for.
$method = $_SERVER['REQUEST_METHOD'];
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (BASE_URL !== '' && str_starts_with($path, BASE_URL)) {
    $path = substr($path, strlen(BASE_URL));
}

$path = rtrim($path, '/');
if ($path === '') {
    $path = '/';
}

$key = $method . ' ' . $path;

// The routes: address => [controller, method, who can open it]
$routes = [
    'GET /'              => ['AuthController', 'home', 'public'],
    'GET /overview'      => ['AuthController', 'overview', 'any'],
    'GET /login'         => ['AuthController', 'showLogin', 'public'],
    'POST /login'        => ['AuthController', 'login', 'public'],
    'POST /logout'       => ['AuthController', 'logout', 'any'],

    'GET /calendar'            => ['ScheduleController', 'calendar', 'manager'],
    'POST /calendar/auto-fill' => ['ScheduleController', 'autoFill', 'manager'],
    'GET /shift/new'          => ['ScheduleController', 'create', 'manager'],
    'POST /shift/suggest'     => ['ScheduleController', 'suggest', 'manager'],
    'GET /shift/suggest-json' => ['ScheduleController', 'suggestJson', 'manager'],
    'POST /shift/save'        => ['ScheduleController', 'store', 'manager'],
    'GET /shift/edit'         => ['ScheduleController', 'edit', 'manager'],
    'POST /shift/cover'       => ['ShiftPostController', 'postCover', 'manager'],
    'POST /shift/delete'      => ['ScheduleController', 'destroy', 'manager'],

    'GET /posts'         => ['ShiftPostController', 'create', 'manager'],
    'POST /posts/save'   => ['ShiftPostController', 'store', 'manager'],

    'GET /my-schedule'       => ['ScheduleController', 'mySchedule', 'employee'],
    'GET /open-shifts'       => ['ShiftPostController', 'index', 'employee'],
    'POST /open-shifts/claim'=> ['ShiftPostController', 'claim', 'employee'],
    'GET /profile'           => ['AccountController', 'profile', 'employee'],

    // An employee asks; a manager answers.
    'GET /requests'             => ['RequestController', 'dayOff', 'employee'],
    'POST /requests/save'       => ['RequestController', 'saveDayOff', 'employee'],
    'GET /availability'         => ['RequestController', 'availability', 'employee'],
    'POST /availability/save'   => ['RequestController', 'saveAvailability', 'employee'],
    'GET /review'               => ['ReviewController', 'index', 'manager'],
    'POST /review/request'      => ['ReviewController', 'request', 'manager'],
    'POST /review/availability' => ['ReviewController', 'availability', 'manager'],

    // Accounts, and the password pages.
    'GET /accounts'         => ['AccountController', 'index', 'manager'],
    'POST /accounts/save'   => ['AccountController', 'store', 'manager'],
    'POST /accounts/reset'  => ['AccountController', 'resetPassword', 'manager'],
    'GET /manager-account'  => ['AccountController', 'managerAccount', 'manager'],
    'GET /password'         => ['AccountController', 'password', 'any'],
    'POST /password/save'   => ['AccountController', 'changePassword', 'any'],

    // Sebi's should-haves: password reset, group chat, and shift change proposals.
    'GET /forgot'                 => ['PasswordResetController', 'forgot', 'public'],
    'POST /forgot'                => ['PasswordResetController', 'send', 'public'],
    'GET /reset'                  => ['PasswordResetController', 'show', 'public'],
    'POST /reset'                 => ['PasswordResetController', 'save', 'public'],
    'GET /chat'                   => ['ChatController', 'index', 'any'],
    'POST /chat/send'             => ['ChatController', 'send', 'any'],
    'GET /chat/messages'          => ['ChatController', 'messages', 'any'],
    'GET /shift-changes'          => ['ShiftChangeController', 'index', 'employee'],
    'POST /shift-changes/respond' => ['ShiftChangeController', 'respond', 'employee'],
    'GET /changes'                => ['ShiftChangeController', 'manage', 'manager'],
    'POST /changes/send'          => ['ShiftChangeController', 'send', 'manager'],
    'POST /changes/cancel'        => ['ShiftChangeController', 'cancel', 'manager'],

    // Sebi's could-haves: notifications, statistics, salary, and private messages.
    'GET /notifications'           => ['NotificationController', 'index', 'any'],
    'POST /notifications/read-all' => ['NotificationController', 'readAll', 'any'],
    'GET /notifications/open'      => ['NotificationController', 'open', 'any'],
    'GET /statistics'              => ['StatisticsController', 'index', 'manager'],
    'POST /statistics/record'      => ['StatisticsController', 'record', 'manager'],
    'GET /salary'                  => ['SalaryController', 'index', 'employee'],
    'GET /messages'                => ['MessageController', 'index', 'any'],
    'POST /messages/send'          => ['MessageController', 'send', 'any'],
    'GET /messages/poll'           => ['MessageController', 'poll', 'any'],
];

if (! isset($routes[$key])) {
    http_response_code(404);
    view('errors/404', [], 'Page not found');
    exit;
}

[$controllerName, $action, $role] = $routes[$key];

// Role check for every route
// 1. Every page except the public ones needs a signed-in user.
if ($role !== 'public' && user_id() === null) {
    redirect('/login');
}

// 2. Manager pages are closed to employees.
if ($role === 'manager' && ! is_manager()) {
    http_response_code(403);
    view('errors/403', [], 'Not allowed');
    exit;
}

// 3. Managers are not scheduled, so they have no staff schedule.
if ($role === 'employee' && is_manager()) {
    redirect('/calendar');
}

$controller = new $controllerName(db());
$controller->$action();

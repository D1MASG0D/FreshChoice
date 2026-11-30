<?php
// Every request comes in here, gets a role check and goes to a controller.

// PHP's built-in server: serve real files (css, js) directly
if (PHP_SAPI === 'cli-server') {
    $requested = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($requested)) {
        return false;
    }
}

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';

// Session cookie: no JavaScript access, not sent by other sites
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Security classes and services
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

// Older sessions may not have store_id yet
if (user_id() !== null && ! isset($_SESSION['store_id'])) {
    $signedIn = (new User(db()))->find(user_id());
    $_SESSION['store_id'] = (int) ($signedIn['store_id'] ?? 0);
}

// Which page was asked for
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

// "METHOD /path" => [controller, method, who: public / any / manager / employee]
$routes = [
    'GET /'              => ['AuthController', 'home', 'public'],
    'GET /overview'      => ['AuthController', 'overview', 'any'],
    'GET /login'         => ['AuthController', 'showLogin', 'public'],
    'POST /login'        => ['AuthController', 'login', 'public'],
    'POST /logout'       => ['AuthController', 'logout', 'any'],

    'GET /calendar'      => ['ScheduleController', 'calendar', 'manager'],
    'GET /shift/new'     => ['ScheduleController', 'create', 'manager'],
    'POST /shift/save'   => ['ScheduleController', 'store', 'manager'],
    'GET /shift/edit'    => ['ScheduleController', 'edit', 'manager'],
    'POST /shift/delete' => ['ScheduleController', 'destroy', 'manager'],

    'GET /posts'         => ['ShiftPostController', 'create', 'manager'],
    'POST /posts/save'   => ['ShiftPostController', 'store', 'manager'],

    'GET /my-schedule'   => ['ScheduleController', 'mySchedule', 'employee'],
    'GET /open-shifts'   => ['ShiftPostController', 'index', 'employee'],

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
    'GET /password'         => ['AccountController', 'password', 'any'],
    'POST /password/save'   => ['AccountController', 'changePassword', 'any'],

    // Forgot password (FR-20)
    'GET /forgot'           => ['PasswordResetController', 'forgot', 'public'],
    'POST /forgot'          => ['PasswordResetController', 'send', 'public'],
    'GET /reset'            => ['PasswordResetController', 'show', 'public'],
    'POST /reset'           => ['PasswordResetController', 'save', 'public'],

    // Group chat (FR-07)
    'GET /chat'             => ['ChatController', 'index', 'any'],
    'POST /chat/send'       => ['ChatController', 'send', 'any'],
    'GET /chat/messages'    => ['ChatController', 'messages', 'any'],

    // Shift change requests: manager sends, employee answers
    'GET /shift-changes'          => ['ShiftChangeController', 'index', 'employee'],
    'POST /shift-changes/respond' => ['ShiftChangeController', 'respond', 'employee'],
    'GET /changes'                => ['ShiftChangeController', 'manage', 'manager'],
    'POST /changes/send'          => ['ShiftChangeController', 'send', 'manager'],
    'POST /changes/cancel'        => ['ShiftChangeController', 'cancel', 'manager'],
];

if (! isset($routes[$key])) {
    http_response_code(404);
    view('errors/404', [], 'Page not found');
    exit;
}

[$controllerName, $action, $role] = $routes[$key];

// Not logged in
if ($role !== 'public' && user_id() === null) {
    redirect('/login');
}

// Manager pages
if ($role === 'manager' && ! is_manager()) {
    http_response_code(403);
    view('errors/403', [], 'Not allowed');
    exit;
}

// Managers have no staff pages
if ($role === 'employee' && is_manager()) {
    redirect('/calendar');
}

$controller = new $controllerName(db());
$controller->$action();

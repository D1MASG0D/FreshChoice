<?php
/**
 * The single entry point.
 *
 * Every request - page or form post - arrives here, is matched against the
 * route table below, checked for the right role, and then handed to a
 * controller. Nothing else in the project is reachable from the browser.
 */

// With PHP's built-in development server, let real files (css, images) be
// served directly instead of passing them through the router.
if (PHP_SAPI === 'cli-server') {
    $requested = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($requested)) {
        return false;
    }
}

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';

// The session cookie cannot be read by JavaScript, and it is not sent
// along with requests made by other sites.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Fatima's security helpers and services. Security::sendHeaders() adds the
// X-Frame-Options / nosniff / no-store headers to every page.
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

// Sessions that started before store_id was stored still need it: the review
// and account services compare it with the row they are asked to act on.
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

/**
 * The route table: address => [controller, method, who may open it].
 *
 * "public"   anyone, signed in or not
 * "any"      anyone signed in
 * "manager"  managers only
 * "employee" employees only
 */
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
    'POST /accounts/delete' => ['AccountController', 'destroy', 'manager'],
    'GET /manager-account'  => ['AccountController', 'managerAccount', 'manager'],
    'POST /profile/photo'        => ['AccountController', 'uploadPhoto', 'any'],
    'POST /profile/photo/delete' => ['AccountController', 'deletePhoto', 'any'],
    'GET /password'         => ['AccountController', 'password', 'any'],
    'POST /password/save'   => ['AccountController', 'changePassword', 'any'],

    // Sebi's should-haves & could-haves: password reset, group chat, private messages, shift changes, notifications, statistics, salary.
    'GET /forgot'                  => ['PasswordResetController', 'forgot', 'public'],
    'POST /forgot'                 => ['PasswordResetController', 'send', 'public'],
    'GET /reset'                   => ['PasswordResetController', 'show', 'public'],
    'POST /reset'                  => ['PasswordResetController', 'save', 'public'],
    'GET /chat'                    => ['ChatController', 'index', 'any'],
    'POST /chat/send'              => ['ChatController', 'send', 'any'],
    'GET /chat/messages'           => ['ChatController', 'messages', 'any'],
    'GET /messages'                => ['MessageController', 'index', 'any'],
    'POST /messages/send'          => ['MessageController', 'send', 'any'],
    'GET /messages/poll'           => ['MessageController', 'poll', 'any'],
    'GET /notifications'           => ['NotificationController', 'index', 'any'],
    'POST /notifications/read-all' => ['NotificationController', 'readAll', 'any'],
    'GET /notifications/open'      => ['NotificationController', 'open', 'any'],
    'GET /statistics'              => ['StatisticsController', 'index', 'manager'],
    'POST /statistics/record'      => ['StatisticsController', 'record', 'manager'],
    'GET /salary'                  => ['SalaryController', 'index', 'employee'],
    'GET /shift-changes'           => ['ShiftChangeController', 'index', 'employee'],
    'POST /shift-changes/respond'  => ['ShiftChangeController', 'respond', 'employee'],
    'GET /changes'                 => ['ShiftChangeController', 'manage', 'manager'],
    'POST /changes/send'           => ['ShiftChangeController', 'send', 'manager'],
    'POST /changes/cancel'         => ['ShiftChangeController', 'cancel', 'manager'],

    // Diogo's could-haves: contracted hours report & scheduling alerts.
    'GET /hours'                   => ['HoursController', 'index', 'manager'],
    'GET /alerts'                  => ['AlertsController', 'index', 'manager'],
];

if (! isset($routes[$key])) {
    http_response_code(404);
    view('errors/404', [], 'Page not found');
    exit;
}

[$controllerName, $action, $role] = $routes[$key];

// The role guard lives here, once, so a new page cannot forget it.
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

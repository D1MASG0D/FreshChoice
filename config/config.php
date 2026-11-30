<?php
// Constants and small helpers used everywhere

const APP_NAME        = 'FreshChoice';
const SHIFT_MIN_REST  = 11; // hours between the end of one shift and the start of the next
const MAX_WEEKS_AHEAD = 8;  // how far into the future a shift may be planned

const RESET_MINUTES = 60;                        // how long a password reset link works
const MAIL_ENABLED  = false;                     // XAMPP has no mail server, so mails go to storage/mail.log
const MAIL_FROM     = 'no-reply@freshchoice.nl';
const APP_HOST      = 'http://localhost';        // used in mailed links, change it on the real server

define('BASE_PATH', dirname(__DIR__)); // the FreshChoice folder on disk

// "" with the built-in server, "/FreshChoice/public" inside XAMPP htdocs
$scriptFolder = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
define('BASE_URL', $scriptFolder === '/' ? '' : rtrim($scriptFolder, '/'));

// Escape text before printing it
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Link inside the app
function url(string $path): string
{
    return BASE_URL . $path;
}

// Go to another page
function redirect(string $path): never
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Message for the next page, $type = success / danger / warning / info
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

// Get the messages and clear them
function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $flashes;
}

// Proves a form came from our site
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf'];
}

// Hidden input for every form
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Stop if the form token is wrong
function check_csrf(): void
{
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? null)) {
        http_response_code(419);
        exit('Your session expired. Go back, reload the page and try again.');
    }
}

// Logged in user id, or null
function user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

// "manager", "employee" or null
function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

function is_manager(): bool
{
    return current_role() === 'manager';
}

// Show a view inside the layout, every key of $data becomes a variable
function view(string $file, array $data = [], string $title = ''): void
{
    $data['title'] = $title;
    extract($data);

    ob_start();
    require BASE_PATH . '/app/views/' . $file . '.php';
    $content = ob_get_clean();

    require BASE_PATH . '/app/views/layout.php';
}

// Monday of that week
function monday_of(string $date): string
{
    return (new DateTimeImmutable($date))->modify('monday this week')->format('Y-m-d');
}

// The 7 dates of a week
function week_days(string $monday): array
{
    $days = [];
    $date = new DateTimeImmutable($monday);

    for ($i = 0; $i < 7; $i++) {
        $days[] = $date->modify('+' . $i . ' day')->format('Y-m-d');
    }

    return $days;
}

// "Mon 24 Nov"
function day_label(string $date): string
{
    return (new DateTimeImmutable($date))->format('D j M');
}

// 1 = Monday ... 7 = Sunday
function weekday_label(int $weekday): string
{
    return ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][$weekday - 1]
        ?? 'Day ' . $weekday;
}

// Real date, not in the past, max MAX_WEEKS_AHEAD ahead. Returns the problem or null.
function date_error(string $value): ?string
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);

    if ($date === false || $date->format('Y-m-d') !== $value) {
        return 'Choose a valid date.';
    }

    $today = new DateTimeImmutable('today');

    if ($date < $today) {
        return 'The date is in the past.';
    }

    if ($date > $today->modify('+' . MAX_WEEKS_AHEAD . ' weeks')) {
        return 'The date is more than ' . MAX_WEEKS_AHEAD . ' weeks ahead.';
    }

    return null;
}

// Both times filled in and end after start. Returns the problem or null.
function time_error(string $start, string $end): ?string
{
    $pattern = '/^\d{2}:\d{2}$/';

    if (! preg_match($pattern, $start) || ! preg_match($pattern, $end)) {
        return 'Fill in a start and an end time.';
    }

    if ($end <= $start) {
        return 'The end time must be after the start time.';
    }

    return null;
}

// "09:00:00" -> "09:00"
function hhmm(?string $time): string
{
    return $time === null ? '' : substr($time, 0, 5);
}

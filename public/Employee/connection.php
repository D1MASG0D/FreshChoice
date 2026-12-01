
<?php

// Use the group's existing configuration and database
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';

// Start the login session
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

// Send information to JavaScript as JSON
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// Only allow logged-in employees
if (user_id() === null || current_role() !== 'employee') {
    http_response_code(401);
    echo json_encode(['error' => 'Please log in as an employee']);
    exit;
}

// Load the group's existing models
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/User.php';
require_once BASE_PATH . '/app/models/Shift.php';
require_once BASE_PATH . '/app/models/ShiftPost.php';
require_once BASE_PATH . '/app/models/LeaveRequest.php';
require_once BASE_PATH . '/app/models/Availability.php';

// Connect to the database
$pdo = db();
$employeeId = user_id();

// Get the logged-in employee
$users = new User($pdo);
$employee = $users->find($employeeId);

if (!$employee || $employee['role'] !== 'employee') {
    http_response_code(403);
    echo json_encode(['error' => 'Employee access required']);
    exit;
}

// Get the selected week
$week = $_GET['week'] ?? date('Y-m-d');

if (!is_string($week) || strtotime($week) === false) {
    $week = date('Y-m-d');
}

$monday = monday_of($week);
$firstMonday = monday_of('today');
$lastMonday = date('Y-m-d', strtotime($firstMonday . ' +8 weeks'));

if ($monday < $firstMonday) {
    $monday = $firstMonday;
}

if ($monday > $lastMonday) {
    $monday = $lastMonday;
}

$sunday = date('Y-m-d', strtotime($monday . ' +6 days'));

// Get the employee's assigned shifts
$shifts = new Shift($pdo);

$myShifts = $shifts->for_employee(
    $employeeId, $monday, $sunday
);

// Calculate working hours
$totalHours = 0;

foreach ($myShifts as $shift) {
    $start = strtotime($shift['start_time']);
    $end = strtotime($shift['end_time']);

    $totalHours += ($end - $start) / 3600;
}

// Get manager-posted shifts
$posts = new ShiftPost($pdo);

$openShifts = $posts->open_for_store(
    (int) $employee['store_id']
);

// Get day-off requests
$requests = new LeaveRequest($pdo);
$myRequests = $requests->for_user($employeeId);

// Get availability
$availability = new Availability($pdo);
$myAvailability = $availability->for_user($employeeId);

// Send the information to JavaScript
echo json_encode([
    'employee' => [
        'id' => $employeeId,
        'name' => $employee['first_name'] . ' ' . $employee['last_name'],
        'email' => $employee['email'] ?? '',
        'phone' => $employee['phone_number'] ?? 'Not provided',
        'role' => $employee['role'],
        'store_id' => $employee['store_id']
    ],
    'monday' => $monday,
    'sunday' => $sunday,
    'shifts' => $myShifts,
    'totalHours' => $totalHours,
    'openShifts' => $openShifts,
    'requests' => $myRequests,
    'availability' => $myAvailability,
    'csrf' => csrf_token()
]);

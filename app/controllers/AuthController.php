<?php
// Login, logout and the overview page. The login rules are in AuthService.
class AuthController
{
    private AuthService $auth;

    public function __construct(PDO $db)
    {
        $this->auth = new AuthService($db);
    }

    // Landing page
    public function home(): void
    {
        $this->overview();
    }

    // Tiles are links, managers and employees get different ones
    public function overview(): void
    {
        if (user_id() === null) {
            redirect('/login');
        }

        $tiles = is_manager()
            ? [
                ['label' => 'CALENDAR', 'path' => '/calendar'],
                ['label' => 'ASSIGN A SHIFT', 'path' => '/shift/new'],
                ['label' => 'SHIFT POSTS', 'path' => '/posts'],
                ['label' => 'REVIEW REQUESTS', 'path' => '/review'],
                ['label' => 'SHIFT CHANGES', 'path' => '/changes'],
                ['label' => 'ACCOUNTS', 'path' => '/accounts'],
                ['label' => 'CHAT', 'path' => '/chat'],
            ]
            : [
                ['label' => 'MY SCHEDULE', 'path' => '/my-schedule'],
                ['label' => 'OPEN SHIFTS', 'path' => '/open-shifts'],
                ['label' => 'DAY OFF REQUESTS', 'path' => '/requests'],
                ['label' => 'MY AVAILABILITY', 'path' => '/availability'],
                ['label' => 'SHIFT CHANGES', 'path' => '/shift-changes'],
                ['label' => 'CHAT', 'path' => '/chat'],
            ];

        view('overview', ['tiles' => $tiles, 'shell' => 'overview'], 'Overview');
    }

    // Show the login form
    public function showLogin(): void
    {
        if (user_id() !== null) {
            redirect('/');
        }

        view('auth/login', ['shell' => 'auth'], 'Sign in');
    }

    // Check e-mail and password, then go to the overview
    public function login(): void
    {
        check_csrf();

        $token = $_POST['csrf'] ?? null;

        $result = $this->auth->login(
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['password'] ?? ''),
            is_string($token) ? $token : null
        );

        if (! $result['success']) {
            flash($result['error'], 'danger');
            redirect('/login');
        }

        redirect('/');
    }

    // Log out
    public function logout(): void
    {
        check_csrf();

        $_SESSION = [];
        session_destroy();

        redirect('/login');
    }
}

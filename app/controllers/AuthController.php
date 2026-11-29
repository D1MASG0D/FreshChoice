<?php
/**
 * Signing in and out, plus the overview page a user lands on.
 *
 * The sign-in rules themselves live in AuthService (Fatima's class, rewritten
 * for Arda's user table): five tries then a five-minute lockout, e-mail
 * validation before the query, and an old password hash upgraded on success.
 *
 * This file is the only place that touches the login form, and the rest of
 * the app only relies on four session values:
 *
 *     $_SESSION['user_id'], $_SESSION['store_id'], $_SESSION['role'], $_SESSION['name']
 */
class AuthController
{
    private AuthService $auth;

    public function __construct(PDO $db)
    {
        $this->auth = new AuthService($db);
    }

    /** The landing page: the overview tile grid. */
    public function home(): void
    {
        $this->overview();
    }

    /**
     * The overview tiles, which are just links to the pages that exist.
     * Managers and employees get different sets of tiles.
     */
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
                ['label' => 'ACCOUNTS', 'path' => '/accounts'],
            ]
            : [
                ['label' => 'MY SCHEDULE', 'path' => '/my-schedule'],
                ['label' => 'OPEN SHIFTS', 'path' => '/open-shifts'],
                ['label' => 'DAY OFF REQUESTS', 'path' => '/requests'],
                ['label' => 'MY AVAILABILITY', 'path' => '/availability'],
            ];

        view('overview', ['tiles' => $tiles, 'shell' => 'overview'], 'Overview');
    }

    /** Show the sign-in form. */
    public function showLogin(): void
    {
        if (user_id() !== null) {
            redirect('/');
        }

        view('auth/login', ['shell' => 'auth'], 'Sign in');
    }

    /** Check the e-mail and password through AuthService, then go home. */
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

    /** End the session. */
    public function logout(): void
    {
        check_csrf();

        $_SESSION = [];
        session_destroy();

        redirect('/login');
    }
}

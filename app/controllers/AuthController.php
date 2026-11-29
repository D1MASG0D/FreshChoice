<?php
/**
 * Signing in and out, plus the overview page a user lands on.
 *
 * This file is the only place that touches the login form, and the rest of
 * the app only relies on three session values:
 *
 *     $_SESSION['user_id'], $_SESSION['role'], $_SESSION['name']
 */
class AuthController
{
    private User $users;

    public function __construct(PDO $db)
    {
        $this->users = new User($db);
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
            ]
            : [
                ['label' => 'MY SCHEDULE', 'path' => '/my-schedule'],
                ['label' => 'OPEN SHIFTS', 'path' => '/open-shifts'],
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

    /** Check the e-mail and password, then start the session. */
    public function login(): void
    {
        check_csrf();

        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = $this->users->find_by_email($email);

        // The same message for a wrong e-mail and a wrong password, so the
        // page does not tell strangers which accounts exist.
        if ($user === null || ! password_verify($password, $user['password_hash'])) {
            flash('That e-mail and password do not match an account.', 'danger');
            redirect('/login');
        }

        // A fresh session id after signing in stops session fixation.
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['name']    = $user['first_name'] . ' ' . $user['last_name'];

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

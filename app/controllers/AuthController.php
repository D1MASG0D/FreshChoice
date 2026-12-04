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

        $notifications = new Notification(db());

        if (! is_manager()) {
            $storeId    = (int) ($_SESSION['store_id'] ?? 0);
            $openShifts = $storeId > 0 ? (new ShiftPost(db()))->open_for_store($storeId) : [];
            $me         = (new User(db()))->find((int) user_id());

            $notifications->remind_upcoming((int) user_id());

            view('staff/dashboard', [
                'employeeName'   => (string) ($_SESSION['name'] ?? 'Employee'),
                'profileImage'   => (string) ($me['profile_image'] ?? ''),
                'openShiftCount' => count($openShifts),
                'unreadNotices'  => $notifications->unread_count((int) user_id()),
                'shell'          => 'employee',
            ], 'FreshChoice Employee');
            return;
        }

        $storeId      = (int) ($_SESSION['store_id'] ?? 0);
        $pendingCount = $storeId > 0 ? count((new LeaveRequest(db()))->pending_for_store($storeId)) : 0;
        $me           = (new User(db()))->find((int) user_id());

        view('overview', [
            'pendingCount'  => $pendingCount,
            'unreadNotices' => $notifications->unread_count((int) user_id()),
            'profileImage'  => (string) ($me['profile_image'] ?? ''),
            'shell'         => 'niya',
            'niyaCss'       => 'overview2.css',
        ], 'Overview');
    }

    /** Show the sign-in form. */
    public function showLogin(): void
    {
        if (user_id() !== null) {
            redirect('/');
        }

        view('auth/login', [
            'shell'   => 'niya',
            'niyaCss' => 'login2.css',
        ], 'Sign in');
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

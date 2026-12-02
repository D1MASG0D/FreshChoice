<?php
// FR-20: forgot password -> mail with a link -> pick a new password
class PasswordResetController
{
    private PasswordReset $resets;
    private User $users;

    public function __construct(private PDO $db)
    {
        $this->resets = new PasswordReset($db);
        $this->users  = new User($db);
    }

    public function forgot(): void
    {
        view('auth/forgot', ['shell' => 'auth'], 'Forgot password');
    }

    public function send(): void
    {
        check_csrf();

        // max 3 mails per 15 minutes from one browser
        $recent = array_filter($_SESSION['reset_mails'] ?? [], fn ($time) => $time > time() - 900);
        if (count($recent) >= 3) {
            flash('Too many tries. Wait a few minutes and try again.', 'danger');
            redirect('/forgot');
        }
        $recent[] = time();
        $_SESSION['reset_mails'] = $recent;

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $user  = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->users->find_by_email($email) : null;

        if ($user !== null) {
            $userId = (int) $user['user_id'];

            $this->db->beginTransaction();
            $token = $this->resets->create($userId);
            (new AuditLog($this->db))->write($userId, 'password reset asked', 'user', $userId);
            $this->db->commit();

            $this->mail($user, $token);
        }

        // same answer either way, so nobody can find out which e-mails have an account
        flash('If that e-mail has an account, a reset link is on its way. The link works for ' . RESET_MINUTES . ' minutes.', 'success');
        redirect('/forgot');
    }

    public function show(): void
    {
        $token = (string) ($_GET['token'] ?? '');

        if ($this->resets->find_valid($token) === null) {
            flash('This link does not work any more. Ask for a new one.', 'danger');
            redirect('/forgot');
        }

        view('auth/reset', ['shell' => 'auth', 'token' => $token], 'New password');
    }

    public function save(): void
    {
        check_csrf();

        $token    = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $reset    = $this->resets->find_valid($token);

        if ($reset === null) {
            flash('This link does not work any more. Ask for a new one.', 'danger');
            redirect('/forgot');
        }

        $back = '/reset?token=' . urlencode($token);

        if ($password !== (string) ($_POST['password_confirm'] ?? '')) {
            flash('The two passwords do not match.', 'danger');
            redirect($back);
        }

        $strength = (new AccountSecurityService($this->db))->validatePasswordStrength($password);
        if (! $strength['valid']) {
            flash($strength['error'], 'danger');
            redirect($back);
        }

        $userId = (int) $reset['user_id'];

        $this->db->beginTransaction();
        $done = $this->resets->complete((int) $reset['id'], $userId, password_hash($password, PASSWORD_DEFAULT));

        if (! $done) {
            $this->db->rollBack();
            flash('This link does not work any more. Ask for a new one.', 'danger');
            redirect('/forgot');
        }

        (new AuditLog($this->db))->write($userId, 'password reset', 'user', $userId);
        $this->db->commit();

        flash('Your password was changed. You can log in now.', 'success');
        redirect('/login');
    }

    private function mail(array $user, string $token): void
    {
        $link = APP_HOST . url('/reset?token=' . $token);

        $text = "Hi {$user['first_name']},\n\n"
            . "Someone asked to reset your FreshChoice password.\n"
            . 'Open this link to choose a new one (it works for ' . RESET_MINUTES . " minutes):\n\n"
            . $link . "\n\n"
            . "If that wasn't you, just ignore this mail.\n";

        if (MAIL_ENABLED) {
            mail($user['email'], 'Reset your FreshChoice password', $text, 'From: ' . MAIL_FROM);
            return;
        }

        // local testing: open storage/mail.log to find the link
        $dir = BASE_PATH . '/storage';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents(
            $dir . '/mail.log',
            '[' . date('Y-m-d H:i:s') . '] To: ' . $user['email'] . "\n" . $text . "----\n",
            FILE_APPEND | LOCK_EX
        );
    }
}

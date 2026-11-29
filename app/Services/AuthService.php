<?php

declare(strict_types=1);

/**
 * Signing in, with the attempt limit Fatima wrote.
 *
 * The rules are hers: five failed tries lock the browser out for five
 * minutes, the e-mail is validated before it reaches the database, a wrong
 * e-mail and a wrong password give the same answer, and an old password hash
 * is upgraded on the next successful sign-in.
 *
 * The queries below were rewritten for Arda's tables (user / user_id) and the
 * session keys match the ones the rest of the app reads:
 *
 *     $_SESSION['user_id'], $_SESSION['store_id'], $_SESSION['role'], $_SESSION['name']
 */
class AuthService
{
    private PDO $pdo;
    private int $maxAttempts = 5;
    private int $lockoutSeconds = 300;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function login(string $email, string $password, ?string $csrfToken): array
    {
        if (!Security::verifyCsrfToken($csrfToken)) {
            return ['success' => false, 'error' => 'Invalid security token. Please refresh and try again.'];
        }

        if ($this->isRateLimited()) {
            return ['success' => false, 'error' => 'Too many failed login attempts. Please try again in 5 minutes.'];
        }

        $cleanEmail = filter_var(trim($email), FILTER_VALIDATE_EMAIL);
        if ($cleanEmail === false || $password === '') {
            $this->recordFailedAttempt();
            return ['success' => false, 'error' => 'That e-mail and password do not match an account.'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT user_id AS id, store_id, role, first_name, last_name, email, password_hash
             FROM user
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $cleanEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !AccessControl::verifyPassword($password, $user['password_hash'])) {
            $this->recordFailedAttempt();
            return ['success' => false, 'error' => 'That e-mail and password do not match an account.'];
        }

        if (AccessControl::needsRehash($user['password_hash'])) {
            $updateStmt = $this->pdo->prepare('UPDATE user SET password_hash = :hash WHERE user_id = :id');
            $updateStmt->execute([
                ':hash' => AccessControl::hashPassword($password),
                ':id'   => $user['id'],
            ]);
        }

        $this->clearFailedAttempts();
        Security::regenerateSession();

        $_SESSION['user_id']    = (int) $user['id'];
        $_SESSION['store_id']   = (int) $user['store_id'];
        $_SESSION['role']       = $user['role'];
        $_SESSION['name']       = trim($user['first_name'] . ' ' . $user['last_name']);
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name']  = $user['last_name'];

        return [
            'success' => true,
            'role'    => $user['role'],
        ];
    }

    public function logout(?string $csrfToken): bool
    {
        if (!Security::verifyCsrfToken($csrfToken)) {
            return false;
        }

        Security::destroySession();
        return true;
    }

    private function isRateLimited(): bool
    {
        $attempts = $_SESSION['login_attempts'] ?? 0;
        $firstAttemptTime = $_SESSION['login_first_attempt'] ?? 0;

        if ($attempts >= $this->maxAttempts) {
            if ((time() - $firstAttemptTime) < $this->lockoutSeconds) {
                return true;
            }
            $this->clearFailedAttempts();
        }

        return false;
    }

    private function recordFailedAttempt(): void
    {
        if (empty($_SESSION['login_first_attempt'])) {
            $_SESSION['login_first_attempt'] = time();
        }
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    }

    private function clearFailedAttempts(): void
    {
        unset($_SESSION['login_attempts'], $_SESSION['login_first_attempt']);
    }
}

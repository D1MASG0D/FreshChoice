<?php
// Password reset links (table: password_reset)
class PasswordReset extends Model
{
    // Make a new link for this user and return the token that goes in the mail.
    public function create(int $userId): string
    {
        $now = date('Y-m-d H:i:s');

        // asking again kills the older links
        $this->execute(
            'UPDATE password_reset SET used_at = :now WHERE user_id = :user AND used_at IS NULL',
            ['now' => $now, 'user' => $userId]
        );

        $token = bin2hex(random_bytes(32));

        $this->execute(
            'INSERT INTO password_reset (user_id, token_hash, expires_at) VALUES (:user, :hash, :expires)',
            [
                'user'    => $userId,
                'hash'    => hash('sha256', $token),
                'expires' => date('Y-m-d H:i:s', time() + RESET_MINUTES * 60),
            ]
        );

        return $token;
    }

    // The link row if the token is real, not used and not expired.
    public function find_valid(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return $this->row(
            'SELECT reset_id AS id, user_id
             FROM password_reset
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > :now',
            ['hash' => hash('sha256', $token), 'now' => date('Y-m-d H:i:s')]
        );
    }

    // Use up the link and save the new password. False if the link was used in the meantime.
    public function complete(int $resetId, int $userId, string $passwordHash): bool
    {
        $used = $this->execute(
            'UPDATE password_reset SET used_at = :now WHERE reset_id = :id AND used_at IS NULL',
            ['now' => date('Y-m-d H:i:s'), 'id' => $resetId]
        );

        if ($used === 0) {
            return false;
        }

        $this->execute(
            'UPDATE user SET password_hash = :hash WHERE user_id = :id',
            ['hash' => $passwordHash, 'id' => $userId]
        );

        return true;
    }
}

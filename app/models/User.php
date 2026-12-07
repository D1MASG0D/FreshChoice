<?php
/**
 * Accounts (table: user).
 *
 * The database calls the key user_id; the rest of the app keeps using id,
 * so the SELECTs below rename it.
 */
class User extends Model
{
    /** One account by id. */
    public function find(int $id): ?array
    {
        return $this->row(
            'SELECT *, user_id AS id FROM user WHERE user_id = :id',
            ['id' => $id]
        );
    }

    /** One account by e-mail, used by the login page. */
    public function find_by_email(string $email): ?array
    {
        return $this->row(
            'SELECT *, user_id AS id FROM user WHERE email = :email',
            ['email' => $email]
        );
    }

    /**
     * Every employee with their home store name, for the assign form.
     * Managers are left out: they are not scheduled.
     */
    public function employees(): array
    {
        return $this->rows(
            'SELECT u.user_id AS id, u.first_name, u.last_name, s.name AS store_name
             FROM user u
             LEFT JOIN store s ON s.store_id = u.store_id
             WHERE u.role = :role
             ORDER BY u.first_name, u.last_name',
            ['role' => 'employee']
        );
    }

    /**
     * Every account with its store, for the accounts page.
     * The rules for the form itself come from sebi's accountCreate().
     */
    public function all(): array
    {
        return $this->rows(
            'SELECT u.user_id AS id, u.first_name, u.last_name, u.email, u.phone_number,
                    u.role, u.store_id, u.contract_hours, u.profile_image, s.name AS store_name
             FROM user u
             LEFT JOIN store s ON s.store_id = u.store_id
             ORDER BY s.name, u.role, u.last_name, u.first_name'
        );
    }

    /** Is this e-mail already taken? The column is UNIQUE, this is the friendly check. */
    public function email_exists(string $email): bool
    {
        return $this->scalar('SELECT 1 FROM user WHERE email = :email', ['email' => $email]) !== false;
    }

    /** Insert an account and return its new id. */
    public function create(array $account): int
    {
        $this->execute(
            'INSERT INTO user (store_id, role, first_name, last_name, email, phone_number, contract_hours, password_hash)
             VALUES (:store, :role, :first, :last, :email, :phone, :hours, :hash)',
            [
                'store' => $account['store_id'],
                'role'  => $account['role'],
                'first' => $account['first_name'],
                'last'  => $account['last_name'],
                'email' => $account['email'],
                'phone' => $account['phone_number'],
                'hours' => $account['contract_hours'],
                'hash'  => $account['password_hash'],
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /** Save the relative path of a user's uploaded profile photo. */
    public function update_profile_image(int $userId, ?string $path): void
    {
        $this->execute(
            'UPDATE user SET profile_image = :path WHERE user_id = :id',
            ['path' => $path, 'id' => $userId]
        );
    }

    /** Permanently delete an account (related rows cascade or nullify via FKs). */
    public function delete(int $userId): int
    {
        return $this->execute(
            'DELETE FROM user WHERE user_id = :id',
            ['id' => $userId]
        );
    }
}

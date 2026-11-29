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
}

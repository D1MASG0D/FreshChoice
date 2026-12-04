<?php
// One-to-one messages (table: message, rows with receiver_id set)
class PrivateMessage extends Model
{
    // Employees can write to their own store and to any manager, managers to everyone.
    public function can_message(array $from, ?array $to): bool
    {
        if ($to === null || (int) $to['id'] === (int) $from['id']) {
            return false;
        }

        if ($from['role'] === 'manager' || $to['role'] === 'manager') {
            return true;
        }

        return (int) $from['store_id'] === (int) $to['store_id'];
    }

    // People this user can write to, latest conversation first.
    public function contacts_for(array $user): array
    {
        $sql = "SELECT * FROM (
                    SELECT u.user_id AS id, u.first_name, u.last_name, u.role, st.name AS store_name,
                           (SELECT COUNT(*) FROM message m
                             WHERE m.user_id = u.user_id AND m.receiver_id = :me1 AND m.read_at IS NULL) AS unread,
                           (SELECT MAX(m.message_id) FROM message m
                             WHERE (m.user_id = u.user_id AND m.receiver_id = :me2)
                                OR (m.user_id = :me3 AND m.receiver_id = u.user_id)) AS last_id
                    FROM user u
                    JOIN store st ON st.store_id = u.store_id
                    WHERE u.user_id <> :me4";

        $me     = (int) $user['id'];
        $params = ['me1' => $me, 'me2' => $me, 'me3' => $me, 'me4' => $me];

        if ($user['role'] !== 'manager') {
            $sql .= " AND (u.store_id = :store OR u.role = 'manager')";
            $params['store'] = (int) $user['store_id'];
        }

        $sql .= ") c
                ORDER BY c.last_id IS NULL, c.last_id DESC, c.role = 'employee', c.first_name, c.last_name";

        return $this->rows($sql, $params);
    }

    // The last 50 messages between two people, oldest first.
    public function thread(int $me, int $other): array
    {
        $rows = $this->rows(
            'SELECT m.message_id AS id, m.user_id, m.body, m.created_at, u.first_name, u.last_name, u.role
             FROM message m
             JOIN user u ON u.user_id = m.user_id
             WHERE (m.user_id = :me1 AND m.receiver_id = :other1)
                OR (m.user_id = :other2 AND m.receiver_id = :me2)
             ORDER BY m.message_id DESC
             LIMIT 50',
            ['me1' => $me, 'other1' => $other, 'other2' => $other, 'me2' => $me]
        );

        return array_reverse($rows);
    }

    public function after(int $me, int $other, int $afterId): array
    {
        return $this->rows(
            'SELECT m.message_id AS id, m.user_id, m.body, m.created_at, u.first_name, u.last_name, u.role
             FROM message m
             JOIN user u ON u.user_id = m.user_id
             WHERE ((m.user_id = :me1 AND m.receiver_id = :other1)
                 OR (m.user_id = :other2 AND m.receiver_id = :me2))
               AND m.message_id > :after
             ORDER BY m.message_id
             LIMIT 100',
            ['me1' => $me, 'other1' => $other, 'other2' => $other, 'me2' => $me, 'after' => $afterId]
        );
    }

    public function send(int $from, int $to, string $body): int
    {
        $this->execute(
            'INSERT INTO message (user_id, receiver_id, body) VALUES (:from, :to, :body)',
            ['from' => $from, 'to' => $to, 'body' => $body]
        );

        return (int) $this->db->lastInsertId();
    }

    public function mark_read(int $me, int $other): void
    {
        $this->execute(
            'UPDATE message SET read_at = NOW()
             WHERE user_id = :other AND receiver_id = :me AND read_at IS NULL',
            ['other' => $other, 'me' => $me]
        );
    }

    public function unread_total(int $me): int
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM message WHERE receiver_id = :me AND read_at IS NULL',
            ['me' => $me]
        );
    }
}
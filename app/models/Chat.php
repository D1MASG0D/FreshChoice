<?php
// Group chats (tables: chat_group, message)
// Employees are in the group of their own store. Managers can open every group.
class Chat extends Model
{
    public function groups_for(array $user): array
    {
        if ($user['role'] === 'manager') {
            return $this->rows(
                'SELECT group_id AS id, name, store_id FROM chat_group ORDER BY store_id IS NULL, store_id'
            );
        }

        return $this->rows(
            'SELECT group_id AS id, name, store_id FROM chat_group WHERE store_id = :store ORDER BY name',
            ['store' => $user['store_id']]
        );
    }

    public function find_group(int $groupId): ?array
    {
        return $this->row(
            'SELECT group_id AS id, name, store_id FROM chat_group WHERE group_id = :id',
            ['id' => $groupId]
        );
    }

    public function can_use(array $user, int $groupId): bool
    {
        $group = $this->find_group($groupId);

        if ($group === null) {
            return false;
        }

        if ($user['role'] === 'manager') {
            return true;
        }

        return $group['store_id'] !== null && (int) $group['store_id'] === (int) $user['store_id'];
    }

    // The last 50 messages, oldest first, for when the page loads.
    public function latest(int $groupId, int $limit = 50): array
    {
        $rows = $this->rows(
            'SELECT m.message_id AS id, m.user_id, m.body, m.created_at, u.first_name, u.last_name, u.role
             FROM message m
             JOIN user u ON u.user_id = m.user_id
             WHERE m.group_id = :grp
             ORDER BY m.message_id DESC
             LIMIT ' . $limit,
            ['grp' => $groupId]
        );

        return array_reverse($rows);
    }

    // Only the messages newer than the last one the browser has.
    public function after(int $groupId, int $afterId): array
    {
        return $this->rows(
            'SELECT m.message_id AS id, m.user_id, m.body, m.created_at, u.first_name, u.last_name, u.role
             FROM message m
             JOIN user u ON u.user_id = m.user_id
             WHERE m.group_id = :grp AND m.message_id > :after
             ORDER BY m.message_id
             LIMIT 100',
            ['grp' => $groupId, 'after' => $afterId]
        );
    }

    public function send(int $groupId, int $userId, string $body): int
    {
        $this->execute(
            'INSERT INTO message (group_id, user_id, body) VALUES (:grp, :user, :body)',
            ['grp' => $groupId, 'user' => $userId, 'body' => $body]
        );

        return (int) $this->db->lastInsertId();
    }
}

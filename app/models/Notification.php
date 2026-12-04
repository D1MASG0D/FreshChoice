<?php
// Alerts on the notifications page (table: notification)
class Notification extends Model
{
    const REMIND_HOURS = 24;

    public function add(int $userId, string $title, string $message, ?string $link = null): void
    {
        $this->execute(
            'INSERT INTO notification (user_id, title, message, link) VALUES (:user, :title, :message, :link)',
            [
                'user'    => $userId,
                'title'   => mb_substr($title, 0, 100),
                'message' => mb_substr($message, 0, 255),
                'link'    => $link,
            ]
        );
    }

    // FR-19: every manager of the store gets it
    public function add_for_store_managers(int $storeId, string $title, string $message, ?string $link = null): void
    {
        $managers = $this->rows(
            "SELECT user_id FROM user WHERE role = 'manager' AND store_id = :store",
            ['store' => $storeId]
        );

        foreach ($managers as $manager) {
            $this->add((int) $manager['user_id'], $title, $message, $link);
        }
    }

    public function for_user(int $userId): array
    {
        return $this->rows(
            'SELECT notification_id AS id, title, message, link, is_read, created_at
             FROM notification
             WHERE user_id = :user
             ORDER BY notification_id DESC
             LIMIT 50',
            ['user' => $userId]
        );
    }

    public function find_for_user(int $id, int $userId): ?array
    {
        return $this->row(
            'SELECT notification_id AS id, link, is_read FROM notification
             WHERE notification_id = :id AND user_id = :user',
            ['id' => $id, 'user' => $userId]
        );
    }

    public function unread_count(int $userId): int
    {
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM notification WHERE user_id = :user AND is_read = 0',
            ['user' => $userId]
        );
    }

    public function mark_read(int $id, int $userId): void
    {
        $this->execute(
            'UPDATE notification SET is_read = 1 WHERE notification_id = :id AND user_id = :user',
            ['id' => $id, 'user' => $userId]
        );
    }

    public function mark_all_read(int $userId): int
    {
        return $this->execute(
            'UPDATE notification SET is_read = 1 WHERE user_id = :user AND is_read = 0',
            ['user' => $userId]
        );
    }

    // FR-18: reminder for shifts in the next 24 hours, checked when the employee opens a page
    public function remind_upcoming(int $userId): void
    {
        $now    = new DateTimeImmutable();
        $shifts = $this->rows(
            'SELECT s.shift_id, s.shift_date, s.start_time, s.end_time, st.name AS store_name
             FROM shift s
             JOIN store st ON st.store_id = s.store_id
             WHERE s.user_id = :user
               AND TIMESTAMP(s.shift_date, s.start_time) BETWEEN :from AND :to',
            [
                'user' => $userId,
                'from' => $now->format('Y-m-d H:i:s'),
                'to'   => $now->modify('+' . self::REMIND_HOURS . ' hours')->format('Y-m-d H:i:s'),
            ]
        );

        foreach ($shifts as $shift) {
            $link = '/my-schedule?week=' . monday_of($shift['shift_date']) . '&shift=' . $shift['shift_id'];

            $sent = $this->scalar(
                'SELECT 1 FROM notification WHERE user_id = :user AND link = :link LIMIT 1',
                ['user' => $userId, 'link' => $link]
            );

            if ($sent === false) {
                $this->add(
                    $userId,
                    'Upcoming shift',
                    day_label($shift['shift_date']) . ' · ' . hhmm($shift['start_time']) . '–' . hhmm($shift['end_time'])
                        . ' at ' . $shift['store_name'],
                    $link
                );
            }
        }
    }
}
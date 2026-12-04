<?php
// FR-18 / FR-19: the notifications page for managers and employees
class NotificationController
{
    private Notification $notifications;

    public function __construct(private PDO $db)
    {
        $this->notifications = new Notification($db);
    }

    public function index(): void
    {
        if (! is_manager()) {
            $this->notifications->remind_upcoming((int) user_id());
        }

        $data = ['notifications' => $this->notifications->for_user((int) user_id())];

        if (is_manager()) {
            view('manager/notifications', $data + ['shell' => 'niya', 'niyaCss' => 'notifications.css'], 'Notifications');
        } else {
            view('staff/notifications', $data + ['shell' => 'employee'], 'Notifications');
        }
    }

    public function readAll(): void
    {
        check_csrf();

        $this->notifications->mark_all_read((int) user_id());

        flash('All notifications are marked as read.');
        redirect('/notifications');
    }

    // Mark one as read, then go to the page it is about.
    public function open(): void
    {
        $notification = $this->notifications->find_for_user((int) ($_GET['id'] ?? 0), (int) user_id());

        if ($notification === null) {
            redirect('/notifications');
        }

        $this->notifications->mark_read((int) $notification['id'], (int) user_id());

        $link = (string) $notification['link'];

        // only links inside the app
        if ($link === '' || $link[0] !== '/' || str_starts_with($link, '//')) {
            redirect('/notifications');
        }

        redirect($link);
    }
}
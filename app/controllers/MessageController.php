<?php
// Private messages between two people. Works like the group chat: chat.js polls every 5 seconds.
class MessageController
{
    private PrivateMessage $messages;
    private User $users;

    public function __construct(private PDO $db)
    {
        $this->messages = new PrivateMessage($db);
        $this->users    = new User($db);
    }

    public function index(): void
    {
        $me       = $this->me();
        $otherId  = (int) ($_GET['with'] ?? 0);
        $other    = null;
        $thread   = [];

        if ($otherId > 0) {
            $other = $this->users->find($otherId);

            if (! $this->messages->can_message($me, $other)) {
                flash('You can\'t message that person.', 'danger');
                redirect('/messages');
            }

            $this->messages->mark_read((int) $me['id'], $otherId);
            $thread = $this->messages->thread((int) $me['id'], $otherId);
        }

        $data = [
            'contacts' => $this->messages->contacts_for($me),
            'other'    => $other,
            'thread'   => $thread,
        ];

        if (is_manager()) {
            view('messages/index', $data + ['shell' => 'niya', 'niyaCss' => 'requests.css'], 'Messages');
        } else {
            view('staff/messages', $data + ['shell' => 'employee'], 'Messages');
        }
    }

    public function send(): void
    {
        check_csrf();

        $me      = $this->me();
        $toId    = (int) ($_POST['to'] ?? 0);
        $body    = trim((string) ($_POST['body'] ?? ''));
        $isFetch = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

        $error = null;
        if (! $this->messages->can_message($me, $this->users->find($toId))) {
            $error = 'You can\'t message that person.';
        } elseif ($body === '') {
            $error = 'Type a message first.';
        } elseif (mb_strlen($body) > 1000) {
            $error = 'A message can be 1000 characters at most.';
        }

        if ($error !== null) {
            if ($isFetch) {
                $this->json(['error' => $error], 422);
            }
            flash($error, 'danger');
            redirect('/messages' . ($toId > 0 ? '?with=' . $toId : ''));
        }

        $id = $this->messages->send((int) $me['id'], $toId, $body);

        (new Notification($this->db))->add(
            $toId,
            'New message from ' . trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? '')),
            mb_substr($body, 0, 140),
            '/messages?with=' . (int) $me['id']
        );

        if ($isFetch) {
            $this->json(['id' => $id]);
        }

        redirect('/messages?with=' . $toId);
    }

    // JSON for chat.js, same shape as the group chat
    public function poll(): void
    {
        $me      = $this->me();
        $otherId = (int) ($_GET['with'] ?? 0);

        if (! $this->messages->can_message($me, $this->users->find($otherId))) {
            $this->json(['error' => 'Not allowed'], 403);
        }

        $rows = $this->messages->after((int) $me['id'], $otherId, max(0, (int) ($_GET['after'] ?? 0)));
        $this->messages->mark_read((int) $me['id'], $otherId);

        $this->json(['messages' => array_map(fn ($row) => [
            'id'      => (int) $row['id'],
            'name'    => $row['first_name'] . ' ' . $row['last_name'],
            'manager' => $row['role'] === 'manager',
            'mine'    => (int) $row['user_id'] === (int) $me['id'],
            'body'    => $row['body'],
            'time'    => substr($row['created_at'], 11, 5),
        ], $rows)]);
    }

    private function me(): array
    {
        $user = $this->users->find((int) user_id());

        if ($user === null) {
            redirect('/login');
        }

        return $user;
    }

    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }
}
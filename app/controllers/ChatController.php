<?php
// FR-07: group chat. The page shows the last 50 messages, js/chat.js asks for new ones every 5 seconds.
class ChatController
{
    private Chat $chat;
    private User $users;

    public function __construct(private PDO $db)
    {
        $this->chat  = new Chat($db);
        $this->users = new User($db);
    }

    public function index(): void
    {
        $user   = $this->me();
        $groups = $this->chat->groups_for($user);

        if ($groups === []) {
            view('chat/index', ['groups' => [], 'group' => null, 'messages' => []], 'Chat');
            return;
        }

        $groupId = (int) ($_GET['group'] ?? $groups[0]['id']);

        if (! $this->chat->can_use($user, $groupId)) {
            http_response_code(403);
            view('errors/403', [], 'Not allowed');
            exit;
        }

        $viewName = is_manager() ? 'chat/index' : 'staff/chat';
        $data     = [
            'groups'   => $groups,
            'group'    => $this->chat->find_group($groupId),
            'messages' => $this->chat->latest($groupId),
        ];
        if (is_manager()) {
            $data['shell']   = 'niya';
            $data['niyaCss'] = 'requests.css';
        } else {
            $data['shell'] = 'employee';
        }

        view($viewName, $data, 'Group chat');
    }

    public function send(): void
    {
        check_csrf();

        $user    = $this->me();
        $groupId = (int) ($_POST['group_id'] ?? 0);
        $body    = trim((string) ($_POST['body'] ?? ''));
        $isFetch = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

        $error = null;
        if (! $this->chat->can_use($user, $groupId)) {
            $error = 'You are not in this group.';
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
            redirect('/chat?group=' . $groupId);
        }

        $id = $this->chat->send($groupId, (int) $user['id'], $body);

        if ($isFetch) {
            $this->json(['id' => $id]);
        }

        redirect('/chat?group=' . $groupId);
    }

    // JSON for the polling in chat.js
    public function messages(): void
    {
        $user    = $this->me();
        $groupId = (int) ($_GET['group'] ?? 0);

        if (! $this->chat->can_use($user, $groupId)) {
            $this->json(['error' => 'Not allowed'], 403);
        }

        $rows = $this->chat->after($groupId, max(0, (int) ($_GET['after'] ?? 0)));

        $messages = array_map(fn ($row) => [
            'id'      => (int) $row['id'],
            'name'    => $row['first_name'] . ' ' . $row['last_name'],
            'manager' => $row['role'] === 'manager',
            'mine'    => (int) $row['user_id'] === (int) $user['id'],
            'body'    => $row['body'],
            'time'    => substr($row['created_at'], 11, 5),
        ], $rows);

        $this->json(['messages' => $messages]);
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

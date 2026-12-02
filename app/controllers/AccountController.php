<?php
/**
 * Account administration for managers, and the password pages everybody has.
 *
 * The form rules for a new account are sebi's accountCreate(): name lengths,
 * the e-mail check, the optional phone pattern, the role whitelist, the store
 * check and the duplicate e-mail guard. They were moved into this controller
 * so the page renders through the app's own view() and the models the rest of
 * the app uses.
 *
 * The password rules and the access checks are Fatima's AccountSecurityService.
 */
class AccountController
{
    private User $users;
    private Store $stores;
    private AccountSecurityService $accounts;

    public function __construct(private PDO $db)
    {
        $this->users    = new User($db);
        $this->stores   = new Store($db);
        $this->accounts = new AccountSecurityService($db);
    }

    /** The accounts page: the new-account form and every existing account. */
    public function index(): void
    {
        $this->page($this->emptyValues(), []);
    }

    /** Create an account from the posted form. */
    public function store(): void
    {
        check_csrf();

        $values = $this->values();
        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->page($values, $errors);
            return;
        }

        $id = $this->users->create([
            'store_id'       => $values['store_id'],
            'role'           => $values['role'],
            'first_name'     => $values['first_name'],
            'last_name'      => $values['last_name'],
            'email'          => $values['email'],
            'phone_number'   => $values['phone_number'] === '' ? null : $values['phone_number'],
            'contract_hours' => $values['contract_hours'],
            'password_hash'  => password_hash($values['password'], PASSWORD_DEFAULT),
        ]);

        (new AuditLog($this->db))->write(user_id(), 'account created', 'user', $id);

        flash('Account created for ' . $values['first_name'] . ' ' . $values['last_name'] . '.');
        redirect('/accounts');
    }

    /** Change your own password. */
    public function password(): void
    {
        if (! is_manager()) {
            view('staff/password', ['shell' => 'employee'], 'Change password');
            return;
        }

        view('auth/password', [], 'Change password');
    }

    /** Save a new password for the signed-in user. */
    public function changePassword(): void
    {
        check_csrf();

        if (($_POST['new_password'] ?? '') !== ($_POST['new_password_confirm'] ?? '')) {
            flash('The two new passwords do not match.', 'danger');
            redirect('/password');
        }

        $token = $_POST['csrf'] ?? null;

        $result = $this->accounts->changePassword(
            (int) user_id(),
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            is_string($token) ? $token : null
        );

        if (! $result['success']) {
            flash($result['error'], 'danger');
            redirect('/password');
        }

        flash('Your password has been changed.');
        redirect('/');
    }

    /** FR-15: Employee's own personal information page (Alya's design). */
    public function profile(): void
    {
        $user  = $this->users->find((int) user_id());
        $store = $user ? $this->stores->find((int) $user['store_id']) : null;

        view('staff/profile', [
            'user'  => $user,
            'store' => $store,
            'shell' => 'employee',
        ], 'Personal Information');
    }

    /** Manager's own account profile page (Niya's manager-account.htm). */
    public function managerAccount(): void
    {
        $user  = $this->users->find((int) user_id());
        $store = $user ? $this->stores->find((int) $user['store_id']) : null;

        view('manager/account', [
            'user'    => $user,
            'store'   => $store,
            'shell'   => 'niya',
            'niyaCss' => 'manager-account.css',
        ], 'Manager account');
    }

    /** Give somebody in your store a temporary password. */
    public function resetPassword(): void
    {
        check_csrf();

        $token = $_POST['csrf'] ?? null;

        $result = $this->accounts->managerResetEmployeePassword(
            (int) ($_POST['user_id'] ?? 0),
            (string) ($_POST['temporary_password'] ?? ''),
            is_string($token) ? $token : null
        );

        if (! $result['success']) {
            flash($result['error'], 'danger');
            redirect('/accounts');
        }

        flash('A temporary password was set.');
        redirect('/accounts');
    }

    /** The page, with the posted values and any error list. */
    private function page(array $values, array $errors): void
    {
        view('manager/accounts', [
            'accounts' => $this->users->all(),
            'stores'   => $this->stores->all(),
            'values'   => $values,
            'errors'   => $errors,
            'shell'    => 'niya',
            'niyaCss'  => 'create-employee2.css',
        ], 'Create employee account');
    }

    /** Every field of the form, cleaned, with the types the database needs. */
    private function values(): array
    {
        $text = fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';

        return [
            'first_name'      => $text('first_name'),
            'last_name'       => $text('last_name'),
            'email'           => strtolower($text('email')),
            'phone_number'    => $text('phone_number'),
            'role'            => $text('role'),
            'store_id'        => (int) ($_POST['store_id'] ?? 0),
            'contract_hours'  => (int) ($_POST['contract_hours'] ?? 16),
            'password'        => is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
            'password_confirm' => is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '',
        ];
    }

    /** The empty form, for a first visit. */
    private function emptyValues(): array
    {
        return [
            'first_name'       => '',
            'last_name'        => '',
            'email'            => '',
            'phone_number'     => '',
            'role'             => 'employee',
            'store_id'         => 0,
            'contract_hours'   => 16,
            'password'         => '',
            'password_confirm' => '',
        ];
    }

    /** sebi's rules, plus Fatima's password strength check. */
    private function validate(array $values): array
    {
        $errors = [];

        if ($values['first_name'] === '' || mb_strlen($values['first_name']) > 50) {
            $errors[] = 'First name is required (max 50 characters).';
        }

        if ($values['last_name'] === '' || mb_strlen($values['last_name']) > 50) {
            $errors[] = 'Last name is required (max 50 characters).';
        }

        if (! filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 100) {
            $errors[] = 'Enter a valid e-mail address (max 100 characters).';
        }

        if ($values['phone_number'] !== '' && ! preg_match('/^\+?[0-9 \-]{6,20}$/', $values['phone_number'])) {
            $errors[] = 'Enter a valid phone number (digits, spaces, dashes, optional +; max 20).';
        }

        if (! in_array($values['role'], ['employee', 'manager'], true)) {
            $errors[] = 'Choose a role.';
        }

        if ($this->stores->find($values['store_id']) === null) {
            $errors[] = 'Choose a store.';
        }

        if ($values['contract_hours'] < 1 || $values['contract_hours'] > 40) {
            $errors[] = 'Contracted hours must be between 1 and 40 a week.';
        }

        $strength = $this->accounts->validatePasswordStrength($values['password']);
        if (! $strength['valid']) {
            $errors[] = $strength['error'];
        }

        if ($values['password'] !== $values['password_confirm']) {
            $errors[] = 'The two passwords do not match.';
        }

        if ($errors === [] && $this->users->email_exists($values['email'])) {
            $errors[] = 'An account with that e-mail already exists.';
        }

        return $errors;
    }
}

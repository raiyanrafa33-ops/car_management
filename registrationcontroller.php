<?php
class RegisterController {
    private Customer $customer;

    public function __construct(mysqli $db) {
        $this->customer = new Customer($db);
    }

    public function handle(): array {
        $data = [
            'full_name' => post('full_name'),
            'username'  => post('username'),
            'email'     => post('email'),
            'phone'     => post('phone'),
        ];
        $errors = [];
        $success = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $pass = post('password');

            if (!preg_match('/^[\p{L}\p{M} .\'-]{3,100}$/u', $data['full_name'])) $errors[] = 'Enter your full name (at least 3 letters).';
            if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $data['username'])) $errors[] = 'Username: 4-30 letters, numbers or _.';
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150) $errors[] = 'Enter a valid email.';
            if (!preg_match('/^01[3-9][0-9]{8}$/', $data['phone'])) $errors[] = 'Enter an 11-digit mobile number.';
            if (strlen($pass) < 8) $errors[] = 'Password needs at least 8 characters.';
            if ($pass !== post('confirm')) $errors[] = 'Passwords do not match.';

            if (!$errors) {
                if ($this->customer->isTaken('username', $data['username'])) $errors[] = 'Username already taken.';
                if ($this->customer->isTaken('email', $data['email'])) $errors[] = 'Email already registered.';
            }
            if (!$errors) {
                $id = $this->customer->create($data + ['password' => $pass]);
                if ($id) {
                    login_user(['id' => $id, 'username' => $data['username']]);
                    $success = true;
                } else {
                    $errors[] = 'Username or email already exists.';
                }
            }
        }
        return ['data' => $data, 'errors' => $errors, 'success' => $success];
    }
}

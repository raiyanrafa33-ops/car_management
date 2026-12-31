<?php
require 'config.php';
require 'models/Customer.php';
require 'controllers/RegisterController.php';

$secret = 'car-management-secret-key-123';   // used to sign the cookie

// ---------- LOGOUT ----------
if (isset($_GET['logout'])) {
    setcookie('remember_me', '', time() - 3600, '/');   // delete cookie
    $_SESSION = [];                                     // clear session
    session_destroy();
    header('Location: register.php?login=1');
    exit;
}

// ---------- AUTO LOGIN FROM COOKIE ----------
if (empty($_SESSION['user_id']) && !empty($_COOKIE['remember_me']) && is_string($_COOKIE['remember_me'])) {
    $parts = explode('|', $_COOKIE['remember_me']);
    if (count($parts) === 3
        && (int)$parts[1] > time()
        && hash_equals(hash_hmac('sha256', $parts[0] . '|' . $parts[1], $secret), $parts[2])) {
        $id = (int)$parts[0];
        $st = $conn->prepare("SELECT id, username FROM customers WHERE id = ?");
        $st->bind_param("i", $id);
        $st->execute();
        if ($u = $st->get_result()->fetch_assoc()) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['id'];
            $_SESSION['username'] = $u['username'];
        }
    }
}

$mode = isset($_GET['login']) ? 'login' : 'register';
$errors = [];
$login = post('login');

// ---------- LOGIN FORM SUBMIT ----------
if ($mode === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $pass = post('password');
    $st = $conn->prepare("SELECT * FROM customers WHERE username = ? OR email = ? LIMIT 1");
    $st->bind_param("ss", $login, $login);
    $st->execute();
    $user = $st->get_result()->fetch_assoc();

    if (!$user || !password_verify($pass, $user['password'])) {
        $errors[] = 'Wrong username or password.';
    } else {
        // SESSION
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['username'] = $user['username'];

        // COOKIE (Remember me)
        if (post('remember') === '1') {
            $exp = time() + 60 * 60 * 24 * 30;
            $value = $user['id'] . '|' . $exp . '|' . hash_hmac('sha256', $user['id'] . '|' . $exp, $secret);
            setcookie('remember_me', $value, [
                'expires' => $exp, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax'
            ]);
        }
        header('Location: register.php?login=1');
        exit;
    }
}

// ---------- REGISTRATION ----------
$result = null;
if ($mode === 'register') {
    $result = (new RegisterController($conn))->handle();
}

$title = $mode === 'login' ? 'Login' : 'Create your account';
require 'header.php';

if ($mode === 'login'):
    if (!empty($_SESSION['user_id'])): ?>
      <p class="success">You are logged in. Your session is active.</p>
      <table class="specs">
        <tr><th>Username (from session)</th><td><?= e($_SESSION['username']) ?></td></tr>
        <tr><th>User ID (from session)</th><td><?= (int)$_SESSION['user_id'] ?></td></tr>
        <tr><th>Session ID (PHPSESSID cookie)</th><td><?= e(substr(session_id(), 0, 10)) ?>...</td></tr>
        <tr><th>"Remember me" cookie</th><td><?= !empty($_COOKIE['remember_me']) ? 'Active (stays logged in for 30 days)' : 'Not set (you log out when the browser closes)' ?></td></tr>
      </table>
      <p><a class="buy" href="register.php?logout=1">Logout</a></p>
    <?php else:
      show_errors($errors); ?>
      <div class="auth">
        <div class="auth-side">
          <h2>Welcome back</h2>
          <p>Log in to continue where you left off.</p>
          <ul>
            <li>Your account, always secure</li>
            <li>Stay logged in with Remember me</li>
            <li>Order cars in a few clicks</li>
          </ul>
        </div>
        <form method="post" action="register.php?login=1">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <label>Username or email <input name="login" value="<?= e($login) ?>" required></label>
          <label>Password <input type="password" name="password" required></label>
          <label><input type="checkbox" name="remember" value="1"> Remember me for 30 days</label>
          <button>Login</button>
          <p style="text-align:center;margin:16px 0 0">No account yet? <a href="register.php">Register here</a></p>
        </form>
      </div>
    <?php endif;
else:
    require 'views/register_view.php';
endif;

require 'footer.php';

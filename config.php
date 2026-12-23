<?php
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli("localhost", "root", "", "car_management");
$conn->set_charset("utf8mb4");

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

function e($v) { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function post($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; }
function check_csrf() {
    if (!hash_equals($_SESSION['csrf'], post('csrf'))) die('Session expired. Reload the page and try again.');
}
function show_errors($errors) {
    foreach ($errors as $m) echo '<p class="error">' . e($m) . '</p>';
}

function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}
function login_user(array $c): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$c['id'];
    $_SESSION['username'] = $c['username'];
}
function set_remember_cookie(string $value, int $expires): void {
    setcookie('remember', $value, [
        'expires' => $expires, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax'
    ]);
}

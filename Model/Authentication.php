<?php
require_once __DIR__ . "/Database.php";

function authenticateUser($usernameOrEmail, $password) {
    global $conn;
    $stmt = $conn->prepare(
        "SELECT id, full_name, username, email, password_hash, role, photo, status
         FROM users
         WHERE username = ? OR email = ?"
    );
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param("ss", $usernameOrEmail, $usernameOrEmail);
    if (!$stmt->execute()) {
        $stmt->close();
        return null;
    }
    $result = $stmt->get_result();
    $account = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if ($account && password_verify($password, $account["password_hash"])) {
        return $account;
    }
    return null;
}

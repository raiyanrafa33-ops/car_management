<?php
require_once __DIR__ . "/Database.php";

function authenticateUser($usernameOrEmail, $password) {
    global $conn;

    // 1. Check customers in users table
    $stmt = $conn->prepare(
        "SELECT id, full_name, username, email, password_hash, photo, status
         FROM users
         WHERE username = ? OR email = ?"
    );
    if ($stmt) {
        $stmt->bind_param("ss", $usernameOrEmail, $usernameOrEmail);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $account = $result ? $result->fetch_assoc() : null;
            $stmt->close();
            if ($account && password_verify($password, $account["password_hash"])) {
                $account["role"] = "customer";
                return $account;
            }
        } else {
            $stmt->close();
        }
    }

    // 2. Check admins in admins table
    $adminStmt = $conn->prepare(
        "SELECT id, display_name, username, email, password_hash
         FROM admins
         WHERE username = ? OR email = ?"
    );
    if ($adminStmt) {
        $adminStmt->bind_param("ss", $usernameOrEmail, $usernameOrEmail);
        if ($adminStmt->execute()) {
            $result = $adminStmt->get_result();
            $admin = $result ? $result->fetch_assoc() : null;
            $adminStmt->close();
            if ($admin && password_verify($password, $admin["password_hash"])) {
                return [
                    "id" => $admin["id"],
                    "full_name" => $admin["display_name"] ?: $admin["username"],
                    "username" => $admin["username"],
                    "email" => $admin["email"] ?? "",
                    "role" => "admin",
                    "photo" => "",
                    "status" => "Active"
                ];
            }
        } else {
            $adminStmt->close();
        }
    }

    return null;
}

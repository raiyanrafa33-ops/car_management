<?php
require_once __DIR__ . "/Database.php";

function matchingUserRecordExists($stmt) {
    if (!$stmt->execute()) {
        databaseError();
    }
    $result = $stmt->get_result();
    if (!$result) {
        databaseError();
    }
    $exists = $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

function usernameExists($username, $excludeId = 0) {
    global $conn;
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id <> ?");
    if (!$stmt) {
        databaseError();
    }
    $stmt->bind_param("si", $username, $excludeId);
    return matchingUserRecordExists($stmt);
}

function emailExists($email, $excludeId = 0) {
    global $conn;
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
    if (!$stmt) {
        databaseError();
    }
    $stmt->bind_param("si", $email, $excludeId);
    return matchingUserRecordExists($stmt);
}

function registerCustomer($fullName, $username, $email, $phone, $hash, $photo = "") {
    global $conn;
    $stmt = $conn->prepare(
        "INSERT INTO users (full_name, username, email, phone, password_hash, photo)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("ssssss", $fullName, $username, $email, $phone, $hash, $photo);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function getCustomerById($id) {
    global $conn;
    $stmt = $conn->prepare(
        "SELECT id, full_name, username, email, phone, nid_license, address, photo, role, status, created_at
         FROM users
         WHERE id = ?"
    );
    if (!$stmt) {
        databaseError();
    }
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        databaseError();
    }
    $result = $stmt->get_result();
    if (!$result) {
        databaseError();
    }
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user;
}

function getCustomerAuthById($id) {
    global $conn;
    $stmt = $conn->prepare(
        "SELECT id, email, password_hash, photo FROM users WHERE id = ?"
    );
    if (!$stmt) {
        databaseError();
    }
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        databaseError();
    }
    $result = $stmt->get_result();
    if (!$result) {
        databaseError();
    }
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row;
}

function updateCustomerProfile($id, $fullName, $phone, $nidLicense, $address, $photo) {
    global $conn;
    $stmt = $conn->prepare(
        "UPDATE users
         SET full_name = ?, phone = ?, nid_license = ?, address = ?, photo = ?
         WHERE id = ?"
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("sssssi", $fullName, $phone, $nidLicense, $address, $photo, $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function updateCustomerEmail($id, $newEmail) {
    global $conn;
    $stmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("si", $newEmail, $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function updateCustomerPassword($id, $newHash) {
    global $conn;
    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("si", $newHash, $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

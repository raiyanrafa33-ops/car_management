<?php
require_once __DIR__ . "/../auth.php";
requireLogin();
postOnly();
require_once __DIR__ . "/../Model/Customer.php";

$userId = (int) $_SESSION["LoggedInId"];
$authUser = getCustomerAuthById($userId);
if (!$authUser) {
    die("Account no longer exists.");
}

$currentPassword = $_POST["currentPassword"] ?? "";
$newPassword = $_POST["newPassword"] ?? "";
$confirmNewPassword = $_POST["confirmNewPassword"] ?? "";

$errors = [];

if (!is_string($currentPassword) || $currentPassword === "") {
    $errors["currentPassword"] = "Current password is required.";
} elseif (!password_verify($currentPassword, $authUser["password_hash"])) {
    $errors["currentPassword"] = "Current password is incorrect.";
}

if (!is_string($newPassword) || strlen($newPassword) < 6 || strlen($newPassword) > 72 || strpos($newPassword, "\0") !== false) {
    $errors["newPassword"] = "Use 6-72 characters for the new password.";
} elseif ($currentPassword !== "" && $newPassword === $currentPassword) {
    $errors["newPassword"] = "New password must be different from your current password.";
}

if ($confirmNewPassword !== $newPassword) {
    $errors["confirmNewPassword"] = "Passwords do not match.";
}

if (empty($errors)) {
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    if (updateCustomerPassword($userId, $newHash)) {
        session_regenerate_id(true);
        $_SESSION["DashboardMessage"] = "Password changed successfully.";
        header("Location: ../View/customer_dashboard.php#profile");
        exit;
    }
    $errors["Form"] = "Could not update password.";
}

$_SESSION["PasswordErrors"] = $errors;
header("Location: ../View/customer_dashboard.php#change-password");
exit;

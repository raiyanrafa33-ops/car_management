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

$newEmail = textInput($_POST, "newEmail");
$confirmEmail = textInput($_POST, "confirmEmail");
$currentPassword = $_POST["currentPassword"] ?? "";

$errors = [];

if ($newEmail === "") {
    $errors["newEmail"] = "New email is required.";
} elseif (strlen($newEmail) > 254 || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
    $errors["newEmail"] = "Invalid email address.";
} elseif (strcasecmp($newEmail, $authUser["email"]) === 0) {
    $errors["newEmail"] = "New email must differ from your current email.";
} elseif (emailExists($newEmail, $userId)) {
    $errors["newEmail"] = "Email is already in use.";
}

if ($confirmEmail !== $newEmail) {
    $errors["confirmEmail"] = "Email addresses do not match.";
}

if (!is_string($currentPassword) || $currentPassword === "") {
    $errors["currentPassword"] = "Current password is required to change email.";
} elseif (!password_verify($currentPassword, $authUser["password_hash"])) {
    $errors["currentPassword"] = "Current password is incorrect.";
}

if (empty($errors)) {
    if (updateCustomerEmail($userId, $newEmail)) {
        $_SESSION["DashboardMessage"] = "Email updated to " . $newEmail . ".";
        header("Location: ../View/customer_dashboard.php#profile");
        exit;
    }
    $errors["Form"] = "Could not update email.";
}

$_SESSION["EmailErrors"] = $errors;
$_SESSION["EmailOld"] = [
    "newEmail" => $newEmail,
    "confirmEmail" => $confirmEmail,
];
header("Location: ../View/customer_dashboard.php#change-email");
exit;

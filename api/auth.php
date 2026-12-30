<?php
// Login / Signup / Logout request ekhane ashe
header("Content-Type: application/json");
require_once __DIR__ . "/../controllers/AuthController.php";

$controller = new AuthController();
$action = isset($_GET["action"]) ? $_GET["action"] : "status";

if ($action == "signup") {
    $controller->signup();
} elseif ($action == "login") {
    $controller->login();
} elseif ($action == "logout") {
    $controller->logout();
} elseif ($action == "status") {
    $controller->status();
}
?>

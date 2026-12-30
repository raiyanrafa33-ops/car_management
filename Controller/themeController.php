<?php
require_once __DIR__ . "/../auth.php";
requireLogin();
postOnly();

$theme = textInput($_POST, "theme");
if (!in_array($theme, ["light", "dark"], true)) {
    $theme = "light";
}

setcookie("CarSphereTheme", $theme, [
    "expires" => time() + 86400 * 7,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);

header("Location: ../View/customer_dashboard.php");
exit;

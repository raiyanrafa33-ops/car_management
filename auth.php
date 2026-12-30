<?php
session_name("CarSphereSession");
session_set_cookie_params([
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

function csrfToken() {
    if (!isset($_SESSION["CsrfToken"])) {
        $_SESSION["CsrfToken"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["CsrfToken"];
}

function checkCsrf() {
    $token = $_POST["csrf"] ?? "";
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die("Invalid form request. Reload the page and try again.");
    }
}

function requireLogin() {
    if (!isset($_SESSION["LoggedInId"])) {
        header("Location: ../View/login.php");
        exit;
    }
    header("Cache-Control: no-store");
}

function requireAdmin() {
    requireLogin();
    if (($_SESSION["Role"] ?? "") !== "admin") {
        http_response_code(403);
        die("Access denied.");
    }
}

function postOnly() {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        exit("POST required.");
    }
    checkCsrf();
}

function textInput($source, $key) {
    $value = $source[$key] ?? "";
    return is_string($value) ? trim($value) : "";
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function getTheme() {
    $theme = $_COOKIE["CarSphereTheme"] ?? "light";
    return in_array($theme, ["light", "dark"], true) ? $theme : "light";
}

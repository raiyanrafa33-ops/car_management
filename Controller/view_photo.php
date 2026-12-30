<?php
require_once __DIR__ . "/../auth.php";
requireLogin();
require_once __DIR__ . "/../Model/Customer.php";

$userId = (int) $_SESSION["LoggedInId"];
$user = getCustomerById($userId);

$fallback = __DIR__ . "/../assets/media/User_Icon.png";
$fileToServe = $fallback;

if ($user && !empty($user["photo"]) && preg_match("/^[a-f0-9]{32}\.(jpg|png)$/", $user["photo"])) {
    $candidate = __DIR__ . "/../uploads/" . $user["photo"];
    if (is_file($candidate)) {
        $fileToServe = $candidate;
    }
}

$mime = mime_content_type($fileToServe);
if (!in_array($mime, ["image/jpeg", "image/png"], true)) {
    $fileToServe = $fallback;
    $mime = "image/png";
}

header("Content-Type: " . $mime);
header("Cache-Control: no-store");
readfile($fileToServe);
exit;

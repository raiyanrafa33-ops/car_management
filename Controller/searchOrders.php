<?php
require_once __DIR__ . "/../auth.php";
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

if (!isset($_SESSION["LoggedInId"])) {
    http_response_code(403);
    echo json_encode(["error" => "Access denied."]);
    exit;
}

require_once __DIR__ . "/../Model/CustomerOrder.php";

$userId = (int) $_SESSION["LoggedInId"];
$q = textInput($_GET, "q");
$orders = getOrdersByUser($userId, $q);

echo json_encode($orders);

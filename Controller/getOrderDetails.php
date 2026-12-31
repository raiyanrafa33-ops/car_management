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
$orderId = (int) ($_GET["id"] ?? 0);

if ($orderId <= 0) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid order ID."]);
    exit;
}

$order = getOrderByIdForUser($orderId, $userId);
if (!$order) {
    http_response_code(404);
    echo json_encode(["error" => "Order not found."]);
    exit;
}

echo json_encode($order);

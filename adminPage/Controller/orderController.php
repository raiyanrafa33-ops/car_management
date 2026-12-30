<?php
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../Model/db.php";
require_once __DIR__ . "/../Model/Order.php";

$orderModel = new Order($pdo);

// GET: send every order as JSON
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    sendJson($orderModel->all());
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendJson(["ok" => false, "error" => "Method not allowed."], 405);
}

// POST: change the status of one order
$orderId = (int) ($_POST["orderId"] ?? 0);
$status = $_POST["status"] ?? "";

if ($orderId <= 0) {
    sendJson(["ok" => false, "error" => "Order id is required."], 400);
}

if(!$orderModel->updateStatus($orderId,$status)) sendJson(["ok"=>false,"error"=>"Refresh orders first."],409);
sendJson(["ok"=>true]);

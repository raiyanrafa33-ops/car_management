<?php
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../Model/db.php";
require_once __DIR__ . "/../Model/Customer.php";

// The admin can only read customers; customers register themselves.
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    sendJson(["ok" => false, "error" => "Method not allowed."], 405);
}

$customerModel = new Customer($pdo);
sendJson($customerModel->all());

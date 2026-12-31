<?php
// One file holds the connection. Every Controller gets it with require_once.
$dsn = "mysql:host=localhost;dbname=carsphere_merged;charset=utf8mb4";
$user = "root";   // XAMPP default
$pass = "";       // XAMPP default: no password

try {
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Our Controllers answer with JSON, so the error is JSON too.
    http_response_code(500);
    header("Content-Type: application/json");
    echo json_encode(["ok" => false, "error" => "Database connection failed."]);
    exit;
}

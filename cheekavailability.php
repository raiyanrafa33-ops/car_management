<?php
require 'config.php';
require 'models/Customer.php';
header('Content-Type: application/json');

$field = isset($_GET['field']) && is_string($_GET['field']) ? $_GET['field'] : '';
$value = isset($_GET['value']) && is_string($_GET['value']) ? trim($_GET['value']) : '';

if (!in_array($field, ['username', 'email'], true) || $value === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}
echo json_encode(['available' => !(new Customer($conn))->isTaken($field, $value)]);

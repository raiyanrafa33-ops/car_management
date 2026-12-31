<?php
mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli("localhost", "root", "", "carsphere_merged");
if ($conn->connect_error) {
    http_response_code(500);
    die("Database connection failed.");
}
$conn->set_charset("utf8mb4");

function databaseError() {
    http_response_code(500);
    die("Database operation failed.");
}

<?php
// JS (AJAX) shob request ekhane ashe. action dekhe Controller er function call kore.
header("Content-Type: application/json");
require_once __DIR__ . "/../controllers/CarController.php";

$controller = new CarController();
$action = isset($_GET["action"]) ? $_GET["action"] : "list";

if ($action == "list") {
    $controller->listCars();
} elseif ($action == "details") {
    $controller->details();
} elseif ($action == "lastViewed") {
    $controller->lastViewed();
} elseif ($action == "buy") {
    $controller->buy();
} elseif ($action == "selected") {
    $controller->selected();
}
?>

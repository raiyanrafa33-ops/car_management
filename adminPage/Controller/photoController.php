<?php
require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/../Model/db.php";
require_once __DIR__ . "/../Model/Car.php";

session_write_close();
$carModel = new Car($pdo);
$data = $carModel->photo((int) ($_GET["id"] ?? 0));
$info = $data ? @getimagesizefromstring($data) : false;
if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
    sendJson(["ok" => false, "error" => "Photo not found."], 404);
}
header("Cache-Control: private, no-store");
header("Content-Type: " . $info["mime"]);
echo $data;

<?php
require_once __DIR__ . "/auth.php";          // session guard + helpers
require_once __DIR__ . "/../Model/db.php";
require_once __DIR__ . "/../Model/Car.php";

$carModel = new Car($pdo);

// GET: send every car as JSON
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    sendJson($carModel->all());
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendJson(["ok" => false, "error" => "Method not allowed."], 405);
}

$action = $_POST["action"] ?? "";
$carId = (int) ($_POST["carId"] ?? 0);


// ------------------------------------------------------------------
// Delete a car
// ------------------------------------------------------------------
if($carId>0){
    $check=$pdo->prepare("SELECT order_status FROM orders WHERE car_id=? ORDER BY id DESC LIMIT 1");
    $check->execute([$carId]); $state=$check->fetchColumn();
    if($state && ($action==="delete" || ($state!=="Cancelled" && ($_POST["availability"]??"")!==($state==="Delivered"?"Sold":"Reserved"))))
        sendJson(["ok"=>false,"error"=>"This car has order history. Manage its status under Orders."],409);
}
if ($action === "delete") {
    $car = $carModel->find($carId);

    if ($car === null) {
        sendJson(["ok" => false, "error" => "Car not found."], 404);
    }

    $carModel->delete($carId);

    sendJson(["ok" => true, "message" => "Car deleted."]);
}

// ------------------------------------------------------------------
// Change availability (Available / Reserved / Sold)
// ------------------------------------------------------------------
if ($action === "status") {
    $availability = $_POST["availability"] ?? "";

    if (!in_array($availability, ["Available", "Reserved", "Sold"], true)) {
        sendJson(["ok" => false, "error" => "Select a valid availability."], 400);
    }

    if ($carModel->find($carId) === null) {
        sendJson(["ok" => false, "error" => "Car not found."], 404);
    }

    $carModel->updateAvailability($carId, $availability);
    sendJson(["ok" => true]);
}

if ($action !== "save") {
    sendJson(["ok" => false, "error" => "Unknown action."], 400);
}

// ------------------------------------------------------------------
// Add a new car (carId = 0) or update a car (carId > 0)
// ------------------------------------------------------------------
$carName = trim($_POST["carName"] ?? "");
$brand = trim($_POST["brand"] ?? "");
$priceText = trim($_POST["price"] ?? "");
$availability = $_POST["availability"] ?? "";
$description = trim($_POST["description"] ?? "");
$errors = [];

// Car name validation
if ($carName === "") {
    $errors["carName"] = "Car name is required.";
} elseif (strlen($carName) > 100) {
    $errors["carName"] = "Car name can have at most 100 characters.";
} elseif (!preg_match("/^[\p{L}0-9 .'-]+$/u", $carName)) {
    $errors["carName"] = "Car name: only letters, numbers, spaces, . ' and - allowed.";
}

// Brand validation
if ($brand === "") {
    $errors["brand"] = "Brand is required.";
} elseif (strlen($brand) > 100) {
    $errors["brand"] = "Brand can have at most 100 characters.";
} elseif (!preg_match("/^[\p{L} '-]+$/u", $brand)) {
    $errors["brand"] = "Brand: only letters, spaces, ' and - allowed.";
}

// Price validation: a whole number above 0
$price = filter_var($priceText, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if ($price === false) {
    $errors["price"] = "Enter a valid price (a whole number above 0).";
}

// Availability validation
if (!in_array($availability, ["Available", "Reserved", "Sold"], true)) {
    $errors["availability"] = "Select a valid availability.";
}

// Description validation (optional)
if (strlen($description) > 255) {
    $errors["description"] = "Description can have at most 255 characters.";
}

// When editing, the car must exist
$oldCar = null;
if ($carId !== 0) {
    $oldCar = $carModel->find($carId);

    if ($oldCar === null) {
        sendJson(["ok" => false, "error" => "Car not found."], 404);
    }
}

// A missing file keeps the existing photo on edit (COALESCE in Car.php).
$photo = null;
$file = $_FILES["carPhoto"] ?? null;
if ($file !== null && $file["error"] !== UPLOAD_ERR_NO_FILE) {
    if (in_array($file["error"], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        || $file["size"] > 2 * 1024 * 1024) {
        $errors["carPhoto"] = "Maximum size is 2 MB.";
    } elseif ($file["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"])) {
        $errors["carPhoto"] = "Upload failed.";
    } else {
        $info = @getimagesize($file["tmp_name"]);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            $errors["carPhoto"] = "Only JPG or PNG allowed.";
        } else {
            $photo = file_get_contents($file["tmp_name"]);
            if ($photo === false) {
                $errors["carPhoto"] = "Could not read the photo.";
            }
        }
    }
}

if (!empty($errors)) {
    sendJson(["ok" => false, "errors" => $errors], 400);
}

if ($carId === 0) {
    $newId = $carModel->create($carName, $brand, $price, $availability, $description, $photo);
    sendJson(["ok" => true, "id" => $newId, "message" => "New car added successfully."], 201);
}

$carModel->update($carId, $carName, $brand, $price, $availability, $description, $photo);
sendJson(["ok" => true, "id" => $carId, "message" => "Car details updated successfully."]);

<?php
require_once __DIR__ . "/../auth.php";
requireLogin();
postOnly();
require_once __DIR__ . "/../Model/CustomerOrder.php";

$userId = (int) $_SESSION["LoggedInId"];
$carId = (int) ($_POST["carId"] ?? 0);
$deliveryDate = textInput($_POST, "deliveryDate");
$deliveryAddress = textInput($_POST, "deliveryAddress");
$paymentMethod = textInput($_POST, "paymentMethod");
$agree = isset($_POST["agree"]) && $_POST["agree"] === "1";

$allowedPayments = ["Cash on Delivery", "Bank Transfer", "Credit / Debit Card", "Mobile Banking"];
$errors = [];

$car = $carId > 0 ? getCarById($carId) : null;
if (!$car) {
    $errors["carId"] = "Select a valid vehicle.";
}

if ($deliveryDate === "") {
    $errors["deliveryDate"] = "Select a delivery date.";
} else {
    $parsedDate = strtotime($deliveryDate);
    $today = strtotime(date("Y-m-d"));
    if ($parsedDate === false || $parsedDate < $today) {
        $errors["deliveryDate"] = "Delivery date cannot be in the past.";
    }
}

if ($deliveryAddress === "") {
    $errors["deliveryAddress"] = "Delivery address is required.";
} elseif (strlen($deliveryAddress) > 255) {
    $errors["deliveryAddress"] = "Delivery address is too long.";
}

if (!in_array($paymentMethod, $allowedPayments, true)) {
    $errors["paymentMethod"] = "Select a valid payment method.";
}

if (!$agree) {
    $errors["agree"] = "You must agree to the terms and conditions.";
}

if (empty($errors) && $car) {
    // Always calculate pricing on the server, never trust browser prices
    $unitPrice = (float) $car["price"];
    $taxAmount = round($unitPrice * 0.05, 2);
    $totalAmount = $unitPrice + $taxAmount;
    $paymentStatus = ($paymentMethod === "Cash on Delivery") ? "Pending" : "Paid";
    $transactionRef = "TXN-" . date("Y") . "-" . random_int(10000, 99999);

    $created = createCustomerOrder(
        $userId,
        (int) $car["id"],
        $car["model_name"],
        $unitPrice,
        $taxAmount,
        $totalAmount,
        $deliveryDate,
        $deliveryAddress,
        $paymentMethod,
        $paymentStatus,
        $transactionRef
    );

    if ($created) {
        $_SESSION["DashboardMessage"] = "Order " . $created["order_code"] . " placed successfully (" . $paymentStatus . ").";
        header("Location: ../View/customer_dashboard.php?order_id=" . $created["id"] . "#order-details");
        exit;
    }
    $errors["Form"] = "Could not save your order. Please try again.";
}

$_SESSION["CheckoutErrors"] = $errors;
$_SESSION["CheckoutOld"] = [
    "carId" => $carId,
    "deliveryDate" => $deliveryDate,
    "deliveryAddress" => $deliveryAddress,
    "paymentMethod" => $paymentMethod,
    "agree" => $agree,
];
header("Location: ../View/customer_dashboard.php#checkout");
exit;

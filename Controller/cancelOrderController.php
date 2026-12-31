<?php
require_once __DIR__ . "/../auth.php";
requireLogin();
postOnly();
require_once __DIR__ . "/../Model/CustomerOrder.php";

$userId = (int) $_SESSION["LoggedInId"];
$orderId = (int) ($_POST["orderId"] ?? 0);
$cancelReason = textInput($_POST, "cancelReason");
$confirmCancel = isset($_POST["confirmCancel"]) && $_POST["confirmCancel"] === "1";

$errors = [];
$order = $orderId > 0 ? getOrderByIdForUser($orderId, $userId) : null;

if (!$order) {
    $errors["orderId"] = "Select a valid order.";
} elseif (!in_array($order["order_status"], ["Pending", "Confirmed"], true)) {
    $errors["orderId"] = "Only Pending or Confirmed orders can be cancelled.";
}

if ($cancelReason === "") {
    $errors["cancelReason"] = "Please provide a reason for cancellation.";
} elseif (strlen($cancelReason) < 5 || strlen($cancelReason) > 500) {
    $errors["cancelReason"] = "Reason must be between 5 and 500 characters.";
}

if (!$confirmCancel) {
    $errors["confirmCancel"] = "Confirm that you want to request cancellation.";
}

if (empty($errors)) {
    if (requestOrderCancellation($orderId, $userId, $cancelReason)) {
        $_SESSION["DashboardMessage"] = "Cancellation request submitted for " . $order["order_code"] . ".";
        header("Location: ../View/customer_dashboard.php?order_id=" . $orderId . "#order-details");
        exit;
    }
    $errors["Form"] = "Could not submit cancellation request.";
}

$_SESSION["CancelErrors"] = $errors;
$_SESSION["CancelOld"] = [
    "orderId" => $orderId,
    "cancelReason" => $cancelReason,
    "confirmCancel" => $confirmCancel,
];
header("Location: ../View/customer_dashboard.php#cancel-order");
exit;

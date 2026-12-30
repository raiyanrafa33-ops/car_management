<?php
require_once __DIR__ . "/../auth.php";
requireLogin();
postOnly();
require_once __DIR__ . "/../Model/CustomerOrder.php";

$userId = (int) $_SESSION["LoggedInId"];
$orderId = (int) ($_POST["orderId"] ?? 0);

if ($orderId <= 0) {
    $_SESSION["DashboardError"] = "Invalid order selected.";
    header("Location: ../View/customer_dashboard.php#orders");
    exit;
}

if (markOrderPaidForUser($orderId, $userId)) {
    $_SESSION["DashboardMessage"] = "Simulated payment completed successfully.";
} else {
    $_SESSION["DashboardError"] = "Unable to complete payment for this order.";
}

header("Location: ../View/customer_dashboard.php?order_id=" . $orderId . "#order-details");
exit;

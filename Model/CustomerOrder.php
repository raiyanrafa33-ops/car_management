<?php
require_once __DIR__ . "/Database.php";

function getAllAvailableCars() {
    global $conn;
    $result = $conn->query(
        "SELECT id, model_name, engine, power, top_speed, seats, price, image
         FROM cars
         WHERE available = 1
         ORDER BY id"
    );
    if (!$result) {
        databaseError();
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getCarById($carId) {
    global $conn;
    $stmt = $conn->prepare(
        "SELECT id, model_name, engine, power, top_speed, seats, price, image
         FROM cars
         WHERE id = ? AND available = 1"
    );
    if (!$stmt) {
        databaseError();
    }
    $stmt->bind_param("i", $carId);
    if (!$stmt->execute()) {
        databaseError();
    }
    $result = $stmt->get_result();
    $car = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $car;
}

function getCarByModelName($modelName) {
    global $conn;
    $stmt = $conn->prepare(
        "SELECT id, model_name, engine, power, top_speed, seats, price, image
         FROM cars
         WHERE model_name = ? AND available = 1"
    );
    if (!$stmt) {
        databaseError();
    }
    $stmt->bind_param("s", $modelName);
    if (!$stmt->execute()) {
        databaseError();
    }
    $result = $stmt->get_result();
    $car = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $car;
}

function getOrdersByUser($userId, $search = "") {
    global $conn;
    if ($search === "") {
        $stmt = $conn->prepare(
            "SELECT id, order_code, car_id, car_model, unit_price, tax_amount, total_amount,
                    delivery_date, delivery_address, payment_method, payment_status,
                    transaction_ref, order_status, cancel_reason, created_at
             FROM orders
             WHERE user_id = ?
             ORDER BY id DESC"
        );
        if (!$stmt) {
            databaseError();
        }
        $stmt->bind_param("i", $userId);
    } else {
        $pattern = "%" . $search . "%";
        $stmt = $conn->prepare(
            "SELECT id, order_code, car_id, car_model, unit_price, tax_amount, total_amount,
                    delivery_date, delivery_address, payment_method, payment_status,
                    transaction_ref, order_status, cancel_reason, created_at
             FROM orders
             WHERE user_id = ?
               AND (order_code LIKE ? OR car_model LIKE ? OR order_status LIKE ? OR payment_status LIKE ?)
             ORDER BY id DESC"
        );
        if (!$stmt) {
            databaseError();
        }
        $stmt->bind_param("issss", $userId, $pattern, $pattern, $pattern, $pattern);
    }

    if (!$stmt->execute()) {
        databaseError();
    }
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

function getOrderByIdForUser($orderId, $userId) {
    global $conn;
    $stmt = $conn->prepare(
        "SELECT o.id, o.order_code, o.user_id, o.car_id, o.car_model, o.unit_price,
                o.tax_amount, o.total_amount, o.delivery_date, o.delivery_address,
                o.payment_method, o.payment_status, o.transaction_ref, o.order_status,
                o.cancel_reason, o.created_at,
                c.engine, c.power, c.top_speed, c.seats, c.image
         FROM orders o
         LEFT JOIN cars c ON o.car_id = c.id
         WHERE o.id = ? AND o.user_id = ?"
    );
    if (!$stmt) {
        databaseError();
    }
    $stmt->bind_param("ii", $orderId, $userId);
    if (!$stmt->execute()) {
        databaseError();
    }
    $result = $stmt->get_result();
    $order = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $order;
}

function getOrderByCodeForUser($orderCode, $userId) {
    global $conn;
    $stmt = $conn->prepare(
        "SELECT id, order_code, car_model, total_amount, delivery_date, order_status
         FROM orders
         WHERE order_code = ? AND user_id = ?"
    );
    if (!$stmt) {
        databaseError();
    }
    $stmt->bind_param("si", $orderCode, $userId);
    if (!$stmt->execute()) {
        databaseError();
    }
    $result = $stmt->get_result();
    $order = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $order;
}

function createCustomerOrder(
    $userId,
    $carId,
    $carModel,
    $unitPrice,
    $taxAmount,
    $totalAmount,
    $deliveryDate,
    $deliveryAddress,
    $paymentMethod,
    $paymentStatus,
    $transactionRef
) {
    global $conn;
    $orderCode = "ORD-" . random_int(1000, 9999);
    $orderStatus = ($paymentStatus === "Paid") ? "Confirmed" : "Pending";

    $stmt = $conn->prepare(
        "INSERT INTO orders
         (order_code, user_id, car_id, car_model, unit_price, tax_amount, total_amount,
          delivery_date, delivery_address, payment_method, payment_status, transaction_ref, order_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param(
        "siisdddssssss",
        $orderCode,
        $userId,
        $carId,
        $carModel,
        $unitPrice,
        $taxAmount,
        $totalAmount,
        $deliveryDate,
        $deliveryAddress,
        $paymentMethod,
        $paymentStatus,
        $transactionRef,
        $orderStatus
    );
    $ok = $stmt->execute();
    $newId = $ok ? (int) $conn->insert_id : 0;
    $stmt->close();

    return $ok ? ["id" => $newId, "order_code" => $orderCode] : false;
}

function markOrderPaidForUser($orderId, $userId) {
    global $conn;
    $order = getOrderByIdForUser($orderId, $userId);
    if (!$order) {
        return false;
    }
    if (in_array($order["order_status"], ["Cancelled", "Cancellation Requested"], true)) {
        return false;
    }
    $newStatus = ($order["order_status"] === "Pending") ? "Confirmed" : $order["order_status"];
    $txRef = $order["transaction_ref"] !== "" ? $order["transaction_ref"] : "TXN-" . date("Y") . "-" . random_int(10000, 99999);

    $stmt = $conn->prepare(
        "UPDATE orders
         SET payment_status = 'Paid', order_status = ?, transaction_ref = ?
         WHERE id = ? AND user_id = ?"
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("ssii", $newStatus, $txRef, $orderId, $userId);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function requestOrderCancellation($orderId, $userId, $reason) {
    global $conn;
    $order = getOrderByIdForUser($orderId, $userId);
    if (!$order) {
        return false;
    }
    if (!in_array($order["order_status"], ["Pending", "Confirmed"], true)) {
        return false;
    }
    $newPaymentStatus = ($order["payment_status"] === "Paid") ? "Refund Pending" : "Cancelled";

    $stmt = $conn->prepare(
        "UPDATE orders
         SET order_status = 'Cancellation Requested', payment_status = ?, cancel_reason = ?
         WHERE id = ? AND user_id = ?"
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("ssii", $newPaymentStatus, $reason, $orderId, $userId);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

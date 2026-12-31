<?php
require_once __DIR__ . "/../auth.php";
requireLogin();
require_once __DIR__ . "/../Model/Customer.php";
require_once __DIR__ . "/../Model/CustomerOrder.php";

$userId = (int) $_SESSION["LoggedInId"];
$customer = getCustomerById($userId);
if (!$customer) {
    die("Account no longer exists. Please log out and register again.");
}

// Page-visit session counter (from course session lab)
if (!isset($_SESSION["DashboardVisits"])) {
    $_SESSION["DashboardVisits"] = 0;
}
$_SESSION["DashboardVisits"] = $_SESSION["DashboardVisits"] + 1;

$theme = getTheme();
$cars = getAllAvailableCars();

$orderSearch = textInput($_GET, "order_search");
$orders = getOrdersByUser($userId, $orderSearch);

$selectedOrderId = (int) ($_GET["order_id"] ?? ($orders[0]["id"] ?? 0));
$selectedOrder = $selectedOrderId > 0 ? getOrderByIdForUser($selectedOrderId, $userId) : null;

// Session flash messages & form error state (consumed once)
$dashboardMessage = $_SESSION["DashboardMessage"] ?? "";
$dashboardError = $_SESSION["DashboardError"] ?? "";

$profileErrors = $_SESSION["ProfileErrors"] ?? [];
$profileOld = $_SESSION["ProfileOld"] ?? [];

$emailErrors = $_SESSION["EmailErrors"] ?? [];
$emailOld = $_SESSION["EmailOld"] ?? [];

$passwordErrors = $_SESSION["PasswordErrors"] ?? [];

$checkoutErrors = $_SESSION["CheckoutErrors"] ?? [];
$checkoutOld = $_SESSION["CheckoutOld"] ?? [];

$cancelErrors = $_SESSION["CancelErrors"] ?? [];
$cancelOld = $_SESSION["CancelOld"] ?? [];

unset(
    $_SESSION["DashboardMessage"],
    $_SESSION["DashboardError"],
    $_SESSION["ProfileErrors"],
    $_SESSION["ProfileOld"],
    $_SESSION["EmailErrors"],
    $_SESSION["EmailOld"],
    $_SESSION["PasswordErrors"],
    $_SESSION["CheckoutErrors"],
    $_SESSION["CheckoutOld"],
    $_SESSION["CancelErrors"],
    $_SESSION["CancelOld"]
);

// Counts & cancellable orders
$activeOrdersCount = 0;
$cancellableOrders = [];
foreach ($orders as $ord) {
    if (in_array($ord["order_status"], ["Pending", "Confirmed", "In Transit"], true)) {
        $activeOrdersCount++;
    }
    if (in_array($ord["order_status"], ["Pending", "Confirmed"], true)) {
        $cancellableOrders[] = $ord;
    }
}

$selectedCarId = (int) ($checkoutOld["carId"] ?? ($cars[0]["id"] ?? 0));
$selectedPayment = $checkoutOld["paymentMethod"] ?? "Bank Transfer";
$selectedDeliveryDate = $checkoutOld["deliveryDate"] ?? date("Y-m-d", strtotime("+5 days"));
$selectedDeliveryAddress = $checkoutOld["deliveryAddress"] ?? ($customer["address"] ?: "Uttara, Dhaka");
$selectedCheckoutAgree = !empty($checkoutOld["agree"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CarSphere - Customer Dashboard</title>
    <link rel="icon" href="../assets/media/logo.png">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script src="../assets/js/dashboard.js" defer></script>
</head>
<body class="<?= $theme === "dark" ? "theme-dark" : "theme-light" ?>">

    <nav>
        <h2>Welcome to CarSphere</h2>
        <div class="nav-right">
            <ul>
                <li><a href="customer_dashboard.php" class="active">Dashboard</a></li>
                <li><a href="home.php">Home</a></li>
                <li><a href="cars.php">Cars</a></li>
                <li><a href="order.php">Order</a></li>
                <li><a href="contract.php">Contract</a></li>
                <li><a href="contacts.php">Contacts</a></li>
            </ul>
            <div class="profile">
                <img id="navAvatar" src="../Controller/view_photo.php?v=<?= time() ?>" alt="Profile">
                <div id="cueCard" class="cue-card">
                    <p><b><?= e($customer["full_name"]) ?></b></p>
                    <p><?= e($customer["email"]) ?></p>
                    <p class="small-muted"><?= e($customer["status"]) ?></p>
                    <form action="../Controller/logoutController.php" method="post">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <button id="logoutBtn" type="submit">Sign Out</button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <!-- Sticky section jump menu for one scrollable dashboard -->
    <div class="subnav">
        <a href="#profile">My Profile</a>
        <a href="#edit-profile">Edit Profile</a>
        <a href="#change-email">Change Email</a>
        <a href="#change-password">Change Password</a>
        <a href="#available-cars">Available Cars</a>
        <a href="#orders">My Orders</a>
        <a href="#order-details">Order Details</a>
        <a href="#order-tracking">Order Tracking</a>
        <a href="#checkout">Checkout &amp; Place Order</a>
        <a href="#cancel-order">Cancel Request</a>
    </div>

    <div class="container">

        <!-- Dashboard Overview & Alerts -->
        <section class="card overview-card">
            <div class="overview-top">
                <div>
                    <h1>Customer Dashboard</h1>
                    <p>Logged in as <b><?= e($customer["full_name"]) ?></b> (@<?= e($customer["username"]) ?>)</p>
                </div>
                <div class="overview-tools">
                    <form action="../Controller/themeController.php" method="post" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="theme" value="<?= $theme === "dark" ? "light" : "dark" ?>">
                        <button type="submit" class="btn-secondary">
                            Switch to <?= $theme === "dark" ? "Light" : "Dark" ?> Mode
                        </button>
                    </form>
                    <form action="../Controller/resetVisitsController.php" method="post" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <button type="submit" class="btn-secondary">Reset Visits</button>
                    </form>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-box">
                    <span class="stat-label">Account Status</span>
                    <strong><?= e($customer["status"]) ?></strong>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Total Orders</span>
                    <strong><?= count($orders) ?></strong>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Active Orders</span>
                    <strong><?= $activeOrdersCount ?></strong>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Dashboard Visits</span>
                    <strong><?= (int) $_SESSION["DashboardVisits"] ?></strong>
                </div>
            </div>

            <?php if ($dashboardMessage !== ""): ?>
                <div class="alert alert-success"><?= e($dashboardMessage) ?></div>
            <?php endif; ?>
            <?php if ($dashboardError !== ""): ?>
                <div class="alert alert-error"><?= e($dashboardError) ?></div>
            <?php endif; ?>
        </section>

        <!-- 1. MY PROFILE -->
        <section id="profile" class="card">
            <h2>1. My Profile</h2>
            <div class="profile-summary">
                <img class="profile-photo-lg" src="../Controller/view_photo.php?v=<?= time() ?>" alt="Customer Photo">
                <table class="details-table">
                    <tr>
                        <th>Full Name</th>
                        <td><?= e($customer["full_name"]) ?></td>
                        <th>Username</th>
                        <td><?= e($customer["username"]) ?></td>
                    </tr>
                    <tr>
                        <th>Email</th>
                        <td><?= e($customer["email"]) ?></td>
                        <th>Phone</th>
                        <td><?= e($customer["phone"]) ?></td>
                    </tr>
                    <tr>
                        <th>NID / License</th>
                        <td><?= e($customer["nid_license"] ?: "Not provided") ?></td>
                        <th>Address</th>
                        <td><?= e($customer["address"] ?: "Not provided") ?></td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td><?= e($customer["status"]) ?></td>
                        <th>Member Since</th>
                        <td><?= e($customer["created_at"]) ?></td>
                    </tr>
                </table>
            </div>
        </section>

        <!-- 2. EDIT PROFILE -->
        <section id="edit-profile" class="card">
            <h2>2. Edit Profile</h2>
            <p id="jsProfileErrors" class="error-text"></p>
            <p class="error-text"><?= e($profileErrors["Form"] ?? "") ?></p>

            <form action="../Controller/updateProfileController.php" method="post"
                  enctype="multipart/form-data" onsubmit="return validateProfileForm()" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="profileFullName">Full Name *</label>
                        <input type="text" id="profileFullName" name="fullName" maxlength="100"
                               value="<?= e($profileOld["fullName"] ?? $customer["full_name"]) ?>">
                        <span class="error-text"><?= e($profileErrors["fullName"] ?? "") ?></span>
                    </div>

                    <div class="form-group">
                        <label for="profilePhone">Phone (11 digits) *</label>
                        <input type="text" id="profilePhone" name="phone" maxlength="20"
                               value="<?= e($profileOld["phone"] ?? $customer["phone"]) ?>">
                        <span class="error-text"><?= e($profileErrors["phone"] ?? "") ?></span>
                    </div>

                    <div class="form-group">
                        <label for="profileNid">NID / Driving License</label>
                        <input type="text" id="profileNid" name="nidLicense" maxlength="50"
                               value="<?= e($profileOld["nidLicense"] ?? $customer["nid_license"]) ?>">
                        <span class="error-text"><?= e($profileErrors["nidLicense"] ?? "") ?></span>
                    </div>

                    <div class="form-group">
                        <label for="profileAddress">Address *</label>
                        <input type="text" id="profileAddress" name="address" maxlength="255"
                               value="<?= e($profileOld["address"] ?? $customer["address"]) ?>">
                        <span class="error-text"><?= e($profileErrors["address"] ?? "") ?></span>
                    </div>

                    <div class="form-group">
                        <label for="profilePhotoInput">Update Profile Photo (optional, JPG/PNG, max 2 MB)</label>
                        <input type="file" id="profilePhotoInput" name="profilePhoto" accept="image/jpeg,image/png">
                        <span class="error-text"><?= e($profileErrors["profilePhoto"] ?? "") ?></span>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Save Profile Changes</button>
            </form>
        </section>

        <!-- 3. CHANGE EMAIL -->
        <section id="change-email" class="card">
            <h2>3. Change Email</h2>
            <p id="jsEmailErrors" class="error-text"></p>
            <p class="error-text"><?= e($emailErrors["Form"] ?? "") ?></p>

            <form action="../Controller/changeEmailController.php" method="post"
                  onsubmit="return validateEmailForm()" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Current Email</label>
                        <input type="text" value="<?= e($customer["email"]) ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label for="newEmail">New Email *</label>
                        <input type="email" id="newEmail" name="newEmail" maxlength="254"
                               value="<?= e($emailOld["newEmail"] ?? "") ?>">
                        <span id="newEmailAvailability" class="hint-text"></span>
                        <span class="error-text"><?= e($emailErrors["newEmail"] ?? "") ?></span>
                    </div>

                    <div class="form-group">
                        <label for="confirmEmail">Confirm New Email *</label>
                        <input type="email" id="confirmEmail" name="confirmEmail" maxlength="254"
                               value="<?= e($emailOld["confirmEmail"] ?? "") ?>">
                        <span class="error-text"><?= e($emailErrors["confirmEmail"] ?? "") ?></span>
                    </div>

                    <div class="form-group">
                        <label for="emailCurrentPassword">Current Password *</label>
                        <input type="password" id="emailCurrentPassword" name="currentPassword">
                        <span class="error-text"><?= e($emailErrors["currentPassword"] ?? "") ?></span>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Update Email</button>
            </form>
        </section>

        <!-- 4. CHANGE PASSWORD -->
        <section id="change-password" class="card">
            <h2>4. Change Password</h2>
            <p id="jsPasswordErrors" class="error-text"></p>
            <p class="error-text"><?= e($passwordErrors["Form"] ?? "") ?></p>

            <form action="../Controller/changePasswordController.php" method="post"
                  onsubmit="return validatePasswordForm()" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label for="currentPassword">Current Password *</label>
                        <input type="password" id="currentPassword" name="currentPassword">
                        <span class="error-text"><?= e($passwordErrors["currentPassword"] ?? "") ?></span>
                    </div>

                    <div class="form-group">
                        <label for="newPassword">New Password (6-72 chars) *</label>
                        <input type="password" id="newPassword" name="newPassword" maxlength="72">
                        <span class="error-text"><?= e($passwordErrors["newPassword"] ?? "") ?></span>
                    </div>

                    <div class="form-group">
                        <label for="confirmNewPassword">Confirm New Password *</label>
                        <input type="password" id="confirmNewPassword" name="confirmNewPassword" maxlength="72">
                        <span class="error-text"><?= e($passwordErrors["confirmNewPassword"] ?? "") ?></span>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Change Password</button>
            </form>
        </section>

        <!-- 5. AVAILABLE CARS (Proposal Req #6 & #7) -->
        <section id="available-cars" class="card">
            <h2>5. Available Cars</h2>
            <div class="cars-grid">
                <?php foreach ($cars as $car): ?>
                    <div class="car-mini-card">
                        <img src="../assets/media/<?= e($car["image"]) ?>" alt="<?= e($car["model_name"]) ?>">
                        <h3><?= e($car["model_name"]) ?></h3>
                        <p class="car-specs">
                            <?= e($car["engine"]) ?> &middot; <?= e($car["power"]) ?> &middot; <?= e($car["top_speed"]) ?>
                        </p>
                        <p class="car-price">$<?= number_format((float) $car["price"], 2) ?></p>
                        <button type="button" class="btn-primary"
                                onclick="chooseCarForCheckout(<?= (int) $car['id'] ?>)">
                            Select for Checkout
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 6. MY ORDERS (with normal GET search + AJAX live search) -->
        <section id="orders" class="card">
            <h2>6. My Orders</h2>
            <div class="search-bar">
                <form action="customer_dashboard.php#orders" method="get" class="inline-form">
                    <label for="orderSearchInput">Search Orders:</label>
                    <input type="text" id="orderSearchInput" name="order_search"
                           placeholder="Order ID, car model, or status..."
                           value="<?= e($orderSearch) ?>">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="customer_dashboard.php#orders" class="btn-secondary link-btn">Show All</a>
                </form>
                <span id="orderSearchStatus" class="hint-text"></span>
            </div>

            <div class="orders-table-wrap">
                <table class="order-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Car Ordered</th>
                        <th>Total</th>
                        <th>Delivery Date</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="ordersTableBody">
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="7">No orders found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <tr>
                                <td><?= e($ord["order_code"]) ?></td>
                                <td><?= e($ord["car_model"]) ?></td>
                                <td>$<?= number_format((float) $ord["total_amount"], 2) ?></td>
                                <td><?= e($ord["delivery_date"]) ?></td>
                                <td><?= e($ord["payment_method"]) ?> (<?= e($ord["payment_status"]) ?>)</td>
                                <td><span class="badge status-<?= strtolower(str_replace(' ', '-', e($ord["order_status"]))) ?>"><?= e($ord["order_status"]) ?></span></td>
                                <td class="actions-cell">
                                    <button type="button" class="btn-small"
                                            onclick="loadOrderDetailsAjax(<?= (int) $ord['id'] ?>)">
                                        View
                                    </button>
                                    <a href="?order_id=<?= (int) $ord["id"] ?>#order-tracking" class="btn-small link-btn">Track</a>
                                    <a href="contract.php?order_code=<?= urlencode($ord["order_code"]) ?>" class="btn-small link-btn">Contract</a>
                                    <?php if (in_array($ord["order_status"], ["Pending", "Confirmed"], true)): ?>
                                        <button type="button" class="btn-small btn-danger"
                                                onclick="selectOrderForCancel(<?= (int) $ord['id'] ?>)">
                                            Cancel
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </section>

        <!-- 7. ORDER DETAILS & SIMULATED PAYMENT -->
        <section id="order-details" class="card">
            <h2>7. Order Details &amp; Payment Receipt</h2>
            <div id="orderDetailsContainer">
                <?php if (!$selectedOrder): ?>
                    <p>Select an order above to inspect its full details.</p>
                <?php else: ?>
                    <table class="details-table">
                        <tr>
                            <th>Order Code</th>
                            <td id="detailOrderCode"><?= e($selectedOrder["order_code"]) ?></td>
                            <th>Order Status</th>
                            <td id="detailOrderStatus"><?= e($selectedOrder["order_status"]) ?></td>
                        </tr>
                        <tr>
                            <th>Vehicle</th>
                            <td id="detailCarModel"><?= e($selectedOrder["car_model"]) ?></td>
                            <th>Specs</th>
                            <td id="detailCarSpecs">
                                <?= e(($selectedOrder["engine"] ?? "-") . " / " . ($selectedOrder["power"] ?? "-")) ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Unit Price</th>
                            <td id="detailUnitPrice">$<?= number_format((float) $selectedOrder["unit_price"], 2) ?></td>
                            <th>Tax / Processing (5%)</th>
                            <td id="detailTax">$<?= number_format((float) $selectedOrder["tax_amount"], 2) ?></td>
                        </tr>
                        <tr>
                            <th>Total Amount</th>
                            <td id="detailTotal"><b>$<?= number_format((float) $selectedOrder["total_amount"], 2) ?></b></td>
                            <th>Delivery Date</th>
                            <td id="detailDeliveryDate"><?= e($selectedOrder["delivery_date"]) ?></td>
                        </tr>
                        <tr>
                            <th>Delivery Address</th>
                            <td id="detailDeliveryAddress"><?= e($selectedOrder["delivery_address"]) ?></td>
                            <th>Payment Method</th>
                            <td id="detailPaymentMethod"><?= e($selectedOrder["payment_method"]) ?></td>
                        </tr>
                        <tr>
                            <th>Payment Status</th>
                            <td id="detailPaymentStatus"><?= e($selectedOrder["payment_status"]) ?></td>
                            <th>Transaction Ref</th>
                            <td id="detailTxRef"><?= e($selectedOrder["transaction_ref"] ?: "N/A") ?></td>
                        </tr>
                        <?php if ($selectedOrder["cancel_reason"] !== ""): ?>
                            <tr>
                                <th>Cancellation Reason</th>
                                <td colspan="3" id="detailCancelReason"><?= e($selectedOrder["cancel_reason"]) ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>

                    <div id="simulatePaymentWrap" class="payment-action-bar">
                        <?php if ($selectedOrder["payment_status"] === "Pending" && !in_array($selectedOrder["order_status"], ["Cancelled", "Cancellation Requested"], true)): ?>
                            <form action="../Controller/paymentController.php" method="post">
                                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" id="payOrderId" name="orderId" value="<?= (int) $selectedOrder["id"] ?>">
                                <button type="submit" class="btn-primary">Complete Simulated Payment</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- 8. ORDER TRACKING -->
        <section id="order-tracking" class="card">
            <h2>8. Order Tracking</h2>
            <?php
            $trackCode = $selectedOrder["order_code"] ?? "N/A";
            $trackStatus = $selectedOrder["order_status"] ?? "";
            $steps = ["Pending", "Confirmed", "In Transit", "Delivered"];
            $activeIdx = array_search($trackStatus, $steps, true);
            ?>
            <p id="trackingHeading">
                Tracking Order: <b><?= e($trackCode) ?></b> &mdash; Current Status:
                <span class="badge" id="trackingStatusBadge"><?= e($trackStatus ?: "None") ?></span>
            </p>
            <div class="tracker-steps" id="trackerSteps">
                <?php foreach ($steps as $idx => $stepLabel): ?>
                    <?php
                    $isDone = ($activeIdx !== false && $idx <= $activeIdx);
                    $cls = $isDone ? "track-step done" : "track-step";
                    ?>
                    <div class="<?= $cls ?>">
                        <span class="step-num"><?= $idx + 1 ?></span>
                        <span class="step-title"><?= e($stepLabel) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (in_array($trackStatus, ["Cancellation Requested", "Cancelled"], true)): ?>
                <p id="trackingCancelNotice" class="error-text">
                    Status note: <?= e($trackStatus) ?><?= !empty($selectedOrder["cancel_reason"]) ? " (" . e($selectedOrder["cancel_reason"]) . ")" : "" ?>
                </p>
            <?php else: ?>
                <p id="trackingCancelNotice" class="error-text"></p>
            <?php endif; ?>
        </section>

        <!-- 9. CHECKOUT PAGE + PLACE ORDER + PAYMENT METHOD SELECTION -->
        <section id="checkout" class="card">
            <h2>9. Checkout &amp; Place Order</h2>
            <p id="jsCheckoutErrors" class="error-text"></p>
            <p class="error-text"><?= e($checkoutErrors["Form"] ?? "") ?></p>

            <form action="../Controller/checkoutController.php" method="post"
                  onsubmit="return validateCheckoutForm()" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

                <div class="checkout-layout">
                    <div class="checkout-fields">
                        <div class="form-group">
                            <label for="checkoutCarId">Select Vehicle *</label>
                            <select id="checkoutCarId" name="carId" onchange="updateCheckoutSummary()">
                                <?php foreach ($cars as $car): ?>
                                    <option value="<?= (int) $car["id"] ?>"
                                            data-price="<?= e($car["price"]) ?>"
                                            data-name="<?= e($car["model_name"]) ?>"
                                            <?= $selectedCarId === (int) $car["id"] ? "selected" : "" ?>>
                                        <?= e($car["model_name"]) ?> ($<?= number_format((float) $car["price"], 2) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="error-text"><?= e($checkoutErrors["carId"] ?? "") ?></span>
                        </div>

                        <div class="form-group">
                            <label for="checkoutDeliveryDate">Delivery Date *</label>
                            <input type="date" id="checkoutDeliveryDate" name="deliveryDate"
                                   min="<?= date("Y-m-d") ?>"
                                   value="<?= e($selectedDeliveryDate) ?>">
                            <span class="error-text"><?= e($checkoutErrors["deliveryDate"] ?? "") ?></span>
                        </div>

                        <div class="form-group">
                            <label for="checkoutAddress">Delivery Address *</label>
                            <input type="text" id="checkoutAddress" name="deliveryAddress" maxlength="255"
                                   value="<?= e($selectedDeliveryAddress) ?>">
                            <span class="error-text"><?= e($checkoutErrors["deliveryAddress"] ?? "") ?></span>
                        </div>

                        <div class="form-group">
                            <label>Payment Method Selection *</label>
                            <div class="radio-group">
                                <?php foreach (["Cash on Delivery", "Bank Transfer", "Credit / Debit Card", "Mobile Banking"] as $pm): ?>
                                    <label class="inline-radio">
                                        <input type="radio" name="paymentMethod" value="<?= e($pm) ?>"
                                               onchange="updateCheckoutSummary()"
                                               <?= $selectedPayment === $pm ? "checked" : "" ?>>
                                        <?= e($pm) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <span class="error-text"><?= e($checkoutErrors["paymentMethod"] ?? "") ?></span>
                        </div>

                        <div class="form-group">
                            <div class="inline-radio">
                                <input type="checkbox" id="checkoutAgree" name="agree" value="1"
                                       <?= $selectedCheckoutAgree ? "checked" : "" ?>>
                                <label for="checkoutAgree" style="font-weight:500; cursor:pointer;">
                                    I agree to the
                                </label>
                                <button type="button" class="terms-link" onclick="openTermsModal()">
                                    CarSphere Terms &amp; Conditions and Simulated Payment Policy
                                </button>
                            </div>
                            <span class="error-text"><?= e($checkoutErrors["agree"] ?? "") ?></span>
                        </div>

                        <button type="submit" class="btn-primary">Place Order</button>
                    </div>

                    <div class="checkout-summary">
                        <h3>Checkout Summary</h3>
                        <p><span>Vehicle:</span> <strong id="summaryCar">-</strong></p>
                        <p><span>Base Price:</span> <strong id="summaryBase">$0.00</strong></p>
                        <p><span>Tax / Processing (5%):</span> <strong id="summaryTax">$0.00</strong></p>
                        <hr>
                        <p class="summary-total"><span>Total Payable:</span> <strong id="summaryTotal">$0.00</strong></p>
                        <p><span>Payment Method:</span> <strong id="summaryPayment">-</strong></p>
                        <p class="hint-text">Final price and tax are verified on the server before saving.</p>
                    </div>
                </div>
            </form>
        </section>

        <!-- 10. ORDER CANCELLATION REQUEST -->
        <section id="cancel-order" class="card">
            <h2>10. Order Cancellation Request</h2>
            <p id="jsCancelErrors" class="error-text"></p>
            <p class="error-text"><?= e($cancelErrors["Form"] ?? "") ?></p>

            <?php if (empty($cancellableOrders)): ?>
                <p>You have no Pending or Confirmed orders eligible for cancellation.</p>
            <?php else: ?>
                <form action="../Controller/cancelOrderController.php" method="post"
                      onsubmit="return validateCancelForm()" novalidate>
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="cancelOrderId">Select Eligible Order *</label>
                            <select id="cancelOrderId" name="orderId">
                                <?php foreach ($cancellableOrders as $co): ?>
                                    <option value="<?= (int) $co["id"] ?>"
                                            <?= ((int) ($cancelOld["orderId"] ?? 0) === (int) $co["id"]) ? "selected" : "" ?>>
                                        <?= e($co["order_code"]) ?> &mdash; <?= e($co["car_model"]) ?> (<?= e($co["order_status"]) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="error-text"><?= e($cancelErrors["orderId"] ?? "") ?></span>
                        </div>

                        <div class="form-group">
                            <label for="cancelReason">Reason for Cancellation *</label>
                            <textarea id="cancelReason" name="cancelReason" rows="3" maxlength="500"><?= e($cancelOld["cancelReason"] ?? "") ?></textarea>
                            <span class="error-text"><?= e($cancelErrors["cancelReason"] ?? "") ?></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="inline-radio">
                            <input type="checkbox" id="confirmCancel" name="confirmCancel" value="1"
                                   <?= !empty($cancelOld["confirmCancel"]) ? "checked" : "" ?>>
                            I confirm I want to request cancellation for this order
                        </label>
                        <span class="error-text"><?= e($cancelErrors["confirmCancel"] ?? "") ?></span>
                    </div>

                    <button type="submit" class="btn-danger">Submit Cancellation Request</button>
                </form>
            <?php endif; ?>
        </section>

    </div>

    <!-- Terms & Conditions Modal Popup -->
    <div id="termsModal" class="modal-overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="termsModalTitle">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="termsModalTitle">CarSphere Terms &amp; Conditions &amp; Simulated Payment Policy</h3>
                <button type="button" class="modal-close" onclick="closeTermsModal()" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <h4>1. Order Placement &amp; Server-Side Pricing</h4>
                <p>All vehicle prices, applicable 5% tax/processing fees, and grand totals are verified and calculated on the CarSphere server at the time of order submission. Availability is subject to current showroom inventory.</p>

                <h4>2. Simulated Payment Policy</h4>
                <p>Payments processed through this portal (Bank Transfer, Credit/Debit Card, Mobile Banking, or Cash on Delivery) are simulated for demonstration and order-tracking purposes. No real financial transaction or card charge is executed.</p>

                <h4>3. Delivery &amp; Inspection</h4>
                <p>Customers must provide an accurate delivery address and a valid future delivery date. Upon delivery, the vehicle should be inspected against the order summary and accompanying contract.</p>

                <h4>4. Cancellation &amp; Refund Requests</h4>
                <p>Orders in <b>Pending</b> or <b>Confirmed</b> status may be requested for cancellation with a valid reason. Paid orders approved for cancellation are marked as <b>Refunded</b> in the simulated payment ledger. Delivered orders cannot be cancelled online.</p>

                <h4>5. Account &amp; Data Responsibility</h4>
                <p>Customers are responsible for maintaining accurate profile, contact, and delivery information and keeping account credentials confidential.</p>
            </div>
            <div class="modal-footer">
                <label class="inline-radio">
                    <input type="checkbox" id="modalTermsAgree">
                    I have read and agree to the CarSphere Terms &amp; Conditions
                </label>
                <button type="button" class="btn-primary" onclick="closeTermsModal()">Done</button>
            </div>
        </div>
    </div>

</body>
</html>

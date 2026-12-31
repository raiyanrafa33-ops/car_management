<?php
require_once __DIR__ . "/../auth.php";
requireLogin();
postOnly();

unset($_SESSION["DashboardVisits"]);
header("Location: ../View/customer_dashboard.php");
exit;

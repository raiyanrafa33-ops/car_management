<?php
// admin.js calls this first. It answers 401 (from auth.php) when nobody is logged in.
require_once __DIR__ . "/auth.php";

sendJson(["ok" => true, "username" => ($_SESSION["display_name"] ?? $_SESSION["admin"])]);

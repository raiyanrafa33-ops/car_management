<?php
// The guard. Every protected Controller requires this file first.
// require, not include: if this file is missing, the page must stop.
require_once __DIR__ . "/helpers.php";

if (!isset($_SESSION["admin"])) {
    // 401 = not logged in. admin.js sends the browser to login.html.
    sendJson(["ok" => false, "error" => "Please log in first."], 401);
}

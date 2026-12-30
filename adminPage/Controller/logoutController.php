<?php
require_once __DIR__ . "/helpers.php";   // starts the session

session_unset();     // remove all session variables
session_destroy();   // delete the session on the server

// Back to the public home page (homePage is next to adminPage)
$home = "../../homePage/home.html";
header("Location: " . (is_file(__DIR__ . "/" . $home) ? $home : "../../car_management/View/login.php"));
exit;

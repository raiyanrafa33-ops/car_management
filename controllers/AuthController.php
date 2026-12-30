<?php
// CONTROLLER: signup, login, logout handle kore
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/../models/User.php";

class AuthController {

    private $model;

    function __construct() {
        $this->model = new User();
    }

    // Sign Up: notun account
    function signup() {
        $name     = isset($_POST["name"])     ? trim($_POST["name"])     : "";
        $username = isset($_POST["username"]) ? trim($_POST["username"]) : "";
        $email    = isset($_POST["email"])    ? trim($_POST["email"])    : "";
        $password = isset($_POST["password"]) ? $_POST["password"]       : "";

        if ($name == "" || $username == "" || $email == "" || $password == "") {
            echo json_encode(array("success" => false, "message" => "Please fill all fields."));
            return;
        }
        if (strlen($password) < 4) {
            echo json_encode(array("success" => false, "message" => "Password must be at least 4 characters."));
            return;
        }
        if ($this->model->findByUsername($username) != null) {
            echo json_encode(array("success" => false, "message" => "Username already taken."));
            return;
        }

        $user = $this->model->create($name, $username, $email, $password);

        // SESSION: account kholar por auto login
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["user_name"] = $user["name"];

        echo json_encode(array("success" => true));
    }

    // Login
    function login() {
        $username = isset($_POST["username"]) ? trim($_POST["username"]) : "";
        $password = isset($_POST["password"]) ? $_POST["password"]       : "";
        $remember = isset($_POST["remember"]) ? $_POST["remember"]       : "";

        if ($username == "" || $password == "") {
            echo json_encode(array("success" => false, "message" => "Please enter username and password."));
            return;
        }

        // account ache kina check
        if ($this->model->findByUsername($username) == null) {
            echo json_encode(array(
                "success"    => false,
                "no_account" => true,
                "message"    => "You don't have an account with this username."
            ));
            return;
        }

        // account ache, kintu password thik kina
        $user = $this->model->checkLogin($username, $password);

        if ($user == null) {
            echo json_encode(array("success" => false, "message" => "Wrong password. Please try again."));
            return;
        }

        // SESSION: login thaka obosthay user er id ar nam rakhe
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["user_name"] = $user["name"];

        // COOKIE: Remember me tick dile username 30 din mone rakhe
        if ($remember == "yes") {
            setcookie("remember_user", $user["username"], time() + 30 * 24 * 60 * 60, "/");
        } else {
            setcookie("remember_user", "", time() - 3600, "/");
        }

        echo json_encode(array("success" => true));
    }

    // Logout: session muche felay
    function logout() {
        session_unset();
        session_destroy();
        echo json_encode(array("success" => true));
    }

    // login ache kina (menu te name dekhanor jonne)
    function status() {
        $remembered = isset($_COOKIE["remember_user"]) ? $_COOKIE["remember_user"] : "";

        if (isset($_SESSION["user_id"])) {
            echo json_encode(array(
                "logged_in"  => true,
                "id"         => $_SESSION["user_id"],
                "name"       => htmlspecialchars($_SESSION["user_name"]),
                "remembered" => $remembered
            ));
        } else {
            echo json_encode(array(
                "logged_in"  => false,
                "remembered" => htmlspecialchars($remembered)
            ));
        }
    }
}
?>

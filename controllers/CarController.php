<?php
// CONTROLLER: browser (JS) er request dhore, Model ke kaj dey, tarpor JSON pathay
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/../models/Car.php";
require_once __DIR__ . "/../models/Order.php";

class CarController {

    private $model;

    function __construct() {
        $this->model = new Car();
    }

    // all cars page: search, filter, sort
    function listCars() {
        $keyword = isset($_GET["keyword"]) ? $_GET["keyword"] : "";
        $brand   = isset($_GET["brand"])   ? $_GET["brand"]   : "";
        $min     = isset($_GET["min"])     ? $_GET["min"]     : "";
        $max     = isset($_GET["max"])     ? $_GET["max"]     : "";
        $sort    = isset($_GET["sort"])    ? $_GET["sort"]    : "";

        $cars = $this->model->search($keyword, $brand, $min, $max, $sort);
        echo json_encode($cars);
    }

    // car details page
    function details() {
        $id = isset($_GET["id"]) ? $_GET["id"] : 0;
        $car = $this->model->getById($id);

        if ($car == null) {
            echo json_encode(array("error" => "Car not found"));
            return;
        }

        // COOKIE: last dekha car er id 7 din save thake
        setcookie("last_viewed", $car["id"], time() + 7 * 24 * 60 * 60, "/");

        echo json_encode($car);
    }

    // COOKIE theke last dekha car ber kore
    function lastViewed() {
        if (isset($_COOKIE["last_viewed"])) {
            $car = $this->model->getById($_COOKIE["last_viewed"]);
            echo json_encode($car);
        } else {
            echo json_encode(null);
        }
    }

    // Buy Now: login (userID) thakle tobei kena jabe
    function buy() {
        // SESSION check: login kora na thakle buy hobe na
        if (!isset($_SESSION["user_id"])) {
            echo json_encode(array("success" => false, "login_required" => true));
            return;
        }

        $id = isset($_POST["id"]) ? $_POST["id"] : 0;
        $car = $this->model->getById($id);

        if ($car == null) {
            echo json_encode(array("success" => false));
            return;
        }

        // car ta SESSION e rakhe (order page e lagle use kora jabe)
        $_SESSION["selected_car"] = $car;

        // userID shoho order save kore (data/orders.json)
        $order = new Order();
        $order->save($_SESSION["user_id"], $car);

        echo json_encode(array("success" => true, "car" => $car["brand"] . " " . $car["name"]));
    }

    // SESSION e kon car save ache (order page e lagle use kora jabe)
    function selected() {
        if (isset($_SESSION["selected_car"])) {
            echo json_encode($_SESSION["selected_car"]);
        } else {
            echo json_encode(null);
        }
    }
}
?>

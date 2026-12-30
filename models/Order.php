<?php
// MODEL: order save kore. Prottek order e userID thake. Data thake data/orders.json e
class Order {

    private $file;

    function __construct() {
        $this->file = __DIR__ . "/../data/orders.json";
    }

    function getAll() {
        if (!file_exists($this->file)) {
            return array();
        }
        $orders = json_decode(file_get_contents($this->file), true);
        if ($orders == null) {
            return array();
        }
        return $orders;
    }

    // ke (userID) kon car (carID) kinse ta save kore
    function save($userId, $car) {
        $orders = $this->getAll();

        $orders[] = array(
            "id"      => count($orders) + 1,
            "user_id" => $userId,
            "car_id"  => $car["id"],
            "car"     => $car["brand"] . " " . $car["name"],
            "price"   => $car["price"],
            "date"    => date("Y-m-d H:i:s")
        );

        file_put_contents($this->file, json_encode($orders, JSON_PRETTY_PRINT));
    }
}
?>

<?php
// MODEL: data niye kaj kore (cars.json file theke car-er info ana, search, filter, sort)
class Car {

    private $file;

    function __construct() {
        $this->file = __DIR__ . "/../data/cars.json";
    }

    // shob car return kore
    function getAll() {
        $json = file_get_contents($this->file);
        return json_decode($json, true);
    }

    // id diye ekta car return kore
    function getById($id) {
        foreach ($this->getAll() as $car) {
            if ($car["id"] == $id) {
                return $car;
            }
        }
        return null;
    }

    // search + brand filter + price filter + sort
    function search($keyword, $brand, $min, $max, $sort) {
        $result = array();

        foreach ($this->getAll() as $car) {
            // search (brand ba name mile kina)
            if ($keyword != "" && stripos($car["brand"] . " " . $car["name"], $keyword) === false) {
                continue;
            }
            // brand filter
            if ($brand != "" && $car["brand"] != $brand) {
                continue;
            }
            // price filter
            if ($min != "" && $car["price"] < $min) {
                continue;
            }
            if ($max != "" && $car["price"] > $max) {
                continue;
            }
            $result[] = $car;
        }

        // sort by price
        if ($sort == "low") {
            usort($result, function ($a, $b) { return $a["price"] - $b["price"]; });
        }
        if ($sort == "high") {
            usort($result, function ($a, $b) { return $b["price"] - $a["price"]; });
        }

        return $result;
    }
}
?>

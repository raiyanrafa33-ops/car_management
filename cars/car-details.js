// Car Details page er JavaScript

// URL theke car er id ber kore (jemon car-details.html?id=3)
var params = new URLSearchParams(window.location.search);
var id = params.get("id");

// PHP theke oi car er details ane (AJAX)
fetch("../api/cars.php?action=details&id=" + id)
    .then(function (response) {
        return response.json();
    })
    .then(function (car) {
        if (car.error) {
            document.getElementById("car-title").innerHTML = car.error;
            return;
        }
        showCar(car);
    });

function showCar(car) {
    // title, description, price
    document.getElementById("car-title").innerHTML = car.brand + " " + car.name;
    document.getElementById("description").innerHTML = car.description;
    document.getElementById("price").innerHTML = "$" + Number(car.price).toLocaleString();

    // specification table
    document.getElementById("spec-table").innerHTML =
        "<tr><td>Brand</td><td>" + car.brand + "</td></tr>"
        + "<tr><td>Engine</td><td>" + car.engine + "</td></tr>"
        + "<tr><td>Power</td><td>" + car.power + "</td></tr>"
        + "<tr><td>Top Speed</td><td>" + car.speed + "</td></tr>"
        + "<tr><td>Seats</td><td>" + car.seats + "</td></tr>";

    // image gallery: prothom chobi boro kore dekhay
    document.getElementById("main-img").src = "../images/" + car.gallery[0];

    var thumbs = "";
    for (var i = 0; i < car.gallery.length; i++) {
        thumbs += '<img src="../images/' + car.gallery[i] + '" onclick="changeImage(this.src)">';
    }
    document.getElementById("thumbs").innerHTML = thumbs;

    // Buy Now button
    document.getElementById("buy-btn").onclick = function () {
        buyNow(car.id);
    };
}

// choto chobi e click korle boro chobi bodlay
function changeImage(src) {
    document.getElementById("main-img").src = src;
}

// Buy Now: SESSION e save kore order page e jay
function buyNow(carId) {
    var data = new FormData();
    data.append("id", carId);

    fetch("../api/cars.php?action=buy", { method: "POST", body: data })
        .then(function (response) {
            return response.json();
        })
        .then(function (result) {
            if (result.login_required) {
                showPopup("You need to login first to buy a car. If you don't have an account, please create one.");
                return;
            }
            if (result.success) {
                alert(result.car + " selected! Going to order page.");
                window.location = "../order/order.html";
            }
        });
}

// All Cars page er JavaScript
// AJAX: page reload na kore PHP (api/cars.php) theke car er data ane

// PHP theke car list ane (search, filter, sort shoho)
var lastRequest = 0;   // purono response jeno notun result na bhange

function loadCars() {
    lastRequest = lastRequest + 1;
    var thisRequest = lastRequest;

    var keyword = document.getElementById("keyword").value;
    var brand = document.getElementById("brand").value;
    var min = document.getElementById("min").value;
    var max = document.getElementById("max").value;
    var sort = document.getElementById("sort").value;

    var url = "../api/cars.php?action=list"
        + "&keyword=" + encodeURIComponent(keyword)
        + "&brand=" + brand
        + "&min=" + min
        + "&max=" + max
        + "&sort=" + sort;

    fetch(url)                                   // AJAX request pathay
        .then(function (response) {
            return response.json();              // JSON ke JS object banay
        })
        .then(function (cars) {
            if (thisRequest == lastRequest) {
                showCars(cars);
            }
        });
}

// car gula page e dekhay
function showCars(cars) {
    var box = document.getElementById("car-list");
    var html = "";

    if (cars.length == 0) {
        box.innerHTML = "<p>No car found.</p>";
        return;
    }

    for (var i = 0; i < cars.length; i++) {
        var car = cars[i];
        html += '<div class="car">'
            + '<img src="../images/' + car.image + '">'
            + '<h3>' + car.brand + ' ' + car.name + '</h3>'
            + '<p class="price">$' + Number(car.price).toLocaleString() + '</p>'
            + '<a href="car-details.html?id=' + car.id + '" class="btn blue">View Details</a> '
            + '<button class="btn orange" onclick="buyNow(' + car.id + ')">Buy Now</button>'
            + '</div>';
    }
    box.innerHTML = html;
}

// Buy Now: car ta SESSION e save kore, tarpor order page e jay
function buyNow(id) {
    var data = new FormData();
    data.append("id", id);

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

// COOKIE theke last dekha car dekhay
function loadLastViewed() {
    fetch("../api/cars.php?action=lastViewed")
        .then(function (response) {
            return response.json();
        })
        .then(function (car) {
            if (car != null) {
                document.getElementById("last-viewed").innerHTML =
                    'Last viewed: <a href="car-details.html?id=' + car.id + '">'
                    + car.brand + ' ' + car.name + '</a>';
            }
        });
}

// Reset button
function resetFilter() {
    document.getElementById("keyword").value = "";
    document.getElementById("brand").value = "";
    document.getElementById("min").value = "";
    document.getElementById("max").value = "";
    document.getElementById("sort").value = "";
    loadCars();
}

// button click ar dropdown change hole car abar load hobe
document.getElementById("search-btn").onclick = loadCars;

// LIVE SEARCH: likhte likhte-i car dekhabe (button chapte hobe na)
document.getElementById("keyword").onkeyup = loadCars;
document.getElementById("min").onkeyup = loadCars;
document.getElementById("max").onkeyup = loadCars;
document.getElementById("reset-btn").onclick = resetFilter;
document.getElementById("brand").onchange = loadCars;
document.getElementById("sort").onchange = loadCars;

// page khulle prothome shob car dekhabe
loadCars();
loadLastViewed();

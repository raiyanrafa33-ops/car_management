// The data now comes from MySQL through PHP (AJAX + JSON).
// loadCars(), loadCustomers() and loadOrders() fill these arrays.
let cars = [];
let customers = [];
let orders = [];

// The PHP Controllers that answer with JSON
let carUrl = "../Controller/carController.php";
let customerUrl = "../Controller/customerController.php";
let orderUrl = "../Controller/orderController.php";
let sessionUrl = "../Controller/sessionController.php";

let editingCarId = 0;
let selectedHistoryCustomerId = "";

function getElement(elementId) {
    return document.getElementById(elementId);
}
function escapeHTML(value) {
    let text = String(value);
    let safeText = "";

    for (let i = 0; i < text.length; i++) {
        let character = text[i];

        if (character === "&") {
            safeText = safeText + "&amp;";
        } else if (character === "<") {
            safeText = safeText + "&lt;";
        } else if (character === ">") {
            safeText = safeText + "&gt;";
        } else if (character === '"') {
            safeText = safeText + "&quot;";
        } else if (character === "'") {
            safeText = safeText + "&#39;";
        } else {
            safeText = safeText + character;
        }
    }

    return safeText;
}
function formatMoney(amount) {
    return "$" + Number(amount).toLocaleString("en-US",{minimumFractionDigits:2,maximumFractionDigits:2});
}
function makeCode(prefix, number) {
    let text = String(number);

    while (text.length < 3) {
        text = "0" + text;
    }

    return prefix + text;
}

// Send a request to a PHP Controller and read its JSON answer (AJAX).
// body is null (GET), a text like "a=1&b=2", or a FormData object (form with a file).
function sendRequest(method, url, body, onDone) {
    let xhr = new XMLHttpRequest();
    xhr.open(method, url, true);

    if (typeof body === "string") {
        xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    }

    xhr.onload = function () {
        // 401: nobody is logged in (or the session ended), so go to the login page.
        if (xhr.status === 401) {
            window.location = "../../car_management/View/login.php";
            return;
        }

        let result = null;

        try {
            result = JSON.parse(xhr.responseText);
        } catch (error) {
            alert("The server did not answer with JSON. Open F12 > Network to see the PHP error.");
            return;
        }

        onDone(xhr.status, result);
    };

    xhr.onerror = function () {
        alert("Request failed. Is Apache running?");
    };

    xhr.send(body);
}

// Show every message that PHP sent back in the form message.
function showServerErrors(result) {
    let message = "";

    if (result.errors) {
        for (let key in result.errors) {
            message = message + result.errors[key] + " ";
        }
    } else {
        message = result.error;
    }

    showFormMessage(message, true);
}

// Return a CSS class according to the current status.
function statusClass(status) {
    switch (status) {
        case "Available":
            return "available";
        case "Reserved":
            return "reserved";
        case "Pending":
            return "processing";
        case "In Transit":
        case "Confirmed":
            return "confirmed";
        case "Delivered":
        case "Sold":
            return "completed";
        case "Cancelled":
            return "cancelled";
        default:
            return "completed";
    }
}

// Check whether a value contains the text typed in a search box.
function matchesSearch(value, searchText) {
    let cleanValue = String(value).toLowerCase();

    if (searchText === "") {
        return true;
    }

    if (cleanValue.indexOf(searchText) !== -1) {
        return true;
    }

    return false;
}

// Show a success or error message below the car form.
function showFormMessage(message, isError) {
    getElement("carFormMessage").innerHTML = escapeHTML(message);

    if (isError === true) {
        getElement("carFormMessage").style.color = "red";
    } else {
        getElement("carFormMessage").style.color = "green";
    }
}

// Ask PHP for every car, put them in the cars array, then redraw the page.
function loadCars() {
    sendRequest("GET", carUrl, null, function (status, rows) {
        if (status !== 200) {
            alert("Could not load cars.");
            return;
        }

        cars = [];

        for (let i = 0; i < rows.length; i++) {
            cars.push({
                id: Number(rows[i].id),
                name: rows[i].name,
                brand: rows[i].brand,
                price: Number(rows[i].price),
                availability: rows[i].availability,
                description: rows[i].description,
                hasPhoto: Number(rows[i].hasPhoto) === 1
            });
        }

        renderAll();
    });
}

// Ask PHP for every customer.
function loadCustomers() {
    sendRequest("GET", customerUrl, null, function (status, rows) {
        if (status !== 200) {
            alert("Could not load customers.");
            return;
        }

        customers = [];

        for (let i = 0; i < rows.length; i++) {
            customers.push({
                id: makeCode("CS-C", rows[i].id),
                name: rows[i].name,
                email: rows[i].email
            });
        }

        renderAll();
    });
}

// Ask PHP for every order.
function loadOrders() {
    sendRequest("GET", orderUrl, null, function (status, rows) {
        if (status !== 200) {
            alert("Could not load orders.");
            return;
        }

        orders = [];

        for (let i = 0; i < rows.length; i++) {
            orders.push({
                id: rows[i].order_code,
                dbId: Number(rows[i].id),
                customerId: makeCode("CS-C", rows[i].customer_id),
                customerName: rows[i].customer_name,
                vehicle: rows[i].vehicle,
                amount: Number(rows[i].amount), paid: rows[i].payment_status==="Paid", base:Number(rows[i].unit_price),
                status: rows[i].status,
                date: rows[i].order_date
            });
        }

        renderAll();
    });
}

// First check the login, then load all the data.
function checkLogin() {
    sendRequest("GET", sessionUrl, null, function (status, result) {
        // A 401 answer has already sent the browser to ../../car_management/View/login.php
        getElement("adminName").textContent = result.username;
        getElement("welcomeName").textContent = result.username;
        document.querySelector(".admin-avatar").textContent = result.username.charAt(0).toUpperCase();
        loadCars();
        loadCustomers();
        loadOrders();
    });
}

// Calculate and display the dashboard numbers.
function updateDashboard() {
    let totalRevenue = 0;
    let carsSold = 0;

    for (let i = 0; i < orders.length; i++) {
        if (orders[i].status === "Delivered" && orders[i].paid) {
            totalRevenue = totalRevenue + orders[i].base;
            carsSold = carsSold + 1;
        }
    }

    getElement("totalCars").innerHTML = cars.length;
    getElement("totalCustomers").innerHTML = customers.length;
    getElement("totalOrders").innerHTML = orders.length;
    getElement("totalRevenue").innerHTML = formatMoney(totalRevenue);

    getElement("reportSales").innerHTML = formatMoney(totalRevenue);
    getElement("reportOrders").innerHTML = orders.length;
    getElement("reportCarsSold").innerHTML = carsSold;
}

// Display all cars in the Manage Cars table.
function renderCars() {
    let searchText = getElement("carSearch").value.toLowerCase();
    let tableHTML = "";
    let foundCars = 0;

    for (let i = 0; i < cars.length; i++) {
        let car = cars[i];
        let nameMatch = matchesSearch(car.name, searchText);
        let brandMatch = matchesSearch(car.brand, searchText);
        let statusMatch = matchesSearch(car.availability, searchText);
        let descriptionMatch = matchesSearch(car.description, searchText);

        if (nameMatch || brandMatch || statusMatch || descriptionMatch) {
            let photoHTML = "";

            if (car.id) {
                photoHTML = "<img class='car-thumb' src='../../api/photo.php?id=" + car.id + "' alt=''>";
            }

            tableHTML = tableHTML + "<tr>";
            tableHTML = tableHTML + "<td>" + photoHTML + "<strong>" + escapeHTML(car.name) + "</strong></td>";
            tableHTML = tableHTML + "<td>" + escapeHTML(car.brand) + "</td>";
            tableHTML = tableHTML + "<td>" + formatMoney(car.price) + "</td>";
            tableHTML = tableHTML + "<td><button type='button' class='status status-control " + statusClass(car.availability) + "' onclick='changeCarStatus(" + car.id + ")'>" + escapeHTML(car.availability) + "</button></td>";
            tableHTML = tableHTML + "<td><div class='table-actions'>";
            tableHTML = tableHTML + "<a class='table-link' href='#add-car' onclick='editCar(" + car.id + ")'>Edit</a> ";
            tableHTML = tableHTML + "<button type='button' class='table-link danger' onclick='deleteCar(" + car.id + ")'>Delete</button>";
            tableHTML = tableHTML + "</div></td>";
            tableHTML = tableHTML + "</tr>";
            foundCars = foundCars + 1;
        }
    }

    if (foundCars === 0) {
        tableHTML = "<tr><td class='empty-row' colspan='5'>No cars found.</td></tr>";
    }

    getElement("carsTableBody").innerHTML = tableHTML;
}

// Display orders and allow the admin to change an order status.
function renderOrders() {
    let searchText = getElement("orderSearch").value.toLowerCase();
    let tableHTML = "";
    let foundOrders = 0;

    for (let i = 0; i < orders.length; i++) {
        let order = orders[i];
        let idMatch = matchesSearch(order.id, searchText);
        let customerMatch = matchesSearch(order.customerName, searchText);
        let vehicleMatch = matchesSearch(order.vehicle, searchText);
        let statusMatch = matchesSearch(order.status, searchText);

        if (idMatch || customerMatch || vehicleMatch || statusMatch) {
            tableHTML = tableHTML + "<tr>";
            tableHTML = tableHTML + "<td><strong>" + escapeHTML(order.id) + "</strong></td>";
            tableHTML = tableHTML + "<td>" + escapeHTML(order.customerName) + "</td>";
            tableHTML = tableHTML + "<td>" + escapeHTML(order.vehicle) + "</td>";
            tableHTML = tableHTML + "<td>" + formatMoney(order.amount) + "</td>";
            tableHTML = tableHTML + "<td><button type='button' class='status status-control " + statusClass(order.status) + "' onclick=\"changeOrderStatus('" + escapeHTML(order.id) + "')\">" + escapeHTML(order.status) + "</button></td>";
            tableHTML = tableHTML + "</tr>";
            foundOrders = foundOrders + 1;
        }
    }

    if (foundOrders === 0) {
        tableHTML = "<tr><td class='empty-row' colspan='5'>No orders found.</td></tr>";
    }

    getElement("ordersTableBody").innerHTML = tableHTML;
}

// Display customers and calculate how many orders each customer has.
function renderCustomers() {
    let searchText = getElement("customerSearch").value.toLowerCase();
    let tableHTML = "";
    let foundCustomers = 0;

    for (let i = 0; i < customers.length; i++) {
        let customer = customers[i];
        let idMatch = matchesSearch(customer.id, searchText);
        let nameMatch = matchesSearch(customer.name, searchText);
        let emailMatch = matchesSearch(customer.email, searchText);

        if (idMatch || nameMatch || emailMatch) {
            let orderCount = 0;

            for (let j = 0; j < orders.length; j++) {
                if (orders[j].customerId === customer.id) {
                    orderCount = orderCount + 1;
                }
            }

            tableHTML = tableHTML + "<tr>";
            tableHTML = tableHTML + "<td>" + escapeHTML(customer.id) + "</td>";
            tableHTML = tableHTML + "<td><strong>" + escapeHTML(customer.name) + "</strong></td>";
            tableHTML = tableHTML + "<td>" + escapeHTML(customer.email) + "</td>";
            tableHTML = tableHTML + "<td>" + orderCount + "</td>";
            tableHTML = tableHTML + "<td><a class='table-link' href='#customer-history' onclick=\"viewCustomerHistory('" + escapeHTML(customer.id) + "')\">View history</a></td>";
            tableHTML = tableHTML + "</tr>";
            foundCustomers = foundCustomers + 1;
        }
    }

    if (foundCustomers === 0) {
        tableHTML = "<tr><td class='empty-row' colspan='5'>No customers found.</td></tr>";
    }

    getElement("customersTableBody").innerHTML = tableHTML;
}

// Display all orders or the orders belonging to one selected customer.
function renderCustomerHistory() {
    let tableHTML = "";
    let foundOrders = 0;
    let customerName = "";

    if (selectedHistoryCustomerId !== "") {
        for (let i = 0; i < customers.length; i++) {
            if (customers[i].id === selectedHistoryCustomerId) {
                customerName = customers[i].name;
            }
        }
    }

    if (customerName !== "") {
        getElement("historyHeading").innerHTML = "Customer History — " + escapeHTML(customerName);
    } else {
        getElement("historyHeading").innerHTML = "Customer History";
    }

    for (let i = 0; i < orders.length; i++) {
        let order = orders[i];

        if (selectedHistoryCustomerId === "" || order.customerId === selectedHistoryCustomerId) {
            tableHTML = tableHTML + "<tr>";
            tableHTML = tableHTML + "<td>" + escapeHTML(order.id) + "</td>";
            tableHTML = tableHTML + "<td>" + escapeHTML(order.vehicle) + "</td>";
            tableHTML = tableHTML + "<td>" + escapeHTML(order.date) + "</td>";
            tableHTML = tableHTML + "<td>" + formatMoney(order.amount) + "</td>";
            tableHTML = tableHTML + "<td><span class='status " + statusClass(order.status) + "'>" + escapeHTML(order.status) + "</span></td>";
            tableHTML = tableHTML + "</tr>";
            foundOrders = foundOrders + 1;
        }
    }

    if (foundOrders === 0) {
        tableHTML = "<tr><td class='empty-row' colspan='5'>No order history found.</td></tr>";
    }

    getElement("historyTableBody").innerHTML = tableHTML;
}

// Update every part of the dashboard after a change.
function renderAll() {
    updateDashboard();
    renderCars();
    renderOrders();
    renderCustomers();
    renderCustomerHistory();
}

// Add a new car or update the selected car.
// This function is called by onsubmit="return saveCar()" in the HTML form.
function saveCar() {
    let carName = getElement("carName").value;
    let brand = getElement("brand").value;
    let priceText = getElement("price").value;
    let price = priceText * 1;
    let availability = getElement("availability").value;
    let description = getElement("description").value;

    // Form validation: check the values before saving.
    if (carName === "" || brand === "" || priceText === "" || price <= 0) {
        showFormMessage("Please enter a car name, brand and a valid price.", true);
        return false;
    }

    // Send the whole form (with the photo) to PHP. PHP checks every value again.
    // carId 0 means "add a new car"; any other id means "update that car".
    let formData = new FormData(getElement("carForm"));
    formData.append("action", "save");
    formData.append("carId", editingCarId);

    sendRequest("POST", carUrl, formData, function (status, result) {
        if (result.ok === true) {
            clearCarForm();
            showFormMessage(result.message, false);
            loadCars();
            loadOrders(); loadCars();   // an order shows the car name, which may have changed
        } else {
            showServerErrors(result);
        }
    });

    // return false stops the normal form submission (no page reload)
    return false;
}

// Put the selected car information back into the form for editing.
function editCar(carId) {
    for (let i = 0; i < cars.length; i++) {
        if (cars[i].id === carId) {
            editingCarId = carId;
            getElement("carPhoto").value = "";
            getElement("carName").value = cars[i].name;
            getElement("brand").value = cars[i].brand;
            getElement("price").value = cars[i].price;
            getElement("availability").value = cars[i].availability;
            getElement("description").value = cars[i].description;
            getElement("saveCarButton").innerHTML = "Update Car";
            getElement("carFormHeading").innerHTML = "Edit Car Details";
            showFormMessage("Edit the information and click Update Car. Leave the photo empty to keep the current one.", false);
        }
    }
}

// Delete a selected car from the database.
function deleteCar(carId) {
    if (!confirm("Delete this car? This cannot be undone.")) {
        return;
    }

    sendRequest("POST", carUrl, "action=delete&carId=" + carId, function (status, result) {
        if (result.ok === true) {
            if (editingCarId === carId) {
                clearCarForm();
            }

            loadCars();
            loadOrders(); loadCars();
            alert("Car deleted.");
        } else {
            alert(result.error);
        }
    });
}

// Change car availability
function changeCarStatus(carId) {
    let newStatus = "";

    for (let i = 0; i < cars.length; i++) {
        if (cars[i].id === carId) {
            switch (cars[i].availability) {
                case "Available":
                    newStatus = "Reserved";
                    break;
                case "Reserved":
                    newStatus = "Sold";
                    break;
                case "Sold":
                    newStatus = "Available";
                    break;
            }
        }
    }

    if (newStatus === "") {
        return;
    }

    let body = "action=status&carId=" + carId
             + "&availability=" + encodeURIComponent(newStatus);

    sendRequest("POST", carUrl, body, function (status, result) {
        if (result.ok === true) {
            loadCars();
        } else {
            alert(result.error);
        }
    });
}

// Change order status
function changeOrderStatus(orderId) {
    let newStatus = "";
    let orderDbId = 0;

    for (let i = 0; i < orders.length; i++) {
        if (orders[i].id === orderId) {
            orderDbId = orders[i].dbId;

            newStatus = {"Pending":"Confirmed","Confirmed":"In Transit","In Transit":"Delivered","Cancellation Requested":"Cancelled"}[orders[i].status];
        }
    }
    if(!newStatus || !confirm("Set "+orderId+" to "+newStatus+"?")) return;
    let body = "orderId=" + orderDbId + "&status=" + encodeURIComponent(newStatus);

    sendRequest("POST", orderUrl, body, function (status, result) {
        if (result.ok === true) {
            loadOrders(); loadCars();
        } else {
            alert(result.error);
        }
    });
}

// Show order history for the selected customer.
function viewCustomerHistory(customerId) {
    selectedHistoryCustomerId = customerId;
    renderCustomerHistory();
}

// Clear the car form and leave edit mode.
function clearCarForm() {
    getElement("carForm").reset();
    editingCarId = 0;
    getElement("saveCarButton").innerHTML = "Save Car";
    getElement("carFormHeading").innerHTML = "Add a New Car";
    showFormMessage("", false);
}

// Highlight the selected sidebar menu item.
function activateMenu(menuId) {
    let menuIds = [
        "menuDashboard",
        "menuCars",
        "menuCustomers",
        "menuOrders",
        "menuReports",
        "menuAddCar",
        "menuHistory"
    ];

    for (let i = 0; i < menuIds.length; i++) {
        getElement(menuIds[i]).style.backgroundColor = "transparent";
        getElement(menuIds[i]).style.borderLeftColor = "transparent";
        getElement(menuIds[i]).style.color = "#cfcfcf";
    }

    getElement(menuId).style.backgroundColor = "#08089b";
    getElement(menuId).style.borderLeftColor = "#c98752";
    getElement(menuId).style.color = "white";

    if (menuId === "menuHistory") {
        selectedHistoryCustomerId = "";
        renderCustomerHistory();
    }
}

getElement("carSearch").addEventListener("keyup", renderCars);
getElement("orderSearch").addEventListener("keyup", renderOrders);
getElement("customerSearch").addEventListener("keyup", renderCustomers);

renderAll();      // draw the empty tables first
checkLogin();     // then check the session and load the data from PHP

console.log("CarSphere Admin Dashboard is ready.");

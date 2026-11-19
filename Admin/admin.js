let cars = [
    {
        id: 1,
        name: "Aventador SVJ",
        brand: "Lamborghini",
        price: 120000000,
        availability: "Available",
        description: "Luxury supercar"
    },
    {
        id: 2,
        name: "Phantom Series II",
        brand: "Rolls-Royce",
        price: 150000000,
        availability: "Reserved",
        description: "Luxury sedan"
    },
    {
        id: 3,
        name: "M4 Competition",
        brand: "BMW",
        price: 21000000,
        availability: "Available",
        description: "Performance coupe"
    }
];

// Sample customer records.
let customers = [
    { id: "CS-C001", name: "Customer 001", email: "customer001@example.com" },
    { id: "CS-C002", name: "Customer 002", email: "customer002@example.com" },
    { id: "CS-C003", name: "Customer 003", email: "customer003@example.com" }
];

// Sample order records.
let orders = [
    {
        id: "CS-O014",
        customerId: "CS-C001",
        customerName: "Customer 001",
        vehicle: "M4 Competition",
        amount: 21000000,
        status: "Processing",
        date: "24 Oct 2026"
    },
    {
        id: "CS-O013",
        customerId: "CS-C002",
        customerName: "Customer 002",
        vehicle: "Phantom Series II",
        amount: 150000000,
        status: "Confirmed",
        date: "22 Oct 2026"
    },
    {
        id: "CS-O012",
        customerId: "CS-C001",
        customerName: "Customer 001",
        vehicle: "Aventador SVJ",
        amount: 120000000,
        status: "Completed",
        date: "20 Oct 2026"
    }
];

// Variables used while adding, editing and viewing records.
let nextCarId = 4;
let editingCarId = 0;
let selectedHistoryCustomerId = "";

// Find an HTML element by its id. This helper uses getElementById().
function getElement(elementId) {
    return document.getElementById(elementId);
}

// Convert special characters before placing user text inside an HTML table.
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

// Show Bangladeshi-style comma placement in a price.
function formatMoney(amount) {
    let numberText = String(amount);

    if (numberText.length <= 3) {
        return "৳ " + numberText;
    }

    let lastThree = numberText.slice(numberText.length - 3);
    let otherNumbers = numberText.slice(0, numberText.length - 3);
    let result = "";

    while (otherNumbers.length > 2) {
        result = "," + otherNumbers.slice(otherNumbers.length - 2) + result;
        otherNumbers = otherNumbers.slice(0, otherNumbers.length - 2);
    }

    if (otherNumbers.length > 0) {
        result = otherNumbers + result;
    }

    return "৳ " + result + "," + lastThree;
}

// Return a CSS class according to the current status.
function statusClass(status) {
    switch (status) {
        case "Available":
            return "available";
        case "Reserved":
            return "reserved";
        case "Processing":
            return "processing";
        case "Confirmed":
            return "confirmed";
        case "Completed":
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

// Calculate and display the dashboard numbers.
function updateDashboard() {
    let totalRevenue = 0;
    let carsSold = 0;

    for (let i = 0; i < orders.length; i++) {
        if (orders[i].status === "Completed") {
            totalRevenue = totalRevenue + orders[i].amount;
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
            tableHTML = tableHTML + "<tr>";
            tableHTML = tableHTML + "<td><strong>" + escapeHTML(car.name) + "</strong></td>";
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

    if (editingCarId !== 0) {
        let carUpdated = false;

        for (let i = 0; i < cars.length; i++) {
            if (cars[i].id === editingCarId) {
                cars[i].name = carName;
                cars[i].brand = brand;
                cars[i].price = price;
                cars[i].availability = availability;
                cars[i].description = description;
                carUpdated = true;
            }
        }

        if (carUpdated === true) {
            showFormMessage("Car details updated successfully.", false);
        }
    } else {
        let newCar = {
            id: nextCarId,
            name: carName,
            brand: brand,
            price: price,
            availability: availability,
            description: description
        };

        cars.push(newCar);
        nextCarId = nextCarId + 1;
        showFormMessage("New car added successfully.", false);
    }

    renderAll();
    getElement("carForm").reset();
    editingCarId = 0;
    getElement("saveCarButton").innerHTML = "Save Car";
    getElement("carFormHeading").innerHTML = "Add a New Car";

    // false stops the browser from sending/reloading this demo form.
    return false;
}

// Put the selected car information back into the form for editing.
function editCar(carId) {
    for (let i = 0; i < cars.length; i++) {
        if (cars[i].id === carId) {
            editingCarId = carId;
            getElement("carName").value = cars[i].name;
            getElement("brand").value = cars[i].brand;
            getElement("price").value = cars[i].price;
            getElement("availability").value = cars[i].availability;
            getElement("description").value = cars[i].description;
            getElement("saveCarButton").innerHTML = "Update Car";
            getElement("carFormHeading").innerHTML = "Edit Car Details";
            showFormMessage("Edit the information and click Update Car.", false);
        }
    }
}

// Delete a selected car from the cars array.
function deleteCar(carId) {
    let updatedCars = [];

    for (let i = 0; i < cars.length; i++) {
        if (cars[i].id !== carId) {
            updatedCars.push(cars[i]);
        }
    }

    cars = updatedCars;

    if (editingCarId === carId) {
        clearCarForm();
    }

    renderAll();
    alert("Car deleted.");
}

// Change car availability by using a switch statement.
function changeCarStatus(carId) {
    for (let i = 0; i < cars.length; i++) {
        if (cars[i].id === carId) {
            switch (cars[i].availability) {
                case "Available":
                    cars[i].availability = "Reserved";
                    break;
                case "Reserved":
                    cars[i].availability = "Sold";
                    break;
                case "Sold":
                    cars[i].availability = "Available";
                    break;
            }
        }
    }

    renderAll();
}

// Change order status by using a switch statement.
function changeOrderStatus(orderId) {
    for (let i = 0; i < orders.length; i++) {
        if (orders[i].id === orderId) {
            switch (orders[i].status) {
                case "Processing":
                    orders[i].status = "Confirmed";
                    break;
                case "Confirmed":
                    orders[i].status = "Completed";
                    break;
                case "Completed":
                    orders[i].status = "Cancelled";
                    break;
                case "Cancelled":
                    orders[i].status = "Processing";
                    break;
            }
        }
    }

    renderAll();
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

// Search tables when the user releases a key.
getElement("carSearch").addEventListener("keyup", renderCars);
getElement("orderSearch").addEventListener("keyup", renderOrders);
getElement("customerSearch").addEventListener("keyup", renderCustomers);

// Show the initial dashboard data when the page opens.
renderAll();

// Log a short message for debugging in the browser console.
console.log("CarSphere Admin Dashboard is ready.");

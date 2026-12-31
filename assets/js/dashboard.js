// Toggle profile cue card
function toggleCueCard(event) {
    event.stopPropagation();
    let cueCard = document.getElementById("cueCard");
    if (!cueCard) return;
    cueCard.style.display = cueCard.style.display === "block" ? "none" : "block";
}

function closeCueCard() {
    let cueCard = document.getElementById("cueCard");
    if (cueCard) {
        cueCard.style.display = "none";
    }
}

// Reusable AJAX JSON request helper (matches course pattern)
function requestJSON(url, onSuccess, onError) {
    let xhr = new XMLHttpRequest();
    xhr.open("GET", url, true);
    xhr.onload = function () {
        if (xhr.status !== 200) {
            onError();
            return;
        }
        let data;
        try {
            data = JSON.parse(xhr.responseText);
        } catch (err) {
            onError();
            return;
        }
        onSuccess(data);
    };
    xhr.onerror = onError;
    xhr.send();
}

// Format money nicely
function formatMoney(amount) {
    return "$" + Number(amount).toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// 1. Live email availability check for Change Email
function setupEmailAvailabilityCheck() {
    let emailInput = document.getElementById("newEmail");
    let statusSpan = document.getElementById("newEmailAvailability");
    if (!emailInput || !statusSpan) return;

    let requestNumber = 0;

    emailInput.addEventListener("input", function () {
        requestNumber++;
        statusSpan.textContent = "";
    });

    emailInput.addEventListener("blur", function () {
        let value = emailInput.value.trim();
        let current = ++requestNumber;
        if (value === "" || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return;

        let url = "../Controller/check_availability.php?field=email&value=" + encodeURIComponent(value);
        requestJSON(
            url,
            function (data) {
                if (current !== requestNumber) return;
                statusSpan.textContent = data.exists ? "Email is already in use." : "Email is available.";
            },
            function () {
                if (current === requestNumber) statusSpan.textContent = "Could not verify email.";
            }
        );
    });
}

// 2. Live Order Search (AJAX + safe DOM creation via textContent)
function setupLiveOrderSearch() {
    let searchInput = document.getElementById("orderSearchInput");
    let tbody = document.getElementById("ordersTableBody");
    let statusSpan = document.getElementById("orderSearchStatus");
    if (!searchInput || !tbody) return;

    let timer;
    let requestNumber = 0;

    searchInput.addEventListener("input", function () {
        let query = searchInput.value.trim();
        let current = ++requestNumber;
        clearTimeout(timer);

        timer = setTimeout(function () {
            let url = "../Controller/searchOrders.php?q=" + encodeURIComponent(query);
            requestJSON(
                url,
                function (orders) {
                    if (current !== requestNumber) return;
                    renderOrderRows(tbody, orders);
                    if (statusSpan) {
                        statusSpan.textContent = orders.length + " order(s) found";
                    }
                },
                function () {
                    if (current === requestNumber && statusSpan) {
                        statusSpan.textContent = "Search failed.";
                    }
                }
            );
        }, 250);
    });
}

function renderOrderRows(tbody, orders) {
    tbody.innerHTML = "";
    if (!orders || orders.length === 0) {
        let tr = document.createElement("tr");
        let td = document.createElement("td");
        td.colSpan = 7;
        td.textContent = "No orders found.";
        tr.appendChild(td);
        tbody.appendChild(tr);
        return;
    }

    orders.forEach(function (ord) {
        let tr = document.createElement("tr");

        let cells = [
            ord.order_code,
            ord.car_model,
            formatMoney(ord.total_amount),
            ord.delivery_date,
            ord.payment_method + " (" + ord.payment_status + ")"
        ];

        cells.forEach(function (val) {
            let td = document.createElement("td");
            td.textContent = val;
            tr.appendChild(td);
        });

        let statusTd = document.createElement("td");
        let badge = document.createElement("span");
        badge.className = "badge status-" + String(ord.order_status).toLowerCase().replace(/\s+/g, "-");
        badge.textContent = ord.order_status;
        statusTd.appendChild(badge);
        tr.appendChild(statusTd);

        let actionTd = document.createElement("td");
        actionTd.className = "actions-cell";

        let viewBtn = document.createElement("button");
        viewBtn.type = "button";
        viewBtn.className = "btn-small";
        viewBtn.textContent = "View";
        viewBtn.addEventListener("click", function () {
            loadOrderDetailsAjax(ord.id);
        });
        actionTd.appendChild(viewBtn);

        let trackLink = document.createElement("a");
        trackLink.href = "?order_id=" + encodeURIComponent(ord.id) + "#order-tracking";
        trackLink.className = "btn-small link-btn";
        trackLink.textContent = "Track";
        actionTd.appendChild(trackLink);

        let contractLink = document.createElement("a");
        contractLink.href = "contract.php?order_code=" + encodeURIComponent(ord.order_code);
        contractLink.className = "btn-small link-btn";
        contractLink.textContent = "Contract";
        actionTd.appendChild(contractLink);

        if (ord.order_status === "Pending" || ord.order_status === "Confirmed") {
            let cancelBtn = document.createElement("button");
            cancelBtn.type = "button";
            cancelBtn.className = "btn-small btn-danger";
            cancelBtn.textContent = "Cancel";
            cancelBtn.addEventListener("click", function () {
                selectOrderForCancel(ord.id);
            });
            actionTd.appendChild(cancelBtn);
        }

        tr.appendChild(actionTd);
        tbody.appendChild(tr);
    });
}

// 3. AJAX Order Details + Order Tracking updater
function loadOrderDetailsAjax(orderId) {
    requestJSON(
        "../Controller/getOrderDetails.php?id=" + encodeURIComponent(orderId),
        function (ord) {
            let setText = function (id, text) {
                let el = document.getElementById(id);
                if (el) el.textContent = text;
            };

            setText("detailOrderCode", ord.order_code);
            setText("detailOrderStatus", ord.order_status);
            setText("detailCarModel", ord.car_model);
            setText("detailCarSpecs", (ord.engine || "-") + " / " + (ord.power || "-"));
            setText("detailUnitPrice", formatMoney(ord.unit_price));
            setText("detailTax", formatMoney(ord.tax_amount));
            setText("detailTotal", formatMoney(ord.total_amount));
            setText("detailDeliveryDate", ord.delivery_date);
            setText("detailDeliveryAddress", ord.delivery_address);
            setText("detailPaymentMethod", ord.payment_method);
            setText("detailPaymentStatus", ord.payment_status);
            setText("detailTxRef", ord.transaction_ref || "N/A");

            let payWrap = document.getElementById("simulatePaymentWrap");
            let payOrderId = document.getElementById("payOrderId");
            if (payWrap) {
                if (payOrderId) payOrderId.value = ord.id;
                let eligible = ord.payment_status === "Pending" &&
                    ord.order_status !== "Cancelled" &&
                    ord.order_status !== "Cancellation Requested";
                payWrap.style.display = eligible ? "block" : "none";
            }

            updateTrackingUI(ord.order_code, ord.order_status, ord.cancel_reason || "");

            let detailsSec = document.getElementById("order-details");
            if (detailsSec) detailsSec.scrollIntoView({ behavior: "smooth" });
        },
        function () {
            window.location.href = "?order_id=" + encodeURIComponent(orderId) + "#order-details";
        }
    );
}

function updateTrackingUI(orderCode, orderStatus, cancelReason) {
    let heading = document.getElementById("trackingHeading");
    let stepsContainer = document.getElementById("trackerSteps");
    let cancelNotice = document.getElementById("trackingCancelNotice");
    if (!heading || !stepsContainer) return;

    heading.textContent = "Tracking Order: " + orderCode + " — Current Status: " + orderStatus;

    let steps = ["Pending", "Confirmed", "In Transit", "Delivered"];
    let activeIdx = steps.indexOf(orderStatus);
    let stepNodes = stepsContainer.querySelectorAll(".track-step");
    stepNodes.forEach(function (node, idx) {
        if (activeIdx !== -1 && idx <= activeIdx) {
            node.classList.add("done");
        } else {
            node.classList.remove("done");
        }
    });

    if (cancelNotice) {
        if (orderStatus === "Cancellation Requested" || orderStatus === "Cancelled") {
            cancelNotice.textContent = "Status note: " + orderStatus + (cancelReason ? " (" + cancelReason + ")" : "");
        } else {
            cancelNotice.textContent = "";
        }
    }
}

// 4. Checkout helper functions
function chooseCarForCheckout(carId) {
    let select = document.getElementById("checkoutCarId");
    if (select) {
        select.value = String(carId);
        updateCheckoutSummary();
    }
    let sec = document.getElementById("checkout");
    if (sec) sec.scrollIntoView({ behavior: "smooth" });
}

function updateCheckoutSummary() {
    let select = document.getElementById("checkoutCarId");
    if (!select || select.selectedIndex < 0) return;

    let opt = select.options[select.selectedIndex];
    let carName = opt.getAttribute("data-name") || opt.textContent;
    let basePrice = parseFloat(opt.getAttribute("data-price") || "0");
    let tax = Math.round(basePrice * 0.05 * 100) / 100;
    let total = basePrice + tax;

    let checkedPayment = document.querySelector('input[name="paymentMethod"]:checked');
    let paymentLabel = checkedPayment ? checkedPayment.value : "Not selected";

    document.getElementById("summaryCar").textContent = carName;
    document.getElementById("summaryBase").textContent = formatMoney(basePrice);
    document.getElementById("summaryTax").textContent = formatMoney(tax);
    document.getElementById("summaryTotal").textContent = formatMoney(total);
    document.getElementById("summaryPayment").textContent = paymentLabel;
}

function selectOrderForCancel(orderId) {
    let select = document.getElementById("cancelOrderId");
    if (select) {
        select.value = String(orderId);
    }
    let sec = document.getElementById("cancel-order");
    if (sec) sec.scrollIntoView({ behavior: "smooth" });
}

// 5. Client-side form validators (returns true to submit POST to PHP)
function validateProfileForm() {
    let fullName = document.getElementById("profileFullName").value.trim();
    let phone = document.getElementById("profilePhone").value.trim();
    let address = document.getElementById("profileAddress").value.trim();
    let errBox = document.getElementById("jsProfileErrors");
    let errors = [];

    if (fullName === "") errors.push("Full name is required.");
    if (!/^\d{11}$/.test(phone)) errors.push("Phone must be 11 digits.");
    if (address === "") errors.push("Address is required.");

    errBox.textContent = errors.join(" ");
    return errors.length === 0;
}

function validateEmailForm() {
    let newEmail = document.getElementById("newEmail").value.trim();
    let confirmEmail = document.getElementById("confirmEmail").value.trim();
    let password = document.getElementById("emailCurrentPassword").value;
    let errBox = document.getElementById("jsEmailErrors");
    let errors = [];

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(newEmail)) {
        errors.push("Enter a valid new email address.");
    }
    if (confirmEmail !== newEmail) {
        errors.push("Email addresses do not match.");
    }
    if (password === "") {
        errors.push("Current password is required.");
    }

    errBox.textContent = errors.join(" ");
    return errors.length === 0;
}

function validatePasswordForm() {
    let currentPassword = document.getElementById("currentPassword").value;
    let newPassword = document.getElementById("newPassword").value;
    let confirmNew = document.getElementById("confirmNewPassword").value;
    let errBox = document.getElementById("jsPasswordErrors");
    let errors = [];

    if (currentPassword === "") errors.push("Current password is required.");
    if (newPassword.length < 6) errors.push("New password must be at least 6 characters.");
    if (confirmNew !== newPassword) errors.push("New passwords do not match.");

    errBox.textContent = errors.join(" ");
    return errors.length === 0;
}

function validateCheckoutForm() {
    let deliveryDate = document.getElementById("checkoutDeliveryDate").value;
    let address = document.getElementById("checkoutAddress").value.trim();
    let payment = document.querySelector('input[name="paymentMethod"]:checked');
    let agree = document.getElementById("checkoutAgree").checked;
    let errBox = document.getElementById("jsCheckoutErrors");
    let errors = [];

    if (deliveryDate === "") errors.push("Select a delivery date.");
    if (address === "") errors.push("Delivery address is required.");
    if (!payment) errors.push("Select a payment method.");
    if (!agree) errors.push("Agree to the terms and conditions.");

    errBox.textContent = errors.join(" ");
    return errors.length === 0;
}

function validateCancelForm() {
    let reason = document.getElementById("cancelReason").value.trim();
    let confirm = document.getElementById("confirmCancel").checked;
    let errBox = document.getElementById("jsCancelErrors");
    let errors = [];

    if (reason.length < 5) errors.push("Provide a cancellation reason (at least 5 characters).");
    if (!confirm) errors.push("Please confirm the cancellation checkbox.");

    errBox.textContent = errors.join(" ");
    return errors.length === 0;
}

// Highlight active subnav item while scrolling
function setupScrollSpy() {
    let links = document.querySelectorAll(".subnav a");
    if (!links.length) return;

    let sections = [];
    links.forEach(function (link) {
        let id = link.getAttribute("href");
        if (id && id.startsWith("#")) {
            let el = document.querySelector(id);
            if (el) sections.push({ el: el, link: link });
        }
    });

    function onScroll() {
        let scrollPos = window.scrollY + 170;
        let current = sections[0];
        sections.forEach(function (item) {
            if (item.el.offsetTop <= scrollPos) {
                current = item;
            }
        });
        links.forEach(function (l) { l.classList.remove("sub-active"); });
        if (current) current.link.classList.add("sub-active");
    }

    window.addEventListener("scroll", onScroll);
    onScroll();
}

// Terms & Conditions Modal Popup (syncs checkbox with #checkoutAgree)
function openTermsModal() {
    let modal = document.getElementById("termsModal");
    let checkoutAgree = document.getElementById("checkoutAgree");
    let modalAgree = document.getElementById("modalTermsAgree");
    if (!modal) return;
    if (checkoutAgree && modalAgree) {
        modalAgree.checked = checkoutAgree.checked;
    }
    modal.style.display = "flex";
    modal.classList.add("open");
}

function closeTermsModal() {
    let modal = document.getElementById("termsModal");
    if (modal) {
        modal.classList.remove("open");
        modal.style.display = "none";
    }
}

function setupTermsModalSync() {
    let modal = document.getElementById("termsModal");
    let checkoutAgree = document.getElementById("checkoutAgree");
    let modalAgree = document.getElementById("modalTermsAgree");
    if (!modal) return;

    if (modalAgree && checkoutAgree) {
        modalAgree.addEventListener("change", function () {
            checkoutAgree.checked = modalAgree.checked;
        });
        checkoutAgree.addEventListener("change", function () {
            modalAgree.checked = checkoutAgree.checked;
        });
    }

    modal.addEventListener("click", function (event) {
        if (event.target === modal) {
            closeTermsModal();
        }
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && modal.classList.contains("open")) {
            closeTermsModal();
        }
    });
}

document.addEventListener("DOMContentLoaded", function () {
    let navAvatar = document.getElementById("navAvatar");
    if (navAvatar) navAvatar.onclick = toggleCueCard;
    document.onclick = closeCueCard;

    setupEmailAvailabilityCheck();
    setupLiveOrderSearch();
    updateCheckoutSummary();
    setupScrollSpy();
    setupTermsModalSync();
});

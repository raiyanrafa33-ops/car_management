// Menu te login status dekhay (AJAX diye PHP SESSION check kore)

function loadUser() {
    fetch("../api/auth.php?action=status")
        .then(function (response) {
            return response.json();
        })
        .then(function (user) {
            var box = document.getElementById("user-area");

            if (user.logged_in) {
                box.innerHTML = "Hello, " + user.name + " (ID: " + user.id + ") "
                    + '<a href="#" onclick="logout()">Logout</a>';
            } else {
                box.innerHTML = '<a href="../account/login.html">Login</a> '
                    + '<a href="../account/signup.html">Sign Up</a>';
            }
        });
}

function logout() {
    fetch("../api/auth.php?action=logout")
        .then(function () {
            window.location = "cars.html";
        });
}

loadUser();

// Popup message dekhay (alert er bodole)
function showPopup(message) {
    document.getElementById("popup-text").innerHTML = message;
    document.getElementById("popup").style.display = "block";
}

function closePopup() {
    document.getElementById("popup").style.display = "none";
}

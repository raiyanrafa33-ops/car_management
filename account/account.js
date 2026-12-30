// Login ar Sign Up page er JavaScript (AJAX diye PHP te pathay)

// ---------- Sign Up ----------
function signup() {
    var data = new FormData();
    data.append("name", document.getElementById("name").value);
    data.append("username", document.getElementById("username").value);
    data.append("email", document.getElementById("email").value);
    data.append("password", document.getElementById("password").value);

    fetch("../api/auth.php?action=signup", { method: "POST", body: data })
        .then(function (response) {
            return response.json();
        })
        .then(function (result) {
            if (result.success) {
                alert("Account created! You are logged in.");
                window.location = "../cars/cars.html";
            } else {
                document.getElementById("message").innerHTML = result.message;
            }
        });
}

// ---------- Login ----------
function login() {
    var data = new FormData();
    data.append("username", document.getElementById("username").value);
    data.append("password", document.getElementById("password").value);
    if (document.getElementById("remember").checked) {
        data.append("remember", "yes");
    }

    fetch("../api/auth.php?action=login", { method: "POST", body: data })
        .then(function (response) {
            return response.json();
        })
        .then(function (result) {
            if (result.success) {
                window.location = "../cars/cars.html";
            } else {
                var message = result.message;
                if (result.no_account) {
                    message += ' <a href="signup.html">Create an account</a>';
                }
                document.getElementById("message").innerHTML = message;
            }
        });
}

// ---------- button gula chalu kora ----------
var signupBtn = document.getElementById("signup-btn");
var loginBtn = document.getElementById("login-btn");

if (signupBtn) {
    signupBtn.onclick = signup;
}

if (loginBtn) {
    loginBtn.onclick = login;

    // COOKIE: Remember me korle username auto boshe jabe
    fetch("../api/auth.php?action=status")
        .then(function (response) {
            return response.json();
        })
        .then(function (user) {
            if (user.remembered != "") {
                document.getElementById("username").value = user.remembered;
                document.getElementById("remember").checked = true;
            }
        });
}

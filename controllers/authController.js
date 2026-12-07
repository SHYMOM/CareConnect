function isValidEmail(email) {
    if (email.indexOf("@") === -1 || email.indexOf(".") === -1) {
        return false;
    }
    var atIndex = email.indexOf("@");
    var dotIndex = email.lastIndexOf(".");
    return atIndex > 0 && dotIndex > atIndex + 1 && dotIndex < email.length - 1;
}

function isValidPhone(phone) {
    return /^01[0-9]{9}$/.test(phone);
}

function isValidPassword(password) {
    return password.length >= 6;
}

function showFormMessage(message, type) {
    var box = document.getElementById("form-message");
    if (!box) {
        alert(message);
        return;
    }
    box.className = "alert alert-" + type;
    box.textContent = message;
    box.classList.remove("hidden");
}

function hideFormMessage() {
    var box = document.getElementById("form-message");
    if (box) {
        box.className = "alert hidden";
        box.textContent = "";
    }
}

function toggleRoleFields() {
    var roleSelect = document.getElementById("role");
    if (!roleSelect) {
        return;
    }

    var role = roleSelect.value;
    var sections = document.querySelectorAll(".role-fields");

    for (var i = 0; i < sections.length; i++) {
        var section = sections[i];
        var isActive = section.getAttribute("data-role") === role;
        section.classList.toggle("hidden", !isActive);

        var fields = section.querySelectorAll("input, select, textarea");
        for (var j = 0; j < fields.length; j++) {
            fields[j].required = isActive && fields[j].getAttribute("data-required") === "true";
        }
    }
}

function getFormData(formId) {
    var form = document.getElementById(formId);
    var data = {};
    if (!form) {
        return data;
    }

    for (var i = 0; i < form.elements.length; i++) {
        var field = form.elements[i];
        if (!field.name) {
            continue;
        }
        if (field.type === "checkbox") {
            data[field.name] = field.checked ? 1 : 0;
        } else {
            data[field.name] = field.value;
        }
    }

    return data;
}

function postAuth(action, data) {
    return fetch("../api/auth.php?action=" + action, {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify(data)
    }).then(function (response) {
        return response.json().then(function (result) {
            result.ok = response.ok;
            return result;
        });
    });
}

function validateLogin() {
    hideFormMessage();

    var email = document.getElementById("email").value;
    var password = document.getElementById("password").value;
    var role = document.getElementById("role").value;
    var button = document.querySelector("#login-form button[type='submit']");

    if (email === "" || password === "") {
        showFormMessage("Please enter both email and password.", "danger");
        return false;
    }

    if (!isValidEmail(email)) {
        showFormMessage("Please enter a valid email address.", "danger");
        return false;
    }

    if (!isValidPassword(password)) {
        showFormMessage("Password must be at least 6 characters long.", "danger");
        return false;
    }

    if (role === "") {
        showFormMessage("Please select your role.", "danger");
        return false;
    }

    if (button) {
        button.disabled = true;
        button.textContent = "Logging in...";
    }

    postAuth("login", {
        email: email,
        password: password,
        role: role
    }).then(function (result) {
        if (!result.ok || !result.success) {
            showFormMessage(result.message || "Login failed.", "danger");
            if (button) {
                button.disabled = false;
                button.textContent = "Login";
            }
            return;
        }
        window.location.href = result.data.redirect;
    }).catch(function () {
        showFormMessage("Could not connect to the server.", "danger");
        if (button) {
            button.disabled = false;
            button.textContent = "Login";
        }
    });

    return false;
}

function validateRegister() {
    hideFormMessage();

    var data = getFormData("register-form");
    var button = document.querySelector("#register-form button[type='submit']");

    if (data.fullname === "" || data.email === "" || data.phone === "" || data.address === "" || data.password === "") {
        showFormMessage("Please fill in all common fields.", "danger");
        return false;
    }

    if (!isValidEmail(data.email)) {
        showFormMessage("Please enter a valid email address.", "danger");
        return false;
    }

    if (!isValidPhone(data.phone)) {
        showFormMessage("Phone number must be 11 digits and start with 01.", "danger");
        return false;
    }

    if (!isValidPassword(data.password)) {
        showFormMessage("Password must be at least 6 characters long.", "danger");
        return false;
    }

    if (data.password !== data.confirm_password) {
        showFormMessage("Passwords do not match.", "danger");
        return false;
    }

    if (data.role === "") {
        showFormMessage("Please select a role.", "danger");
        return false;
    }

    if (data.role === "care-seeker" && !isValidPhone(data.emergency_contact_phone)) {
        showFormMessage("Emergency contact phone must be 11 digits and start with 01.", "danger");
        return false;
    }

    if (button) {
        button.disabled = true;
        button.textContent = "Creating account...";
    }

    postAuth("register", data).then(function (result) {
        if (!result.ok || !result.success) {
            showFormMessage(result.message || "Registration failed.", "danger");
            if (button) {
                button.disabled = false;
                button.textContent = "Register Account";
            }
            return;
        }

        showFormMessage(result.message, "success");
        if (button) {
            button.textContent = "Account created";
        }

        setTimeout(function () {
            window.location.href = "login.html";
        }, 2500);
    }).catch(function () {
        showFormMessage("Could not connect to the server.", "danger");
        if (button) {
            button.disabled = false;
            button.textContent = "Register Account";
        }
    });

    return false;
}

function resetPassword() {
    var email = document.getElementById("email").value;
    if (email === "") {
        alert("Please enter your email.");
        return false;
    }

    if (!isValidEmail(email)) {
        alert("Please enter a valid email address.");
        return false;
    }

    alert("Password reset instructions sent to " + email);
    window.location.href = "login.html";
    return false;
}

function saveProfile() {
    var email = document.getElementById("email").value;
    var phone = document.getElementById("phone").value;

    if (!isValidEmail(email)) {
        alert("Please enter a valid email address.");
        return false;
    }

    if (!isValidPhone(phone)) {
        alert("Please enter a valid 11-digit phone number.");
        return false;
    }

    alert("Profile details updated successfully!");
    return false;
}

function updatePassword() {
    var newPass = document.getElementById("new_password").value;
    var confirmPass = document.getElementById("confirm_password").value;

    if (newPass === "") {
        alert("Please enter a new password.");
        return false;
    }

    if (!isValidPassword(newPass)) {
        alert("New password must be at least 6 characters long.");
        return false;
    }

    if (newPass !== confirmPass) {
        alert("New passwords do not match!");
        return false;
    }

    alert("Password changed successfully!");
    return false;
}

document.addEventListener("DOMContentLoaded", function () {
    if (document.getElementById("register-form")) {
        toggleRoleFields();
    }
});

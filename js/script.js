
document.addEventListener("DOMContentLoaded", function() {

    console.log("Code Rush Loaded Successfully!");

});



const loginForm = document.getElementById("loginForm");

if (loginForm) {
    loginForm.addEventListener("submit", function(event) {

        const username = document.getElementById("username").value.trim();
        const password = document.getElementById("password").value;

        const message = document.getElementById("loginMessage");

        if (username === "" || password.trim() === "") {
            event.preventDefault();

            message.style.color = "#ff6b6b";
            message.textContent = "Please fill all fields.";

            return;
        }

        // Allow valid form submission to PHP

    });
}


// REGISTRATION PAGE - SHOW/HIDE PASSWORD

const toggleRegPassword = document.getElementById("toggleRegPassword");

if (toggleRegPassword) {
    toggleRegPassword.addEventListener("click", function() {

        const password = document.getElementById("regPassword");

        if (password.type === "password") {
            password.type = "text";
            toggleRegPassword.textContent = "Hide";
        } else {
            password.type = "password";
            toggleRegPassword.textContent = "Show";
        }

    });
}


const toggleConfirmPassword = document.getElementById("toggleConfirmPassword");

if (toggleConfirmPassword) {
    toggleConfirmPassword.addEventListener("click", function() {

        const password = document.getElementById("confirmPassword");

        if (password.type === "password") {
            password.type = "text";
            toggleConfirmPassword.textContent = "Hide";
        } else {
            password.type = "password";
            toggleConfirmPassword.textContent = "Show";
        }

    });
}


// REGISTRATION FORM

const registerForm = document.getElementById("registerForm");

if (registerForm) {
    registerForm.addEventListener("submit", function(event) {

        const username = document.getElementById("regUsername").value.trim();
        const password = document.getElementById("regPassword").value;
        const confirmPassword = document.getElementById("confirmPassword").value;
        const terms = document.getElementById("terms").checked;
        const message = document.getElementById("registerMessage");

        if (username === "" || password.trim() === "" || confirmPassword.trim() === "") {
            event.preventDefault();
            message.style.color = "#ff6b6b";
            message.textContent = "Please fill all fields.";
            return;
        }

        if (password !== confirmPassword) {
            event.preventDefault();
            message.style.color = "#ff6b6b";
            message.textContent = "Passwords do not match.";
            return;
        }

        if (!terms) {
            event.preventDefault();
            message.style.color = "#ff6b6b";
            message.textContent = "Please accept Terms and Conditions.";
            return;
        }

        // Valid form will submit to PHP.

    });
}


// DASHBOARD PAGE

const dashboardWelcome = document.querySelector(".dashboard-welcome h1");

if (dashboardWelcome) {

    const playerName = localStorage.getItem("playerName");

    if (playerName) {

        const nameSpan = dashboardWelcome.querySelector("span");

        if (nameSpan) {
            nameSpan.textContent = playerName.toUpperCase();
        } else {
            dashboardWelcome.textContent = "WELCOME BACK, " + playerName.toUpperCase() + "!";
        }

    }

}

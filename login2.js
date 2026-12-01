
const loginForm = document.getElementById("loginForm");
const emailInput = document.getElementById("email");
const passwordInput = document.getElementById("password");
const errorMessage = document.getElementById("errorMessage");

loginForm.addEventListener("submit", function (event) {

    // Clear previous error message
    errorMessage.textContent = "";

    const email = emailInput.value.trim();
    const password = passwordInput.value;

    // Check whether both fields are filled in
    if (email === "" || password.trim() === "") {
        event.preventDefault();
        errorMessage.textContent = "Please enter your email and password.";
        return;
    }

    // If the information is valid, the form
    // is submitted to login.php for authentication.


});

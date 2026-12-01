const employeeForm = document.getElementById("employeeForm");

const passwordInput = document.getElementById("password");
const repeatPasswordInput = document.getElementById("password-repeat");
const formMessage = document.getElementById("formMessage");


employeeForm.addEventListener("submit", function(event) {

    // Clear previous messages
    formMessage.textContent = "";
    formMessage.className = "form-message";


    // Get the password
    const password = passwordInput.value;


    // Check password length
    if (password.length < 8) {

        event.preventDefault();

        formMessage.textContent =
            "Password must contain at least 8 characters.";

        formMessage.classList.add("error");

        return;
    }


    // Check that both passwords match
    if (password !== repeatPasswordInput.value) {

        event.preventDefault();

        formMessage.textContent =
            "The passwords do not match.";

        formMessage.classList.add("error");

        return;
    }


    // Stop the form from submitting (frontend demonstration only)
    event.preventDefault();

    formMessage.textContent =
        "The form is complete. Account creation is not connected yet.";

    formMessage.classList.add("success");

});

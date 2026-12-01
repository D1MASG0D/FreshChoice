// Page to open after logging out. Change this to your real login page.
const LOGIN_PAGE = "../Log in/login2.htm";

// Placeholder manager details (frontend demonstration only).
// Replace with data from your server or login session.
const manager = {
    fullName: "First Last",
    managerId: "M-001",
    email: "manager@example.com",
    phone: "0612345678"
};


const profileName = document.getElementById("profileName");
const avatar = document.getElementById("avatar");
const fullNameInput = document.getElementById("fullName");
const managerIdInput = document.getElementById("managerId");
const emailInput = document.getElementById("email");
const phoneInput = document.getElementById("phone");
const logoutButton = document.getElementById("logoutButton");


// Fill the page with the manager's details
function showManagerDetails() {

    profileName.textContent = manager.fullName;
    fullNameInput.value = manager.fullName;
    managerIdInput.value = manager.managerId;
    emailInput.value = manager.email;
    phoneInput.value = manager.phone;

    // Show the initials in the profile circle
    const initials = manager.fullName
        .split(" ")
        .filter(Boolean)
        .map(function(part) { return part[0].toUpperCase(); })
        .slice(0, 2)
        .join("");

    avatar.textContent = initials;
}


// Log out
logoutButton.addEventListener("click", function() {

    // TODO: also clear the saved login session here
    window.location.href = LOGIN_PAGE;

});


showManagerDetails();

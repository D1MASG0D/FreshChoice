
// Get the header buttons
const notificationsButton = document.getElementById("notificationsButton");
const accountButton = document.getElementById("accountButton");


// Get the overview buttons
const calendarButton = document.getElementById("calendarButton");
const requestsButton = document.getElementById("requestsButton");
const statisticsButton = document.getElementById("statisticsButton");
const createAccountButton = document.getElementById("createAccountButton");


// Notifications button
notificationsButton.addEventListener("click", function () {
    window.location.href = "../Notifications/notifications.htm";
});


// Manager account button
accountButton.addEventListener("click", function () {
    window.location.href = "../Manager account/manager-account.htm";
});


// Calendar button
calendarButton.addEventListener("click", function () {
    window.location.href = "../Calendar/calendar.htm";
});


// Requests button
requestsButton.addEventListener("click", function () {
    window.location.href = "../Employee requests/requests.htm";
});


// Statistics button
statisticsButton.addEventListener("click", function () {
    window.location.href = "../Statistics/statistics.htm";
});


// Create employee account button
createAccountButton.addEventListener("click", function () {
    window.location.href = "../Employee account creation/create-employee2.htm";
});

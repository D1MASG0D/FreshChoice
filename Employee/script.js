function get(id) {
    return document.getElementById(id);
}

// MENU

function openMenu() {
    get("sideMenu").classList.add("open");
    get("overlay").classList.add("open");
}

function closeMenu() {
    get("sideMenu").classList.remove("open");
    get("overlay").classList.remove("open");
}

function logout() {
    alert("Logout is not connected yet.");
}


// EMPLOYEE INFORMATION

function showEmployee() {
    get("employeeId").innerText = "EMP001";
    get("employeeEmail").innerText = "emma@example.com";
    get("employeePhone").innerText = "Not provided";
    get("employeeDepartment").innerText = "Supermarket";
    get("employeePosition").innerText = "Employee";
}


// SHIFT CHANGE

function getResponse() {
    return localStorage.getItem("shiftResponse");
}

function hasNewRequest() {
    return !getResponse();
}

function acceptRequest() {
    saveResponse("accepted");
}

function declineRequest() {
    saveResponse("declined");
}

function saveResponse(response) {
    if (hasNewRequest()) {
        localStorage.setItem("shiftResponse", response);
    }

    window.location.href = "shift-alerts.html";
}


// NOTIFICATION BELL

function showBell() {
    let unread = localStorage.getItem("notificationsRead") !== "yes";

    get("bellDot").hidden = !unread && !hasNewRequest();
}


// SCHEDULE DATA

function getShifts() {
    let shifts = [
        {id: 1, day: "Monday, 7 December", time: "09:00–17:00"},
        {id: 2, day: "Wednesday, 9 December", time: "12:00–20:00"},
        {id: 3, day: "Friday, 11 December", time: "09:00–17:00"}
    ];

    if (getResponse() === "accepted") {
        shifts[2].day = "Saturday, 12 December";
        shifts[2].time = "12:00–20:00";
    }

    return shifts;
}


// MY SCHEDULE

let week = 0;

function previousWeek() {
    week--;
    showWeek();
}

function nextWeek() {
    week++;
    showWeek();
}

function showWeek() {
    let dates = [
        "30 Nov – 6 Dec 2026",
        "7–13 December 2026",
        "14–20 December 2026"
    ];

    get("weekDate").innerText = dates[week + 1];
    get("weeklyShifts").innerHTML = "";

    get("previousButton").disabled = week === -1;
    get("nextButton").disabled = week === 1;

    get("emptyWeek").hidden = week === 0;
    get("totalHours").innerText = "0 hours";

    if (week === 0) {
        for (let shift of getShifts()) {
            get("weeklyShifts").innerHTML += `
                <div class="shift">
                    <div class="shift-time">
                        <strong>${shift.day}</strong>
                        <strong>${shift.time}</strong>
                    </div>
                    <span class="status">• Scheduled</span>
                </div>
            `;
        }

        get("totalHours").innerText = "24 hours";
    }
}




// SHIFT ALERTS

function showAlerts() {
    let response = getResponse();

    get("changeNotification").hidden = !hasNewRequest();
    get("noRequests").hidden = hasNewRequest();
    get("latestRequest").hidden = hasNewRequest();

    if (response === "accepted") {
        get("requestStatus").innerText = "Accepted";
        get("requestStatus").className = "accepted";
        get("requestMessage").innerText = "Shift changed to Saturday.";
        get("reminderTime").innerText = "Saturday · 12:00–20:00";
    }

    if (response === "declined") {
        get("requestStatus").innerText = "Declined";
        get("requestStatus").className = "declined";
        get("requestMessage").innerText = "Original shift unchanged.";
    }

    if (localStorage.getItem("notificationsRead") === "yes") {
        markAsRead();
    }
}

function markAsRead() {
    get("notification1").classList.remove("unread");
    get("notification2").classList.remove("unread");

    get("dot1").hidden = true;
    get("dot2").hidden = true;

    localStorage.setItem("notificationsRead", "yes");
}


// REQUEST A DAY OFF

function getRequests() {
    return JSON.parse(localStorage.getItem("dayOffRequests") || "[]");
}

function showDayOffShifts() {
    get("shiftoptions").innerHTML = "";

    let requests = getRequests();
    let available = 0;

    for (let shift of getShifts()) {
        let requested = requests.some(request => request.day === shift.day);

        if (!requested) {
            available++;

            get("shiftoptions").innerHTML += `
                <label class="shift-option">
                    <input type="radio" name="shift" value="${shift.id}" required>
                    <span>${shift.day}<br>${shift.time}</span>
                </label>
            `;
        }
    }

    if (available === 0) {
        get("shiftoptions").innerText = "No shifts available.";
    }

    get("dayofffrom").querySelector("button").disabled = available === 0;
}

function sendDayOffRequest(event) {
    event.preventDefault();

    let selected = document.querySelector('input[name="shift"]:checked');

    if (!selected) {
        return;
    }

    let requests = getRequests();

    for (let shift of getShifts()) {
        if (shift.id === Number(selected.value)) {
            requests.push({
                day: shift.day,
                time: shift.time
            });
        }
    }

    localStorage.setItem("dayOffRequests", JSON.stringify(requests));

    get("dayofffrom").reset();
    get("dayOffMessage").innerText = "Demo request saved.";

    showDayOffShifts();
    showDayOffHistory();
}

function showDayOffHistory() {
    get("dayOffHistory").innerHTML = "";

    for (let request of getRequests()) {
        let card = document.createElement("div");

        card.className = "shift";
        card.innerText = request.day + "\n" + request.time + "\nPending";

        get("dayOffHistory").appendChild(card);
    }
}


// MY AVAILABILITY

let days = [
    "Monday", "Tuesday", "Wednesday",
    "Thursday", "Friday", "Saturday", "Sunday"
];

function showAvailability() {
    get("availabilityDays").innerHTML = "";

    let saved = JSON.parse(localStorage.getItem("employeeAvailability") || "[]");

    for (let i = 0; i < days.length; i++) {
        get("availabilityDays").innerHTML += `
            <div class="availability-day">
                <label class="day-label">
                    <input type="checkbox" id="day${i}">
                    ${days[i]}
                </label>

                <div class="time-fields">
                    <label>From
                        <input type="time" id="start${i}" value="09:00">
                    </label>

                    <label>Until
                        <input type="time" id="end${i}" value="17:00">
                    </label>
                </div>
            </div>
        `;
    }

    for (let i = 0; i < saved.length; i++) {
        get("day" + i).checked = saved[i].available;
        get("start" + i).value = saved[i].start;
        get("end" + i).value = saved[i].end;
    }
}

function saveAvailability(event) {
    event.preventDefault();

    let availability = [];

    for (let i = 0; i < days.length; i++) {
        let available = get("day" + i).checked;
        let start = get("start" + i).value;
        let end = get("end" + i).value;

        if (available && (!start || !end || start >= end)) {
            get("availabilityMessage").innerText = "Check the hours for " + days[i];
            return;
        }

        availability.push({
            day: days[i],
            available: available,
            start: start,
            end: end
        });
    }

    localStorage.setItem("employeeAvailability", JSON.stringify(availability));

    get("availabilityMessage").innerText = "Availability saved on this device.";
}


// LOAD EACH PAGE

function loadPage() {
    if (get("bellDot")) {
        showBell();
    }

    if (get("employeeId")) {
        showEmployee();
    }

if (get("weeklyShifts")) {
    showWeek();
}

    if (get("changeNotification")) {
        showAlerts();
    }

    if (get("changeRequest")) {
        get("acceptButton").disabled = !hasNewRequest();
        get("declineButton").disabled = !hasNewRequest();
        get("completedMessage").hidden = hasNewRequest();
    }

    if (get("dayofffrom")) {
        showDayOffShifts();
        showDayOffHistory();
        get("dayofffrom").onsubmit = sendDayOffRequest;
    }

    if (get("availabilityForm")) {
        showAvailability();
        get("availabilityForm").onsubmit = saveAvailability;
    }
}

window.addEventListener("pageshow", loadPage);
window.addEventListener("storage", loadPage);

// DATABASE CONNECTION

let data;
let week = 0;
let firstMonday;
let employeeShifts = [];

function get(id) {
    return document.getElementById(id);
}

async function loadData(date = "") {
    let address = "connection.php";

    if (date) {
        address += "?week=" + encodeURIComponent(date);
    }

    let response = await fetch(address, {
        cache: "no-store"
    });

    if (response.status === 401 || response.status === 403) {
        window.location.href = "../login";
        throw new Error("Please log in as an employee.");
    }

    if (!response.ok) {
        throw new Error("Could not connect to the database.");
    }

    return await response.json();
}

// SEND INFORMATION TO PHP

async function sendData(address, values, destination) {
    values.csrf = data.csrf;

    let response = await fetch(address, {
        method: "POST",
        body: new URLSearchParams(values)
    });

    if (!response.ok || !response.redirected) {
        throw new Error("The request could not be saved.");
    }

    let page = new URL(response.url).pathname;

    if (page.endsWith("/login")) {
        window.location.href = "../login";
        throw new Error("Please log in again.");
    }

    if (!page.endsWith(destination)) {
        throw new Error("Unexpected response from the server.");
    }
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

// LOGOUT

function logout() {
    if (!data) {
        alert("Please wait for the page to load.");
        return;
    }

    let form = document.createElement("form");

    form.method = "POST";
    form.action = "../logout";

    let token = document.createElement("input");

    token.type = "hidden";
    token.name = "csrf";
    token.value = data.csrf;

    form.appendChild(token);
    document.body.appendChild(form);

    form.submit();
}

// EMPLOYEE INFORMATION

function showEmployee() {
    let employee = data.employee;

    let names = document.querySelectorAll(".employee-name");

    for (let name of names) {
        name.innerText = employee.name;
    }

    if (get("employeeId")) {
        get("employeeId").innerText = employee.id;
        get("employeeEmail").innerText = employee.email;
        get("employeePhone").innerText =
            employee.phone || "Not provided";

        get("employeeDepartment").innerText =
            "Not provided";

        get("employeePosition").innerText = "Employee";
    }
}

// DATE AND TIME

function formatDate(date) {
    return new Date(date + "T12:00:00")
        .toLocaleDateString("en-GB", {
            weekday: "long",
            day: "numeric",
            month: "long"
        });
}

function formatTime(time) {
    return time.substring(0, 5);
}

function shiftTime(shift) {
    return formatTime(shift.start_time) +
        " – " + formatTime(shift.end_time);
}

function addDays(date, days) {
    let newDate = new Date(date + "T12:00:00");

    newDate.setDate(newDate.getDate() + days);

    let year = newDate.getFullYear();
    let month = String(newDate.getMonth() + 1)
        .padStart(2, "0");
    let day = String(newDate.getDate())
        .padStart(2, "0");

    return year + "-" + month + "-" + day;
}

function todayDate() {
    let today = new Date();

    let year = today.getFullYear();
    let month = String(today.getMonth() + 1)
        .padStart(2, "0");
    let day = String(today.getDate())
        .padStart(2, "0");

    return year + "-" + month + "-" + day;
}

// CREATE SHIFT CARDS

function createShiftCard(day, time, status) {
    let card = document.createElement("div");
    card.className = "shift";

    let information = document.createElement("div");
    information.className = "shift-time";

    let dateText = document.createElement("strong");
    dateText.innerText = day;

    let timeText = document.createElement("strong");
    timeText.innerText = time;

    let statusText = document.createElement("span");
    statusText.className = "status";
    statusText.innerText = status;

    information.appendChild(dateText);
    information.appendChild(timeText);

    card.appendChild(information);
    card.appendChild(statusText);

    return card;
}

// MY SCHEDULE

async function previousWeek() {
    if (week > 0) {
        await changeWeek(week - 1);
    }
}

async function nextWeek() {
    if (week < 8) {
        await changeWeek(week + 1);
    }
}

async function changeWeek(newWeek) {
    get("previousButton").disabled = true;
    get("nextButton").disabled = true;

    try {
        let date = addDays(firstMonday, newWeek * 7);

        data = await loadData(date);
        week = newWeek;

        showWeek();
        showPostedShifts();

    } catch (error) {
        alert(error.message);
    } finally {
        get("previousButton").disabled = week === 0;
        get("nextButton").disabled = week === 8;
    }
}

function showWeek() {
    get("weekDate").innerText =
        formatDate(data.monday) + " – " +
        formatDate(data.sunday);

    get("weeklyShifts").innerHTML = "";

    get("previousButton").disabled = week === 0;
    get("nextButton").disabled = week === 8;

    get("emptyWeek").hidden = data.shifts.length !== 0;

    for (let shift of data.shifts) {
        let card = createShiftCard(
            formatDate(shift.work_date),
            shiftTime(shift),
            "• Scheduled"
        );

        get("weeklyShifts").appendChild(card);
    }

    get("totalHours").innerText =
        data.totalHours + " hours";
}

// MANAGER-POSTED SHIFTS

function showPostedShifts() {
    let container = get("postedShifts");

    if (!container) {
        let heading = document.createElement("h2");

        heading.className = "history-title";
        heading.innerText = "Manager-Posted Shifts";

        container = document.createElement("div");
        container.id = "postedShifts";

        let main = document.querySelector(".page-content");

        main.appendChild(heading);
        main.appendChild(container);
    }

    container.innerHTML = "";

    if (data.openShifts.length === 0) {
        container.innerText = "No available shifts.";
        return;
    }

    for (let shift of data.openShifts) {
        let card = createShiftCard(
            formatDate(shift.work_date),
            shiftTime(shift),
            "Available"
        );

        let store = document.createElement("p");

        store.innerText = shift.store_name +
            " | Employees needed: " + shift.needed;

        card.appendChild(store);
        container.appendChild(card);
    }
}

// GET UPCOMING SHIFTS

async function getUpcomingShifts() {
    let shifts = [];

    for (let i = 0; i <= 8; i++) {
        let date = addDays(firstMonday, i * 7);

        let result;

        if (date === data.monday) {
            result = data;
        } else {
            result = await loadData(date);
        }

        for (let shift of result.shifts) {
            if (shift.work_date >= todayDate()) {
                shifts.push(shift);
            }
        }
    }

    shifts.sort(function(a, b) {
        let first = a.work_date + a.start_time;
        let second = b.work_date + b.start_time;

        return first.localeCompare(second);
    });

    return shifts;
}

// NOTIFICATION BELL

function notificationKey() {
    return "notificationsRead_" + data.employee.id;
}

function currentNotifications() {
    return JSON.stringify(employeeShifts.slice(0, 2));
}

function showBell() {
    let saved = localStorage.getItem(notificationKey());

    get("bellDot").hidden =
        employeeShifts.length === 0 ||
        saved === currentNotifications();
}

// SHIFT CHANGE DEMO

function responseKey() {
    return "shiftResponse_" + data.employee.id;
}

function getResponse() {
    return localStorage.getItem(responseKey());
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
    if (!data) {
        return;
    }

    if (hasNewRequest()) {
        localStorage.setItem(responseKey(), response);
    }

    window.location.href = "shift-alerts.html";
}

// SHIFT ALERTS

function showAlerts() {
    let response = getResponse();

    let first = employeeShifts[0];
    let second = employeeShifts[1];

    get("notification1").hidden = !first;
    get("notification2").hidden = !second;

    if (first) {
        get("notification1").querySelector("p").innerText =
            formatDate(first.work_date) +
            " · " + shiftTime(first);
    }

    if (second) {
        get("reminderTime").innerText =
            formatDate(second.work_date) +
            " · " + shiftTime(second);
    }

    let notice = document.createElement("p");

    notice.innerText =
        "Shift change requests below are demonstrations. " +
        "They do not change your real schedule.";

    get("changeNotification").before(notice);

    get("changeNotification").querySelector("h3").innerText =
        "Demo Shift Change Request";

    get("changeNotification").querySelectorAll("p")[1]
        .innerText = "Example of a proposed shift change.";

    get("changeNotification").hidden = !hasNewRequest();
    get("noRequests").hidden = hasNewRequest();
    get("latestRequest").hidden = hasNewRequest();

    get("noRequests").innerText =
        "No new demo shift change requests.";

    if (response === "accepted") {
        get("requestStatus").innerText = "Accepted (Demo)";
        get("requestStatus").className = "accepted";

        get("requestMessage").innerText =
            "Demo accepted. Your real schedule is unchanged.";
    }

    if (response === "declined") {
        get("requestStatus").innerText = "Declined (Demo)";
        get("requestStatus").className = "declined";

        get("requestMessage").innerText =
            "Demo declined. Your real schedule is unchanged.";
    }

    let history = document.querySelector(".history-title");

    history.innerText = "Previous Requests (Demo)";

    if (localStorage.getItem(notificationKey()) ===
        currentNotifications()) {
        markAsRead();
    }
}

function markAsRead() {
    if (!data) {
        return;
    }

    get("notification1").classList.remove("unread");
    get("notification2").classList.remove("unread");

    get("dot1").hidden = true;
    get("dot2").hidden = true;

    localStorage.setItem(
        notificationKey(),
        currentNotifications()
    );
}

function showChangeRequest() {
    get("changeRequest").querySelector("h2").innerText =
        "Demo Shift Change Request";

    get("changeRequest").querySelector(".request-info")
        .innerText =
        "This is a demonstration. Accepting or declining " +
        "will not change your real schedule.";

    get("acceptButton").disabled = !hasNewRequest();
    get("declineButton").disabled = !hasNewRequest();
    get("completedMessage").hidden = hasNewRequest();
}

// REQUEST A DAY OFF

function getRequests() {
    return data.requests;
}

function showDayOffShifts() {
    get("shiftoptions").innerHTML = "";

    let requests = getRequests();
    let available = 0;

    for (let i = 0; i < employeeShifts.length; i++) {
        let shift = employeeShifts[i];

        let requested = requests.some(function(request) {
            return request.status !== "rejected" &&
                request.status !== "declined" &&
                shift.work_date >= request.start_date &&
                shift.work_date <= request.end_date;
        });

        if (!requested) {
            available++;

            let label = document.createElement("label");
            label.className = "shift-option";

            let input = document.createElement("input");

            input.type = "radio";
            input.name = "shift";
            input.value = i;
            input.required = true;

            let text = document.createElement("span");

            text.innerText =
                formatDate(shift.work_date) + "\n" +
                shiftTime(shift);

            label.appendChild(input);
            label.appendChild(text);

            get("shiftoptions").appendChild(label);
        }
    }

    if (available === 0) {
        get("shiftoptions").innerText =
            "No shifts available to request off.";
    }

    get("dayofffrom").querySelector("button").disabled =
        available === 0;
}

async function sendDayOffRequest(event) {
    event.preventDefault();

    let selected = document.querySelector(
        'input[name="shift"]:checked'
    );

    if (!selected || !data) {
        return;
    }

    let shift = employeeShifts[Number(selected.value)];

    let reason = get("reason").options[
        get("reason").selectedIndex
    ].text;

    let details = get("details").value.trim();

    if (details) {
        reason += ": " + details;
    }

    let button = get("dayofffrom").querySelector("button");

    button.disabled = true;

    get("dayOffMessage").innerText = "Sending request...";

    try {
        await sendData("../requests/save", {
            start_date: shift.work_date,
            end_date: shift.work_date,
            reason: reason
        }, "/requests");

        data = await loadData();

        get("dayofffrom").reset();

        showDayOffShifts();
        showDayOffHistory();

        get("dayOffMessage").innerText =
            "Request sent to your manager.";

    } catch (error) {
        get("dayOffMessage").innerText =
            error.message + " Check your request.";

        button.disabled = false;
    }
}

function showDayOffHistory() {
    get("dayOffHistory").innerHTML = "";

    if (data.requests.length === 0) {
        get("dayOffHistory").innerText = "No requests yet.";
        return;
    }

    for (let request of data.requests) {
        let date = formatDate(request.start_date);

        if (request.start_date !== request.end_date) {
            date += " – " + formatDate(request.end_date);
        }

        let card = createShiftCard(
            date,
            request.reason || "",
            request.status
        );

        get("dayOffHistory").appendChild(card);
    }
}

// MY AVAILABILITY

let days = [
    "Monday",
    "Tuesday",
    "Wednesday",
    "Thursday",
    "Friday",
    "Saturday",
    "Sunday"
];

function showAvailability() {
    get("availabilityDays").innerHTML = "";

    for (let i = 0; i < days.length; i++) {
        get("availabilityDays").innerHTML += `
            <div class="availability-day">

                <label class="day-label">
                    <input type="checkbox" id="day${i}">
                    ${days[i]}
                </label>

                <div class="time-fields">

                    <label>From
                        <input type="time"
                            id="start${i}" value="09:00">
                    </label>

                    <label>Until
                        <input type="time"
                            id="end${i}" value="17:00">
                    </label>

                </div>

                <p id="availabilityStatus${i}"></p>

            </div>
        `;
    }

    for (let slot of data.availability) {
        let i = Number(slot.weekday) - 1;

        if (i >= 0 && i < 7) {
            get("day" + i).checked = true;

            get("start" + i).value =
                formatTime(slot.start_time);

            get("end" + i).value =
                formatTime(slot.end_time);

            get("availabilityStatus" + i).innerText +=
                formatTime(slot.start_time) + " – " +
                formatTime(slot.end_time) + ": " +
                slot.status + "\n";
        }
    }
}

async function saveAvailability(event) {
    event.preventDefault();

    if (!data) {
        return;
    }

    let availability = [];

    for (let i = 0; i < days.length; i++) {
        let available = get("day" + i).checked;

        let start = get("start" + i).value;
        let end = get("end" + i).value;

        if (available && (!start || !end || start >= end)) {
            get("availabilityMessage").innerText =
                "Check the hours for " + days[i];

            return;
        }

        if (available) {
            availability.push({
                weekday: i + 1,
                start_time: start,
                end_time: end
            });
        }
    }

    if (availability.length === 0) {
        get("availabilityMessage").innerText =
            "Please select at least one day.";

        return;
    }

    let button = get("availabilityForm")
        .querySelector("button");

    button.disabled = true;

    get("availabilityMessage").innerText =
        "Saving availability...";

    let saved = 0;

    try {
        for (let slot of availability) {
            let exists = data.availability.some(
                function(oldSlot) {
                    return Number(oldSlot.weekday) ===
                        slot.weekday &&
                        formatTime(oldSlot.start_time) ===
                        slot.start_time &&
                        formatTime(oldSlot.end_time) ===
                        slot.end_time &&
                        oldSlot.status !== "rejected" &&
                        oldSlot.status !== "declined";
                }
            );

            if (!exists) {
                await sendData("../availability/save", {
                    weekday: slot.weekday,
                    start_time: slot.start_time,
                    end_time: slot.end_time
                }, "/availability");

                saved++;
            }
        }

        data = await loadData();

        showAvailability();

        if (saved > 0) {
            get("availabilityMessage").innerText =
                "Availability sent to your manager.";
        } else {
            get("availabilityMessage").innerText =
                "These hours are already saved.";
        }

    } catch (error) {
        get("availabilityMessage").innerText =
            saved + " new slots saved. " + error.message;

        try {
            data = await loadData();
            showAvailability();
        } catch (reloadError) {
            console.error(reloadError);
        }

    } finally {
        button.disabled = false;
    }
}

// LOAD EACH PAGE

async function loadPage() {
    // Remove example employee names while loading

    for (let name of document.querySelectorAll(
        ".employee-name"
    )) {
        name.innerText = "Loading...";
    }

    // Disable forms until the database is ready

    if (get("dayofffrom")) {
        get("dayofffrom").querySelector("button")
            .disabled = true;

        get("dayofffrom").onsubmit = sendDayOffRequest;
    }

    if (get("availabilityForm")) {
        get("availabilityForm").querySelector("button")
            .disabled = true;

        get("availabilityForm").onsubmit = saveAvailability;
    }

    if (get("previousButton")) {
        get("previousButton").disabled = true;
        get("nextButton").disabled = true;
    }

    if (get("changeRequest")) {
        get("acceptButton").disabled = true;
        get("declineButton").disabled = true;
    }

    try {
        data = await loadData();

        firstMonday = data.monday;

        showEmployee();

        if (get("weeklyShifts")) {
            showWeek();
            showPostedShifts();
        }

        if (get("availabilityForm")) {
            showAvailability();

            get("availabilityForm").querySelector("button")
                .disabled = false;

            get("availabilityMessage").innerText =
                "New hours are submitted for approval. " +
                "Unchecking a day does not delete saved hours.";
        }

        if (get("bellDot") ||
            get("changeNotification") ||
            get("dayofffrom")) {

            employeeShifts = await getUpcomingShifts();
        }

        if (get("bellDot")) {
            showBell();
        }

        if (get("changeNotification")) {
            showAlerts();
        }

        if (get("changeRequest")) {
            showChangeRequest();
        }

        if (get("dayofffrom")) {
            showDayOffShifts();
            showDayOffHistory();
        }

    } catch (error) {
        console.error(error);

        let message = document.createElement("p");

        message.className = "form-message";
        message.innerText = error.message;

        document.querySelector("main").prepend(message);
    }
}

document.addEventListener("DOMContentLoaded", loadPage);

// Refresh when returning to a cached page

window.addEventListener("pageshow", function(event) {
    if (event.persisted) {
        window.location.reload();
    }
});

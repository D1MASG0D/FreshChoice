// Placeholder requests (frontend demonstration only).
// Replace with data from your server.
// state: "approved", "rejected" or "" (not decided yet)
const requests = [
    {
        id: 1,
        name: "Name 1",
        startDate: "2026-12-24",
        endDate: "2026-12-28",
        reason: "I would like to spend Christmas with my family abroad. I will be back before the shop reopens.",
        state: "approved"
    },
    {
        id: 2,
        name: "Name 2",
        startDate: "dd-mm-yyyy",
        endDate: "dd-mm-yyyy",
        reason: "Reason",
        state: ""
    },
    {
        id: 3,
        name: "Name 3",
        startDate: "dd-mm-yyyy",
        endDate: "dd-mm-yyyy",
        reason: "Reason",
        state: "rejected"
    }
];

// Number of empty rows shown below the requests, like in the design
const EMPTY_ROWS = 1;


const requestsBody = document.getElementById("requestsBody");
const reasonDialog = document.getElementById("reasonDialog");
const reasonText = document.getElementById("reasonText");
const closeReasonButton = document.getElementById("closeReasonButton");


// Turn 2026-12-24 into 24/12/2026
function formatDate(isoDate) {
    const parts = isoDate.split("-");
    return parts[2] + "/" + parts[1] + "/" + parts[0];
}


// Build one radio button with its label
function createRadio(request, value, labelText) {

    const label = document.createElement("label");
    label.append(labelText + " ");

    const radio = document.createElement("input");
    radio.type = "radio";
    radio.name = "state-" + request.id;
    radio.value = value;
    radio.checked = request.state === value;

    radio.addEventListener("change", function() {

        request.state = value;

        // TODO: send the new state to your server here
        console.log("Request " + request.id + " is now: " + value);
    });

    label.append(radio);
    return label;
}


// Build one table row
function createRow(request, index) {

    const row = document.createElement("tr");

    // Number
    const numberCell = document.createElement("td");
    numberCell.textContent = index + 1;

    // Employee name
    const nameCell = document.createElement("td");
    nameCell.textContent = request.name;

    // Period
    const periodCell = document.createElement("td");
    const period = document.createElement("div");
    period.className = "period";
    ["" + formatDate(request.startDate), "\u2013", formatDate(request.endDate)]
        .forEach(function(text) {
            const line = document.createElement("span");
            line.textContent = text;
            period.append(line);
        });
    periodCell.append(period);

    // Reason (short preview + button that opens the popup)
    const reasonCell = document.createElement("td");
    const reasonWrap = document.createElement("div");
    reasonWrap.className = "reason-cell";

    const preview = document.createElement("span");
    preview.className = "reason-preview";
    preview.textContent = request.reason;

    const viewButton = document.createElement("button");
    viewButton.type = "button";
    viewButton.className = "view-reason";
    viewButton.textContent = "View full reason";
    viewButton.setAttribute("aria-label", "View full reason of " + request.name);
    viewButton.addEventListener("click", function() {
        openReason(request.reason);
    });

    reasonWrap.append(preview, viewButton);
    reasonCell.append(reasonWrap);

    // State
    const stateCell = document.createElement("td");
    const state = document.createElement("div");
    state.className = "state";
    state.append(
        createRadio(request, "approved", "Approved"),
        createRadio(request, "rejected", "Rejected")
    );
    stateCell.append(state);

    row.append(numberCell, nameCell, periodCell, reasonCell, stateCell);
    return row;
}


// Empty row(s) at the bottom, so the table lines run to the bottom of the page
function createEmptyRow() {

    const row = document.createElement("tr");
    row.className = "filler";

    for (let i = 0; i < 5; i++) {
        row.append(document.createElement("td"));
    }
    return row;
}


function showRequests() {

    requests.forEach(function(request, index) {
        requestsBody.append(createRow(request, index));
    });

    for (let i = 0; i < EMPTY_ROWS; i++) {
        requestsBody.append(createEmptyRow());
    }
}


// Popup
function openReason(text) {
    reasonText.textContent = text;
    reasonDialog.showModal();
}

closeReasonButton.addEventListener("click", function() {
    reasonDialog.close();
});

// Close when clicking on the dark background outside the popup
reasonDialog.addEventListener("click", function(event) {
    if (event.target === reasonDialog) {
        reasonDialog.close();
    }
});


showRequests();

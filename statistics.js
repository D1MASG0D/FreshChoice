// ---------------------------------------------------------------
// Placeholder data (frontend demonstration only).
// Replace this with data from your server.
// ---------------------------------------------------------------

const stores = [
    { id: 1, name: "FreshChoice Flagship" },
    { id: 2, name: "FreshChoice Noord" },
    { id: 3, name: "FreshChoice Zuid" }
];

const employees = [
    { id: 2,  name: "Lucas Bakker",  storeId: 1 },
    { id: 7,  name: "Ruben Meijer",  storeId: 1 },
    { id: 3,  name: "Sophie Jansen", storeId: 2 },
    { id: 11, name: "Daan Vos",      storeId: 2 },
    { id: 4,  name: "Noah Visser",   storeId: 3 },
    { id: 15, name: "Lotte Dekker",  storeId: 3 }
];

// Days on which an employee was late or absent.
// Each number is "how many days ago" (0 = today), so the filters always have something to show.
const attendanceDays = {
    2:  { late: [0, 2, 6, 12, 25],     absent: [1, 9, 20, 27, 33] },
    7:  { late: [3, 15],               absent: [4, 8] },
    3:  { late: [1, 5, 9, 14, 30],     absent: [0, 22] },
    11: { late: [2],                   absent: [6, 7, 18, 40] },
    4:  { late: [0, 1, 4, 10, 11, 29], absent: [13] },
    15: { late: [8, 21],               absent: [2, 3, 5, 16, 24] }
};


// ---------------------------------------------------------------
// Filter state
// ---------------------------------------------------------------

const filters = {
    store: "all",        // "all" or a store id
    period: "month",     // "week", "month" or "custom"
    employee: "all",     // "all" or an employee id
    customFrom: "",      // yyyy-mm-dd (only used when period is "custom")
    customTo: ""
};


// ---------------------------------------------------------------
// Dates
// ---------------------------------------------------------------

// Date -> "2026-12-24"
function toIso(date) {
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");
    return date.getFullYear() + "-" + month + "-" + day;
}

// "2026-12-24" -> "24/12/2026"
function formatDate(isoDate) {
    const parts = isoDate.split("-");
    return parts[2] + "/" + parts[1] + "/" + parts[0];
}

// The first and last day (yyyy-mm-dd) of the chosen period
function getPeriodRange() {

    const today = new Date();

    if (filters.period === "week") {
        const monday = new Date(today);
        const daysSinceMonday = (today.getDay() + 6) % 7;
        monday.setDate(today.getDate() - daysSinceMonday);

        const sunday = new Date(monday);
        sunday.setDate(monday.getDate() + 6);

        return { from: toIso(monday), to: toIso(sunday) };
    }

    if (filters.period === "month") {
        const first = new Date(today.getFullYear(), today.getMonth(), 1);
        const last = new Date(today.getFullYear(), today.getMonth() + 1, 0);
        return { from: toIso(first), to: toIso(last) };
    }

    return { from: filters.customFrom, to: filters.customTo };
}

// How many of the given "days ago" numbers fall inside the range
function countInRange(daysAgoList, range) {

    const today = new Date();

    return daysAgoList.filter(function(daysAgo) {
        const day = new Date(today);
        day.setDate(today.getDate() - daysAgo);
        const iso = toIso(day);
        return iso >= range.from && iso <= range.to;
    }).length;
}


// ---------------------------------------------------------------
// Data for the charts
// ---------------------------------------------------------------

// "Lucas Bakker" -> "Lucas B."
function shortName(fullName) {
    const words = fullName.split(" ");
    return words[0] + " " + words[words.length - 1][0] + ".";
}

// Employees that match the store and employee filters
function getVisibleEmployees() {
    return employees.filter(function(employee) {
        const storeOk = filters.store === "all" || String(employee.storeId) === filters.store;
        const employeeOk = filters.employee === "all" || String(employee.id) === filters.employee;
        return storeOk && employeeOk;
    });
}

function getChartData(type) {

    const range = getPeriodRange();

    return getVisibleEmployees().map(function(employee) {
        return {
            name: shortName(employee.name),
            value: countInRange(attendanceDays[employee.id][type], range)
        };
    });
}


// ---------------------------------------------------------------
// Bar chart (drawn as SVG, no library needed)
// ---------------------------------------------------------------

const SVG_NS = "http://www.w3.org/2000/svg";

function svgElement(name, attributes) {
    const element = document.createElementNS(SVG_NS, name);
    Object.keys(attributes || {}).forEach(function(key) {
        element.setAttribute(key, attributes[key]);
    });
    return element;
}

function drawChart(container, data, description) {

    const width = 520;
    const height = 380;
    const left = 58;
    const right = 24;
    const top = 24;
    const bottom = 58;

    const plotWidth = width - left - right;
    const plotHeight = height - top - bottom;
    const baseline = top + plotHeight;

    // The y axis always goes one step above the highest bar
    const highest = Math.max.apply(null, data.map(function(item) { return item.value; }).concat(0));
    const step = Math.ceil(Math.max(4, highest + 1) / 8);
    const axisMax = Math.ceil(Math.max(4, highest + 1) / step) * step;

    function yPosition(value) {
        return baseline - (value / axisMax) * plotHeight;
    }

    const svg = svgElement("svg", {
        viewBox: "0 0 " + width + " " + height,
        role: "img",
        "aria-label": description
    });

    // Axes
    svg.append(svgElement("line", {
        x1: left, y1: top, x2: left, y2: baseline, stroke: "#2e7d32", "stroke-width": 1.5
    }));
    svg.append(svgElement("line", {
        x1: left, y1: baseline, x2: width - right, y2: baseline, stroke: "#2e7d32", "stroke-width": 1.5
    }));

    // Numbers on the y axis
    for (let value = 0; value <= axisMax; value += step) {

        const y = yPosition(value);

        svg.append(svgElement("line", {
            x1: left - 6, y1: y, x2: left, y2: y, stroke: "#2e7d32", "stroke-width": 1.5
        }));

        const label = svgElement("text", {
            x: left - 12, y: y + 5, "text-anchor": "end", "font-size": 16
        });
        label.textContent = value;
        svg.append(label);
    }

    // Bars and names
    const slot = plotWidth / Math.max(data.length, 1);
    const barWidth = Math.min(54, slot * 0.5);
    const rotate = slot < 64;

    data.forEach(function(item, index) {

        const x = left + slot * index + (slot - barWidth) / 2;
        const barTop = yPosition(item.value);

        const bar = svgElement("rect", {
            x: x,
            y: barTop,
            width: barWidth,
            height: baseline - barTop,
            fill: "#2a7330"
        });
        const tooltip = svgElement("title", {});
        tooltip.textContent = item.name + ": " + item.value;
        bar.append(tooltip);
        svg.append(bar);

        const centre = left + slot * index + slot / 2;
        const name = svgElement("text", {
            x: centre,
            y: baseline + 28,
            "text-anchor": rotate ? "end" : "middle",
            "font-size": rotate ? 13 : 16
        });
        if (rotate) {
            name.setAttribute("transform", "rotate(-40 " + centre + " " + (baseline + 28) + ")");
        }
        name.textContent = item.name;
        svg.append(name);
    });

    container.textContent = "";
    container.append(svg);
}

function describe(title, data) {
    return title + ": " + data.map(function(item) {
        return item.name + " " + item.value;
    }).join(", ");
}

const lateChart = document.getElementById("lateChart");
const absentChart = document.getElementById("absentChart");

function showCharts() {

    const lateData = getChartData("late");
    const absentData = getChartData("absent");

    drawChart(lateChart, lateData, describe("Days late", lateData));
    drawChart(absentChart, absentData, describe("Days absent", absentData));
}


// ---------------------------------------------------------------
// Dropdown menus
// ---------------------------------------------------------------
// Each dropdown is a button. When it is clicked, a list of choices opens
// where the button was (so the charts below do not move).

let openDropdown = null;

function createDropdown(host, labelId, handlers) {

    host.classList.add("dropdown");

    const trigger = document.createElement("button");
    trigger.type = "button";
    trigger.className = "dropdown-trigger";
    trigger.setAttribute("aria-expanded", "false");

    const triggerText = document.createElement("span");
    triggerText.id = host.id + "Text";
    trigger.setAttribute("aria-labelledby", labelId + " " + triggerText.id);

    const arrow = document.createElement("i");
    arrow.className = "bi bi-arrow-down";
    arrow.setAttribute("aria-hidden", "true");

    trigger.append(triggerText, arrow);

    const panel = document.createElement("div");
    panel.className = "dropdown-panel";
    panel.hidden = true;

    host.append(trigger, panel);

    const dropdown = {
        host: host,
        open: function() {
            if (openDropdown && openDropdown !== dropdown) openDropdown.close();
            panel.hidden = false;
            trigger.setAttribute("aria-expanded", "true");
            openDropdown = dropdown;

            const selected = panel.querySelector('[aria-current="true"]');
            if (selected && selected.scrollIntoView) selected.scrollIntoView({ block: "nearest" });
        },
        close: function() {
            panel.hidden = true;
            trigger.setAttribute("aria-expanded", "false");
            if (openDropdown === dropdown) openDropdown = null;
        },
        // options: [{ value, label, custom }], selected: the chosen value, text: shown on the button
        update: function(options, selected, text) {

            triggerText.textContent = text;
            panel.textContent = "";

            options.forEach(function(option) {
                if (option.custom) {
                    panel.append(createCustomOption(option, selected === option.value, handlers));
                } else {
                    panel.append(createOption(option, selected === option.value, handlers, dropdown, trigger));
                }
            });
        }
    };

    trigger.addEventListener("click", function() {
        if (panel.hidden) {
            dropdown.open();
        } else {
            dropdown.close();
        }
    });

    // Escape closes the list and gives the focus back to the button
    host.addEventListener("keydown", function(event) {
        if (event.key === "Escape" && !panel.hidden) {
            dropdown.close();
            trigger.focus();
        }
    });

    return dropdown;
}

function createOption(option, isSelected, handlers, dropdown, trigger) {

    const button = document.createElement("button");
    button.type = "button";
    button.className = "dropdown-option";
    if (isSelected) button.setAttribute("aria-current", "true");

    const text = document.createElement("span");
    text.textContent = option.label;
    button.append(text);

    if (isSelected) {
        const check = document.createElement("i");
        check.className = "bi bi-check2";
        check.setAttribute("aria-hidden", "true");
        button.append(check);
    }

    button.addEventListener("click", function() {
        dropdown.close();
        handlers.onSelect(option.value);
        trigger.focus();
    });

    return button;
}

// The "Custom dates" option has two date fields inside it
function createCustomOption(option, isSelected, handlers) {

    const box = document.createElement("div");
    box.className = "dropdown-option dropdown-option--custom";
    if (isSelected) box.setAttribute("aria-current", "true");

    const title = document.createElement("span");
    title.className = "custom-title";
    title.textContent = option.label;

    const fromInput = document.createElement("input");
    fromInput.type = "date";
    fromInput.value = filters.customFrom;
    fromInput.setAttribute("aria-label", "Start date");

    const toInput = document.createElement("input");
    toInput.type = "date";
    toInput.value = filters.customTo;
    toInput.setAttribute("aria-label", "End date");

    const dash = document.createElement("span");
    dash.textContent = "\u2013";

    const row = document.createElement("div");
    row.className = "date-row";
    row.append(fromInput, dash, toInput);

    const error = document.createElement("span");
    error.className = "custom-error";
    error.setAttribute("role", "alert");

    function apply() {
        error.textContent = handlers.onCustom(fromInput.value, toInput.value);
    }

    fromInput.addEventListener("change", apply);
    toInput.addEventListener("change", apply);

    box.append(title, row, error);
    return box;
}

// Close the open list when clicking somewhere else
document.addEventListener("click", function(event) {
    if (openDropdown && !openDropdown.host.contains(event.target)) {
        openDropdown.close();
    }
});


// ---------------------------------------------------------------
// The three filters
// ---------------------------------------------------------------

const storeDropdown = createDropdown(
    document.getElementById("storeDropdown"), "storeLabel", {
        onSelect: function(value) {
            filters.store = value;

            // The chosen employee may not work in the new store
            const chosen = employees.find(function(e) { return String(e.id) === filters.employee; });
            if (chosen && value !== "all" && String(chosen.storeId) !== value) {
                filters.employee = "all";
            }
            refresh();
        }
    });

const periodDropdown = createDropdown(
    document.getElementById("periodDropdown"), "periodLabel", {
        onSelect: function(value) {
            filters.period = value;
            refresh();
        },
        // Called when a date in "Custom dates" changes. Returns an error text, or "" when fine.
        onCustom: function(from, to) {

            filters.customFrom = from;
            filters.customTo = to;

            if (from === "" || to === "") return "";
            if (to < from) return "The end date is before the start date.";

            filters.period = "custom";
            periodDropdown.close();
            refresh();
            return "";
        }
    });

const employeeDropdown = createDropdown(
    document.getElementById("employeeDropdown"), "employeeLabel", {
        onSelect: function(value) {
            filters.employee = value;
            refresh();
        }
    });


// Fill the dropdowns with the current choices
function updateDropdowns() {

    // Store
    const storeOptions = [{ value: "all", label: "All stores" }].concat(
        stores.map(function(store) {
            return { value: String(store.id), label: store.name };
        })
    );
    const storeChoice = storeOptions.find(function(o) { return o.value === filters.store; });
    storeDropdown.update(storeOptions, filters.store, storeChoice.label);

    // Period
    const periodOptions = [
        { value: "week", label: "This week" },
        { value: "month", label: "This month" },
        { value: "custom", label: "Custom dates:", custom: true }
    ];
    let periodText = filters.period === "week" ? "This week" : "This month";
    if (filters.period === "custom") {
        periodText = formatDate(filters.customFrom) + " \u2013 " + formatDate(filters.customTo);
    }
    periodDropdown.update(periodOptions, filters.period, periodText);

    // Employee: only the employees of the chosen store
    const employeeOptions = [{ value: "all", label: "All employees" }].concat(
        employees
            .filter(function(employee) {
                return filters.store === "all" || String(employee.storeId) === filters.store;
            })
            .map(function(employee) {
                return { value: String(employee.id), label: employee.name };
            })
    );
    const employeeChoice = employeeOptions.find(function(o) { return o.value === filters.employee; });
    employeeDropdown.update(employeeOptions, filters.employee, employeeChoice.label);
}

function refresh() {
    updateDropdowns();
    showCharts();
}

refresh();

// Page that shows all day off requests.
const REQUESTS_PAGE = "../Employee requests/requests.htm";

// The requests page uses this to know that the manager came from here,
// so its back button can lead back to the notifications.
const REQUESTS_LINK = REQUESTS_PAGE + "?from=notifications";



// Placeholder notifications (frontend demonstration only).
// Replace with data from your server, or set to an empty list: const notifications = [];
// read: false = new, true = already read
const notifications = [
    {
        id: 1,
        employeeName: "Employee name",
        startDate: "2026-12-24",
        endDate: "2026-12-28",
        createdAt: "2026-12-01T09:30:00",
        read: false
    },
    {
        id: 2,
        employeeName: "Employee name",
        startDate: "2026-12-10",
        endDate: "2026-12-11",
        createdAt: "2026-11-30T16:05:00",
        read: false
    }
];


const notificationList = document.getElementById("notificationList");
const emptyMessage = document.getElementById("emptyMessage");
const markAllReadButton = document.getElementById("markAllReadButton");
const unreadBadge = document.getElementById("unreadBadge");


// Turn 2026-12-24 into 24/12/2026
function formatDate(isoDate) {
    const parts = isoDate.split("-");
    return parts[2] + "/" + parts[1] + "/" + parts[0];
}


// Turn 2026-12-01T09:30:00 into "01/12/2026, 09:30"
function formatDateTime(isoDateTime) {
    const parts = isoDateTime.split("T");
    return formatDate(parts[0]) + ", " + parts[1].slice(0, 5);
}


// Build one notification
function createNotification(notification) {

    const item = document.createElement("li");
    item.className = "notification" + (notification.read ? " is-read" : "");

    // Title
    const title = document.createElement("h2");
    title.className = "notification-title";
    title.textContent = "New days-off request";

    // Text: the name and the dates are bold
    const text = document.createElement("p");
    text.className = "notification-text";

    const name = document.createElement("strong");
    name.textContent = notification.employeeName;

    const period = document.createElement("strong");
    period.textContent =
        formatDate(notification.startDate) + " - " + formatDate(notification.endDate);

    text.append(name, " has submitted a days-off request for ", period);

    // Footer: time of the notification + link to the requests page
    const footer = document.createElement("div");
    footer.className = "notification-footer";

    const time = document.createElement("time");
    time.className = "notification-time";
    time.dateTime = notification.createdAt;
    time.textContent = formatDateTime(notification.createdAt);

    const link = document.createElement("a");
    link.className = "view-request";
    link.href = REQUESTS_LINK;

    // TODO: the server should mark this notification as read when the
    // manager opens the request (for example with the notification id).

    link.textContent = "View request \u2192";
    link.setAttribute("aria-label",
        "View request of " + notification.employeeName);

    footer.append(time, link);
    item.append(title, text, footer);
    return item;
}


// Number of notifications that are not read yet
function countUnread() {
    return notifications.filter(function(notification) {
        return !notification.read;
    }).length;
}


// Update the number on the bell and the state of the button
function updateUnreadCount() {

    const unread = countUnread();

    unreadBadge.textContent = unread;
    unreadBadge.setAttribute("aria-label", unread + " new notifications");
    unreadBadge.hidden = unread === 0;

    markAllReadButton.disabled = unread === 0;
}


// Show all notifications (newest first)
function showNotifications() {

    notificationList.textContent = "";

    const sorted = notifications.slice().sort(function(a, b) {
        return b.createdAt.localeCompare(a.createdAt);
    });

    sorted.forEach(function(notification) {
        notificationList.append(createNotification(notification));
    });

    emptyMessage.hidden = notifications.length > 0;
    updateUnreadCount();
}


// Mark all as read
markAllReadButton.addEventListener("click", function() {

    notifications.forEach(function(notification) {
        notification.read = true;
    });

    // TODO: tell your server that all notifications are read
    console.log("All notifications marked as read");

    showNotifications();
});


showNotifications();


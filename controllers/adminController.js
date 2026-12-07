async function adminApi(action, data)
{
    var options = { method: "GET" };

    if (data) {
        options = {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        };
    }

    var response = await fetch("../../api/admin.php?action=" + action, options);
    return response.json();
}

function setText(id, value)
{
    var element = document.getElementById(id);
    if (element) {
        element.textContent = value;
    }
}

function statusBadge(status)
{
    var cls = "badge badge-pending";
    if (status === "active" || status === "approved" || status === "resolved") {
        cls = "badge badge-success";
    }
    if (status === "suspended" || status === "rejected") {
        cls = "badge badge-danger";
    }
    return "<span class=\"" + cls + "\">" + status + "</span>";
}

async function renderAdminDashboard()
{
    if (!document.getElementById("stat-users")) {
        return;
    }

    var result = await adminApi("dashboard");
    if (!result.success) {
        return;
    }

    var data = result.data;
    setText("stat-users", data.users);
    setText("stat-volunteers", data.volunteers);
    setText("stat-doctors", data.doctors);
    setText("stat-completed", data.completed_tasks);
    setText("stat-pending", data.pending_verifications);
    setText("pending-verification-count", "Review Pending (" + data.pending_verifications + ")");

    var tbody = document.getElementById("log-list");
    if (!tbody) {
        return;
    }

    tbody.innerHTML = "";
    for (var i = 0; i < data.logs.length; i++) {
        var log = data.logs[i];
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>" + log.created_at + "</td>" +
            "<td>" + log.message + "</td>" +
            "<td>" + log.full_name + " (" + log.public_id + ")</td>" +
            "<td>" + log.location + "</td>" +
            "<td><span class=\"badge badge-info\">" + log.status + "</span></td>";
        tbody.appendChild(row);
    }
}

async function renderVerifications()
{
    var pending = document.getElementById("pending-verifications");
    if (!pending) {
        return;
    }

    var result = await adminApi("verifications");
    if (!result.success) {
        return;
    }

    var pendingBody = document.getElementById("pending-verifications");
    var historyBody = document.getElementById("verified-list");
    pendingBody.innerHTML = "";
    historyBody.innerHTML = "";

    for (var i = 0; i < result.data.length; i++) {
        var item = result.data[i];
        var row = document.createElement("tr");

        if (item.status === "pending") {
            row.innerHTML =
                "<td><strong>" + item.full_name + "</strong></td>" +
                "<td>" + item.public_id + "</td>" +
                "<td>" + item.applied_role + "</td>" +
                "<td>" + item.document_type + "</td>" +
                "<td>" + item.document_number + "</td>" +
                "<td>" + item.submitted_at + "</td>" +
                "<td><span class=\"badge badge-pending\">Pending Review</span></td>" +
                "<td>" +
                    "<button type=\"button\" class=\"btn btn-primary btn-sm\" onclick=\"approveVerification(" + item.id + ")\">Approve</button> " +
                    "<button type=\"button\" class=\"btn btn-danger btn-sm\" onclick=\"rejectVerification(" + item.id + ")\">Reject</button>" +
                "</td>";
            pendingBody.appendChild(row);
        } else {
            row.innerHTML =
                "<td><strong>" + item.full_name + "</strong></td>" +
                "<td>" + item.public_id + "</td>" +
                "<td>" + item.applied_role + "</td>" +
                "<td>" + item.document_number + "</td>" +
                "<td>" + (item.reviewed_at || item.submitted_at) + "</td>" +
                "<td><span class=\"badge badge-" + (item.status === "approved" ? "success" : "danger") + "\">" + item.status + "</span></td>";
            historyBody.appendChild(row);
        }
    }
}

async function approveVerification(id)
{
    var result = await adminApi("verification_status", { id: id, status: "approved" });
    alert(result.message);
    renderVerifications();
}

async function rejectVerification(id)
{
    if (!confirm("Reject this verification?")) {
        return;
    }
    var result = await adminApi("verification_status", { id: id, status: "rejected" });
    alert(result.message);
    renderVerifications();
}

async function renderUsers()
{
    var tbody = document.getElementById("user-list");
    if (!tbody) {
        return;
    }

    var result = await adminApi("users");
    tbody.innerHTML = "";

    for (var i = 0; i < result.data.length; i++) {
        var user = result.data[i];
        var row = document.createElement("tr");
        var actionText = user.status === "active" ? "Suspend" : "Activate";
        var actionClass = user.status === "active" ? "btn-danger" : "btn-primary";
        row.innerHTML =
            "<td><strong>" + user.full_name + "</strong></td>" +
            "<td>" + user.public_id + "</td>" +
            "<td>" + user.email + "</td>" +
            "<td>" + user.role + "</td>" +
            "<td>" + user.address + "</td>" +
            "<td>" + statusBadge(user.status) + "</td>" +
            "<td><button type=\"button\" class=\"btn " + actionClass + " btn-sm\" onclick=\"toggleUserStatus(" + user.id + ")\">" + actionText + "</button></td>";
        tbody.appendChild(row);
    }
}

async function toggleUserStatus(id)
{
    var result = await adminApi("user_status", { id: id });
    alert(result.message);
    renderUsers();
}

async function renderComplaints()
{
    var tbody = document.getElementById("complaint-list");
    if (!tbody) {
        return;
    }

    var result = await adminApi("complaints");
    tbody.innerHTML = "";

    for (var i = 0; i < result.data.length; i++) {
        var item = result.data[i];
        var row = document.createElement("tr");
        var action = item.status === "pending"
            ? "<button type=\"button\" class=\"btn btn-primary btn-sm\" onclick=\"resolveComplaint(" + item.id + ")\">Mark Resolved</button>"
            : "<span class=\"badge badge-success\">Resolved ✓</span>";
        row.innerHTML =
            "<td><strong>#CMP-" + item.id + "</strong></td>" +
            "<td>" + item.reported_by + "</td>" +
            "<td>" + item.subject + "</td>" +
            "<td>" + item.description + "</td>" +
            "<td><span class=\"badge badge-" + (item.status === "resolved" ? "success" : "pending") + "\">" + item.status + "</span></td>" +
            "<td>" + action + "</td>";
        tbody.appendChild(row);
    }
}

async function resolveComplaint(id)
{
    var result = await adminApi("complaint_status", { id: id });
    alert(result.message);
    renderComplaints();
}

async function renderReport(from, to)
{
    var result = await adminApi("report&from=" + encodeURIComponent(from) + "&to=" + encodeURIComponent(to));
    if (!result.success) {
        return;
    }

    setText("report-help", result.data.completed_help);
    setText("report-appointments", result.data.confirmed_appointments);
    setText("report-prescriptions", result.data.prescriptions);
    setText("report-complaints", result.data.resolved_complaints);

    var tbody = document.getElementById("report-category-list");
    if (!tbody) {
        return;
    }

    tbody.innerHTML = "";
    for (var i = 0; i < result.data.categories.length; i++) {
        var item = result.data.categories[i];
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>" + item.category + "</td>" +
            "<td>" + item.total + " Tasks</td>" +
            "<td>" + item.average_hours + " Hours</td>";
        tbody.appendChild(row);
    }
}

function generateReport()
{
    var from = document.getElementById("report_from").value;
    var to = document.getElementById("report_to").value;
    renderReport(from, to);
    return false;
}

document.addEventListener("DOMContentLoaded", function () {
    renderAdminDashboard();
    renderVerifications();
    renderUsers();
    renderComplaints();

    var from = document.getElementById("report_from");
    var to = document.getElementById("report_to");
    if (from && to) {
        renderReport(from.value, to.value);
    }
});

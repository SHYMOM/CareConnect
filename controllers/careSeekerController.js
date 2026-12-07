var editingRequestId = null;
var cartItems = [];

async function careApi(action, data)
{
    var options = { method: "GET" };

    if (data) {
        options = {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        };
    }

    var response = await fetch("../../api/care-seeker.php?action=" + action, options);
    return response.json();
}

function selectedText(id)
{
    var select = document.getElementById(id);
    return select.options[select.selectedIndex].text;
}

function showAlert(id, message)
{
    var element = document.getElementById(id);
    if (element) {
        element.textContent = message;
        element.classList.remove("hidden");
    } else {
        alert(message);
    }
}

function statusBadge(status)
{
    var cls = "badge badge-pending";
    if (status === "completed" || status === "confirmed" || status === "taken" || status === "delivered") {
        cls = "badge badge-success";
    }
    if (status === "in_progress" || status === "open") {
        cls = "badge badge-info";
    }
    if (status === "cancelled" || status === "declined") {
        cls = "badge badge-danger";
    }
    return "<span class=\"" + cls + "\">" + status.replace("_", " ") + "</span>";
}

async function sendEmergencyAlert()
{
    var result = await careApi("sos", {});
    var box = document.getElementById("sos-alert-box");
    if (box) {
        box.classList.remove("hidden");
    }
    alert(result.message);
}

async function renderDashboard()
{
    if (!document.getElementById("stat-active-requests")) {
        return;
    }

    var result = await careApi("dashboard");
    if (!result.success) {
        return;
    }

    document.getElementById("stat-active-requests").textContent = result.data.active_requests;
    document.getElementById("remaining-meds-count").textContent = result.data.remaining_meds;
    document.getElementById("stat-next-appointment").textContent = result.data.next_appointment;

    if (result.data.profile) {
        document.getElementById("dashboard-user-name").textContent = result.data.profile.full_name;
        document.getElementById("dashboard-user-address").textContent = result.data.profile.address;
        document.getElementById("dashboard-user-id").textContent = result.data.profile.public_id;
    }

    var guardianElement = document.getElementById("dashboard-guardian");
    var sosGuardianElement = document.getElementById("sos-guardian-name");
    if (guardianElement) {
        if (result.data.guardian) {
            guardianElement.textContent = result.data.guardian.full_name + " (" + result.data.guardian.phone + ") - " + result.data.guardian.relationship;
            if (sosGuardianElement) {
                sosGuardianElement.textContent = result.data.guardian.full_name + " (" + result.data.guardian.phone + ")";
            }
        } else {
            guardianElement.textContent = "Not linked yet";
        }
    }

    var tbody = document.getElementById("recent-request-list");
    tbody.innerHTML = "";

    if (result.data.recent_requests.length === 0) {
        tbody.innerHTML = "<tr><td colspan=\"6\" class=\"text-muted\">No help requests yet.</td></tr>";
        return;
    }

    for (var i = 0; i < result.data.recent_requests.length; i++) {
        var item = result.data.recent_requests[i];
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>#REQ-" + item.id + "</td>" +
            "<td>" + item.category + "</td>" +
            "<td>" + item.details + "</td>" +
            "<td>" + item.assigned_volunteer + "</td>" +
            "<td>" + item.created_at + "</td>" +
            "<td>" + statusBadge(item.status) + "</td>";
        tbody.appendChild(row);
    }
}

async function renderMedications()
{
    var list = document.getElementById("med-list");
    if (!list) {
        return;
    }

    var result = await careApi("med_list");
    list.innerHTML = "";

    for (var i = 0; i < result.data.length; i++) {
        var med = result.data[i];
        var status = med.taken == 1 ? "taken" : "pending";
        var buttonText = med.taken == 1 ? "Mark Pending" : "Mark Taken";
        var row = document.createElement("div");
        row.className = "med-item";
        row.innerHTML =
            "<div>" +
                "<h3>" + med.name + "</h3>" +
                "<p class=\"text-muted\">" + med.time_slot + " - " + med.instructions + " (" + med.dosage + ")</p>" +
            "</div>" +
            "<div>" +
                statusBadge(status) + " " +
                "<button type=\"button\" class=\"btn btn-secondary btn-sm\" onclick=\"toggleMedication(" + med.id + ")\">" + buttonText + "</button> " +
                "<button type=\"button\" class=\"btn btn-danger btn-sm\" onclick=\"deleteMedication(" + med.id + ")\">Delete</button>" +
            "</div>";
        list.appendChild(row);
    }
}

async function addMedication()
{
    var data = {
        name: document.getElementById("med_name").value,
        dosage: document.getElementById("dosage").value,
        time_slot: selectedText("time_slot"),
        instructions: document.getElementById("instructions").value
    };

    var result = await careApi("med_save", data);
    alert(result.message);
    if (result.success) {
        document.getElementById("add-med-form").reset();
        renderMedications();
    }
    return false;
}

async function toggleMedication(id)
{
    var result = await careApi("med_toggle", { id: id });
    alert(result.message);
    renderMedications();
}

async function deleteMedication(id)
{
    if (!confirm("Remove this medicine from your schedule?")) {
        return;
    }
    var result = await careApi("med_delete", { id: id });
    alert(result.message);
    renderMedications();
}

async function renderRequests()
{
    var list = document.getElementById("request-list");
    if (!list) {
        return;
    }

    var result = await careApi("help_list");
    list.innerHTML = "";

    if (result.data.length === 0) {
        list.innerHTML = "<p class=\"text-muted\">No help requests yet.</p>";
        return;
    }

    for (var i = 0; i < result.data.length; i++) {
        var item = result.data[i];
        var card = document.createElement("div");
        card.className = "card";
        card.innerHTML =
            "<h3>" + item.title + "</h3>" +
            "<p class=\"text-muted\">Category: " + item.category + " | Urgency: " + item.urgency + " | " + statusBadge(item.status) + "</p>" +
            "<p>" + item.details + "</p>" +
            "<div class=\"mt-10\">" +
                "<button type=\"button\" class=\"btn btn-secondary btn-sm\" onclick=\"editRequest(" + item.id + ")\">Edit</button> " +
                "<button type=\"button\" class=\"btn btn-danger btn-sm\" onclick=\"deleteRequest(" + item.id + ")\">Delete</button>" +
            "</div>";
        list.appendChild(card);
    }
}

async function submitHelpRequest()
{
    var data = {
        id: editingRequestId,
        category: selectedText("category"),
        title: document.getElementById("task_title").value,
        details: document.getElementById("details").value,
        urgency: document.getElementById("urgency").value
    };

    var result = await careApi("help_save", data);
    alert(result.message);

    if (result.success) {
        editingRequestId = null;
        document.getElementById("request-submit").textContent = "Submit Help Request";
        document.getElementById("request-help-form").reset();
        renderRequests();
    }
    return false;
}

async function editRequest(id)
{
    var result = await careApi("help_list");

    for (var i = 0; i < result.data.length; i++) {
        if (result.data[i].id === id) {
            var item = result.data[i];
            document.getElementById("task_title").value = item.title;
            document.getElementById("details").value = item.details;
            selectOptionByText("category", item.category);
            document.getElementById("urgency").value = item.urgency === "urgent" ? "urgent" : "normal";
            editingRequestId = id;
            document.getElementById("request-submit").textContent = "Update Request";
            window.scrollTo(0, 0);
            return;
        }
    }
}

async function deleteRequest(id)
{
    if (!confirm("Delete this help request?")) {
        return;
    }

    var result = await careApi("help_delete", { id: id });
    alert(result.message);

    if (editingRequestId === id) {
        editingRequestId = null;
        document.getElementById("request-help-form").reset();
        document.getElementById("request-submit").textContent = "Submit Help Request";
    }
    renderRequests();
}

function selectOptionByText(selectId, text)
{
    var select = document.getElementById(selectId);
    for (var i = 0; i < select.options.length; i++) {
        if (select.options[i].text === text) {
            select.selectedIndex = i;
            return;
        }
    }
}

async function renderDoctors()
{
    var select = document.getElementById("doctor");
    if (!select) {
        return;
    }

    var result = await careApi("doctor_list");
    select.innerHTML = "<option value=\"\">-- Choose Doctor --</option>";

    var cards = document.getElementById("doctor-cards");
    if (cards) {
        cards.innerHTML = "";
    }

    for (var i = 0; i < result.data.length; i++) {
        var doctor = result.data[i];
        select.innerHTML += "<option value=\"" + doctor.id + "\">" + doctor.full_name + " (" + doctor.specialization + ")</option>";

        if (cards) {
            var card = document.createElement("div");
            card.className = "col card text-center";
            card.innerHTML =
                "<h3>" + doctor.full_name + "</h3>" +
                "<p class=\"text-muted\">" + doctor.specialization + "</p>" +
                "<p><span class=\"badge badge-success\">BMDC Verified</span></p>" +
                "<p class=\"text-muted\">Availability: " + doctor.availability_days + "</p>" +
                "<p class=\"text-muted\">Modes: " + doctor.consultation_modes + "</p>";
            cards.appendChild(card);
        }
    }
}

async function renderAppointments()
{
    var tbody = document.getElementById("appointment-list");
    if (!tbody) {
        return;
    }

    var result = await careApi("appointment_list");
    tbody.innerHTML = "";

    for (var i = 0; i < result.data.length; i++) {
        var item = result.data[i];
        var action = item.status === "pending"
            ? "<button type=\"button\" class=\"btn btn-danger btn-sm\" onclick=\"cancelAppointment(" + item.id + ")\">Cancel</button>"
            : "<span class=\"badge badge-info\">" + item.status + "</span>";
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>" + item.doctor + "</td>" +
            "<td>" + item.preferred_date + "</td>" +
            "<td>" + item.symptoms + "</td>" +
            "<td>" + action + "</td>";
        tbody.appendChild(row);
    }
}

async function bookAppointment()
{
    var data = {
        doctor_id: document.getElementById("doctor").value,
        preferred_date: document.getElementById("appointment_date").value,
        symptoms: document.getElementById("symptoms").value,
        consent: document.getElementById("consent").checked ? 1 : 0
    };

    var result = await careApi("appointment_save", data);
    showAlert("appointment-alert", result.message);

    if (result.success) {
        document.getElementById("appointment-form").reset();
        renderAppointments();
    }
    return false;
}

async function cancelAppointment(id)
{
    if (!confirm("Cancel this appointment?")) {
        return;
    }

    var result = await careApi("appointment_cancel", { id: id });
    showAlert("appointment-alert", result.message);
    renderAppointments();
}

async function renderPrescriptions()
{
    var tbody = document.getElementById("prescription-list");
    if (!tbody) {
        return;
    }

    var result = await careApi("prescription_list");
    tbody.innerHTML = "";

    for (var i = 0; i < result.data.length; i++) {
        var item = result.data[i];
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>" + item.issued_at + "</td>" +
            "<td>" + item.doctor + "</td>" +
            "<td>" + item.diagnosis + "</td>" +
            "<td>" + (item.items || "-") + "</td>";
        tbody.appendChild(row);
    }
}

function addToCart(itemId, itemName, itemPrice, providerId)
{
    var existing = null;

    for (var i = 0; i < cartItems.length; i++) {
        if (cartItems[i].id === itemId) {
            existing = cartItems[i];
            break;
        }
    }

    if (existing) {
        existing.quantity++;
    } else {
        cartItems.push({
            id: itemId,
            name: itemName,
            price: itemPrice,
            provider_id: providerId,
            quantity: 1
        });
    }

    updateCartBadge();
    alert("Added '" + itemName + "' to cart. Total items: " + totalCartItems());
}

function totalCartItems()
{
    var total = 0;
    for (var i = 0; i < cartItems.length; i++) {
        total += cartItems[i].quantity;
    }
    return total;
}

function updateCartBadge()
{
    var cartBadge = document.getElementById("cart-count");
    if (cartBadge) {
        cartBadge.textContent = totalCartItems();
    }
}

async function placeOrder()
{
    var orderItems = [];
    for (var i = 0; i < cartItems.length; i++) {
        orderItems.push({
            id: cartItems[i].id,
            quantity: cartItems[i].quantity
        });
    }

    var data = {
        order_type: document.getElementById("order_type").value,
        delivery_time: document.getElementById("delivery_time").value,
        delivery_address: document.getElementById("delivery_address").value,
        instructions: document.getElementById("instructions").value,
        items: orderItems
    };

    var result = await careApi("order_save", data);
    alert(result.message);

    if (result.success) {
        cartItems = [];
        updateCartBadge();
        document.getElementById("order-form").reset();
        renderOrders();
    }
    return false;
}

async function renderOrders()
{
    var tbody = document.getElementById("order-list");
    if (!tbody) {
        return;
    }

    var result = await careApi("order_list");
    tbody.innerHTML = "";

    if (!result.success || result.data.length === 0) {
        tbody.innerHTML = "<tr><td colspan=\"6\" class=\"text-muted\">No meal orders yet.</td></tr>";
        return;
    }

    for (var i = 0; i < result.data.length; i++) {
        var order = result.data[i];
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>#ORD-" + order.id + "</td>" +
            "<td>" + (order.items || "-") + "</td>" +
            "<td>" + order.order_type + "</td>" +
            "<td>" + order.delivery_time + "</td>" +
            "<td>৳ " + order.total + "</td>" +
            "<td>" + statusBadge(order.status) + "</td>";
        tbody.appendChild(row);
    }
}

document.addEventListener("DOMContentLoaded", function () {
    renderDashboard();
    renderMedications();
    renderRequests();
    renderDoctors();
    renderAppointments();
    renderPrescriptions();
    renderOrders();
});

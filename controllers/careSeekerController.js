function sendEmergencyAlert() {
    alert("Emergency alert activated. Your SOS signal has been sent. Stay calm, assistance is on the way.");
}

function getMedicationDefaults() {
    return [
        { id: 1, name: "Tab. Metformin 500mg", dosage: "1 Tablet", timeSlot: "Morning (8:00 AM)", instructions: "After breakfast", taken: false },
        { id: 2, name: "Tab. Losartan 50mg", dosage: "1 Tablet", timeSlot: "Afternoon (1:30 PM)", instructions: "Blood pressure maintenance", taken: false },
        { id: 3, name: "Tab. Atorvastatin 10mg", dosage: "1 Tablet", timeSlot: "Night (9:30 PM)", instructions: "After dinner (Cholesterol)", taken: true }
    ];
}

function renderMedications() {
    var list = document.getElementById("med-list");
    if (!list) {
        return;
    }

    var items = MedicationModel.getAll();
    list.innerHTML = "";

    for (var i = 0; i < items.length; i++) {
        var med = items[i];
        var statusClass = med.taken ? "badge-success" : "badge-pending";
        var statusText = med.taken ? "Taken" : "Pending";
        var buttonText = med.taken ? "Mark Pending" : "Mark Taken";

        var row = document.createElement("div");
        row.className = "med-item";
        row.innerHTML =
            "<div>" +
                "<h3>" + med.name + "</h3>" +
                "<p class=\"text-muted\">" + med.timeSlot + " - " + med.instructions + " (" + med.dosage + ")</p>" +
            "</div>" +
            "<div>" +
                "<span class=\"badge " + statusClass + "\">" + statusText + "</span> " +
                "<button type=\"button\" class=\"btn btn-secondary btn-sm\" onclick=\"toggleMedication(" + med.id + ")\">" + buttonText + "</button> " +
                "<button type=\"button\" class=\"btn btn-danger btn-sm\" onclick=\"deleteMedication(" + med.id + ")\">Delete</button>" +
            "</div>";
        list.appendChild(row);
    }
}

function addMedication() {
    var med = document.getElementById("med_name").value;
    var dose = document.getElementById("dosage").value;
    var timeSlot = document.getElementById("time_slot");
    var instructions = document.getElementById("instructions").value;
    var timeText = timeSlot.options[timeSlot.selectedIndex].text;

    if (med === "" || dose === "") {
        alert("Please enter medicine name and dosage.");
        return false;
    }

    MedicationModel.create({
        name: med,
        dosage: dose,
        timeSlot: timeText,
        instructions: instructions,
        taken: false
    });

    document.getElementById("add-med-form").reset();
    renderMedications();
    alert("Medicine added to your schedule.");
    return false;
}

function toggleMedication(id) {
    var items = MedicationModel.getAll();
    for (var i = 0; i < items.length; i++) {
        if (items[i].id === id) {
            MedicationModel.update(id, { taken: !items[i].taken });
            renderMedications();
            return;
        }
    }
}

function deleteMedication(id) {
    if (confirm("Remove this medicine from your schedule?")) {
        MedicationModel.remove(id);
        renderMedications();
    }
}

function renderRequests() {
    var list = document.getElementById("request-list");
    if (!list) {
        return;
    }

    var items = RequestModel.getAll();
    list.innerHTML = "";

    if (items.length === 0) {
        list.innerHTML = "<p class=\"text-muted\">No help requests yet.</p>";
        return;
    }

    for (var i = 0; i < items.length; i++) {
        var req = items[i];
        var card = document.createElement("div");
        card.className = "card";
        card.innerHTML =
            "<h3>" + req.title + "</h3>" +
            "<p class=\"text-muted\">Category: " + req.category + " | Urgency: " + req.urgency + "</p>" +
            "<p>" + req.details + "</p>" +
            "<div class=\"mt-10\">" +
                "<button type=\"button\" class=\"btn btn-secondary btn-sm\" onclick=\"editRequest(" + req.id + ")\">Edit</button> " +
                "<button type=\"button\" class=\"btn btn-danger btn-sm\" onclick=\"deleteRequest(" + req.id + ")\">Delete</button>" +
            "</div>";
        list.appendChild(card);
    }
}

var editingRequestId = null;

function submitHelpRequest() {
    var category = document.getElementById("category");
    var title = document.getElementById("task_title").value;
    var details = document.getElementById("details").value;
    var urgency = document.getElementById("urgency");

    if (title === "" || details === "") {
        alert("Please fill in the title and instructions.");
        return false;
    }

    var data = {
        category: category.options[category.selectedIndex].text,
        title: title,
        details: details,
        urgency: urgency.options[urgency.selectedIndex].text
    };

    if (editingRequestId !== null) {
        RequestModel.update(editingRequestId, data);
        editingRequestId = null;
        document.getElementById("request-submit").innerText = "Submit Help Request";
        alert("Help request updated.");
    } else {
        RequestModel.create(data);
        alert("Help request posted successfully.");
    }

    document.getElementById("request-help-form").reset();
    renderRequests();
    return false;
}

function editRequest(id) {
    var items = RequestModel.getAll();
    for (var i = 0; i < items.length; i++) {
        if (items[i].id === id) {
            document.getElementById("task_title").value = items[i].title;
            document.getElementById("details").value = items[i].details;
            selectOptionByText("category", items[i].category);
            selectOptionByText("urgency", items[i].urgency);
            editingRequestId = id;
            document.getElementById("request-submit").innerText = "Update Request";
            window.scrollTo(0, 0);
            return;
        }
    }
}

function deleteRequest(id) {
    if (confirm("Delete this help request?")) {
        RequestModel.remove(id);
        if (editingRequestId === id) {
            editingRequestId = null;
            document.getElementById("request-help-form").reset();
            document.getElementById("request-submit").innerText = "Submit Help Request";
        }
        renderRequests();
    }
}

function selectOptionByText(selectId, text) {
    var select = document.getElementById(selectId);
    if (!select) {
        return;
    }
    for (var i = 0; i < select.options.length; i++) {
        if (select.options[i].text === text) {
            select.selectedIndex = i;
            return;
        }
    }
}

function renderAppointments() {
    var list = document.getElementById("appointment-list");
    if (!list) {
        return;
    }

    var items = AppointmentModel.getAll();
    list.innerHTML = "";

    if (items.length === 0) {
        list.innerHTML = "<tr><td colspan=\"4\" class=\"text-muted\">No appointments yet.</td></tr>";
        return;
    }

    for (var i = 0; i < items.length; i++) {
        var appt = items[i];
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>" + appt.doctor + "</td>" +
            "<td>" + appt.date + "</td>" +
            "<td>" + appt.symptoms + "</td>" +
            "<td><button type=\"button\" class=\"btn btn-danger btn-sm\" onclick=\"cancelAppointment(" + appt.id + ")\">Cancel</button></td>";
        list.appendChild(row);
    }
}

function bookAppointment() {
    var doc = document.getElementById("doctor");
    var date = document.getElementById("appointment_date").value;
    var symptoms = document.getElementById("symptoms").value;

    if (doc.value === "" || date === "") {
        alert("Please select a doctor and date.");
        return false;
    }

    AppointmentModel.create({
        doctor: doc.options[doc.selectedIndex].text,
        date: date,
        symptoms: symptoms,
        status: "Pending"
    });

    document.getElementById("appointment-form").reset();
    renderAppointments();
    alert("Appointment request submitted.");
    return false;
}

function cancelAppointment(id) {
    if (confirm("Cancel this appointment?")) {
        AppointmentModel.remove(id);
        renderAppointments();
    }
}

var cartCount = 0;
function addToCart(itemName) {
    cartCount = cartCount + 1;
    var cartBadge = document.getElementById("cart-count");
    if (cartBadge) {
        cartBadge.innerText = cartCount;
    }
    alert("Added '" + itemName + "' to cart. Total items: " + cartCount);
}

function placeOrder() {
    alert("Order placed successfully. The food provider is preparing your package.");
    cartCount = 0;
    var cartBadge = document.getElementById("cart-count");
    if (cartBadge) {
        cartBadge.innerText = "0";
    }
    return false;
}

document.addEventListener("DOMContentLoaded", function () {
    var medList = document.getElementById("med-list");
    if (medList) {
        MedicationModel.seed(getMedicationDefaults());
        renderMedications();
    }

    if (document.getElementById("request-list")) {
        renderRequests();
    }

    if (document.getElementById("appointment-list")) {
        renderAppointments();
    }
});

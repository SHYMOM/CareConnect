async function doctorApi(action, data)
{
    var options = { method: "GET" };

    if (data) {
        options = {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        };
    }

    var response = await fetch("../../api/doctor.php?action=" + action, options);
    return response.json();
}

function doctorStatusBadge(status)
{
    var cls = "badge badge-info";
    if (status === "confirmed" || status === "completed") {
        cls = "badge badge-success";
    }
    if (status === "pending") {
        cls = "badge badge-pending";
    }
    return "<span class=\"" + cls + "\">" + status + "</span>";
}

function showDoctorAlert(id, message)
{
    var element = document.getElementById(id);
    if (element) {
        element.textContent = message;
        element.classList.remove("hidden");
    } else {
        alert(message);
    }
}

async function renderDoctorDashboard()
{
    if (!document.getElementById("doctor-pending")) {
        return;
    }

    var result = await doctorApi("dashboard");
    var data = result.data;

    document.getElementById("doctor-pending").textContent = data.pending_requests;
    document.getElementById("doctor-scheduled").textContent = data.scheduled_today;
    document.getElementById("doctor-prescriptions").textContent = data.active_prescriptions;
    document.getElementById("doctor-patients").textContent = data.linked_patients;

    var tbody = document.getElementById("today-schedule");
    tbody.innerHTML = "";

    for (var i = 0; i < data.schedule.length; i++) {
        var item = data.schedule[i];
        var consent = item.consent == 1 ? "Health History Shared" : "Basic Summary";
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>" + item.preferred_date + "</td>" +
            "<td>" + item.patient + " (" + item.public_id + ")</td>" +
            "<td>" + (item.age || "-") + "</td>" +
            "<td>" + item.symptoms + "</td>" +
            "<td><span class=\"badge badge-info\">" + consent + "</span></td>" +
            "<td>" + doctorStatusBadge(item.status) + "</td>";
        tbody.appendChild(row);
    }
}

async function renderDoctorAppointments()
{
    var pending = document.getElementById("appointment-request-list");
    if (!pending) {
        return;
    }

    var result = await doctorApi("appointments");
    pending.innerHTML = "";

    for (var i = 0; i < result.data.pending.length; i++) {
        var item = result.data.pending[i];
        var consent = item.consent == 1 ? "Health History Granted" : "Basic Info Only";
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>" + item.preferred_date + "</td>" +
            "<td><strong>" + item.patient + "</strong><br><small class=\"text-muted\">" + item.public_id + "</small></td>" +
            "<td>Age: " + (item.age || "-") + " | " + item.phone + "</td>" +
            "<td>" + item.symptoms + "</td>" +
            "<td><span class=\"badge badge-success\">" + consent + "</span></td>" +
            "<td><span class=\"badge badge-pending\">Pending Review</span></td>" +
            "<td>" +
                "<button type=\"button\" class=\"btn btn-primary btn-sm\" onclick=\"acceptDoctorAppointment(" + item.id + ")\">Accept</button> " +
                "<button type=\"button\" class=\"btn btn-outline btn-sm\" onclick=\"declineDoctorAppointment(" + item.id + ")\">Decline</button>" +
            "</td>";
        pending.appendChild(row);
    }

    var confirmed = document.getElementById("confirmed-appointment-list");
    confirmed.innerHTML = "";

    for (var j = 0; j < result.data.confirmed.length; j++) {
        var confirmedItem = result.data.confirmed[j];
        var row2 = document.createElement("tr");
        row2.innerHTML =
            "<td>" + confirmedItem.preferred_date + "</td>" +
            "<td>" + confirmedItem.patient + "</td>" +
            "<td>In-Person / Clinic Follow-up</td>" +
            "<td>" + doctorStatusBadge(confirmedItem.status) + "</td>" +
            "<td><a href=\"prescriptions.html\" class=\"btn btn-secondary btn-sm\">Issue Rx</a></td>";
        confirmed.appendChild(row2);
    }
}

async function acceptDoctorAppointment(id)
{
    var result = await doctorApi("appointment_status", { id: id, status: "confirmed" });
    alert(result.message);
    renderDoctorAppointments();
}

async function declineDoctorAppointment(id)
{
    if (!confirm("Decline this consultation request?")) {
        return;
    }
    var result = await doctorApi("appointment_status", { id: id, status: "declined" });
    alert(result.message);
    renderDoctorAppointments();
}

async function renderDoctorPrescriptions()
{
    var tbody = document.getElementById("prescriptions-table-body");
    if (!tbody) {
        return;
    }

    var result = await doctorApi("prescriptions");
    tbody.innerHTML = "";

    for (var i = 0; i < result.data.length; i++) {
        var item = result.data[i];
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>" + item.issued_at + "</td>" +
            "<td><strong>" + item.patient + "</strong></td>" +
            "<td>" + item.diagnosis + "</td>" +
            "<td>" + (item.items || "-") + "</td>" +
            "<td><span class=\"badge badge-success\">Active & Synced</span></td>";
        tbody.appendChild(row);
    }
}

async function issuePrescription()
{
    var data = {
        patient_id: document.getElementById("prescription_patient_id").value,
        diagnosis: document.getElementById("diagnosis").value,
        medicine: document.getElementById("prescribed_med").value,
        dosage: document.getElementById("dosage").value,
        duration: document.getElementById("duration").value,
        advice: document.getElementById("advice").value
    };

    var result = await doctorApi("prescription_save", data);
    showDoctorAlert("prescription-alert", result.message);

    if (result.success) {
        var patientId = data.patient_id;
        document.getElementById("prescription-form").reset();
        document.getElementById("prescription_patient_id").value = patientId;
        renderDoctorPrescriptions();
    }
    return false;
}

async function renderPatients()
{
    var result = await doctorApi("patients");
    var patient = result.data[0];
    if (!patient) {
        return;
    }

    var nameElement = document.getElementById("record-patient-name");
    if (!nameElement) {
        return;
    }

    var prescriptionPatient = document.getElementById("prescription_patient_id");
    var notePatientId = document.getElementById("note_patient_id");
    var notePatient = document.getElementById("note_patient");

    if (prescriptionPatient) {
        prescriptionPatient.value = patient.id;
    }
    if (notePatientId) {
        notePatientId.value = patient.id;
    }
    if (notePatient) {
        notePatient.value = patient.full_name;
    }

    nameElement.textContent = patient.full_name + " (ID: " + patient.public_id + ")";

    var guardianText = patient.guardian_name ? patient.guardian_name + " (" + patient.guardian_phone + ")" : "Not linked yet";
    var meta = "Age: " + calculateAge(patient.date_of_birth) + " Years | Blood Group: " + (patient.blood_group || "-") + " | Linked Guardian: " + guardianText + " | Emergency Contact: " + (patient.emergency_contact_name || "-") + " (" + (patient.emergency_contact_phone || "-") + ")";
    document.getElementById("patient-meta").textContent = meta;
    document.getElementById("chronic-conditions").textContent = patient.chronic_conditions || "None recorded";
    document.getElementById("allergies").textContent = patient.allergies || "None recorded";
    document.getElementById("patient-vitals").innerHTML = "Review latest vitals from consultation history.";
}

function calculateAge(dateOfBirth)
{
    if (!dateOfBirth) {
        return "-";
    }
    var birth = new Date(dateOfBirth);
    var today = new Date();
    var age = today.getFullYear() - birth.getFullYear();
    var monthDiff = today.getMonth() - birth.getMonth();
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
        age--;
    }
    return age;
}

async function renderHealthNotes()
{
    var tbody = document.getElementById("health-note-list");
    if (!tbody) {
        return;
    }

    var patientId = document.getElementById("note_patient_id").value || 1;
    var result = await doctorApi("health_notes&patient_id=" + patientId);
    tbody.innerHTML = "";

    for (var i = 0; i < result.data.length; i++) {
        var item = result.data[i];
        var vitals = "BP: " + (item.blood_pressure || "-") + " | Sugar: " + (item.blood_sugar || "-");
        var row = document.createElement("tr");
        row.innerHTML =
            "<td>" + item.created_at + "</td>" +
            "<td>" + vitals + "</td>" +
            "<td>" + item.remarks + "</td>" +
            "<td>" + item.doctor + "</td>";
        tbody.appendChild(row);
    }
}

async function saveHealthNotes()
{
    var data = {
        patient_id: document.getElementById("note_patient_id").value,
        blood_pressure: document.getElementById("bp").value,
        blood_sugar: document.getElementById("blood_sugar").value,
        remarks: document.getElementById("remarks").value
    };

    var result = await doctorApi("health_note_save", data);
    showDoctorAlert("health-note-alert", result.message);

    if (result.success) {
        document.getElementById("health-note-form").reset();
        document.getElementById("note_patient_id").value = data.patient_id;
        renderHealthNotes();
    }
    return false;
}

document.addEventListener("DOMContentLoaded", function () {
    renderDoctorDashboard();
    renderDoctorAppointments();
    renderDoctorPrescriptions();
    renderPatients();
    renderHealthNotes();
});

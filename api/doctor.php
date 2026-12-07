<?php
require_once __DIR__ . "/../database/connection.php";

$userId = demo_user_id("doctor");
$stmt = $conn->prepare("SELECT id FROM doctors WHERE user_id=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$doctorRow = $stmt->get_result()->fetch_assoc();
$doctorId = $doctorRow ? (int)$doctorRow["id"] : 0;

$action = isset($_GET["action"]) ? clean($_GET["action"]) : "";

if ($action === "") {
    $body = request_body();
    $action = isset($body["action"]) ? clean($body["action"]) : "";
}

function doctor_rows($conn, $sql, $types = "", $params = array())
{
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $items = array();
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    return $items;
}

function doctor_count($conn, $sql, $types = "", $params = array())
{
    $rows = doctor_rows($conn, $sql, $types, $params);
    return isset($rows[0]) ? (int)reset($rows[0]) : 0;
}

if ($action === "dashboard") {
    $data = array(
        "pending_requests" => doctor_count($conn, "SELECT COUNT(*) AS total FROM appointments WHERE doctor_id=? AND status='pending'", "i", array($doctorId)),
        "scheduled_today" => doctor_count($conn, "SELECT COUNT(*) AS total FROM appointments WHERE doctor_id=? AND status IN ('confirmed','completed') AND preferred_date=CURDATE()", "i", array($doctorId)),
        "active_prescriptions" => doctor_count($conn, "SELECT COUNT(*) AS total FROM prescriptions WHERE doctor_id=?", "i", array($doctorId)),
        "linked_patients" => doctor_count($conn, "SELECT COUNT(DISTINCT care_seeker_id) AS total FROM prescriptions WHERE doctor_id=?", "i", array($doctorId))
    );

    $data["schedule"] = doctor_rows($conn, "SELECT a.id, a.preferred_date, u.full_name AS patient, u.public_id, TIMESTAMPDIFF(YEAR, cs.date_of_birth, CURDATE()) AS age, cs.blood_group, a.symptoms, a.consent, a.status FROM appointments a JOIN users u ON u.id=a.care_seeker_id LEFT JOIN care_seekers cs ON cs.user_id=u.id WHERE a.doctor_id=? AND a.status IN ('confirmed','pending') AND a.preferred_date >= CURDATE() ORDER BY a.preferred_date LIMIT 5", "i", array($doctorId));

    respond(array("success" => true, "data" => $data));
}

if ($action === "appointments") {
    $data = array(
        "pending" => doctor_rows($conn, "SELECT a.id, a.preferred_date, u.full_name AS patient, u.public_id, TIMESTAMPDIFF(YEAR, cs.date_of_birth, CURDATE()) AS age, u.phone, a.symptoms, a.consent FROM appointments a JOIN users u ON u.id=a.care_seeker_id LEFT JOIN care_seekers cs ON cs.user_id=u.id WHERE a.doctor_id=? AND a.status='pending' ORDER BY a.preferred_date", "i", array($doctorId)),
        "confirmed" => doctor_rows($conn, "SELECT a.id, a.preferred_date, u.full_name AS patient, a.status FROM appointments a JOIN users u ON u.id=a.care_seeker_id WHERE a.doctor_id=? AND a.status IN ('confirmed','completed') ORDER BY a.preferred_date DESC", "i", array($doctorId))
    );
    respond(array("success" => true, "data" => $data));
}

if ($action === "appointment_status") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;
    $status = isset($body["status"]) ? clean($body["status"]) : "";

    if ($id <= 0 || !in_array($status, array("confirmed", "declined"))) {
        respond(array("success" => false, "message" => "Invalid appointment request."), 400);
    }

    $stmt = $conn->prepare("UPDATE appointments SET status=? WHERE id=? AND doctor_id=?");
    $stmt->bind_param("sii", $status, $id, $doctorId);
    $stmt->execute();

    respond(array("success" => true, "message" => "Appointment " . $status . "."));
}

if ($action === "prescriptions") {
    respond(array("success" => true, "data" => doctor_rows($conn, "SELECT p.id, p.issued_at, u.full_name AS patient, u.public_id, p.diagnosis, GROUP_CONCAT(CONCAT(pi.medicine, ' ', pi.dosage, ' - ', pi.duration) SEPARATOR ', ') AS items FROM prescriptions p JOIN users u ON u.id=p.care_seeker_id LEFT JOIN prescription_items pi ON pi.prescription_id=p.id WHERE p.doctor_id=? GROUP BY p.id ORDER BY p.issued_at DESC", "i", array($doctorId))));
}

if ($action === "prescription_save") {
    $body = request_body();
    $patientId = isset($body["patient_id"]) ? (int)$body["patient_id"] : 0;
    $diagnosis = clean(isset($body["diagnosis"]) ? $body["diagnosis"] : "");
    $medicine = clean(isset($body["medicine"]) ? $body["medicine"] : "");
    $dosage = clean(isset($body["dosage"]) ? $body["dosage"] : "");
    $duration = clean(isset($body["duration"]) ? $body["duration"] : "");
    $advice = clean(isset($body["advice"]) ? $body["advice"] : "");

    if ($patientId <= 0 || $diagnosis === "" || $medicine === "" || $dosage === "" || $duration === "") {
        respond(array("success" => false, "message" => "Please fill all prescription fields."), 400);
    }

    $conn->begin_transaction();

    $stmt = $conn->prepare("INSERT INTO prescriptions (doctor_id, care_seeker_id, diagnosis, advice) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $doctorId, $patientId, $diagnosis, $advice);
    $stmt->execute();
    $prescriptionId = (int)$conn->insert_id;

    $stmt = $conn->prepare("INSERT INTO prescription_items (prescription_id, medicine, dosage, duration) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $prescriptionId, $medicine, $dosage, $duration);
    $stmt->execute();

    $medicationDosage = $dosage;
    $timeSlot = "As prescribed";
    $instructions = "Duration: " . $duration;
    if ($advice !== "") {
        $instructions .= ". Advice: " . $advice;
    }

    $stmt = $conn->prepare("INSERT INTO medications (user_id, prescription_id, name, dosage, time_slot, instructions, taken) VALUES (?, ?, ?, ?, ?, ?, 0)");
    $stmt->bind_param("iissss", $patientId, $prescriptionId, $medicine, $medicationDosage, $timeSlot, $instructions);
    $stmt->execute();

    $conn->commit();

    respond(array("success" => true, "message" => "Digital prescription issued and synced to the patient medication schedule."));
}

if ($action === "patients") {
    respond(array("success" => true, "data" => doctor_rows($conn, "SELECT u.id, u.public_id, u.full_name, cs.date_of_birth, cs.blood_group, cs.chronic_conditions, cs.allergies, cs.emergency_contact_name, cs.emergency_contact_phone, (SELECT gu.full_name FROM guardian_links gl JOIN users gu ON gu.id=gl.guardian_id WHERE gl.care_seeker_id=u.id AND gl.status='active' LIMIT 1) AS guardian_name, (SELECT gu.phone FROM guardian_links gl JOIN users gu ON gu.id=gl.guardian_id WHERE gl.care_seeker_id=u.id AND gl.status='active' LIMIT 1) AS guardian_phone FROM care_seekers cs JOIN users u ON u.id=cs.user_id ORDER BY u.full_name")));
}

if ($action === "health_notes") {
    $patientId = isset($_GET["patient_id"]) ? (int)$_GET["patient_id"] : 1;
    respond(array("success" => true, "data" => doctor_rows($conn, "SELECT h.id, h.created_at, h.blood_pressure, h.blood_sugar, h.remarks, u.full_name AS doctor FROM health_notes h JOIN users u ON u.id=(SELECT user_id FROM doctors WHERE id=h.doctor_id) WHERE h.care_seeker_id=? ORDER BY h.created_at DESC", "i", array($patientId))));
}

if ($action === "health_note_save") {
    $body = request_body();
    $patientId = isset($body["patient_id"]) ? (int)$body["patient_id"] : 0;
    $bloodPressure = clean(isset($body["blood_pressure"]) ? $body["blood_pressure"] : "");
    $bloodSugar = clean(isset($body["blood_sugar"]) ? $body["blood_sugar"] : "");
    $remarks = clean(isset($body["remarks"]) ? $body["remarks"] : "");

    if ($patientId <= 0 || $remarks === "") {
        respond(array("success" => false, "message" => "Please select a patient and enter notes."), 400);
    }

    $stmt = $conn->prepare("INSERT INTO health_notes (doctor_id, care_seeker_id, blood_pressure, blood_sugar, remarks) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $doctorId, $patientId, $bloodPressure, $bloodSugar, $remarks);
    $stmt->execute();

    respond(array("success" => true, "message" => "Check-up notes saved."));
}

respond(array("success" => false, "message" => "Unknown action."), 400);

<?php
require_once __DIR__ . "/../database/connection.php";

$action = isset($_GET["action"]) ? clean($_GET["action"]) : "";

if ($action === "") {
    $body = request_body();
    $action = isset($body["action"]) ? clean($body["action"]) : "";
}

function scalar_value($conn, $sql, $types = "", $params = array())
{
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_row();
    return $row ? (int)$row[0] : 0;
}

if ($action === "dashboard") {
    $data = array(
        "users" => scalar_value($conn, "SELECT COUNT(*) FROM users"),
        "volunteers" => scalar_value($conn, "SELECT COUNT(*) FROM users WHERE role='volunteer' AND status='active'"),
        "doctors" => scalar_value($conn, "SELECT COUNT(*) FROM users WHERE role='doctor' AND status='active'"),
        "completed_tasks" => scalar_value($conn, "SELECT COUNT(*) FROM help_requests WHERE status='completed'"),
        "pending_verifications" => scalar_value($conn, "SELECT COUNT(*) FROM verifications WHERE status='pending'")
    );

    $result = $conn->query("SELECT a.id, a.message, a.location, a.status, a.created_at, u.full_name, u.public_id FROM emergency_alerts a JOIN users u ON u.id = a.care_seeker_id ORDER BY a.created_at DESC LIMIT 5");
    $logs = array();
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    $data["logs"] = $logs;

    respond(array("success" => true, "data" => $data));
}

if ($action === "verifications") {
    $result = $conn->query("SELECT v.id, v.applied_role, v.document_type, v.document_number, v.submitted_at, v.reviewed_at, v.status, u.full_name, u.public_id FROM verifications v JOIN users u ON u.id = v.user_id ORDER BY FIELD(v.status, 'pending', 'approved', 'rejected'), v.submitted_at DESC");
    $items = array();
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    respond(array("success" => true, "data" => $items));
}

if ($action === "verification_status") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;
    $status = isset($body["status"]) ? clean($body["status"]) : "";

    if ($id <= 0 || !in_array($status, array("approved", "rejected"))) {
        respond(array("success" => false, "message" => "Invalid verification request."), 400);
    }

    $stmt = $conn->prepare("SELECT user_id FROM verifications WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if (!$row) {
        respond(array("success" => false, "message" => "Verification not found."), 404);
    }

    $userStatus = $status === "approved" ? "active" : "suspended";
    $reviewerId = demo_user_id("admin");
    $stmt = $conn->prepare("UPDATE verifications SET status=?, reviewed_at=NOW(), reviewed_by=? WHERE id=?");
    $stmt->bind_param("sii", $status, $reviewerId, $id);
    $stmt->execute();

    $stmt = $conn->prepare("UPDATE users SET status=? WHERE id=?");
    $stmt->bind_param("si", $userStatus, $row["user_id"]);
    $stmt->execute();

    $verified = $status === "approved" ? 1 : 0;
    $stmt = $conn->prepare("UPDATE doctors SET verified=? WHERE user_id=?");
    $stmt->bind_param("ii", $verified, $row["user_id"]);
    $stmt->execute();

    respond(array("success" => true, "message" => "Verification marked as " . $status . "."));
}

if ($action === "users") {
    $result = $conn->query("SELECT id, public_id, full_name, email, role, address, status FROM users ORDER BY id");
    $items = array();
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    respond(array("success" => true, "data" => $items));
}

if ($action === "user_status") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;

    if ($id <= 0) {
        respond(array("success" => false, "message" => "Invalid user."), 400);
    }

    $stmt = $conn->prepare("SELECT status FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if (!$row) {
        respond(array("success" => false, "message" => "User not found."), 404);
    }

    $newStatus = $row["status"] === "active" ? "suspended" : "active";
    $stmt = $conn->prepare("UPDATE users SET status=? WHERE id=?");
    $stmt->bind_param("si", $newStatus, $id);
    $stmt->execute();

    respond(array("success" => true, "data" => array("status" => $newStatus), "message" => "Account status updated."));
}

if ($action === "complaints") {
    $result = $conn->query("SELECT id, reported_by, subject, description, status, created_at FROM complaints ORDER BY FIELD(status, 'pending', 'resolved'), id DESC");
    $items = array();
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    respond(array("success" => true, "data" => $items));
}

if ($action === "complaint_status") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;

    if ($id <= 0) {
        respond(array("success" => false, "message" => "Invalid complaint."), 400);
    }

    $stmt = $conn->prepare("UPDATE complaints SET status='resolved', resolved_at=NOW() WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    respond(array("success" => true, "message" => "Complaint marked as resolved."));
}

if ($action === "report") {
    $from = isset($_GET["from"]) ? clean($_GET["from"]) : date("Y-m-01");
    $to = isset($_GET["to"]) ? clean($_GET["to"]) : date("Y-m-d");

    $data = array(
        "completed_help" => scalar_value($conn, "SELECT COUNT(*) FROM help_requests WHERE status='completed' AND DATE(updated_at) BETWEEN ? AND ?", "ss", array($from, $to)),
        "confirmed_appointments" => scalar_value($conn, "SELECT COUNT(*) FROM appointments WHERE status IN ('confirmed','completed') AND DATE(updated_at) BETWEEN ? AND ?", "ss", array($from, $to)),
        "prescriptions" => scalar_value($conn, "SELECT COUNT(*) FROM prescriptions WHERE DATE(issued_at) BETWEEN ? AND ?", "ss", array($from, $to)),
        "resolved_complaints" => scalar_value($conn, "SELECT COUNT(*) FROM complaints WHERE status='resolved' AND DATE(resolved_at) BETWEEN ? AND ?", "ss", array($from, $to))
    );

    $stmt = $conn->prepare("SELECT category, COUNT(*) AS total, ROUND(AVG(TIMESTAMPDIFF(HOUR, created_at, updated_at)), 1) AS average_hours FROM help_requests WHERE status='completed' AND DATE(updated_at) BETWEEN ? AND ? GROUP BY category ORDER BY total DESC");
    $stmt->bind_param("ss", $from, $to);
    $stmt->execute();
    $result = $stmt->get_result();
    $categories = array();
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    $data["categories"] = $categories;

    respond(array("success" => true, "data" => $data));
}

respond(array("success" => false, "message" => "Unknown action."), 400);

<?php
require_once __DIR__ . "/../database/connection.php";

$userId = demo_user_id("care-seeker");
$action = isset($_GET["action"]) ? clean($_GET["action"]) : "";

if ($action === "") {
    $body = request_body();
    $action = isset($body["action"]) ? clean($body["action"]) : "";
}

function care_rows($conn, $sql, $types = "", $params = array())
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

function care_count($conn, $sql, $types = "", $params = array())
{
    $rows = care_rows($conn, $sql, $types, $params);
    return isset($rows[0]) ? (int)reset($rows[0]) : 0;
}

if ($action === "dashboard") {
    $data = array(
        "active_requests" => care_count($conn, "SELECT COUNT(*) AS total FROM help_requests WHERE user_id=? AND status IN ('open','in_progress')", "i", array($userId)),
        "remaining_meds" => care_count($conn, "SELECT COUNT(*) AS total FROM medications WHERE user_id=? AND taken=0", "i", array($userId))
    );

    $next = care_rows($conn, "SELECT a.preferred_date FROM appointments a WHERE a.care_seeker_id=? AND a.status IN ('pending','confirmed') AND a.preferred_date >= CURDATE() ORDER BY a.preferred_date LIMIT 1", "i", array($userId));
    $data["next_appointment"] = isset($next[0]) ? $next[0]["preferred_date"] : "None";

    $data["recent_requests"] = care_rows($conn, "SELECT id, category, title, details, status, assigned_volunteer, created_at FROM help_requests WHERE user_id=? ORDER BY created_at DESC LIMIT 3", "i", array($userId));

    $profile = care_rows($conn, "SELECT public_id, full_name, address FROM users WHERE id=?", "i", array($userId));
    $guardian = care_rows($conn, "SELECT gu.full_name, gu.phone, gl.relationship FROM guardian_links gl JOIN users gu ON gu.id=gl.guardian_id WHERE gl.care_seeker_id=? AND gl.status='active' LIMIT 1", "i", array($userId));

    $data["profile"] = isset($profile[0]) ? $profile[0] : null;
    $data["guardian"] = isset($guardian[0]) ? $guardian[0] : null;

    respond(array("success" => true, "data" => $data));
}

if ($action === "help_list") {
    respond(array("success" => true, "data" => care_rows($conn, "SELECT id, category, title, details, urgency, status, created_at FROM help_requests WHERE user_id=? ORDER BY created_at DESC", "i", array($userId))));
}

if ($action === "help_save") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;
    $category = clean(isset($body["category"]) ? $body["category"] : "");
    $title = clean(isset($body["title"]) ? $body["title"] : "");
    $details = clean(isset($body["details"]) ? $body["details"] : "");
    $urgency = clean(isset($body["urgency"]) ? $body["urgency"] : "normal");

    if ($category === "" || $title === "" || $details === "") {
        respond(array("success" => false, "message" => "Please fill all request fields."), 400);
    }

    if (!in_array($urgency, array("normal", "urgent"))) {
        $urgency = "normal";
    }

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE help_requests SET category=?, title=?, details=?, urgency=? WHERE id=? AND user_id=?");
        $stmt->bind_param("ssssii", $category, $title, $details, $urgency, $id, $userId);
        $stmt->execute();
        $message = "Help request updated.";
    } else {
        $stmt = $conn->prepare("INSERT INTO help_requests (user_id, category, title, details, urgency, status) VALUES (?, ?, ?, ?, ?, 'open')");
        $stmt->bind_param("issss", $userId, $category, $title, $details, $urgency);
        $stmt->execute();
        $message = "Help request posted successfully.";
    }

    respond(array("success" => true, "message" => $message));
}

if ($action === "help_delete") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;
    if ($id <= 0) {
        respond(array("success" => false, "message" => "Invalid request."), 400);
    }
    $stmt = $conn->prepare("DELETE FROM help_requests WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $userId);
    $stmt->execute();
    respond(array("success" => true, "message" => "Help request deleted."));
}

if ($action === "med_list") {
    respond(array("success" => true, "data" => care_rows($conn, "SELECT id, name, dosage, time_slot, instructions, taken FROM medications WHERE user_id=? ORDER BY id", "i", array($userId))));
}

if ($action === "med_save") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;
    $name = clean(isset($body["name"]) ? $body["name"] : "");
    $dosage = clean(isset($body["dosage"]) ? $body["dosage"] : "");
    $timeSlot = clean(isset($body["time_slot"]) ? $body["time_slot"] : "");
    $instructions = clean(isset($body["instructions"]) ? $body["instructions"] : "");

    if ($name === "" || $dosage === "" || $timeSlot === "") {
        respond(array("success" => false, "message" => "Please enter medicine name, dosage, and time."), 400);
    }

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE medications SET name=?, dosage=?, time_slot=?, instructions=? WHERE id=? AND user_id=?");
        $stmt->bind_param("ssssii", $name, $dosage, $timeSlot, $instructions, $id, $userId);
        $stmt->execute();
        $message = "Medicine updated.";
    } else {
        $stmt = $conn->prepare("INSERT INTO medications (user_id, name, dosage, time_slot, instructions, taken) VALUES (?, ?, ?, ?, ?, 0)");
        $stmt->bind_param("issss", $userId, $name, $dosage, $timeSlot, $instructions);
        $stmt->execute();
        $message = "Medicine added to your schedule.";
    }

    respond(array("success" => true, "message" => $message));
}

if ($action === "med_toggle") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;
    if ($id <= 0) {
        respond(array("success" => false, "message" => "Invalid medicine."), 400);
    }
    $conn->query("UPDATE medications SET taken = CASE WHEN taken=1 THEN 0 ELSE 1 END WHERE id=$id AND user_id=$userId");
    respond(array("success" => true, "message" => "Medicine status updated."));
}

if ($action === "med_delete") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;
    if ($id <= 0) {
        respond(array("success" => false, "message" => "Invalid medicine."), 400);
    }
    $stmt = $conn->prepare("DELETE FROM medications WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $userId);
    $stmt->execute();
    respond(array("success" => true, "message" => "Medicine removed."));
}

if ($action === "doctor_list") {
    $rows = care_rows($conn, "SELECT d.id, u.full_name, u.public_id, d.specialization, d.degree, d.availability_days, d.consultation_modes FROM doctors d JOIN users u ON u.id=d.user_id WHERE d.verified=1 AND u.status='active' ORDER BY d.id");
    respond(array("success" => true, "data" => $rows));
}

if ($action === "appointment_list") {
    $rows = care_rows($conn, "SELECT a.id, u.full_name AS doctor, a.preferred_date, a.symptoms, a.status FROM appointments a JOIN doctors d ON d.id=a.doctor_id JOIN users u ON u.id=d.user_id WHERE a.care_seeker_id=? ORDER BY a.preferred_date DESC", "i", array($userId));
    respond(array("success" => true, "data" => $rows));
}

if ($action === "appointment_save") {
    $body = request_body();
    $doctorId = isset($body["doctor_id"]) ? (int)$body["doctor_id"] : 0;
    $date = clean(isset($body["preferred_date"]) ? $body["preferred_date"] : "");
    $symptoms = clean(isset($body["symptoms"]) ? $body["symptoms"] : "");
    $consent = !empty($body["consent"]) ? 1 : 0;

    if ($doctorId <= 0 || $date === "" || $symptoms === "") {
        respond(array("success" => false, "message" => "Please select a doctor, date, and reason."), 400);
    }

    $stmt = $conn->prepare("INSERT INTO appointments (care_seeker_id, doctor_id, preferred_date, symptoms, consent, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("iissi", $userId, $doctorId, $date, $symptoms, $consent);
    $stmt->execute();

    respond(array("success" => true, "message" => "Appointment request submitted."));
}

if ($action === "appointment_cancel") {
    $body = request_body();
    $id = isset($body["id"]) ? (int)$body["id"] : 0;
    if ($id <= 0) {
        respond(array("success" => false, "message" => "Invalid appointment."), 400);
    }
    $stmt = $conn->prepare("UPDATE appointments SET status='cancelled' WHERE id=? AND care_seeker_id=?");
    $stmt->bind_param("ii", $id, $userId);
    $stmt->execute();
    respond(array("success" => true, "message" => "Appointment cancelled."));
}

if ($action === "prescription_list") {
    $rows = care_rows($conn, "SELECT p.id, p.issued_at, p.diagnosis, u.full_name AS doctor, GROUP_CONCAT(CONCAT(pi.medicine, ' ', pi.dosage, ' - ', pi.duration) SEPARATOR ', ') AS items FROM prescriptions p JOIN doctors d ON d.id=p.doctor_id JOIN users u ON u.id=d.user_id LEFT JOIN prescription_items pi ON pi.prescription_id=p.id WHERE p.care_seeker_id=? GROUP BY p.id ORDER BY p.issued_at DESC", "i", array($userId));
    respond(array("success" => true, "data" => $rows));
}

if ($action === "sos") {
    $stmt = $conn->prepare("INSERT INTO emergency_alerts (care_seeker_id, message, location) VALUES (?, ?, ?)");
    $location = "Dhanmondi, Dhaka";
    $message = "SOS Button Press";
    $stmt->bind_param("iss", $userId, $message, $location);
    $stmt->execute();
    respond(array("success" => true, "message" => "Emergency alert sent to guardian and nearby volunteers."));
}

if ($action === "order_list") {
    $rows = care_rows($conn, "SELECT o.id, o.order_type, o.delivery_time, o.delivery_address, o.instructions, o.status, o.created_at, GROUP_CONCAT(CONCAT(oi.item_name, ' x', oi.quantity) SEPARATOR ', ') AS items, COALESCE(SUM(oi.unit_price * oi.quantity), 0) AS total FROM meal_orders o LEFT JOIN order_items oi ON oi.order_id=o.id WHERE o.care_seeker_id=? GROUP BY o.id ORDER BY o.created_at DESC", "i", array($userId));
    respond(array("success" => true, "data" => $rows));
}

if ($action === "order_save") {
    $body = request_body();
    $orderType = clean(isset($body["order_type"]) ? $body["order_type"] : "one-time");
    $deliveryTime = clean(isset($body["delivery_time"]) ? $body["delivery_time"] : "lunch");
    $address = clean(isset($body["delivery_address"]) ? $body["delivery_address"] : "");
    $instructions = clean(isset($body["instructions"]) ? $body["instructions"] : "");
    $items = isset($body["items"]) && is_array($body["items"]) ? $body["items"] : array();

    if ($address === "") {
        respond(array("success" => false, "message" => "Please enter a delivery address."), 400);
    }

    if (count($items) === 0) {
        respond(array("success" => false, "message" => "Please add at least one item to your cart."), 400);
    }

    $conn->begin_transaction();

    $stmt = $conn->prepare("INSERT INTO meal_orders (care_seeker_id, provider_id, order_type, delivery_time, delivery_address, instructions, status) VALUES (?, NULL, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("issss", $userId, $orderType, $deliveryTime, $address, $instructions);
    $stmt->execute();
    $orderId = (int)$conn->insert_id;

    $lookup = $conn->prepare("SELECT id, provider_id, name, price FROM catalogue_items WHERE id=? AND stock_status='In Stock'");
    $insertItem = $conn->prepare("INSERT INTO order_items (order_id, catalogue_item_id, item_name, unit_price, quantity) VALUES (?, ?, ?, ?, ?)");

    $providerId = 0;
    $itemCount = 0;

    foreach ($items as $item) {
        $itemId = isset($item["id"]) ? (int)$item["id"] : 0;
        $quantity = isset($item["quantity"]) ? (int)$item["quantity"] : 1;

        if ($itemId <= 0) {
            continue;
        }

        if ($quantity < 1) {
            $quantity = 1;
        }

        $lookup->bind_param("i", $itemId);
        $lookup->execute();
        $catalogueItem = $lookup->get_result()->fetch_assoc();

        if (!$catalogueItem) {
            continue;
        }

        if ($providerId === 0) {
            $providerId = (int)$catalogueItem["provider_id"];
        }

        $itemName = $catalogueItem["name"];
        $unitPrice = $catalogueItem["price"];
        $insertItem->bind_param("iisdi", $orderId, $itemId, $itemName, $unitPrice, $quantity);
        $insertItem->execute();
        $itemCount++;
    }

    if ($itemCount === 0) {
        $conn->rollback();
        respond(array("success" => false, "message" => "The selected items are not available."), 400);
    }

    $stmt = $conn->prepare("UPDATE meal_orders SET provider_id=? WHERE id=?");
    $stmt->bind_param("ii", $providerId, $orderId);
    $stmt->execute();

    $conn->commit();

    respond(array("success" => true, "message" => "Delivery order placed successfully."));
}

respond(array("success" => false, "message" => "Unknown action."), 400);

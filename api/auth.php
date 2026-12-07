<?php
require_once __DIR__ . "/../database/connection.php";

$action = isset($_GET["action"]) ? clean($_GET["action"]) : "";

if ($action === "") {
    $body = request_body();
    $action = isset($body["action"]) ? clean($body["action"]) : "";
}

function auth_redirect($role)
{
    $paths = array(
        "care-seeker" => "care-seeker/dashboard.html",
        "volunteer" => "volunteer/dashboard.html",
        "doctor" => "doctor/dashboard.html",
        "guardian" => "guardian/dashboard.html",
        "provider" => "provider/dashboard.html",
        "admin" => "admin/dashboard.html"
    );

    return isset($paths[$role]) ? $paths[$role] : "login.html";
}

function auth_value($body, $key, $default = "")
{
    return clean(isset($body[$key]) ? $body[$key] : $default);
}

if ($action === "register") {
    $body = request_body();

    $fullName = auth_value($body, "fullname");
    $email = auth_value($body, "email");
    $phone = auth_value($body, "phone");
    $role = auth_value($body, "role");
    $address = auth_value($body, "address");
    $password = auth_value($body, "password");
    $confirmPassword = auth_value($body, "confirm_password");

    $roles = array("care-seeker", "volunteer", "doctor", "guardian", "provider", "admin");

    if ($fullName === "" || $email === "" || $phone === "" || $address === "" || $password === "") {
        respond(array("success" => false, "message" => "Please fill all common fields."), 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond(array("success" => false, "message" => "Please enter a valid email address."), 400);
    }

    if (!preg_match("/^01[0-9]{9}$/", $phone)) {
        respond(array("success" => false, "message" => "Phone number must be 11 digits and start with 01."), 400);
    }

    if (!in_array($role, $roles)) {
        respond(array("success" => false, "message" => "Please select a valid role."), 400);
    }

    if (strlen($password) < 6) {
        respond(array("success" => false, "message" => "Password must be at least 6 characters long."), 400);
    }

    if ($password !== $confirmPassword) {
        respond(array("success" => false, "message" => "Passwords do not match."), 400);
    }

    if ($role === "care-seeker") {
        if (auth_value($body, "date_of_birth") === "" || auth_value($body, "gender") === "" || auth_value($body, "blood_group") === "" || auth_value($body, "emergency_contact_name") === "" || auth_value($body, "emergency_contact_phone") === "") {
            respond(array("success" => false, "message" => "Please fill the care seeker health and emergency contact fields."), 400);
        }
        if (!preg_match("/^01[0-9]{9}$/", auth_value($body, "emergency_contact_phone"))) {
            respond(array("success" => false, "message" => "Emergency contact phone must be 11 digits and start with 01."), 400);
        }
    }

    if ($role === "volunteer") {
        if (auth_value($body, "nid_number") === "" || auth_value($body, "skills") === "" || auth_value($body, "availability_hours") === "" || auth_value($body, "service_area") === "") {
            respond(array("success" => false, "message" => "Please fill the volunteer identity and service fields."), 400);
        }
    }

    if ($role === "doctor") {
        if (auth_value($body, "specialization") === "" || auth_value($body, "bmdc_registration") === "" || auth_value($body, "degree") === "" || auth_value($body, "availability_days") === "" || auth_value($body, "consultation_modes") === "") {
            respond(array("success" => false, "message" => "Please fill the doctor professional fields."), 400);
        }
    }

    if ($role === "guardian") {
        if (auth_value($body, "guardian_relationship") === "" || auth_value($body, "availability") === "") {
            respond(array("success" => false, "message" => "Please fill the guardian relationship and availability fields."), 400);
        }
    }

    if ($role === "provider") {
        if (auth_value($body, "business_name") === "" || auth_value($body, "trade_license") === "" || auth_value($body, "service_categories") === "" || auth_value($body, "delivery_zones") === "" || auth_value($body, "operating_hours") === "") {
            respond(array("success" => false, "message" => "Please fill the provider business and delivery fields."), 400);
        }
    }

    if ($role === "admin") {
        if (auth_value($body, "department") === "") {
            respond(array("success" => false, "message" => "Please enter the administrator department."), 400);
        }
    }

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc()) {
        respond(array("success" => false, "message" => "This email is already registered."), 409);
    }

    $guardianId = 0;
    if ($role === "care-seeker") {
        $guardianPublicId = strtoupper(auth_value($body, "guardian_public_id"));
        if ($guardianPublicId !== "") {
            $guardian = find_user_by_public_id($conn, $guardianPublicId);
            if (!$guardian || $guardian["role"] !== "guardian") {
                respond(array("success" => false, "message" => "Guardian ID not found. Ask the guardian to register first."), 400);
            }
            $guardianId = (int)$guardian["id"];
        }
    }

    $publicId = generate_public_id($conn, $role);
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $status = in_array($role, array("care-seeker", "guardian")) ? "active" : "pending";

    $conn->begin_transaction();

    $stmt = $conn->prepare("INSERT INTO users (public_id, full_name, email, phone, password_hash, role, address, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssss", $publicId, $fullName, $email, $phone, $passwordHash, $role, $address, $status);

    if (!$stmt->execute()) {
        $conn->rollback();
        respond(array("success" => false, "message" => "Could not create account."), 500);
    }

    $userId = (int)$conn->insert_id;

    if ($role === "care-seeker") {
        $dateOfBirth = auth_value($body, "date_of_birth", "1950-01-01");
        $gender = auth_value($body, "gender", "Other");
        $bloodGroup = auth_value($body, "blood_group", "Unknown");
        $emergencyName = auth_value($body, "emergency_contact_name");
        $emergencyPhone = auth_value($body, "emergency_contact_phone");

        $stmt = $conn->prepare("INSERT INTO care_seekers (user_id, date_of_birth, gender, blood_group, emergency_contact_name, emergency_contact_phone) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $userId, $dateOfBirth, $gender, $bloodGroup, $emergencyName, $emergencyPhone);
        $stmt->execute();

        if ($guardianId > 0) {
            $stmt = $conn->prepare("INSERT INTO guardian_links (care_seeker_id, guardian_id, relationship, status) VALUES (?, ?, ?, 'active')");
            $relationship = auth_value($body, "relationship", "Family Guardian");
            $stmt->bind_param("iis", $userId, $guardianId, $relationship);
            $stmt->execute();
        }
    }

    if ($role === "volunteer") {
        $nid = auth_value($body, "nid_number");
        $skills = auth_value($body, "skills");
        $hours = auth_value($body, "availability_hours");
        $area = auth_value($body, "service_area");

        $stmt = $conn->prepare("INSERT INTO volunteers (user_id, nid_number, skills, availability_hours, service_area) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $userId, $nid, $skills, $hours, $area);
        $stmt->execute();

        $stmt = $conn->prepare("INSERT INTO verifications (user_id, applied_role, document_type, document_number, status) VALUES (?, ?, ?, ?, 'pending')");
        $docType = "Bangladesh National ID (NID)";
        $stmt->bind_param("isss", $userId, $role, $docType, $nid);
        $stmt->execute();
    }

    if ($role === "doctor") {
        $specialization = auth_value($body, "specialization");
        $registration = auth_value($body, "bmdc_registration");
        $degree = auth_value($body, "degree");
        $years = (int)auth_value($body, "years_experience", "0");
        $days = auth_value($body, "availability_days");
        $modes = auth_value($body, "consultation_modes");

        $stmt = $conn->prepare("INSERT INTO doctors (user_id, specialization, bmdc_registration, degree, years_experience, availability_days, consultation_modes, verified) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
        $stmt->bind_param("isssiss", $userId, $specialization, $registration, $degree, $years, $days, $modes);
        $stmt->execute();

        $stmt = $conn->prepare("INSERT INTO verifications (user_id, applied_role, document_type, document_number, status) VALUES (?, ?, ?, ?, 'pending')");
        $docType = "BMDC Medical License & Degree";
        $stmt->bind_param("isss", $userId, $role, $docType, $registration);
        $stmt->execute();
    }

    if ($role === "guardian") {
        $relationship = auth_value($body, "guardian_relationship");
        $availability = auth_value($body, "availability");

        $stmt = $conn->prepare("INSERT INTO guardians (user_id, relationship, availability) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $userId, $relationship, $availability);
        $stmt->execute();
    }

    if ($role === "provider") {
        $businessName = auth_value($body, "business_name");
        $license = auth_value($body, "trade_license");
        $certificate = auth_value($body, "food_safety_certificate");
        $categories = auth_value($body, "service_categories");
        $zones = auth_value($body, "delivery_zones");
        $hours = auth_value($body, "operating_hours");

        $stmt = $conn->prepare("INSERT INTO providers (user_id, business_name, trade_license, food_safety_certificate, service_categories, delivery_zones, operating_hours) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssss", $userId, $businessName, $license, $certificate, $categories, $zones, $hours);
        $stmt->execute();

        $stmt = $conn->prepare("INSERT INTO verifications (user_id, applied_role, document_type, document_number, status) VALUES (?, ?, ?, ?, 'pending')");
        $docType = "Trade License & Health Inspection";
        $stmt->bind_param("isss", $userId, $role, $docType, $license);
        $stmt->execute();
    }

    if ($role === "admin") {
        $department = auth_value($body, "department");

        $stmt = $conn->prepare("INSERT INTO admins (user_id, department) VALUES (?, ?)");
        $stmt->bind_param("is", $userId, $department);
        $stmt->execute();
    }

    $conn->commit();

    respond(array(
        "success" => true,
        "message" => "Account created. Your ID is " . $publicId . ".",
        "data" => array("public_id" => $publicId, "role" => $role, "redirect" => auth_redirect($role))
    ));
}

if ($action === "login") {
    $body = request_body();

    $email = auth_value($body, "email");
    $password = auth_value($body, "password");
    $role = auth_value($body, "role");

    if ($email === "" || $password === "" || $role === "") {
        respond(array("success" => false, "message" => "Please fill all login fields."), 400);
    }

    $stmt = $conn->prepare("SELECT id, public_id, full_name, password_hash, status, role FROM users WHERE email = ? AND role = ?");
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !password_verify($password, $user["password_hash"])) {
        respond(array("success" => false, "message" => "Email, password, or role does not match."), 401);
    }

    if ($user["status"] === "suspended") {
        respond(array("success" => false, "message" => "This account is suspended. Contact the administrator."), 403);
    }

    $_SESSION["user_id"] = (int)$user["id"];
    $_SESSION["role"] = $user["role"];
    $_SESSION["public_id"] = $user["public_id"];
    $_SESSION["full_name"] = $user["full_name"];

    respond(array(
        "success" => true,
        "message" => "Login successful.",
        "data" => array(
            "public_id" => $user["public_id"],
            "full_name" => $user["full_name"],
            "role" => $user["role"],
            "redirect" => auth_redirect($user["role"])
        )
    ));
}

if ($action === "logout") {
    session_destroy();
    respond(array("success" => true, "message" => "Logged out."));
}

respond(array("success" => false, "message" => "Unknown action."), 400);

<?php
$host = "localhost";
$user = "root";
$password = "";
$dbName = "careconnectDB";

$conn = mysqli_connect($host, $user, $password);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if (!$conn->query("CREATE DATABASE IF NOT EXISTS $dbName")) {
    die("Error creating database: " . $conn->error);
}

$conn->select_db($dbName);
$conn->set_charset("utf8mb4");

$conn->query("SET FOREIGN_KEY_CHECKS=0");

$dropTables = array(
    "order_items",
    "meal_orders",
    "catalogue_items",
    "emergency_alerts",
    "health_notes",
    "prescription_items",
    "prescriptions",
    "appointments",
    "medications",
    "help_requests",
    "complaints",
    "verifications",
    "admins",
    "providers",
    "volunteers",
    "doctors",
    "guardian_links",
    "guardians",
    "care_seekers",
    "users",
    "id_sequences"
);

foreach ($dropTables as $table) {
    $conn->query("DROP TABLE IF EXISTS $table");
}

$conn->query("SET FOREIGN_KEY_CHECKS=1");

$tables = array();

$tables[] = "CREATE TABLE IF NOT EXISTS id_sequences (
    role VARCHAR(30) PRIMARY KEY,
    prefix VARCHAR(10) NOT NULL,
    next_value INT NOT NULL
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    public_id VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('care-seeker','volunteer','doctor','guardian','provider','admin') NOT NULL,
    address VARCHAR(255) NOT NULL,
    status ENUM('active','suspended','pending') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS care_seekers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    date_of_birth DATE,
    gender ENUM('Male','Female','Other'),
    blood_group VARCHAR(10),
    chronic_conditions TEXT,
    allergies TEXT,
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    living_situation VARCHAR(100),
    mobility_level VARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS guardians (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    relationship VARCHAR(100),
    availability VARCHAR(150),
    max_linked_seekers INT DEFAULT 3,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS guardian_links (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    care_seeker_id INT UNSIGNED NOT NULL,
    guardian_id INT UNSIGNED NOT NULL,
    relationship VARCHAR(100),
    status ENUM('active','pending','removed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_link (care_seeker_id, guardian_id),
    FOREIGN KEY (care_seeker_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (guardian_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS doctors (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    specialization VARCHAR(150) NOT NULL,
    bmdc_registration VARCHAR(50) NOT NULL,
    degree VARCHAR(150),
    years_experience INT DEFAULT 0,
    availability_days VARCHAR(150),
    consultation_modes VARCHAR(150),
    verified TINYINT(1) DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS volunteers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    nid_number VARCHAR(50) NOT NULL,
    skills VARCHAR(255),
    availability_hours VARCHAR(150),
    service_area VARCHAR(150),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS providers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    business_name VARCHAR(150) NOT NULL,
    trade_license VARCHAR(100) NOT NULL,
    food_safety_certificate VARCHAR(100),
    service_categories VARCHAR(255),
    delivery_zones VARCHAR(255),
    operating_hours VARCHAR(150),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    department VARCHAR(100),
    access_level ENUM('standard','super') DEFAULT 'standard',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS verifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    applied_role VARCHAR(50) NOT NULL,
    document_type VARCHAR(100) NOT NULL,
    document_number VARCHAR(100) NOT NULL,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    reviewed_by INT UNSIGNED,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS complaints (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reported_by VARCHAR(100) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    status ENUM('pending','resolved') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS help_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    category VARCHAR(100) NOT NULL,
    title VARCHAR(200) NOT NULL,
    details TEXT NOT NULL,
    urgency ENUM('normal','urgent') DEFAULT 'normal',
    status ENUM('open','in_progress','completed') DEFAULT 'open',
    assigned_volunteer VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS medications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    prescription_id INT UNSIGNED,
    name VARCHAR(150) NOT NULL,
    dosage VARCHAR(100) NOT NULL,
    time_slot VARCHAR(100) NOT NULL,
    instructions VARCHAR(255),
    taken TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    care_seeker_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    preferred_date DATE NOT NULL,
    symptoms TEXT NOT NULL,
    consent TINYINT(1) DEFAULT 0,
    status ENUM('pending','confirmed','declined','cancelled','completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (care_seeker_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS prescriptions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT UNSIGNED NOT NULL,
    care_seeker_id INT UNSIGNED NOT NULL,
    diagnosis VARCHAR(200) NOT NULL,
    advice TEXT,
    issued_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (care_seeker_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS prescription_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT UNSIGNED NOT NULL,
    medicine VARCHAR(150) NOT NULL,
    dosage VARCHAR(150) NOT NULL,
    duration VARCHAR(100) NOT NULL,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS health_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT UNSIGNED NOT NULL,
    care_seeker_id INT UNSIGNED NOT NULL,
    blood_pressure VARCHAR(50),
    blood_sugar VARCHAR(50),
    remarks TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (care_seeker_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS emergency_alerts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    care_seeker_id INT UNSIGNED NOT NULL,
    message VARCHAR(255) NOT NULL,
    location VARCHAR(150),
    status ENUM('pending','acknowledged','resolved') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (care_seeker_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS catalogue_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    provider_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    dietary_tag VARCHAR(100),
    stock_status VARCHAR(50) DEFAULT 'In Stock',
    FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS meal_orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    care_seeker_id INT UNSIGNED NOT NULL,
    provider_id INT UNSIGNED,
    order_type VARCHAR(50) NOT NULL,
    delivery_time VARCHAR(50) NOT NULL,
    delivery_address VARCHAR(255) NOT NULL,
    instructions VARCHAR(255),
    status ENUM('pending','confirmed','delivered') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (care_seeker_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (provider_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB";

$tables[] = "CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    catalogue_item_id INT UNSIGNED NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT DEFAULT 1,
    FOREIGN KEY (order_id) REFERENCES meal_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (catalogue_item_id) REFERENCES catalogue_items(id) ON DELETE CASCADE
) ENGINE=InnoDB";

$conn->query("SET FOREIGN_KEY_CHECKS=0");

foreach ($tables as $sql) {
    if (!$conn->query($sql)) {
        die("Error creating table: " . $conn->error);
    }
}

$conn->query("SET FOREIGN_KEY_CHECKS=1");

$result = $conn->query("SELECT COUNT(*) AS total FROM users");
$row = $result->fetch_assoc();

if ((int)$row["total"] === 0) {
    $conn->query("INSERT INTO id_sequences (role, prefix, next_value) VALUES
        ('care-seeker', 'CS', 1001),
        ('doctor', 'DR', 2004),
        ('volunteer', 'VL', 3002),
        ('guardian', 'GD', 4001),
        ('provider', 'PV', 5002),
        ('admin', 'AD', 9001)");

    $hash = password_hash("password123", PASSWORD_DEFAULT);

    $users = array(
        array("CS-1001", "Abdul Rahman", "abdul.rahman@careconnect.local", "01711223344", "care-seeker", "House 14, Road 5, Dhanmondi, Dhaka", "active"),
        array("DR-2001", "Dr. Farhana Ahmed", "dr.farhana@careconnect.local", "01711110001", "doctor", "Dhanmondi, Dhaka", "active"),
        array("DR-2002", "Dr. Rafiqul Islam", "dr.rafiqul@careconnect.local", "01711110002", "doctor", "Mirpur, Dhaka", "active"),
        array("DR-2003", "Dr. Nazmul Huda", "dr.nazmul@careconnect.local", "01711110003", "doctor", "Gulshan, Dhaka", "active"),
        array("VL-3001", "Tanvir Hasan", "tanvir.hasan@careconnect.local", "01933333333", "volunteer", "Mirpur, Dhaka", "pending"),
        array("AD-9001", "System Administrator", "admin@careconnect.local", "01600000001", "admin", "CareConnect Control Center", "active"),
        array("VL-3002", "Rafiq Ahmed", "rafiq.ahmed@careconnect.local", "01822222222", "volunteer", "Dhanmondi, Dhaka", "active"),
        array("PV-5001", "Green Kitchen Catering", "vendor.greenkitchen@careconnect.local", "01755555555", "provider", "Dhanmondi, Dhaka", "active"),
        array("GD-4001", "Tariq Rahman", "tariq.rahman@careconnect.local", "01899887766", "guardian", "Gulshan, Dhaka", "active"),
        array("DR-2004", "Dr. Mahmudur Rahman", "dr.mahmudur@careconnect.local", "01711110004", "doctor", "Dhanmondi, Dhaka", "pending"),
        array("PV-5002", "Healthy Bites Catering", "vendor.healthybites@careconnect.local", "01766666666", "provider", "Uttara, Dhaka", "pending")
    );

    $insertUser = $conn->prepare("INSERT INTO users (public_id, full_name, email, phone, password_hash, role, address, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $insertUser->bind_param("ssssssss", $publicId, $name, $email, $phone, $hash, $role, $address, $status);

    foreach ($users as $u) {
        $publicId = $u[0];
        $name = $u[1];
        $email = $u[2];
        $phone = $u[3];
        $role = $u[4];
        $address = $u[5];
        $status = $u[6];
        $insertUser->execute();
    }

    $conn->query("INSERT INTO care_seekers (user_id, date_of_birth, gender, blood_group, chronic_conditions, allergies, emergency_contact_name, emergency_contact_phone, living_situation, mobility_level) VALUES (1, '1954-03-12', 'Male', 'O+', 'Type 2 Diabetes Mellitus, Essential Hypertension, Mild Osteoarthritis', 'Penicillin, Sulfa antibiotics', 'Tariq Rahman', '01899887766', 'Lives alone', 'Needs walking support')");
    $conn->query("INSERT INTO guardians (user_id, relationship, availability, max_linked_seekers) VALUES (9, 'Son', 'Evenings and weekends', 3)");
    $conn->query("INSERT INTO guardian_links (care_seeker_id, guardian_id, relationship, status) VALUES (1, 9, 'Son', 'active')");

    $insertDoctor = $conn->prepare("INSERT INTO doctors (user_id, specialization, bmdc_registration, degree, years_experience, availability_days, consultation_modes, verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $insertDoctor->bind_param("isssisss", $doctorUserId, $specialization, $registration, $degree, $years, $days, $modes, $verified);

    $doctors = array(
        array(2, "General Medicine & Geriatrics", "A-54912", "MBBS, FCPS", 18, "Sun, Tue, Thu (10 AM - 1 PM)", "Home Visit, Clinic", 1),
        array(3, "Cardiology", "A-67120", "MBBS, FCPS (Cardiology)", 15, "Mon, Wed, Sat (3 PM - 6 PM)", "Clinic, Teleconsultation", 1),
        array(4, "Orthopedic & Mobility Specialist", "A-78441", "MBBS, MS (Orthopedics)", 12, "Fri, Sat (11 AM - 2 PM)", "Home Visit, Clinic", 1),
        array(10, "General Practice", "BMDC-Reg-89102-A", "MBBS", 8, "Mon to Fri (5 PM - 8 PM)", "Teleconsultation", 0)
    );

    foreach ($doctors as $d) {
        $doctorUserId = $d[0];
        $specialization = $d[1];
        $registration = $d[2];
        $degree = $d[3];
        $years = $d[4];
        $days = $d[5];
        $modes = $d[6];
        $verified = $d[7];
        $insertDoctor->execute();
    }

    $conn->query("INSERT INTO volunteers (user_id, nid_number, skills, availability_hours, service_area) VALUES
        (5, 'NID-1995267182910', 'Grocery shopping, medicine pickup', 'Weekends', 'Mirpur, Dhaka'),
        (7, 'NID-1998269261234', 'Companionship, light repair', 'Evenings', 'Dhanmondi, Dhaka')");

    $conn->query("INSERT INTO providers (user_id, business_name, trade_license, food_safety_certificate, service_categories, delivery_zones, operating_hours) VALUES
        (8, 'Green Kitchen Catering', 'TL-DH-2024-8819', 'FSC-2024-4401', 'Meal Package, Soup / Broth, Daily Supplies', 'Dhanmondi, Gulshan', '10 AM - 8 PM'),
        (11, 'Healthy Bites Catering', 'TL-DHAKA-NORTH-5521', 'FSC-2025-1120', 'Meal Package, Hygiene Kit', 'Uttara, Mirpur', '9 AM - 9 PM')");

    $conn->query("INSERT INTO admins (user_id, department, access_level) VALUES (6, 'Platform Operations', 'super')");

    $insertVerification = $conn->prepare("INSERT INTO verifications (user_id, applied_role, document_type, document_number, status, submitted_at, reviewed_at, reviewed_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $insertVerification->bind_param("issssssi", $verificationUser, $appliedRole, $documentType, $documentNumber, $verificationStatus, $submittedAt, $reviewedAt, $reviewedBy);

    $verifications = array(
        array(5, "Volunteer Helper", "Bangladesh National ID (NID)", "NID-1995267182910", "pending", "2026-11-02 08:30:00", null, null),
        array(10, "Doctor", "BMDC Medical License & Degree", "BMDC-Reg-89102-A", "pending", "2026-11-01 16:15:00", null, null),
        array(11, "Food Provider", "Trade License & Health Inspection", "TL-DHAKA-NORTH-5521", "pending", "2026-10-29 09:00:00", null, null),
        array(7, "Volunteer Helper", "National ID", "NID-1998269261234", "approved", "2026-10-25 10:00:00", "2026-10-25 11:00:00", 6),
        array(2, "Doctor", "BMDC Registration", "A-54912", "approved", "2026-10-20 10:00:00", "2026-10-20 11:00:00", 6),
        array(8, "Food Provider", "Trade License", "TL-DH-2024-8819", "approved", "2026-10-18 10:00:00", "2026-10-18 11:00:00", 6)
    );

    foreach ($verifications as $v) {
        $verificationUser = $v[0];
        $appliedRole = $v[1];
        $documentType = $v[2];
        $documentNumber = $v[3];
        $verificationStatus = $v[4];
        $submittedAt = $v[5];
        $reviewedAt = $v[6];
        $reviewedBy = $v[7];
        $insertVerification->execute();
    }

    $conn->query("INSERT INTO complaints (reported_by, subject, description, status, resolved_at) VALUES
        ('Mrs. Rokeya Begum', 'Meal Delivery Delay', 'Dinner package arrived 40 minutes past the scheduled delivery window without prior notification.', 'pending', NULL),
        ('Abdul Rahman', 'App Navigation Feedback', 'Requested larger font buttons and high-contrast viewing on the emergency SOS screen.', 'resolved', '2026-10-30 12:00:00')");

    $conn->query("INSERT INTO help_requests (user_id, category, title, details, urgency, status, assigned_volunteer, created_at, updated_at) VALUES
        (1, 'Prescription Medicine Pickup', 'Pick up blood pressure medicine', 'Pick up blood pressure prescription from Dhanmondi Pharmacy', 'normal', 'in_progress', 'Rafiq Ahmed', '2026-11-02 10:30:00', '2026-11-02 10:30:00'),
        (1, 'Grocery Shopping', 'Buy fresh groceries', 'Buy fresh fruits, soft bread, and low-fat milk', 'normal', 'completed', 'Sadia Rahman', '2026-11-01 16:00:00', '2026-11-01 16:30:00'),
        (1, 'Companionship Visit', 'Afternoon reading support', 'Afternoon reading and garden walking assistance', 'normal', 'completed', 'Tanvir Hasan', '2026-10-28 15:00:00', '2026-10-28 16:00:00')");

    $conn->query("INSERT INTO medications (user_id, prescription_id, name, dosage, time_slot, instructions, taken) VALUES
        (1, NULL, 'Tab. Metformin 500mg', '1 Tablet', 'Morning (8:00 AM)', 'After breakfast', 0),
        (1, NULL, 'Tab. Losartan 50mg', '1 Tablet', 'Afternoon (1:30 PM)', 'Blood pressure maintenance', 0),
        (1, NULL, 'Tab. Atorvastatin 10mg', '1 Tablet', 'Night (9:30 PM)', 'After dinner', 1)");

    $conn->query("INSERT INTO appointments (care_seeker_id, doctor_id, preferred_date, symptoms, consent, status) VALUES
        (1, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'Blood pressure fluctuation and headache since yesterday morning.', 1, 'pending'),
        (1, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'Knee joint inflammation and pain management consultation.', 1, 'pending'),
        (1, 3, DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Routine diabetes follow-up and prescription refill guidance.', 0, 'pending'),
        (1, 1, CURDATE(), 'Type 2 diabetes and hypertension follow-up.', 1, 'confirmed')");

    $conn->query("INSERT INTO prescriptions (doctor_id, care_seeker_id, diagnosis, advice, issued_at) VALUES
        (1, 1, 'Type 2 Diabetes & Hypertension', 'Monitor fasting sugar weekly and avoid refined sugar.', '2026-10-25 10:00:00'),
        (2, 1, 'Lipid Profile Follow-up', 'Take after dinner and report muscle pain immediately.', '2026-10-12 15:00:00')");

    $conn->query("INSERT INTO prescription_items (prescription_id, medicine, dosage, duration) VALUES
        (1, 'Tab. Metformin 500mg', '1-0-1 after meals', '30 Days'),
        (2, 'Tab. Atorvastatin 10mg', '0-0-1 at night', '60 Days')");

    $conn->query("INSERT INTO health_notes (doctor_id, care_seeker_id, blood_pressure, blood_sugar, remarks, created_at) VALUES
        (1, 1, '135/85', '7.1', 'Patient reports mild dizziness after morning walk. Metformin dose maintained. Advised low sodium intake.', '2026-10-25 10:00:00'),
        (1, 1, '140/90', '6.9', 'Routine quarterly checkup. Advised light 20-minute daily indoor walking.', '2026-09-10 10:00:00')");

    $conn->query("INSERT INTO emergency_alerts (care_seeker_id, message, location, status, created_at) VALUES
        (1, 'SOS Button Press', 'Dhanmondi, Dhaka', 'acknowledged', '2026-11-02 09:12:00'),
        (5, 'Volunteer Registration Document Submitted', 'Mirpur, Dhaka', 'pending', '2026-11-02 08:30:00'),
        (10, 'Doctor Registration Document Submitted', 'Dhanmondi, Dhaka', 'acknowledged', '2026-11-01 16:15:00')");

    $conn->query("INSERT INTO catalogue_items (provider_id, name, category, price, dietary_tag, stock_status) VALUES
        (8, 'Steamed Fish & Soft Rice', 'Meal Package', 220, 'Diabetic-Friendly', 'In Stock'),
        (8, 'Vegetable Oats Khichuri', 'Meal Package', 160, 'Soft Food', 'In Stock'),
        (8, 'Hygiene Essentials Pack', 'Daily Supplies', 350, 'Basic Essentials', 'In Stock')");
}

echo "Database, tables, and sample data created successfully.";

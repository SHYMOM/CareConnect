<?php
session_start();

$dbHost = "localhost";
$dbUser = "root";
$dbPassword = "";
$dbName = "careconnectDB";

$conn = mysqli_connect($dbHost, $dbUser, $dbPassword, $dbName);

if (!$conn) {
    http_response_code(500);
    echo json_encode(array("success" => false, "message" => "Database connection failed."));
    exit;
}

mysqli_set_charset($conn, "utf8mb4");

function respond($data, $code = 200)
{
    http_response_code($code);
    header("Content-Type: application/json");
    echo json_encode($data);
    exit;
}

function request_body()
{
    $raw = file_get_contents("php://input");
    $data = json_decode($raw, true);
    return is_array($data) ? $data : array();
}

function clean($value)
{
    return trim((string)$value);
}

function public_id_prefix($role)
{
    $prefixes = array(
        "care-seeker" => "CS",
        "doctor" => "DR",
        "volunteer" => "VL",
        "guardian" => "GD",
        "provider" => "PV",
        "admin" => "AD"
    );

    return isset($prefixes[$role]) ? $prefixes[$role] : "";
}

function generate_public_id($conn, $role)
{
    $prefix = public_id_prefix($role);
    if ($prefix === "") {
        return "";
    }

    $conn->query("UPDATE id_sequences SET next_value = LAST_INSERT_ID(next_value + 1) WHERE role = '$role'");
    $value = (int)$conn->query("SELECT LAST_INSERT_ID()")->fetch_row()[0];

    return $prefix . "-" . $value;
}

function find_user_by_public_id($conn, $publicId)
{
    $stmt = $conn->prepare("SELECT id, full_name, role FROM users WHERE public_id = ?");
    $stmt->bind_param("s", $publicId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function demo_user_id($role)
{
    if (isset($_SESSION["user_id"]) && isset($_SESSION["role"]) && $_SESSION["role"] === $role) {
        return (int)$_SESSION["user_id"];
    }

    $defaults = array(
        "care-seeker" => 1,
        "doctor" => 2,
        "admin" => 6
    );

    return $defaults[$role];
}

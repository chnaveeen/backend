<?php
// API: Create User (Admin Only)

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../middleware/require_admin.php';
require_once __DIR__ . '/../config/database.php';

$name = '';
$email = '';
$phone = '';
$password = '';
$roleId = 2; // Default to 'User'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? trim($_SERVER['CONTENT_TYPE']) : '';
    if (strpos($contentType, 'application/json') !== false) {
        $json = json_decode(file_get_contents('php://input'), true);
        if ($json) {
            $name = isset($json['name']) ? trim($json['name']) : '';
            $email = isset($json['email']) ? trim($json['email']) : '';
            $phone = isset($json['phone']) ? trim($json['phone']) : '';
            $password = isset($json['password']) ? $json['password'] : '';
            $roleId = isset($json['role_id']) ? (int)$json['role_id'] : 2;
        }
    } else {
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $roleId = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 2;
    }
}

// Validation Checks
if (empty($name) || empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name, email, and password fields are required.']);
    exit;
}

if (!preg_match("/^[a-zA-Z\s]+$/", $name)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name should only contain letters and spaces.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long.']);
    exit;
}

if (!in_array($roleId, [1, 2])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid role specified.']);
    exit;
}

try {
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode(['success' => false, 'message' => 'An account with this email address already exists.']);
        exit;
    }

    // Hash password
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    // Insert user record
    $stmt = $pdo->prepare("
        INSERT INTO users (role_id, name, email, password_hash, phone)
        VALUES (:role_id, :name, :email, :password_hash, :phone)
    ");
    $stmt->execute([
        'role_id' => $roleId,
        'name' => $name,
        'email' => $email,
        'password_hash' => $passwordHash,
        'phone' => !empty($phone) ? $phone : null
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'User created successfully!'
    ]);
    exit;

} catch (PDOException $e) {
    error_log("Create user DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An internal database error occurred while creating the user.'
    ]);
    exit;
}

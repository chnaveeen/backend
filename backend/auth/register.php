<?php
// API: Register new user

header('Content-Type: application/json; charset=utf-8');

$name = '';
$email = '';
$password = '';
$confirm = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if JSON
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? trim($_SERVER['CONTENT_TYPE']) : '';
    if (strpos($contentType, 'application/json') !== false) {
        $json = json_decode(file_get_contents('php://input'), true);
        if ($json) {
            $name = isset($json['name']) ? trim($json['name']) : '';
            $email = isset($json['email']) ? trim($json['email']) : '';
            $password = isset($json['password']) ? $json['password'] : '';
            $confirm = isset($json['confirm']) ? $json['confirm'] : '';
        }
    } else {
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';
    }
}

// 1. Validation Checks
if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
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

if ($password !== $confirm) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
    exit;
}

// Require database connection
require_once __DIR__ . '/../config/database.php';

try {
    // 2. Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode(['success' => false, 'message' => 'An account with this email address already exists.']);
        exit;
    }

    // 3. Hash Password
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    // 4. Insert User securely with prepared statements
    // role_id 2 corresponds to default 'User' role in roles seed
    $stmt = $pdo->prepare("
        INSERT INTO users (role_id, name, email, password_hash)
        VALUES (:role_id, :name, :email, :password_hash)
    ");
    $stmt->execute([
        'role_id' => 2,
        'name' => $name,
        'email' => $email,
        'password_hash' => $passwordHash
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Registration successful! You can now log in.'
    ]);
    exit;
} catch (PDOException $e) {
    error_log("Registration DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An internal database error occurred. Please try again later.'
    ]);
    exit;
}

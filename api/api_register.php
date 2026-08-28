<?php
require_once '../config/db.php';
start_secure_session();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// Decode JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$name = isset($input['name']) ? trim($input['name']) : '';
$email = isset($input['email']) ? trim($input['email']) : '';
$password = isset($input['password']) ? $input['password'] : '';
$confirm = isset($input['confirm']) ? $input['confirm'] : '';

// Server-side validations
if (empty($name) || empty($email) || empty($password) || empty($confirm)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

if (!preg_match('/^[a-zA-Z\s]+$/', $name)) {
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

try {
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ?");
    $stmt->execute([strtolower($email)]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'An account with this email address already exists.']);
        exit;
    }

    // Get default "User" role ID
    $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE role_name = 'User' LIMIT 1");
    $roleStmt->execute();
    $role = $roleStmt->fetch();
    if (!$role) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'System role definition missing.']);
        exit;
    }
    $roleId = $role['id'];

    // Securely hash password using bcrypt
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Save user
    $insertStmt = $pdo->prepare("
        INSERT INTO users (role_id, name, email, password_hash) 
        VALUES (?, ?, ?, ?)
    ");
    $insertStmt->execute([
        $roleId,
        $name,
        strtolower($email),
        $hashedPassword
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Registration successful! You can now log in.'
    ]);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal server error occurred: ' . $e->getMessage()]);
}
?>

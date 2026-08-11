<?php
// API: Update User Details (Admin Only)

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../middleware/require_admin.php';
require_once __DIR__ . '/../config/database.php';

$id = 0;
$name = '';
$email = '';
$phone = '';
$roleId = 2;
$password = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? trim($_SERVER['CONTENT_TYPE']) : '';
    if (strpos($contentType, 'application/json') !== false) {
        $json = json_decode(file_get_contents('php://input'), true);
        if ($json) {
            $id = isset($json['id']) ? (int)$json['id'] : 0;
            $name = isset($json['name']) ? trim($json['name']) : '';
            $email = isset($json['email']) ? trim($json['email']) : '';
            $phone = isset($json['phone']) ? trim($json['phone']) : '';
            $roleId = isset($json['role_id']) ? (int)$json['role_id'] : 2;
            $password = isset($json['password']) ? $json['password'] : '';
        }
    } else {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        $roleId = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 2;
        $password = isset($_POST['password']) ? $_POST['password'] : '';
    }
}

// Validation Checks
if ($id <= 0 || empty($name) || empty($email)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'User ID, name, and email fields are required.']);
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

if (!in_array($roleId, [1, 2])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid role specified.']);
    exit;
}

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $id]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }

    // Check if email already taken by another account
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
    $stmt->execute(['email' => $email, 'id' => $id]);
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode(['success' => false, 'message' => 'This email address is already in use by another account.']);
        exit;
    }

    $passwordPart = "";
    $queryParams = [
        'name' => $name,
        'email' => $email,
        'phone' => !empty($phone) ? $phone : null,
        'role_id' => $roleId,
        'id' => $id
    ];

    // If updating password
    if (!empty($password)) {
        if (strlen($password) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long.']);
            exit;
        }
        $passwordPart = ", password_hash = :password_hash";
        $queryParams['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
    }

    $sql = "UPDATE users SET name = :name, email = :email, phone = :phone, role_id = :role_id {$passwordPart} WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($queryParams);

    // If the Admin is updating their own session name/email, update it in session too!
    if ($id === (int)$_SESSION['user_id']) {
        $_SESSION['name'] = $name;
        $_SESSION['email'] = $email;
        $_SESSION['role_id'] = $roleId;
    }

    echo json_encode([
        'success' => true,
        'message' => 'User updated successfully!'
    ]);
    exit;

} catch (PDOException $e) {
    error_log("Update user DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An internal database error occurred while updating the user.'
    ]);
    exit;
}

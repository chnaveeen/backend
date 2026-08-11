<?php
// API: Update Logged-in User Profile Details

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../middleware/require_login.php';
require_once __DIR__ . '/../config/database.php';

$userId = $_SESSION['user_id'];

// Parse incoming request data
$name = '';
$email = '';
$phone = '';
$currentPassword = '';
$newPassword = '';
$confirmPassword = '';

$contentType = isset($_SERVER['CONTENT_TYPE']) ? trim($_SERVER['CONTENT_TYPE']) : '';
if (strpos($contentType, 'application/json') !== false) {
    $json = json_decode(file_get_contents('php://input'), true);
    if ($json) {
        $name = isset($json['name']) ? trim($json['name']) : '';
        $email = isset($json['email']) ? trim($json['email']) : '';
        $phone = isset($json['phone']) ? trim($json['phone']) : '';
        $currentPassword = isset($json['current_password']) ? $json['current_password'] : '';
        $newPassword = isset($json['new_password']) ? $json['new_password'] : '';
        $confirmPassword = isset($json['confirm_new_password']) ? $json['confirm_new_password'] : '';
    }
} else {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirmPassword = isset($_POST['confirm_new_password']) ? $_POST['confirm_new_password'] : '';
}

// 1. Validation
if (empty($name) || empty($email)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name and email fields are required.']);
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

try {
    // Check email uniqueness (excluding current user)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1");
    $stmt->execute(['email' => $email, 'id' => $userId]);
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode(['success' => false, 'message' => 'This email address is already in use by another account.']);
        exit;
    }

    // Fetch existing user password hash
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $userId]);
    $currentUser = $stmt->fetch();
    
    if (!$currentUser) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }

    $passwordUpdateQuery = "";
    $queryParams = [
        'name' => $name,
        'email' => $email,
        'phone' => !empty($phone) ? $phone : null,
        'id' => $userId
    ];

    // If attempting to update password
    if (!empty($newPassword)) {
        if (empty($currentPassword)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Current password is required to change password.']);
            exit;
        }

        if (!password_verify($currentPassword, $currentUser['password_hash'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Incorrect current password.']);
            exit;
        }

        if (strlen($newPassword) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters long.']);
            exit;
        }

        if ($newPassword !== $confirmPassword) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
            exit;
        }

        // Hashing password
        $newPasswordHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $passwordUpdateQuery = ", password_hash = :password_hash";
        $queryParams['password_hash'] = $newPasswordHash;
    }

    // Update user record
    $sql = "UPDATE users SET name = :name, email = :email, phone = :phone {$passwordUpdateQuery} WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($queryParams);

    // Update Session variables to reflect updates
    $_SESSION['name'] = $name;
    $_SESSION['email'] = $email;

    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully!'
    ]);
    exit;

} catch (PDOException $e) {
    error_log("Profile update failure: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An internal database error occurred. Please try again later.'
    ]);
    exit;
}

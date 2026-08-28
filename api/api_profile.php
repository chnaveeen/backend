<?php
require_once '../config/db.php';
start_secure_session();

header('Content-Type: application/json');

// Ensure user is authenticated
if (!isset($_SESSION['userId'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit;
}

$currentUserId = $_SESSION['userId'];

// Handle GET profile details request
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.email, u.phone, u.profile_picture, r.role_name 
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            WHERE u.id = ?
        ");
        $stmt->execute([$currentUserId]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User profile not found.']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'user' => [
                'id' => (int)$user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'] ?? '',
                'profile_picture' => $user['profile_picture'],
                'role_name' => $user['role_name']
            ]
        ]);
        exit;
    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error retrieving profile details.']);
        exit;
    }
}

// Handle POST profile updates request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $name = isset($input['name']) ? trim($input['name']) : '';
    $email = isset($input['email']) ? trim($input['email']) : '';
    $phone = isset($input['phone']) ? trim($input['phone']) : '';
    $current_password = isset($input['current_password']) ? $input['current_password'] : '';
    $new_password = isset($input['new_password']) ? $input['new_password'] : '';
    $confirm_new_password = isset($input['confirm_new_password']) ? $input['confirm_new_password'] : '';

    if (empty($name) || empty($email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Name and email fields are required.']);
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

    try {
        // Fetch current user details from DB
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$currentUserId]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found.']);
            exit;
        }

        // Verify email uniqueness
        $dupStmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ? AND id != ?");
        $dupStmt->execute([strtolower($email), $currentUserId]);
        if ($dupStmt->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'This email address is already in use by another account.']);
            exit;
        }

        // Prepare updates
        $sql = "UPDATE users SET name = ?, email = ?, phone = ?";
        $params = [$name, strtolower($email), $phone];

        // Check password change request
        if (!empty($new_password)) {
            if (empty($current_password)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Current password is required to change password.']);
                exit;
            }

            // Verify current password
            if (!password_verify($current_password, $user['password_hash'])) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Incorrect current password.']);
                exit;
            }

            if (strlen($new_password) < 8) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'New password must be at least 8 characters long.']);
                exit;
            }

            if ($new_password !== $confirm_new_password) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
                exit;
            }

            // Hash new password and append to query
            $newHash = password_hash($new_password, PASSWORD_DEFAULT);
            $sql .= ", password_hash = ?";
            $params[] = $newHash;
        }

        $sql .= " WHERE id = ?";
        $params[] = $currentUserId;

        $updateStmt = $pdo->prepare($sql);
        $updateStmt->execute($params);

        // Update session state
        $_SESSION['name'] = $name;
        $_SESSION['email'] = strtolower($email);

        echo json_encode(['success' => true, 'message' => 'Profile updated successfully!']);
        exit;

    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error updating profile details: ' . $e->getMessage()]);
        exit;
    }
}

// Any other method is disallowed
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
?>

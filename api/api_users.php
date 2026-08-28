<?php
require_once '../config/db.php';
start_secure_session();

header('Content-Type: application/json');

// Ensure user is logged in and is an Admin
if (!isset($_SESSION['userId']) || $_SESSION['roleName'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access Denied. Admin privilege required.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Read JSON or fallback to standard post variables
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// 1. GET - Retrieve all users or a single user
if ($method === 'GET') {
    try {
        if ($userId > 0) {
            // Retrieve single user
            $stmt = $pdo->prepare("
                SELECT u.id, u.name, u.email, u.phone, u.profile_picture, u.role_id, r.role_name, u.created_at
                FROM users u
                INNER JOIN roles r ON u.role_id = r.id
                WHERE u.id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'User not found.']);
                exit;
            }

            echo json_encode([
                'success' => true,
                'user' => [
                    'id' => (int)$user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'] ?? '',
                    'profile_picture' => $user['profile_picture'] ?? '',
                    'role_id' => (int)$user['role_id'],
                    'role_name' => $user['role_name'],
                    'created_at' => $user['created_at']
                ]
            ]);
            exit;
        } else {
            // Retrieve all users
            $stmt = $pdo->query("
                SELECT u.id, u.name, u.email, u.phone, u.profile_picture, u.role_id, r.role_name, u.created_at
                FROM users u
                INNER JOIN roles r ON u.role_id = r.id
                ORDER BY u.created_at ASC
            ");
            $users = $stmt->fetchAll();

            $formatted = [];
            foreach ($users as $u) {
                $formatted[] = [
                    'id' => (int)$u['id'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'phone' => $u['phone'] ?? '',
                    'profile_picture' => $u['profile_picture'] ?? '',
                    'role_id' => (int)$u['role_id'],
                    'role_name' => $u['role_name'],
                    'created_at' => $u['created_at']
                ];
            }

            echo json_encode(['success' => true, 'users' => $formatted]);
            exit;
        }
    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error retrieving users data.']);
        exit;
    }
}

// 2. POST - Create new user (Admin CRUD)
if ($method === 'POST') {
    $name = isset($input['name']) ? trim($input['name']) : '';
    $email = isset($input['email']) ? trim($input['email']) : '';
    $phone = isset($input['phone']) ? trim($input['phone']) : '';
    $role_id = isset($input['role_id']) ? (int)$input['role_id'] : 0;
    $password = isset($input['password']) ? $input['password'] : '';

    if (empty($name) || empty($email) || empty($password) || $role_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Name, email, password, and role are required.']);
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

    try {
        // Validate role exists
        $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE id = ?");
        $roleStmt->execute([$role_id]);
        if (!$roleStmt->fetch()) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid role specified.']);
            exit;
        }

        // Check duplicate email
        $dupStmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ?");
        $dupStmt->execute([strtolower($email)]);
        if ($dupStmt->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'An account with this email address already exists.']);
            exit;
        }

        // Secure password hashing
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // Insert user
        $stmt = $pdo->prepare("
            INSERT INTO users (role_id, name, email, password_hash, phone) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$role_id, $name, strtolower($email), $hashed, $phone]);

        echo json_encode(['success' => true, 'message' => 'User created successfully!']);
        exit;

    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error creating new user: ' . $e->getMessage()]);
        exit;
    }
}

// 3. PUT - Update user details (Admin CRUD)
if ($method === 'PUT') {
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'User ID is required.']);
        exit;
    }

    $name = isset($input['name']) ? trim($input['name']) : '';
    $email = isset($input['email']) ? trim($input['email']) : '';
    $phone = isset($input['phone']) ? trim($input['phone']) : '';
    $role_id = isset($input['role_id']) ? (int)$input['role_id'] : 0;
    $password = isset($input['password']) ? $input['password'] : '';

    if (empty($name) || empty($email) || $role_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Name, email, and role are required.']);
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
        // Fetch current user
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found.']);
            exit;
        }

        // Validate role exists
        $roleStmt = $pdo->prepare("SELECT id, role_name FROM roles WHERE id = ?");
        $roleStmt->execute([$role_id]);
        $role = $roleStmt->fetch();
        if (!$role) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid role specified.']);
            exit;
        }

        // Verify email uniqueness
        $dupStmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = ? AND id != ?");
        $dupStmt->execute([strtolower($email), $userId]);
        if ($dupStmt->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'This email address is already in use by another account.']);
            exit;
        }

        // Start build query
        $sql = "UPDATE users SET name = ?, email = ?, phone = ?, role_id = ?";
        $params = [$name, strtolower($email), $phone, $role_id];

        // Optional password change
        if (!empty($password)) {
            if (strlen($password) < 8) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long.']);
                exit;
            }
            $sql .= ", password_hash = ?";
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }

        $sql .= " WHERE id = ?";
        $params[] = $userId;

        $updateStmt = $pdo->prepare($sql);
        $updateStmt->execute($params);

        // Sync session if updating own details
        if ($userId === (int)$_SESSION['userId']) {
            $_SESSION['name'] = $name;
            $_SESSION['email'] = strtolower($email);
            $_SESSION['roleName'] = $role['role_name'];
        }

        echo json_encode(['success' => true, 'message' => 'User updated successfully!']);
        exit;

    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error updating user: ' . $e->getMessage()]);
        exit;
    }
}

// 4. DELETE - Delete user record & physical profile picture
if ($method === 'DELETE') {
    if ($userId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'User ID is required.']);
        exit;
    }

    if ($userId === (int)$_SESSION['userId']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Operation forbidden: You cannot delete your own admin account.']);
        exit;
    }

    try {
        // Fetch user info first
        $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found.']);
            exit;
        }

        // Delete from database
        $deleteStmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $deleteStmt->execute([$userId]);

        // Physical clean up of avatar file
        if (!empty($user['profile_picture'])) {
            $filePath = '../' . $user['profile_picture'];
            if (file_exists($filePath) && is_file($filePath)) {
                unlink($filePath);
            }
        }

        echo json_encode(['success' => true, 'message' => 'User deleted successfully!']);
        exit;

    } catch (\Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Server error deleting user.']);
        exit;
    }
}

// Default - invalid request method
http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
?>

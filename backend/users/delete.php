<?php
// API: Delete User (Admin Only)

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../middleware/require_admin.php';
require_once __DIR__ . '/../config/database.php';

$id = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? trim($_SERVER['CONTENT_TYPE']) : '';
    if (strpos($contentType, 'application/json') !== false) {
        $json = json_decode(file_get_contents('php://input'), true);
        if ($json) {
            $id = isset($json['id']) ? (int)$json['id'] : 0;
        }
    } else {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    }
}

// Validate ID
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'A valid user ID is required.']);
    exit;
}

// Security: Prevent self-deletion
if ($id === (int)$_SESSION['user_id']) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Operation forbidden: You cannot delete your own admin account.'
    ]);
    exit;
}

try {
    // 1. Fetch user data to locate profile picture
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $id]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }

    // 2. Perform DB deletion
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute(['id' => $id]);

    // 3. Physical cleanup of avatar image file from disk
    if (!empty($user['profile_picture'])) {
        $filePath = __DIR__ . '/../../' . $user['profile_picture'];
        if (file_exists($filePath) && is_file($filePath)) {
            unlink($filePath);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'User deleted successfully!'
    ]);
    exit;

} catch (PDOException $e) {
    error_log("Delete user DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An internal database error occurred while deleting the user.'
    ]);
    exit;
}

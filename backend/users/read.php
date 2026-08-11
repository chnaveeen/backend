<?php
// API: Get Users details (Admin Only)

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../middleware/require_admin.php';
require_once __DIR__ . '/../config/database.php';

try {
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.email, u.phone, u.profile_picture, u.role_id, r.role_name, u.created_at
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo json_encode([
                'success' => true,
                'user' => [
                    'id' => (int)$user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'] ?? '',
                    'profile_picture' => $user['profile_picture'],
                    'role_id' => (int)$user['role_id'],
                    'role_name' => $user['role_name'],
                    'created_at' => $user['created_at']
                ]
            ]);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found.']);
        }
        exit;
    } else {
        // Fetch all users
        $stmt = $pdo->query("
            SELECT u.id, u.name, u.email, u.phone, u.profile_picture, u.role_id, r.role_name, u.created_at
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            ORDER BY u.id ASC
        ");
        $users = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'users' => array_map(function($user) {
                return [
                    'id' => (int)$user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'] ?? '',
                    'profile_picture' => $user['profile_picture'],
                    'role_id' => (int)$user['role_id'],
                    'role_name' => $user['role_name'],
                    'created_at' => $user['created_at']
                ];
            }, $users)
        ]);
        exit;
    }
} catch (PDOException $e) {
    error_log("Get users DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An internal database error occurred while fetching users.'
    ]);
    exit;
}

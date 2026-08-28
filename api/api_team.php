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

try {
    $stmt = $pdo->query("
        SELECT u.name, u.email, u.phone, u.profile_picture, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        ORDER BY u.name ASC
    ");
    $teammates = $stmt->fetchAll();

    $formatted = [];
    foreach ($teammates as $user) {
        $formatted[] = [
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? '',
            'profile_picture' => $user['profile_picture'] ?? '',
            'role_name' => $user['role_name']
        ];
    }

    echo json_encode(['success' => true, 'team' => $formatted]);
    exit;

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error retrieving team roster.']);
    exit;
}
?>

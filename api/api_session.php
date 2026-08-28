<?php
require_once '../config/db.php';
start_secure_session();

header('Content-Type: application/json');

if (isset($_SESSION['userId'])) {
    echo json_encode([
        'logged_in' => true,
        'user' => [
            'id' => $_SESSION['userId'],
            'name' => $_SESSION['name'],
            'email' => $_SESSION['email'],
            'role_name' => $_SESSION['roleName']
        ]
    ]);
} else {
    echo json_encode(['logged_in' => false]);
}
?>

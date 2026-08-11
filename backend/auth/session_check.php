<?php
// API Check Session Status

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    echo json_encode([
        'logged_in' => true,
        'user' => [
            'id' => (int)$_SESSION['user_id'],
            'name' => $_SESSION['name'],
            'email' => $_SESSION['email'],
            'role_id' => (int)$_SESSION['role_id'],
            'role_name' => $_SESSION['role_name']
        ]
    ]);
} else {
    echo json_encode([
        'logged_in' => false
    ]);
}

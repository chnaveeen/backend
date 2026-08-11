<?php
// Middleware: Require administrator role

require_once __DIR__ . '/require_login.php';

// Role ID 1 is Admin in database.sql seed
if (!isset($_SESSION['role_id']) || (int)$_SESSION['role_id'] !== 1) {
    $isJson = (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
              (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) ||
              (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Forbidden. Administrator privileges required.'
        ]);
    } else {
        // Redirect standard user to their dashboard
        header('Location: dashboard.php');
    }
    exit;
}

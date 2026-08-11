<?php
// API / Script: Secure Logout

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear session arrays
$_SESSION = [];

// Invalidate session cookie on client browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

// Destroy session on server
session_destroy();

$isJson = (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
          (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if ($isJson) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully.'
    ]);
} else {
    // If called directly, redirect back to login page
    header('Location: 1.html');
}
exit;

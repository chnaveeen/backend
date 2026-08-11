<?php
// Middleware: Require user to be logged in

if (session_status() === PHP_SESSION_NONE) {
    // Set secure session cookie flags
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    // In production with HTTPS, we would set: ini_set('session.cookie_secure', 1);
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    // Detect API / AJAX requests
    $isJson = (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
              (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) ||
              (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Authentication required. Please sign in.'
        ]);
    } else {
        // Redirect to login page
        // If we are nested in subfolders, we should find the appropriate relative path to 1.html
        // Assuming page views requiring this middleware are in the root directory (dashboard.php, etc.)
        header('Location: 1.html');
    }
    exit;
}

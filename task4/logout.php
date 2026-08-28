<?php
require_once 'config/db.php';
start_secure_session();

// Unset all bookstore sessions
unset($_SESSION['bookstore_user_id']);
unset($_SESSION['bookstore_name']);
unset($_SESSION['bookstore_email']);
unset($_SESSION['bookstore_role']);

// If no other sessions, destroy session
if (empty($_SESSION)) {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

header("Location: index.php");
exit;
?>

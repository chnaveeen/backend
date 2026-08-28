<?php
// Secure PDO Database Connection for Bookstore Management System
$host = '127.0.0.1'; // Bypasses Windows IPv6 resolution issue
$db   = 'bookstore_management';
$user = 'root';
$pass = ''; // Default XAMPP password is empty
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     die("Database connection failed: " . $e->getMessage());
}

// Helper to check and start PHP Session safely
function start_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => false, // Set to true if running on HTTPS
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        session_start();
    }
}

// Check if user is logged in
function isLoggedIn() {
    start_secure_session();
    return isset($_SESSION['bookstore_user_id']);
}

// Check if logged in user is admin
function isAdmin() {
    start_secure_session();
    return isset($_SESSION['bookstore_role']) && $_SESSION['bookstore_role'] === 'Admin';
}
?>

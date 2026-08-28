<?php
// Secure PDO Database Connection for XAMPP MySQL
$host = '127.0.0.1';
$db   = 'user_management';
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
     // Return JSON error response if database connection fails
     header('Content-Type: application/json');
     http_response_code(500);
     echo json_encode([
         'success' => false,
         'message' => 'Database connection failed: ' . $e->getMessage()
     ]);
     exit;
}

// Helper to check and start PHP Session safely
function start_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        // Set secure cookie flags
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
?>

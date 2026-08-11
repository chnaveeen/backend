<?php
// Reuseable PDO Database Connection

$credentialsPath = __DIR__ . '/db_credentials.php';
if (!file_exists($credentialsPath)) {
    $credentialsPath = __DIR__ . '/db_credentials.example.php';
}
require_once $credentialsPath;

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";port=" . DB_PORT . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Log error to server error log securely, do not output credentials
    error_log("Database connection error: " . $e->getMessage());
    
    // Check if the current request is an API request (JSON)
    $isJson = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
    
    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed. Please check backend logs or configuration.'
        ]);
    } else {
        http_response_code(500);
        echo "<h1>Database Connection Error</h1><p>We are experiencing database connectivity issues. Please try again later.</p>";
    }
    exit;
}

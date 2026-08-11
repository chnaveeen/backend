<?php
// API: Login verification and session startup

header('Content-Type: application/json; charset=utf-8');

// Parse incoming request data (handles both Form Data and JSON body)
$email = '';
$password = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if JSON
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? trim($_SERVER['CONTENT_TYPE']) : '';
    if (strpos($contentType, 'application/json') !== false) {
        $json = json_decode(file_get_contents('php://input'), true);
        if ($json) {
            $email = isset($json['email']) ? trim($json['email']) : '';
            $password = isset($json['password']) ? $json['password'] : '';
        }
    } else {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
    }
}

// Server-side validation
if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Both email and password fields are required.'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid email address.'
    ]);
    exit;
}

// Require database connection
require_once __DIR__ . '/../config/database.php';

try {
    // Select user and role details
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.password_hash, u.role_id, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.id
        WHERE u.email = :email
        LIMIT 1
    ");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        // Correct credentials - Start session
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            session_start();
        }
        
        // Regenerate session ID to prevent Session Fixation attacks
        session_regenerate_id(true);

        // Store session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['role_name'] = $user['role_name'];

        // Determine redirect target based on role
        // Role ID 1 = Admin, 2 = User
        $redirect = 'dashboard.php';
        if ((int)$user['role_id'] === 1) {
            $redirect = 'admin_dashboard.php';
        }

        echo json_encode([
            'success' => true,
            'message' => 'Welcome back, ' . htmlspecialchars($user['name']) . '!',
            'redirect' => $redirect
        ]);
        exit;
    } else {
        // For security, do not specify if the email or password was wrong
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email or password.'
        ]);
        exit;
    }
} catch (PDOException $e) {
    error_log("Login query failure: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An internal database error occurred. Please try again later.'
    ]);
    exit;
}

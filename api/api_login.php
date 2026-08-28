<?php
require_once '../config/db.php';
start_secure_session();

header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// Decode JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    // Fallback to standard POST
    $input = $_POST;
}

$email = isset($input['email']) ? trim($input['email']) : '';
$password = isset($input['password']) ? $input['password'] : '';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Both email and password fields are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

try {
    // Find user and join role
    $stmt = $pdo->prepare("
        SELECT u.*, r.role_name 
        FROM users u 
        INNER JOIN roles r ON u.role_id = r.id 
        WHERE LOWER(u.email) = ?
    ");
    $stmt->execute([strtolower($email)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        exit;
    }

    // Regenerate Session ID to protect against Session Fixation
    session_regenerate_id(true);

    // Save user info in session
    $_SESSION['userId'] = (int)$user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['roleName'] = $user['role_name'];

    // Determine redirect
    $redirect = ($user['role_name'] === 'Admin') ? 'admin_dashboard.php' : 'dashboard.php';

    echo json_encode([
        'success' => true,
        'message' => "Welcome back, " . htmlspecialchars($user['name']) . "!",
        'redirect' => $redirect
    ]);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal server error occurred.']);
}
?>

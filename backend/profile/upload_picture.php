<?php
// API: Secure Profile Picture Upload

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../middleware/require_login.php';
require_once __DIR__ . '/../config/database.php';

$userId = $_SESSION['user_id'];

if (!isset($_FILES['profile_picture'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No file was uploaded.']);
    exit;
}

$file = $_FILES['profile_picture'];

// 1. Validate Upload Error
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Error uploading file. PHP error code: ' . $file['error']]);
    exit;
}

// 2. Validate File Size (Max 2 MB)
$maxSize = 2 * 1024 * 1024; // 2 MB
if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File size is too large. Maximum size is 2 MB.']);
    exit;
}

// 3. Validate File Extension
$allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
$fileName = $file['name'];
$fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

if (!in_array($fileExt, $allowedExtensions)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid file extension. Only JPG, JPEG, PNG, and WEBP files are allowed.']);
    exit;
}

// 4. Validate MIME Type (Server-side validation)
$allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
$tmpPath = $file['tmp_name'];

$mimeType = '';
if (function_exists('mime_content_type')) {
    $mimeType = mime_content_type($tmpPath);
} elseif (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tmpPath);
    finfo_close($finfo);
} else {
    // Fallback if built-in system checks are not configured on server
    $mimeType = $file['type'];
}

if (!in_array($mimeType, $allowedMimes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Security block: The file MIME type is invalid. Only valid images are allowed.']);
    exit;
}

// 5. Generate a unique filename to prevent path traversal & malicious file overrides
$newFileName = bin2hex(random_bytes(16)) . '.' . $fileExt;
$uploadDir = __DIR__ . '/../uploads/profile/';

// Ensure directory exists with correct permissions
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$destPath = $uploadDir . $newFileName;
$relativeDbPath = 'backend/uploads/profile/' . $newFileName;

try {
    // Get existing profile picture path to delete later
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $userId]);
    $currentUser = $stmt->fetch();

    if (move_uploaded_file($tmpPath, $destPath)) {
        // Successfully moved file - delete the old photo from disk if it exists
        if ($currentUser && !empty($currentUser['profile_picture'])) {
            // Path relative to root of project (since require is run from backend/profile/)
            $oldFilePath = __DIR__ . '/../../' . $currentUser['profile_picture'];
            if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                unlink($oldFilePath);
            }
        }

        // Save new path in Database
        $stmt = $pdo->prepare("UPDATE users SET profile_picture = :profile_picture WHERE id = :id");
        $stmt->execute([
            'profile_picture' => $relativeDbPath,
            'id' => $userId
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Profile picture updated successfully!',
            'path' => $relativeDbPath
        ]);
        exit;
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to store uploaded file. Check server write permissions.']);
        exit;
    }
} catch (PDOException $e) {
    error_log("Upload image database error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal database error occurred while saving the profile picture.']);
    exit;
}

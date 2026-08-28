<?php
require_once '../config/db.php';
start_secure_session();

header('Content-Type: application/json');

// Ensure user is authenticated
if (!isset($_SESSION['userId'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit;
}

$currentUserId = $_SESSION['userId'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
    $errorMsg = 'No file uploaded or an upload error occurred.';
    if (isset($_FILES['profile_picture'])) {
        switch ($_FILES['profile_picture']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errorMsg = 'File size is too large. Maximum size is 2 MB.';
                break;
            case UPLOAD_ERR_NO_FILE:
                $errorMsg = 'No file was uploaded.';
                break;
        }
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $errorMsg]);
    exit;
}

$file = $_FILES['profile_picture'];
$tmpPath = $file['tmp_name'];
$fileSize = $file['size'];

// 1. Validate File Size (2 MB limit)
if ($fileSize > 2 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File size is too large. Maximum size is 2 MB.']);
    exit;
}

// 2. Validate File Extension and MIME Type
$allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

// Double check actual mime type using finfo to prevent renaming bypasses
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $tmpPath);
finfo_close($finfo);

if (!in_array($ext, $allowedExtensions) || !in_array($mimeType, $allowedMimeTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, JPEG, PNG, and WEBP images are allowed.']);
    exit;
}

// 3. Define Upload Directory
// We store files under d:\task2\uploads\profile\ (relative to project root: uploads/profile/)
$uploadDir = '../uploads/profile/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// 4. Generate a unique file name
$uniqueName = bin2hex(random_bytes(16)) . '.' . $ext;
$destPath = $uploadDir . $uniqueName;
$dbPath = 'uploads/profile/' . $uniqueName;

try {
    // Check current profile picture to delete old file
    $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
    $stmt->execute([$currentUserId]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User profile not found.']);
        exit;
    }

    // Move uploaded file to destination
    if (!move_uploaded_file($tmpPath, $destPath)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file.']);
        exit;
    }

    // Delete old profile picture if it exists physically on disk
    if (!empty($user['profile_picture'])) {
        $oldFile = '../' . $user['profile_picture'];
        if (file_exists($oldFile) && is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    // Update database record
    $updateStmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
    $updateStmt->execute([$dbPath, $currentUserId]);

    echo json_encode([
        'success' => true,
        'message' => 'Profile picture uploaded successfully!',
        'path' => $dbPath
    ]);
    exit;

} catch (\Exception $e) {
    // Cleanup physical file if DB fails
    if (file_exists($destPath)) {
        unlink($destPath);
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error updating avatar: ' . $e->getMessage()]);
    exit;
}
?>

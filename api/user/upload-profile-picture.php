<?php
/**
 * Upload Profile Picture API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

Security::startSession();
Security::requireLogin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

if (!isset($_FILES['profile_picture'])) {
    jsonResponse(false, 'No file uploaded', null, 400);
}

// Upload file
$uploadResult = uploadFile($_FILES['profile_picture'], 'profiles/');

if (!$uploadResult['success']) {
    jsonResponse(false, $uploadResult['message'], null, 400);
}

// Delete old profile picture if exists
$stmt = $db->prepare("SELECT profile_picture FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($user && !empty($user['profile_picture'])) {
    $oldFile = UPLOAD_DIR . 'profiles/' . $user['profile_picture'];
    if (file_exists($oldFile)) {
        @unlink($oldFile);
    }
}

// Update user profile picture
$stmt = $db->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
$stmt->execute([$uploadResult['filename'], $userId]);

jsonResponse(true, 'Profile picture uploaded successfully', ['filename' => $uploadResult['filename']]);


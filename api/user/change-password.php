<?php
/**
 * Change Password API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';

Security::startSession();
Security::requireLogin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$currentPassword = $input['current_password'] ?? '';
$newPassword = $input['new_password'] ?? '';

if (empty($currentPassword) || empty($newPassword)) {
    jsonResponse(false, 'Current password and new password are required', null, 400);
}

if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
    jsonResponse(false, 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters', null, 400);
}

// Get current password hash
$stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!Security::verifyPassword($currentPassword, $user['password_hash'])) {
    jsonResponse(false, 'Current password is incorrect', null, 401);
}

// Update password
$newPasswordHash = Security::hashPassword($newPassword);
$stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
$stmt->execute([$newPasswordHash, $userId]);

jsonResponse(true, 'Password changed successfully');


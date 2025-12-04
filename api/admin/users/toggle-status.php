<?php
/**
 * Toggle User Status API
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/security.php';
require_once __DIR__ . '/../../../includes/functions.php';

Security::startSession();
Security::requireAdmin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$userId = intval($input['user_id'] ?? 0);
$isActive = isset($input['is_active']) ? (bool)$input['is_active'] : true;

if (empty($userId)) {
    jsonResponse(false, 'User ID is required', null, 400);
}

// Prevent deactivating admin users
$stmt = $db->prepare("SELECT is_admin FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($user && $user['is_admin']) {
    jsonResponse(false, 'Cannot modify admin user status', null, 403);
}

// Update user status
$stmt = $db->prepare("UPDATE users SET is_active = ? WHERE id = ?");
$stmt->execute([$isActive, $userId]);

jsonResponse(true, 'User status updated successfully');


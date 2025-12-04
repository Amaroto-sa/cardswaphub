<?php
/**
 * Mark Notification as Read API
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

$input = json_decode(file_get_contents('php://input'), true);
$notificationId = intval($input['notification_id'] ?? 0);

if (empty($notificationId)) {
    jsonResponse(false, 'Notification ID is required', null, 400);
}

// Mark as read
$stmt = $db->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
$stmt->execute([$notificationId, $userId]);

if ($stmt->rowCount() > 0) {
    jsonResponse(true, 'Notification marked as read');
} else {
    jsonResponse(false, 'Notification not found', null, 404);
}


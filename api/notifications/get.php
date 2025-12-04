<?php
/**
 * Get User Notifications API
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

// Get unread count
$stmt = $db->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = FALSE");
$stmt->execute([$userId]);
$unreadCount = $stmt->fetch()['unread_count'];

// Get recent notifications (last 20)
$stmt = $db->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 20
");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

jsonResponse(true, 'Notifications retrieved', [
    'unread_count' => (int)$unreadCount,
    'notifications' => $notifications
]);


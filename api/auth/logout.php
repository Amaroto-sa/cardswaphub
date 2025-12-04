<?php
/**
 * User Logout API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';

Security::startSession();
header('Content-Type: application/json');

if (!Security::isLoggedIn()) {
    jsonResponse(false, 'Not logged in', null, 401);
}

$db = Database::getInstance()->getConnection();

// Delete session from database if session token exists
if (isset($_SESSION['session_token'])) {
    $stmt = $db->prepare("DELETE FROM user_sessions WHERE session_token = ?");
    $stmt->execute([$_SESSION['session_token']]);
}

Security::logout();

jsonResponse(true, 'Logged out successfully');


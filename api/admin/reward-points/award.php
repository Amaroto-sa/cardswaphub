<?php
/**
 * Award Reward Points API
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
$userEmail = Security::sanitize($input['user_email'] ?? '');
$points = intval($input['points'] ?? 0);
$description = Security::sanitize($input['description'] ?? '');

if (empty($userEmail) || $points <= 0 || empty($description)) {
    jsonResponse(false, 'Email, points, and description are required', null, 400);
}

// Get user
$stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND is_admin = FALSE");
$stmt->execute([$userEmail]);
$user = $stmt->fetch();

if (!$user) {
    jsonResponse(false, 'User not found', null, 404);
}

// Award points
addRewardPoints($user['id'], $points, 'earned', 'admin', null, $description);

jsonResponse(true, 'Points awarded successfully');


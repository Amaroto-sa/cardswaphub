<?php
/**
 * Resolve Fraud Alert API
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/security.php';
require_once __DIR__ . '/../../../includes/functions.php';

Security::startSession();
Security::requireAdmin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$adminId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$alertId = intval($input['alert_id'] ?? 0);

if (empty($alertId)) {
    jsonResponse(false, 'Alert ID is required', null, 400);
}

// Resolve alert
$stmt = $db->prepare("UPDATE fraud_alerts SET is_resolved = TRUE, resolved_by = ?, resolved_at = NOW() WHERE id = ?");
$stmt->execute([$adminId, $alertId]);

jsonResponse(true, 'Alert resolved successfully');


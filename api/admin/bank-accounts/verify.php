<?php
/**
 * Admin Bank Account Verification API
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
$bankAccountId = intval($input['bank_account_id'] ?? 0);

if (empty($bankAccountId)) {
    jsonResponse(false, 'Bank account ID is required', null, 400);
}

// Get bank account
$stmt = $db->prepare("SELECT * FROM bank_accounts WHERE id = ?");
$stmt->execute([$bankAccountId]);
$bankAccount = $stmt->fetch();

if (!$bankAccount) {
    jsonResponse(false, 'Bank account not found', null, 404);
}

// Verify bank account
$stmt = $db->prepare("UPDATE bank_accounts SET is_verified = TRUE WHERE id = ?");
$stmt->execute([$bankAccountId]);

jsonResponse(true, 'Bank account verified successfully');


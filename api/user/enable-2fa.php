<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/2fa.php';
require_once __DIR__ . '/../../includes/functions.php'; 

Security::startSession();
Security::requireLogin();

header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$secret = $_SESSION['pending_2fa_secret'] ?? null;
if (!$secret) {
    jsonResponse(false, 'Error: missing 2FA secret. Restart setup.', null, 400);
}

$input = json_decode(file_get_contents('php://input'), true);
$code = $input['verification_code'] ?? '';

if (!$code) {
    jsonResponse(false, 'Verification code required', null, 400);
}

if (!TwoFactorAuth::verifyCode($secret, $code)) {
    jsonResponse(false, 'Invalid verification code', null, 400);
}

// Save secret
$stmt = $db->prepare("UPDATE users SET two_factor_enabled = TRUE, two_factor_secret = ? WHERE id = ?");
$stmt->execute([$secret, $userId]);

unset($_SESSION['pending_2fa_secret']);

jsonResponse(true, '2FA enabled successfully');

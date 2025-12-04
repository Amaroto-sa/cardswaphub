<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/2fa.php';

Security::startSession();
Security::requireLogin();

header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$code = $input['verification_code'] ?? '';

if (!$code) {
    jsonResponse(false, 'Verification code required', null, 400);
}

$stmt = $db->prepare("SELECT two_factor_secret FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || !$user['two_factor_secret']) {
    jsonResponse(false, '2FA is not enabled', null, 400);
}

$secret = $user['two_factor_secret'];

if (!TwoFactorAuth::verifyCode($secret, $code)) {
    jsonResponse(false, 'Invalid verification code', null, 400);
}

$stmt = $db->prepare("UPDATE users SET two_factor_enabled = FALSE, two_factor_secret = NULL WHERE id = ?");
$stmt->execute([$userId]);

jsonResponse(true, '2FA disabled successfully');

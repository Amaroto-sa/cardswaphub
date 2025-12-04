<?php
/**
 * User Login API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

Security::startSession();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$email = Security::sanitize($input['email'] ?? '');
$password = $input['password'] ?? '';
$twoFactorCode = $input['2fa_code'] ?? '';

if (empty($email) || empty($password)) {
    jsonResponse(false, 'Email and password are required', null, 400);
}

$db = Database::getInstance()->getConnection();

// Get user
$stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    jsonResponse(false, 'Invalid email or password', null, 401);
}

// Check if account is active
if (!$user['is_active']) {
    jsonResponse(false, 'Account is deactivated. Please contact support.', null, 403);
}

// Block login until email is verified
if (!$user['email_verified']) {
    jsonResponse(false, 'Please verify your email address before logging in. Check your inbox for the verification link.', [
        'verification_required' => true,
        'email' => $user['email']
    ], 403);
}

// Check failed login attempts
if ($user['failed_login_attempts'] >= 5) {
    Security::checkSuspiciousActivity($user['id'], 'failed_login');
    jsonResponse(false, 'Too many failed login attempts. Account temporarily locked.', null, 429);
}

// Verify password
if (!Security::verifyPassword($password, $user['password_hash'])) {
    // Increment failed login attempts
    $stmt = $db->prepare("UPDATE users SET failed_login_attempts = failed_login_attempts + 1 WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    jsonResponse(false, 'Invalid email or password', null, 401);
}

// Check 2FA if enabled
if ($user['two_factor_enabled']) {
    if (empty($twoFactorCode)) {
        jsonResponse(false, '2FA code required', ['2fa_required' => true], 401);
    }
    
    // Verify 2FA code (using Google Authenticator)
    require_once __DIR__ . '/../../includes/2fa.php';
    if (!TwoFactorAuth::verifyCode($user['two_factor_secret'], $twoFactorCode)) {
        jsonResponse(false, 'Invalid 2FA code', null, 401);
    }
}

// Reset failed login attempts
$stmt = $db->prepare("UPDATE users SET failed_login_attempts = 0, last_login = NOW() WHERE id = ?");
$stmt->execute([$user['id']]);

// Create session
$_SESSION['user_id'] = $user['id'];
$_SESSION['email'] = $user['email'];
$_SESSION['is_admin'] = (bool)$user['is_admin'];
$_SESSION['logged_in'] = true;
$_SESSION['created'] = time();

// Create session record in database
$sessionToken = Security::generateToken(64);
$expiresAt = date('Y-m-d H:i:s', strtotime('+' . SESSION_LIFETIME . ' seconds'));
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

$stmt = $db->prepare("
    INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) 
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([$user['id'], $sessionToken, $ipAddress, $userAgent, $expiresAt]);

jsonResponse(true, 'Login successful', [
    'user_id' => $user['id'],
    'email' => $user['email'],
    'is_admin' => $user['is_admin'],
    'session_token' => $sessionToken
]);


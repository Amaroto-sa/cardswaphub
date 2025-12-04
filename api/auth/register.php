<?php
/**
 * User Registration API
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
$firstName = Security::sanitize($input['first_name'] ?? '');
$lastName = Security::sanitize($input['last_name'] ?? '');
$referralCode = Security::sanitize($input['referral_code'] ?? $_GET['ref'] ?? '');

// Validation
if (empty($email) || empty($password)) {
    jsonResponse(false, 'Email and password are required', null, 400);
}

if (!Security::validateEmail($email)) {
    jsonResponse(false, 'Invalid email format', null, 400);
}

if (strlen($password) < PASSWORD_MIN_LENGTH) {
    jsonResponse(false, 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters', null, 400);
}

$db = Database::getInstance()->getConnection();

// Check if email already exists
$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    jsonResponse(false, 'Email already registered', null, 409);
}

// Create user
$passwordHash = Security::hashPassword($password);
$verificationToken = Security::generateToken(32);
$verificationExpires = date('Y-m-d H:i:s', strtotime('+24 hours'));

$stmt = $db->prepare("
    INSERT INTO users (email, password_hash, first_name, last_name, email_verification_token, email_verification_expires) 
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->execute([$email, $passwordHash, $firstName, $lastName, $verificationToken, $verificationExpires]);

$userId = $db->lastInsertId();

// Initialize user balance and reward points
$stmt = $db->prepare("INSERT INTO user_balances (user_id, balance) VALUES (?, 0.00)");
$stmt->execute([$userId]);

$stmt = $db->prepare("INSERT INTO user_reward_points (user_id, total_points) VALUES (?, 0)");
$stmt->execute([$userId]);

// Handle referral code
if (!empty($referralCode)) {
    $normalizedReferralCode = strtoupper(trim($referralCode));
    if (preg_match('/^CSH(\d+)$/', $normalizedReferralCode, $matches)) {
        $referrerId = intval($matches[1]);
        
        // Check if referrer exists and is not the same user
        if ($referrerId > 0 && $referrerId != $userId) {
            $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
            $stmt->execute([$referrerId]);
            if ($stmt->fetch()) {
                // Create referral record
                $stmt = $db->prepare("
                    INSERT INTO referrals (referrer_id, referred_id, reward_points_awarded) 
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE reward_points_awarded = reward_points_awarded
                ");
                $stmt->execute([$referrerId, $userId, POINTS_PER_REFERRAL]);
                
                // Award points to referrer
                addRewardPoints($referrerId, POINTS_PER_REFERRAL, 'earned', 'referral', $userId, 'Referral bonus');
            }
        }
    }
}

// Send verification email
require_once __DIR__ . '/../../includes/email_templates.php';
$verificationLink = APP_URL . '/verify-email.php?token=' . $verificationToken;
$emailMessage = getEmailVerificationTemplate($firstName, $verificationLink);
sendEmail($email, 'Verify Your Email - CardSwapHub', $emailMessage);

jsonResponse(true, 'Registration successful. Please check your email to verify your account.', [
    'user_id' => $userId,
    'email' => $email
]);


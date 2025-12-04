<?php
/**
 * Password Reset API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

Security::startSession();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

$db = Database::getInstance()->getConnection();

if ($action === 'request') {
    // Request password reset
    $email = Security::sanitize($input['email'] ?? '');
    
    if (empty($email) || !Security::validateEmail($email)) {
        jsonResponse(false, 'Valid email is required', null, 400);
    }
    
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Generate reset token
        $token = Security::generateToken(32);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $stmt = $db->prepare("
            INSERT INTO password_reset_tokens (user_id, token, expires_at) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user['id'], $token, $expiresAt]);
        
        // Send reset email
        require_once __DIR__ . '/../../includes/email_templates.php';
        $resetLink = APP_URL . '/reset-password.php?token=' . $token;
        $emailMessage = getPasswordResetTemplate($resetLink);
        sendEmail($email, 'Password Reset - CardSwapHub', $emailMessage);
    }
    
    // Always return success for security (don't reveal if email exists)
    jsonResponse(true, 'If the email exists, a password reset link has been sent.');
    
} else if ($action === 'reset') {
    // Reset password with token
    $token = $input['token'] ?? '';
    $newPassword = $input['new_password'] ?? '';
    
    if (empty($token) || empty($newPassword)) {
        jsonResponse(false, 'Token and new password are required', null, 400);
    }
    
    if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
        jsonResponse(false, 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters', null, 400);
    }
    
    // Verify token
    $stmt = $db->prepare("
        SELECT user_id FROM password_reset_tokens 
        WHERE token = ? AND expires_at > NOW() AND used = FALSE
    ");
    $stmt->execute([$token]);
    $resetToken = $stmt->fetch();
    
    if (!$resetToken) {
        jsonResponse(false, 'Invalid or expired reset token', null, 400);
    }
    
    // Update password
    $passwordHash = Security::hashPassword($newPassword);
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$passwordHash, $resetToken['user_id']]);
    
    // Mark token as used
    $stmt = $db->prepare("UPDATE password_reset_tokens SET used = TRUE WHERE token = ?");
    $stmt->execute([$token]);
    
    // Send password changed confirmation email
    require_once __DIR__ . '/../../includes/email_templates.php';
    $stmt = $db->prepare("SELECT first_name, email FROM users WHERE id = ?");
    $stmt->execute([$resetToken['user_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        $emailMessage = getPasswordChangedTemplate($user['first_name'] ?? 'User');
        sendEmail($user['email'], 'Password Changed - CardSwapHub', $emailMessage);
    }
    
    jsonResponse(true, 'Password reset successful');
} else {
    jsonResponse(false, 'Invalid action', null, 400);
}


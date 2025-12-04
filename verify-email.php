<?php
/**
 * Email Verification Page
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/security.php';

Security::startSession();

$token = $_GET['token'] ?? '';

if (empty($token)) {
    die('Invalid verification link');
}

$db = Database::getInstance()->getConnection();

$stmt = $db->prepare("
    SELECT id FROM users 
    WHERE email_verification_token = ? 
    AND email_verification_expires > NOW() 
    AND email_verified = FALSE
");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    die('Invalid or expired verification token');
}

// Verify email
$stmt = $db->prepare("UPDATE users SET email_verified = TRUE, email_verification_token = NULL WHERE id = ?");
$stmt->execute([$user['id']]);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verified - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-lg shadow-md max-w-md w-full">
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100 mb-4">
                <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">Email Verified!</h2>
            <p class="text-gray-600 mb-6">Your email has been successfully verified. You can now log in to your account.</p>
            <a href="login.php" class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                Go to Login
            </a>
        </div>
    </div>
</body>
</html>


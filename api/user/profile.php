<?php
/**
 * User Profile API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

Security::startSession();
Security::requireLogin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get user profile
    $stmt = $db->prepare("
        SELECT id, email, first_name, last_name, phone_number, profile_picture, 
               email_verified, two_factor_enabled, created_at 
        FROM users WHERE id = ?
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    // Get bank accounts
    $stmt = $db->prepare("SELECT * FROM bank_accounts WHERE user_id = ? ORDER BY is_default DESC");
    $stmt->execute([$userId]);
    $bankAccounts = $stmt->fetchAll();
    
    // Get balance and reward points
    $balance = getUserBalance($userId);
    $rewardPoints = getUserRewardPoints($userId);
    
    jsonResponse(true, 'Profile retrieved', [
        'user' => $user,
        'bank_accounts' => $bankAccounts,
        'balance' => $balance,
        'reward_points' => $rewardPoints
    ]);
    
} else if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Update user profile
    $input = json_decode(file_get_contents('php://input'), true);
    
    $firstName = Security::sanitize($input['first_name'] ?? '');
    $lastName = Security::sanitize($input['last_name'] ?? '');
    $phoneNumber = Security::sanitize($input['phone_number'] ?? '');
    
    $stmt = $db->prepare("
        UPDATE users 
        SET first_name = ?, last_name = ?, phone_number = ? 
        WHERE id = ?
    ");
    $stmt->execute([$firstName, $lastName, $phoneNumber, $userId]);
    
    jsonResponse(true, 'Profile updated successfully');
    
} else {
    jsonResponse(false, 'Invalid request method', null, 405);
}


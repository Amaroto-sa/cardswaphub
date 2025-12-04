<?php
/**
 * Admin Gift Card Approval API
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
$giftCardId = intval($input['gift_card_id'] ?? 0);
$action = $input['action'] ?? ''; // 'approve' or 'reject'
$adminNotes = Security::sanitize($input['admin_notes'] ?? '');
$adjustedAmount = isset($input['adjusted_amount']) ? floatval($input['adjusted_amount']) : null;

if (empty($giftCardId) || !in_array($action, ['approve', 'reject'])) {
    jsonResponse(false, 'Invalid request parameters', null, 400);
}

// Get gift card
$stmt = $db->prepare("SELECT * FROM gift_cards WHERE id = ?");
$stmt->execute([$giftCardId]);
$giftCard = $stmt->fetch();

if (!$giftCard) {
    jsonResponse(false, 'Gift card not found', null, 404);
}

if ($giftCard['status'] !== 'pending') {
    jsonResponse(false, 'Gift card already processed', null, 400);
}

$newStatus = $action === 'approve' ? 'approved' : 'rejected';

// For custom cards, admin must set the amount
if ($giftCard['custom_card_name']) {
    if ($action === 'approve' && $adjustedAmount === null) {
        jsonResponse(false, 'Custom cards require an admin-set amount. Please enter the payout amount.', null, 400);
    }
    $finalAmount = $adjustedAmount ?? 0;
} else {
    $finalAmount = $adjustedAmount ?? $giftCard['calculated_amount'];
}

// Update gift card
$stmt = $db->prepare("
    UPDATE gift_cards 
    SET status = ?, admin_notes = ?, verified_by = ?, verified_at = NOW(),
        calculated_amount = ?, admin_set_amount = ?
    WHERE id = ?
");
$stmt->execute([
    $newStatus, 
    $adminNotes, 
    $adminId, 
    $finalAmount, 
    $giftCard['custom_card_name'] ? $finalAmount : null, // Store admin-set amount for custom cards
    $giftCardId
]);

// Get existing transaction for this gift card
$stmt = $db->prepare("SELECT id, amount FROM transactions WHERE gift_card_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$giftCardId]);
$existingTransaction = $stmt->fetch();

if ($action === 'approve') {
    // Update user balance
    $currentBalance = getUserBalance($giftCard['user_id']);
    $newBalance = $currentBalance + $finalAmount;
    updateUserBalance($giftCard['user_id'], $finalAmount, 'add');
    
    // Update existing transaction or create new one
    if ($existingTransaction) {
        // Update the pending transaction
        $stmt = $db->prepare("
            UPDATE transactions 
            SET amount = ?, balance_before = ?, balance_after = ?, 
                description = ?, status = 'completed', updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $finalAmount,
            $currentBalance,
            $newBalance,
            'Gift card redemption approved - Amount: ' . formatCurrency($finalAmount),
            $existingTransaction['id']
        ]);
        $transactionId = $existingTransaction['id'];
    } else {
        // Create new transaction if none exists
        $transactionId = createTransaction(
            $giftCard['user_id'], 
            'redemption', 
            $finalAmount, 
            $giftCardId, 
            'Gift card redemption approved', 
            'completed'
        );
    }
    
    // Add reward points ONLY on approval
    addRewardPoints(
        $giftCard['user_id'], 
        POINTS_PER_REDEMPTION, 
        'earned', 
        'redemption', 
        $giftCardId, 
        'Gift card redemption completed'
    );
    
    // Send approval email
    require_once __DIR__ . '/../../../includes/email_templates.php';
    $stmt = $db->prepare("SELECT first_name, email FROM users WHERE id = ?");
    $stmt->execute([$giftCard['user_id']]);
    $user = $stmt->fetch();
    
    // Get card type name (for custom cards, use custom_card_name)
    $cardTypeName = 'Gift Card';
    if ($giftCard['custom_card_name']) {
        $cardTypeName = $giftCard['custom_card_name'];
    } else if ($giftCard['gift_card_type_id']) {
        $stmt = $db->prepare("SELECT name FROM gift_card_types WHERE id = ?");
        $stmt->execute([$giftCard['gift_card_type_id']]);
        $cardType = $stmt->fetch();
        $cardTypeName = $cardType['name'] ?? 'Gift Card';
    }
    
    if ($user) {
        $amount = formatCurrency($finalAmount);
        $emailMessage = getGiftCardApprovedTemplate($user['first_name'] ?? 'User', $amount, $cardTypeName, $transactionId);
        sendEmail($user['email'], 'Gift Card Approved - CardSwapHub', $emailMessage);
    }
} else {
    // Update transaction status to cancelled
    if ($existingTransaction) {
        $stmt = $db->prepare("
            UPDATE transactions 
            SET status = 'cancelled', 
                description = CONCAT(description, ' - Rejected: ', ?),
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$adminNotes ?: 'No reason provided', $existingTransaction['id']]);
    }
    
    // Send rejection email
    require_once __DIR__ . '/../../../includes/email_templates.php';
    $stmt = $db->prepare("SELECT first_name, email FROM users WHERE id = ?");
    $stmt->execute([$giftCard['user_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        $emailMessage = getGiftCardRejectedTemplate($user['first_name'] ?? 'User', $adminNotes);
        sendEmail($user['email'], 'Gift Card Submission Update - CardSwapHub', $emailMessage);
    }
}

jsonResponse(true, "Gift card {$action}d successfully");


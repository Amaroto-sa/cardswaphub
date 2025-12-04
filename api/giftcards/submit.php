<?php
/**
 * Gift Card Submission API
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$isCustom = isset($_POST['is_custom']) && $_POST['is_custom'] === '1';
$giftCardTypeId = $_POST['gift_card_type_id'] ?? null;
$cardCode = Security::sanitize($_POST['card_code'] ?? '');
$originalAmount = floatval($_POST['original_amount'] ?? 0);
$currency = Security::sanitize($_POST['currency'] ?? 'USD');

// Custom card fields
$customCardName = Security::sanitize($_POST['custom_card_name'] ?? '');
$customCurrency = Security::sanitize($_POST['custom_currency'] ?? '');
$customOriginalAmount = floatval($_POST['custom_original_amount'] ?? 0);

if ($isCustom) {
    // Validate custom card fields
    if (empty($customCardName) || empty($customCurrency) || $customOriginalAmount <= 0) {
        jsonResponse(false, 'Custom card name, currency, and amount are required', null, 400);
    }
    $giftCardTypeId = null; // Will be set to a special "Custom" type or NULL
    $originalAmount = $customOriginalAmount;
    $currency = $customCurrency;
} else {
    // Validate standard card fields
    if (empty($giftCardTypeId) || $originalAmount <= 0) {
        jsonResponse(false, 'Gift card type and amount are required', null, 400);
    }
}

// Handle file upload if image is provided
$cardImage = null;
if (isset($_FILES['card_image']) && $_FILES['card_image']['error'] === UPLOAD_ERR_OK) {
    $uploadResult = uploadFile($_FILES['card_image'], 'giftcards/');
    if ($uploadResult['success']) {
        $cardImage = $uploadResult['path'];
    }
}

$exchangeRate = null;
$calculatedAmount = 0;

if ($isCustom) {
    // For custom cards, don't calculate amount - admin will set it
    $calculatedAmount = 0; // Will be set by admin during approval
} else {
    // Get current exchange rate for the selected currency
    $stmt = $db->prepare("
        SELECT id, rate FROM exchange_rates 
        WHERE gift_card_type_id = ? AND currency = ? AND is_active = TRUE 
        ORDER BY created_at DESC LIMIT 1
    ");
    $stmt->execute([$giftCardTypeId, $currency]);
    $exchangeRate = $stmt->fetch();
    
    // If no rate for selected currency, try USD as fallback
    if (!$exchangeRate && $currency !== 'USD') {
        $stmt = $db->prepare("
            SELECT id, rate FROM exchange_rates 
            WHERE gift_card_type_id = ? AND currency = 'USD' AND is_active = TRUE 
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$giftCardTypeId]);
        $exchangeRate = $stmt->fetch();
    }
    
    if (!$exchangeRate) {
        jsonResponse(false, 'Exchange rate not found for this gift card type and currency', null, 400);
    }
    
    // Calculate amount: rate is NGN per unit of selected currency
    $calculatedAmount = $originalAmount * $exchangeRate['rate'];
}

// Insert gift card
$stmt = $db->prepare("
    INSERT INTO gift_cards (
        user_id, gift_card_type_id, card_code, card_image, original_amount, currency,
        exchange_rate_id, calculated_amount, status,
        custom_card_name, custom_currency, custom_original_amount
    ) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?)
");
$stmt->execute([
    $userId, 
    $isCustom ? null : $giftCardTypeId, 
    $cardCode, 
    $cardImage, 
    $isCustom ? 0 : $originalAmount,
    $isCustom ? null : $currency, // Store currency for standard cards
    $exchangeRate ? $exchangeRate['id'] : null,
    $calculatedAmount,
    $isCustom ? $customCardName : null,
    $isCustom ? $customCurrency : null,
    $isCustom ? $customOriginalAmount : null
]);

$giftCardId = $db->lastInsertId();

// Create transaction record (pending status)
$transactionId = createTransaction(
    $userId,
    'redemption',
    $calculatedAmount,
    $giftCardId,
    'Gift card submission - pending approval',
    'pending'
);

// Send email notification
require_once __DIR__ . '/../../includes/email_templates.php';
$stmt = $db->prepare("SELECT first_name, email FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$stmt = $db->prepare("SELECT name FROM gift_card_types WHERE id = ?");
$stmt->execute([$giftCardTypeId]);
$cardType = $stmt->fetch();

if ($user) {
    $emailMessage = getGiftCardSubmittedTemplate(
        $user['first_name'] ?? 'User',
        formatCurrency($calculatedAmount),
        $cardType['name'] ?? 'Gift Card',
        $transactionId
    );
    sendEmail($user['email'], 'Gift Card Submitted - CardSwapHub', $emailMessage);
}

jsonResponse(true, 'Gift card submitted successfully. Awaiting admin approval.', [
    'gift_card_id' => $giftCardId,
    'transaction_id' => $transactionId,
    'calculated_amount' => $calculatedAmount
]);


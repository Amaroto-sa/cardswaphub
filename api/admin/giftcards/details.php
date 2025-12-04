<?php
/**
 * Get Gift Card Details for Admin
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/security.php';
require_once __DIR__ . '/../../../includes/functions.php';

Security::startSession();
Security::requireAdmin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();

$cardId = intval($_GET['id'] ?? 0);

if (empty($cardId)) {
    jsonResponse(false, 'Card ID is required', null, 400);
}

// Get gift card details
$stmt = $db->prepare("
    SELECT gc.*, 
           COALESCE(gct.name, gc.custom_card_name, 'Custom Card') as gift_card_type_name,
           COALESCE(gc.currency, gc.custom_currency, 'USD') as display_currency,
           u.email as user_email, u.first_name, u.last_name
    FROM gift_cards gc
    LEFT JOIN gift_card_types gct ON gc.gift_card_type_id = gct.id
    JOIN users u ON gc.user_id = u.id
    WHERE gc.id = ?
");
$stmt->execute([$cardId]);
$card = $stmt->fetch();

if (!$card) {
    jsonResponse(false, 'Gift card not found', null, 404);
}

// Get currency symbol
$currencyCode = $card['display_currency'] ?? 'USD';
$stmt = $db->prepare("SELECT symbol FROM supported_currencies WHERE code = ? LIMIT 1");
$stmt->execute([$currencyCode]);
$currencyData = $stmt->fetch();
$currencySymbol = $currencyData['symbol'] ?? $currencyCode;

// Format original amount with currency
if ($card['custom_card_name']) {
    $card['original_amount_formatted'] = ($card['custom_currency'] ?? 'USD') . ' ' . number_format($card['custom_original_amount'] ?? 0, 2);
} else {
    $card['original_amount_formatted'] = $currencySymbol . ' ' . number_format($card['original_amount'] ?? 0, 2) . ' (' . $currencyCode . ')';
}

// Format data
$card['calculated_amount_formatted'] = formatCurrency($card['calculated_amount']);
$card['created_at'] = formatDate($card['created_at'], 'M d, Y H:i');

jsonResponse(true, 'Card details retrieved', $card);


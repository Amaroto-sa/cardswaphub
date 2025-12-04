<?php
/**
 * Admin Exchange Rates Management API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

Security::startSession();
Security::requireAdmin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get all exchange rates
    $stmt = $db->prepare("
        SELECT er.*, gct.name as gift_card_type_name 
        FROM exchange_rates er
        JOIN gift_card_types gct ON er.gift_card_type_id = gct.id
        ORDER BY er.created_at DESC
    ");
    $stmt->execute();
    $rates = $stmt->fetchAll();
    
    jsonResponse(true, 'Exchange rates retrieved', $rates);
    
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create new exchange rate
    $input = json_decode(file_get_contents('php://input'), true);
    
    $giftCardTypeId = intval($input['gift_card_type_id'] ?? 0);
    $rate = floatval($input['rate'] ?? 0);
    $currency = Security::sanitize($input['currency'] ?? 'USD');
    
    if (empty($giftCardTypeId) || $rate <= 0 || empty($currency)) {
        jsonResponse(false, 'Gift card type, currency, and rate are required', null, 400);
    }
    
    // Check if rate already exists for this gift card type and currency
    $stmt = $db->prepare("SELECT id FROM exchange_rates WHERE gift_card_type_id = ? AND currency = ?");
    $stmt->execute([$giftCardTypeId, $currency]);
    $existingRate = $stmt->fetch();
    
    if ($existingRate) {
        // Update existing rate instead of creating duplicate
        $stmt = $db->prepare("UPDATE exchange_rates SET rate = ?, is_active = TRUE, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$rate, $existingRate['id']]);
        jsonResponse(true, 'Exchange rate updated successfully', ['rate_id' => $existingRate['id']]);
    } else {
        // Insert new rate (don't deactivate other currencies - allow multiple currencies per gift card type)
        $stmt = $db->prepare("
            INSERT INTO exchange_rates (gift_card_type_id, rate, currency, is_active) 
            VALUES (?, ?, ?, TRUE)
        ");
        $stmt->execute([$giftCardTypeId, $rate, $currency]);
        jsonResponse(true, 'Exchange rate created successfully', ['rate_id' => $db->lastInsertId()]);
    }
    
    jsonResponse(true, 'Exchange rate created successfully', ['rate_id' => $db->lastInsertId()]);
    
} else if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Update exchange rate
    $input = json_decode(file_get_contents('php://input'), true);
    
    $rateId = intval($input['rate_id'] ?? 0);
    $rate = floatval($input['rate'] ?? 0);
    $isActive = isset($input['is_active']) ? (bool)$input['is_active'] : true;
    $currency = Security::sanitize($input['currency'] ?? null);
    
    if (empty($rateId) || $rate <= 0) {
        jsonResponse(false, 'Rate ID and rate value are required', null, 400);
    }
    
    // Update rate, and currency if provided
    if ($currency) {
        $stmt = $db->prepare("UPDATE exchange_rates SET rate = ?, currency = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$rate, $currency, $isActive, $rateId]);
    } else {
        $stmt = $db->prepare("UPDATE exchange_rates SET rate = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$rate, $isActive, $rateId]);
    }
    
    jsonResponse(true, 'Exchange rate updated successfully');
    
} else {
    jsonResponse(false, 'Invalid request method', null, 405);
}


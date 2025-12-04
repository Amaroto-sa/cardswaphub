<?php
/**
 * Bank Account Management API (Updated for Paystack)
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/bank_codes.php';

Security::startSession();
Security::requireLogin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $input = json_decode(file_get_contents('php://input'), true);

    // NEW — use bank_code directly
    $bankCode = Security::sanitize($input['bank_code'] ?? '');
    $bankName = Security::sanitize($input['bank_name'] ?? '');
    $accountNumber = Security::sanitize($input['account_number'] ?? '');
    $accountHolderName = Security::sanitize($input['account_holder_name'] ?? '');
    $isDefault = isset($input['is_default']) && $input['is_default'] === true;

    if (empty($bankCode) || empty($bankName) || empty($accountNumber) || empty($accountHolderName)) {
        jsonResponse(false, 'All bank account fields are required', null, 400);
    }

    // Validate bank code format (3-6 digits to support fintech codes)
    if (!preg_match('/^\d{3,6}$/', $bankCode)) {
        // Try to get correct bank code from bank name
        $bankCodes = require __DIR__ . '/../../includes/bank_codes.php';
        $correctBankCode = $bankCodes[$bankName] ?? null;
        
        if (!empty($correctBankCode) && preg_match('/^\d{3,6}$/', $correctBankCode)) {
            $bankCode = $correctBankCode;
            error_log("Corrected invalid bank code for {$bankName} from '{$input['bank_code']}' to '{$bankCode}'");
        } else {
            jsonResponse(false, 'Invalid bank code. Bank code must be a 3-6 digit number. Please select a valid bank.', [
                'received_code' => $input['bank_code'] ?? 'empty',
                'bank_name' => $bankName
            ], 400);
        }
    }

    // Validate via Paystack
    $validation = validateWithPaystack($accountNumber, $bankCode, $bankName);

    if (!$validation['valid']) {
        jsonResponse(false, 'Bank account validation failed', $validation, 400);
    }

    // Register transfer recipient with Paystack
    $recipientResult = createPaystackTransferRecipient(
        $accountHolderName ?: ($validation['account_name'] ?? 'CardSwapHub User'),
        $accountNumber,
        $bankCode
    );

    if (!$recipientResult['success']) {
        jsonResponse(false, 'Unable to register bank account with Paystack: ' . ($recipientResult['message'] ?? 'Unknown error'), $recipientResult['data'], 400);
    }

    $recipientCode = $recipientResult['data']['data']['recipient_code'] ?? null;
    if (empty($recipientCode)) {
        jsonResponse(false, 'Paystack did not return a recipient code', $recipientResult['data'], 500);
    }

    // If setting as default, unset others
    if ($isDefault) {
        $stmt = $db->prepare("UPDATE bank_accounts SET is_default = FALSE WHERE user_id = ?");
        $stmt->execute([$userId]);
    }

    // Save
    $stmt = $db->prepare("
        INSERT INTO bank_accounts (user_id, bank_name, bank_code, account_number, paystack_recipient_code, account_holder_name, is_verified, is_default, nuban_validation_response) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $encryptedAccountNumber = Security::encrypt($accountNumber);

    $stmt->execute([
        $userId,
        $bankName,
        $bankCode,
        $encryptedAccountNumber,
        $recipientCode,
        $accountHolderName,
        true,
        $isDefault,
        json_encode($validation)
    ]);

    jsonResponse(true, 'Bank account added successfully', [
        'account_id' => $db->lastInsertId(),
        'verified_name' => $validation['account_name']
    ]);

} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $stmt = $db->prepare("SELECT * FROM bank_accounts WHERE user_id = ? ORDER BY is_default DESC");
    $stmt->execute([$userId]);
    $accounts = $stmt->fetchAll();

    foreach ($accounts as &$account) {
        $decrypted = Security::decrypt($account['account_number']);
        // Show last 4 digits or "****" if decryption failed
        $account['account_number_display'] = $decrypted ? '****' . substr($decrypted, -4) : '****';
        $account['is_encrypted_valid'] = !empty($decrypted); // Flag to show if encryption is valid
        unset($account['account_number']); // Remove encrypted data from response
    }

    jsonResponse(true, 'Bank accounts retrieved', $accounts);

} else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {

    $input = json_decode(file_get_contents('php://input'), true);
    $accountId = intval($input['account_id'] ?? 0);

    if (empty($accountId)) {
        jsonResponse(false, 'Account ID is required', null, 400);
    }

    // Verify ownership before deleting
    $stmt = $db->prepare("SELECT id FROM bank_accounts WHERE id = ? AND user_id = ?");
    $stmt->execute([$accountId, $userId]);
    
    if (!$stmt->fetch()) {
        jsonResponse(false, 'Bank account not found or unauthorized', null, 404);
    }

    // Delete the account
    $stmt = $db->prepare("DELETE FROM bank_accounts WHERE id = ? AND user_id = ?");
    $stmt->execute([$accountId, $userId]);

    jsonResponse(true, 'Bank account deleted successfully');

} else {
    jsonResponse(false, 'Invalid request method', null, 405);
}

/**
 * Validate bank account via Paystack Resolve API
 */
function validateWithPaystack($accountNumber, $bankCode, $bankName)
{
    $url = PAYSTACK_RESOLVE_URL . "?account_number={$accountNumber}&bank_code={$bankCode}";

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
            "Content-Type: application/json"
        ],
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($curlError) {
        return ['valid' => false, 'message' => 'Curl error: ' . $curlError];
    }

    if ($httpCode !== 200) {
        return ['valid' => false, 'message' => 'Invalid Paystack response'];
    }

    $result = json_decode($response, true);

    if (!isset($result['status']) || !$result['status']) {
        return ['valid' => false, 'message' => 'Account not found'];
    }

    return [
        'valid' => true,
        'account_name' => $result['data']['account_name'],
        'account_number' => $result['data']['account_number'],
        'bank_code' => $bankCode,
        'bank_name' => $bankName,
        'response' => $result
    ];
}

<?php
/**
 * Withdrawal Request API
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

$input = json_decode(file_get_contents('php://input'), true);
$amount = floatval($input['amount'] ?? 0);
$withdrawalMethod = Security::sanitize($input['withdrawal_method'] ?? '');
$bankAccountId = isset($input['bank_account_id']) ? intval($input['bank_account_id']) : null;
$withdrawalDetails = Security::sanitize($input['withdrawal_details'] ?? '');

if ($amount <= 0) {
    jsonResponse(false, 'Invalid withdrawal amount', null, 400);
}

if (!in_array($withdrawalMethod, ['bank', 'paypal', 'crypto'])) {
    jsonResponse(false, 'Invalid withdrawal method', null, 400);
}

// Check user balance
$currentBalance = getUserBalance($userId);
if ($amount > $currentBalance) {
    jsonResponse(false, 'Insufficient balance', [
        'available_balance' => $currentBalance,
        'requested_amount' => $amount
    ], 400);
}

// Check for suspicious activity
Security::checkSuspiciousActivity($userId, 'withdrawal', ['amount' => $amount]);

// Validate bank account if method is bank
$nubanResponse = null;
if ($withdrawalMethod === 'bank') {
    if (empty($bankAccountId)) {
        jsonResponse(false, 'Bank account is required for bank withdrawals', null, 400);
    }

    $stmt = $db->prepare("SELECT * FROM bank_accounts WHERE id = ? AND user_id = ?");
    $stmt->execute([$bankAccountId, $userId]);
    $bankAccount = $stmt->fetch();

    if (!$bankAccount) {
        jsonResponse(false, 'Bank account not found', null, 404);
    }

    // Decrypt/repair account number
    $decryptedAccountNumber = getAccountNumberForWithdrawal($bankAccount, $db);

    if (empty($decryptedAccountNumber)) {
        jsonResponse(false, 'We could not read the saved account number. Please delete and re-add the bank account from your profile.', [
            'error_code' => 'ACCOUNT_NUMBER_MISSING',
            'bank_account_id' => $bankAccountId
        ], 400);
    }

    // Re-validate with Paystack API (as per your integration logic)
    $nubanResponse = validateBankAccount(
        $decryptedAccountNumber,
        $bankAccount['bank_code'] ?? null,
        $bankAccount['bank_name']
    );
    
    if (!$nubanResponse['valid']) {
        jsonResponse(false, 'Bank account validation failed', $nubanResponse, 400);
    }
}

// Deduct balance (will be refunded if rejected)
$newBalance = updateUserBalance($userId, $amount, 'subtract');

// Create withdrawal request
$stmt = $db->prepare("
    INSERT INTO withdrawals (user_id, bank_account_id, withdrawal_method, withdrawal_details, amount, status, nuban_validation_response) 
    VALUES (?, ?, ?, ?, ?, 'pending', ?)
");
$stmt->execute([
    $userId, 
    $bankAccountId, 
    $withdrawalMethod, 
    $withdrawalDetails, 
    $amount,
    json_encode($nubanResponse)
]);

$withdrawalId = $db->lastInsertId();

// Create transaction record
createTransaction($userId, 'withdrawal', $amount, null, 'Withdrawal request', 'pending');

jsonResponse(true, 'Withdrawal request submitted. Awaiting admin approval.', [
    'withdrawal_id' => $withdrawalId,
    'new_balance' => $newBalance
]);

/**
 * Safely obtain (and repair if needed) the stored account number.
 */
function getAccountNumberForWithdrawal(array $bankAccount, PDO $db) {
    $accountNumber = Security::decrypt($bankAccount['account_number']);

    if (!empty($accountNumber)) {
        return $accountNumber;
    }

    $recoveredNumber = null;
    if (!empty($bankAccount['nuban_validation_response'])) {
        $payload = json_decode($bankAccount['nuban_validation_response'], true);
        if (is_array($payload)) {
            $candidates = [
                $payload['account_number'] ?? null,
                $payload['data']['account_number'] ?? null,
                $payload['response']['data']['account_number'] ?? null,
            ];

            foreach ($candidates as $candidate) {
                if (!empty($candidate) && preg_match('/^\d{10}$/', $candidate)) {
                    $recoveredNumber = $candidate;
                    break;
                }
            }
        }
    }

    if (!empty($recoveredNumber)) {
        // Re-encrypt with the latest scheme so future decrypts succeed
        $stmt = $db->prepare("UPDATE bank_accounts SET account_number = ? WHERE id = ?");
        $stmt->execute([Security::encrypt($recoveredNumber), $bankAccount['id']]);
        return $recoveredNumber;
    }

    return '';
}

/**
 * Validate bank account with Paystack API
 */
function validateBankAccount($accountNumber, $bankCode = null, $bankName = null) {
    if (empty($bankCode) && !empty($bankName)) {
        $bankCodes = require __DIR__ . '/../../includes/bank_codes.php';
        $bankCode = $bankCodes[$bankName] ?? '';
    }
    
    if (empty($bankCode)) {
        return ['valid' => false, 'message' => 'Bank code not supplied'];
    }

    // Debugging: Check if account number is not empty before calling Paystack API
    if (empty($accountNumber)) {
        return ['valid' => false, 'message' => 'Account number is missing or invalid'];
    }

    $params = [
        'account_number' => $accountNumber,
        'bank_code' => $bankCode
    ];

    // Call Paystack API (GET request)
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => PAYSTACK_RESOLVE_URL . '?' . http_build_query($params),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($response === false || !empty($curlError)) {
        return ['valid' => false, 'message' => 'Validation service unavailable: ' . $curlError];
    }
    
    if ($httpCode !== 200) {
        return ['valid' => false, 'message' => 'Bank validation failed'];
    }
    
    $result = json_decode($response, true);
    
    if (!isset($result['status']) || !$result['status'] || empty($result['data']['account_name'])) {
        return ['valid' => false, 'message' => $result['message'] ?? 'Unable to resolve account'];
    }
    
    $payload = $result['data'] ?? [];
    
    return [
        'valid' => true,
        'account_name' => $payload['account_name'] ?? '',
        'account_number' => $payload['account_number'] ?? $accountNumber,
        'first_name' => $payload['first_name'] ?? '',
        'last_name' => $payload['last_name'] ?? '',
        'bank_name' => $payload['bank_name'] ?? $bankName,
        'bank_code' => $bankCode,
        'response' => $result
    ];
}

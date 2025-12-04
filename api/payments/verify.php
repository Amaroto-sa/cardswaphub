<?php
/**
 * Payment Verification API
 * Verifies payments from Paystack and Flutterwave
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
$reference = Security::sanitize($input['reference'] ?? '');
$provider = Security::sanitize($input['provider'] ?? '');
$transactionId = Security::sanitize($input['transaction_id'] ?? '');
$amount = floatval($input['amount'] ?? 0); // Amount from frontend (for fallback)

if (empty($reference) || empty($provider)) {
    jsonResponse(false, 'Reference and provider are required', null, 400);
}

if (!in_array($provider, ['paystack', 'flutterwave'])) {
    jsonResponse(false, 'Invalid payment provider', null, 400);
}

// Check if payment already processed
$stmt = $db->prepare("
    SELECT * FROM transactions 
    WHERE description LIKE ? AND status = 'completed'
    ORDER BY created_at DESC LIMIT 1
");
$stmt->execute(["%{$reference}%"]);
$existing = $stmt->fetch();

if ($existing) {
    jsonResponse(true, 'Payment already processed', ['transaction_id' => $existing['id']]);
}

// Verify payment with provider
if ($provider === 'paystack') {
    $verification = verifyPaystackPayment($reference);
} else {
    // For Flutterwave, try transaction ID first if available, then reference
    if (!empty($transactionId)) {
        $verification = verifyFlutterwavePayment($transactionId, true);
        // If transaction ID verification fails, try reference
        if (!$verification['success']) {
            $verification = verifyFlutterwavePayment($reference, false);
        }
    } else {
        $verification = verifyFlutterwavePayment($reference, false);
    }
}

if (!$verification['success']) {
    // For Flutterwave, if verification fails immediately, it might be processing
    // Create a pending transaction and let webhook handle it
    if ($provider === 'flutterwave') {
        // Check if we should create pending transaction
        $errorMsg = $verification['message'] ?? 'Payment verification pending';
        
        // Check if pending transaction already exists
        $stmt = $db->prepare("
            SELECT * FROM transactions 
            WHERE description LIKE ? AND status = 'pending'
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute(["%{$reference}%"]);
        $existingPending = $stmt->fetch();
        
        if ($existingPending) {
            // Return existing pending transaction
            jsonResponse(false, $errorMsg . '. Your payment is being processed. Your account will be credited automatically once confirmed. Transaction ID: ' . $existingPending['id'], [
                'transaction_id' => $existingPending['id'],
                'status' => 'pending',
                'message' => 'Payment is being processed. Please wait a few moments and refresh your dashboard.'
            ], 202); // 202 Accepted - processing
        } else {
            // Create pending transaction record
            $pendingTransactionId = createTransaction(
                $userId,
                'deposit',
                $amount > 0 ? $amount : ($input['amount'] ?? 0), // Use verified amount or fallback
                null,
                "Account funding via Flutterwave - Reference: {$reference} (Pending verification)",
                'pending'
            );
            
            jsonResponse(false, $errorMsg . '. Your payment is being processed. Your account will be credited automatically once confirmed. Transaction ID: ' . $pendingTransactionId, [
                'transaction_id' => $pendingTransactionId,
                'status' => 'pending',
                'message' => 'Payment is being processed. Please wait a few moments and refresh your dashboard.'
            ], 202); // 202 Accepted - processing
        }
    } else {
        jsonResponse(false, 'Payment verification failed: ' . $verification['message'], null, 400);
    }
}

$amount = $verification['amount'];
$currentBalance = getUserBalance($userId);
$newBalance = updateUserBalance($userId, $amount, 'add');

// Create transaction record
$transactionId = createTransaction(
    $userId,
    'deposit',
    $amount,
    null,
    "Account funding via {$provider} - Reference: {$reference}",
    'completed'
);

// Update transaction balance (since createTransaction doesn't update balance)
$stmt = $db->prepare("
    UPDATE transactions 
    SET balance_before = ?, balance_after = ?
    WHERE id = ?
");
$stmt->execute([$currentBalance, $newBalance, $transactionId]);

jsonResponse(true, 'Payment verified and account funded successfully', [
    'transaction_id' => $transactionId,
    'amount' => $amount,
    'new_balance' => $newBalance
]);

/**
 * Verify Paystack payment
 */
function verifyPaystackPayment($reference) {
    $response = callPaystackApi('GET', '/transaction/verify/' . $reference);
    
    if (!$response['success']) {
        return $response;
    }

    $data = $response['data']['data'] ?? [];
    
    if ($data['status'] !== 'success') {
        return [
            'success' => false,
            'message' => 'Payment not successful'
        ];
    }

    $amount = (float) ($data['amount'] / 100); // Convert from kobo to naira
    
    return [
        'success' => true,
        'amount' => $amount,
        'data' => $data
    ];
}

/**
 * Verify Flutterwave payment
 * Flutterwave can be verified by tx_ref (reference) or transaction ID
 */
function verifyFlutterwavePayment($identifier, $isTransactionId = false) {
    if ($isTransactionId) {
        // Verify by transaction ID
        $response = callFlutterwaveApi('GET', '/transactions/' . $identifier . '/verify');
    } else {
        // Verify by tx_ref (reference)
        // Flutterwave v3 uses /transactions/verify_by_reference endpoint
        $response = callFlutterwaveApi('GET', '/transactions/verify_by_reference?tx_ref=' . urlencode($identifier));
        
        // If that fails, try the transaction ID endpoint (in case reference is actually a transaction ID)
        if (!$response['success']) {
            $response = callFlutterwaveApi('GET', '/transactions/' . $identifier . '/verify');
        }
    }
    
    if (!$response['success']) {
        // Log the error for debugging
        error_log('Flutterwave verification failed: ' . json_encode([
            'identifier' => $identifier,
            'is_transaction_id' => $isTransactionId,
            'message' => $response['message'],
            'status_code' => $response['status_code'] ?? null,
            'data' => $response['data'] ?? null
        ]));
        
        // Return more detailed error
        $errorMsg = $response['message'] ?? 'Transaction verification failed';
        if (isset($response['data']['message'])) {
            $errorMsg = $response['data']['message'];
        }
        
        return [
            'success' => false,
            'message' => $errorMsg
        ];
    }

    // Flutterwave response structure can vary
    // Sometimes data is in response['data'], sometimes directly in response
    $data = $response['data'] ?? [];
    
    // If data is nested, get it
    if (isset($data['data']) && is_array($data['data'])) {
        $transactionData = $data['data'];
    } else {
        $transactionData = $data;
    }
    
    // Log for debugging
    error_log('Flutterwave verification response: ' . json_encode([
        'identifier' => $identifier,
        'has_data' => !empty($transactionData),
        'transaction_keys' => array_keys($transactionData)
    ]));
    
    // Check status - Flutterwave uses 'successful' for successful payments
    $status = $transactionData['status'] ?? $transactionData['transaction_status'] ?? $data['status'] ?? '';
    
    if (empty($status)) {
        // If no status found, check if we have transaction data
        if (empty($transactionData) || (!isset($transactionData['id']) && !isset($transactionData['tx_ref']))) {
            return [
                'success' => false,
                'message' => 'No transaction data found. Reference: ' . $identifier
            ];
        }
        // If we have transaction data but no status, assume it needs checking
        // Try to get status from response
        $status = $data['status'] ?? 'unknown';
    }
    
    // For bank transfers, accept more statuses as they process asynchronously
    // Also check if we have a transaction ID which indicates payment was initiated
    $hasTransactionId = isset($transactionData['id']) || isset($transactionData['transaction_id']);
    
    if ($status !== 'successful' && $status !== 'success') {
        // For bank transfers, if we have transaction data but status isn't successful yet,
        // it might still be processing. Return a more helpful message.
        if ($hasTransactionId && in_array($status, ['pending', 'new', 'processing', 'sent'])) {
            return [
                'success' => false,
                'message' => 'Payment is still processing. Status: ' . $status . '. Please wait a few minutes and try again.',
                'is_processing' => true
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Payment status: ' . $status . '. Transaction may still be processing.'
        ];
    }

    // Get amount - Flutterwave returns amount in Naira
    $amount = (float) ($transactionData['amount'] ?? $transactionData['charged_amount'] ?? $transactionData['customer']['amount'] ?? 0);
    
    if ($amount <= 0) {
        // Try alternative amount fields
        $amount = (float) ($data['amount'] ?? 0);
    }
    
    if ($amount <= 0) {
        return [
            'success' => false,
            'message' => 'Invalid payment amount. Please contact support with reference: ' . $identifier
        ];
    }
    
    return [
        'success' => true,
        'amount' => $amount,
        'data' => $transactionData
    ];
}


<?php
/**
 * Payment Initialization API
 * Supports Paystack and Flutterwave for card and bank transfers
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

// Ensure config is loaded - verify constants exist
if (!defined('PAYSTACK_SECRET_KEY')) {
    error_log('ERROR: PAYSTACK_SECRET_KEY not defined in config.php');
}
if (!defined('PAYSTACK_PUBLIC_KEY')) {
    error_log('ERROR: PAYSTACK_PUBLIC_KEY not defined in config.php');
}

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
$provider = Security::sanitize($input['provider'] ?? '');
$method = Security::sanitize($input['method'] ?? '');

// Validate inputs
if ($amount < 100) {
    jsonResponse(false, 'Minimum funding amount is ₦100', null, 400);
}

if (!in_array($provider, ['paystack', 'flutterwave'])) {
    jsonResponse(false, 'Invalid payment provider', null, 400);
}

if (!in_array($method, ['card', 'bank'])) {
    jsonResponse(false, 'Invalid payment method', null, 400);
}

// Get user info
$stmt = $db->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    jsonResponse(false, 'User not found', null, 404);
}

$reference = 'FUND-' . $userId . '-' . time() . '-' . rand(1000, 9999);
$userName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));

if ($provider === 'paystack') {
    if ($method === 'card') {
        // Paystack card payment
        $amountInKobo = (int) round($amount * 100);
        
        // Get public key - use defined constant or generate from secret key
        $publicKey = '';
        
        // First try the defined constant
        if (defined('PAYSTACK_PUBLIC_KEY')) {
            $publicKey = trim(PAYSTACK_PUBLIC_KEY);
        }
        
        // If empty or invalid, try to generate from secret key
        if (empty($publicKey) || !str_starts_with($publicKey, 'pk_')) {
            if (!empty(PAYSTACK_SECRET_KEY) && strpos(PAYSTACK_SECRET_KEY, 'sk_') === 0) {
                $publicKey = str_replace('sk_', 'pk_', trim(PAYSTACK_SECRET_KEY));
            }
        }
        
        // Final validation
        if (empty($publicKey) || !str_starts_with($publicKey, 'pk_')) {
            error_log('Paystack public key error: ' . json_encode([
                'PAYSTACK_PUBLIC_KEY_defined' => defined('PAYSTACK_PUBLIC_KEY'),
                'PAYSTACK_PUBLIC_KEY_value' => defined('PAYSTACK_PUBLIC_KEY') ? PAYSTACK_PUBLIC_KEY : 'not defined',
                'PAYSTACK_SECRET_KEY_defined' => defined('PAYSTACK_SECRET_KEY'),
                'generated_key' => $publicKey
            ]));
            jsonResponse(false, 'Paystack public key not configured. Please check your configuration in config/config.php', [
                'error' => 'Invalid or missing public key',
                'key_prefix' => substr($publicKey, 0, 3) ?? 'empty'
            ], 500);
        }
        
        // Log for debugging
        error_log('Paystack payment initialization: ' . json_encode([
            'public_key_full' => $publicKey, // Log full key for debugging
            'public_key_length' => strlen($publicKey),
            'public_key_starts_with_pk' => str_starts_with($publicKey, 'pk_'),
            'amount_kobo' => $amountInKobo,
            'reference' => $reference,
            'email' => $user['email']
        ]));
        
        // Double-check the key before sending
        if (empty($publicKey) || !str_starts_with($publicKey, 'pk_')) {
            error_log('CRITICAL: Paystack public key validation failed before sending response');
            jsonResponse(false, 'Paystack public key configuration error', [
                'error' => 'Invalid public key format',
                'key_received' => substr($publicKey, 0, 20) . '...'
            ], 500);
        }
        
        jsonResponse(true, 'Payment initialized', [
            'public_key' => $publicKey,
            'email' => $user['email'],
            'amount_kobo' => $amountInKobo,
            'amount' => $amount,
            'reference' => $reference,
            'user_id' => $userId,
            'name' => $userName ?: 'CardSwapHub User'
        ]);
    } else {
        // Paystack bank transfer - create dedicated virtual account
        $vaResult = createPaystackDedicatedAccount($amount, $user['email'], $userName, $reference);
        
        if (!$vaResult['success']) {
            jsonResponse(false, 'Failed to create virtual account: ' . $vaResult['message'], null, 400);
        }
        
        jsonResponse(true, 'Virtual account created', [
            'amount' => $amount,
            'amount_formatted' => formatCurrency($amount),
            'bank_name' => $vaResult['data']['bank_name'] ?? 'N/A',
            'account_number' => $vaResult['data']['account_number'] ?? 'N/A',
            'account_name' => $vaResult['data']['account_name'] ?? 'N/A',
            'reference' => $reference,
            'expires_at' => $vaResult['data']['expires_at'] ?? null
        ]);
    }
} else {
    // Flutterwave
    if ($method === 'card') {
        // Flutterwave card payment
        jsonResponse(true, 'Payment initialized', [
            'public_key' => FLUTTERWAVE_PUBLIC_KEY,
            'email' => $user['email'],
            'amount' => $amount,
            'reference' => $reference,
            'user_id' => $userId,
            'name' => $userName ?: 'CardSwapHub User'
        ]);
    } else {
        // Flutterwave bank transfer - redirect to Flutterwave bank transfer page
        jsonResponse(true, 'Payment initialized', [
            'public_key' => FLUTTERWAVE_PUBLIC_KEY,
            'email' => $user['email'],
            'amount' => $amount,
            'reference' => $reference,
            'user_id' => $userId,
            'name' => $userName ?: 'CardSwapHub User'
        ]);
    }
}

/**
 * Create Paystack dedicated virtual account for bank transfer
 */
function createPaystackDedicatedAccount($amount, $email, $name, $reference) {
    if (empty(PAYSTACK_SECRET_KEY)) {
        return [
            'success' => false,
            'message' => 'Paystack secret key not configured'
        ];
    }

    $firstName = explode(' ', $name)[0] ?? 'User';
    $lastName = explode(' ', $name)[1] ?? 'CardSwapHub';
    
    // If name has more than 2 parts, combine the rest as last name
    $nameParts = explode(' ', $name);
    if (count($nameParts) > 2) {
        $firstName = $nameParts[0];
        $lastName = implode(' ', array_slice($nameParts, 1));
    }

    $payload = [
        'email' => $email,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'phone' => '', // Optional
        'preferred_bank' => '', // Let Paystack choose
        'country' => 'NG'
    ];

    $response = callPaystackApi('POST', '/dedicated_account', $payload);
    
    if (!$response['success']) {
        // Log error for debugging
        error_log('Paystack dedicated account creation failed: ' . json_encode([
            'message' => $response['message'],
            'data' => $response['data'] ?? null,
            'status_code' => $response['status_code'] ?? null
        ]));
        return $response;
    }

    $vaData = $response['data']['data'] ?? $response['data'] ?? [];
    
    // Get bank name from bank object
    $bankName = 'N/A';
    if (isset($vaData['bank'])) {
        if (is_array($vaData['bank'])) {
            $bankName = $vaData['bank']['name'] ?? 'N/A';
        } else {
            $bankName = $vaData['bank'];
        }
    }
    
    return [
        'success' => true,
        'data' => [
            'bank_name' => $bankName,
            'account_number' => $vaData['account_number'] ?? 'N/A',
            'account_name' => $vaData['account_name'] ?? $name,
            'expires_at' => null // Paystack dedicated accounts don't expire
        ]
    ];
}

/**
 * Create Flutterwave virtual account for bank transfer
 */
function createFlutterwaveVirtualAccount($amount, $email, $name, $reference) {
    if (empty(FLUTTERWAVE_SECRET_KEY)) {
        return [
            'success' => false,
            'message' => 'Flutterwave secret key not configured'
        ];
    }

    $payload = [
        'email' => $email,
        'amount' => (float) $amount,
        'tx_ref' => $reference,
        'currency' => 'NGN',
        'narration' => 'CardSwapHub Account Funding',
        'firstname' => explode(' ', $name)[0] ?? 'User',
        'lastname' => explode(' ', $name)[1] ?? 'CardSwapHub',
        'is_permanent' => false
    ];

    $response = callFlutterwaveApi('POST', '/virtual-account-numbers', $payload);
    
    if (!$response['success']) {
        return $response;
    }

    $vaData = $response['data'];
    
    return [
        'success' => true,
        'data' => [
            'bank_name' => $vaData['bank'] ?? 'N/A',
            'account_number' => $vaData['account_number'] ?? 'N/A',
            'account_name' => $vaData['order_ref'] ?? $name,
            'expires_at' => $vaData['expiration_date'] ?? null
        ]
    ];
}


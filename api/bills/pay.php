<?php
/**
 * Bill Payment API
 * Handles bill payments via Flutterwave (airtime, data, TV, electricity)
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
$category = Security::sanitize($input['category'] ?? '');
$amount = floatval($input['amount'] ?? 0);
$phoneNumber = Security::sanitize($input['phone_number'] ?? '');
$network = Security::sanitize($input['network'] ?? '');
$tvProvider = Security::sanitize($input['tv_provider'] ?? '');
$electricityProvider = Security::sanitize($input['electricity_provider'] ?? '');
$smartCard = Security::sanitize($input['smart_card'] ?? '');

// Data bundle details (for data purchases only)
$bundleItemCode = Security::sanitize($input['bundle_item_code'] ?? '');
$bundleBillerCode = Security::sanitize($input['bundle_biller_code'] ?? '');
$bundleCostPrice = floatval($input['bundle_cost_price'] ?? 0);
$bundleName = Security::sanitize($input['bundle_name'] ?? '');

// Validate inputs
if (empty($category)) {
    jsonResponse(false, 'Bill category is required', null, 400);
}

// For data bundles, validate bundle details instead of amount
if ($category === 'data') {
    if (empty($bundleItemCode) || empty($bundleBillerCode)) {
        jsonResponse(false, 'Data bundle details are required. Please select a bundle.', null, 400);
    }
    if ($bundleCostPrice <= 0) {
        jsonResponse(false, 'Invalid bundle cost price. Please select a valid bundle.', null, 400);
    }
    $costPrice = $bundleCostPrice; // Use bundle cost price
} else {
    // For airtime and other bills, validate amount
    if ($amount < 50) {
        jsonResponse(false, 'Minimum amount is ₦50', null, 400);
    }
    $costPrice = $amount; // Use entered amount
}

// Calculate profit/markup
$sellingPrice = $costPrice; // Default: same as cost price
$profit = 0.00;

if (defined('BILL_MARKUP_ENABLED') && BILL_MARKUP_ENABLED) {
    // Calculate selling price with markup
    $fixedMarkup = defined('BILL_FIXED_MARKUP') ? floatval(BILL_FIXED_MARKUP) : 0;
    $percentageMarkup = defined('BILL_PERCENTAGE_MARKUP') ? floatval(BILL_PERCENTAGE_MARKUP) : 0;
    
    // Apply percentage markup first, then fixed markup
    $sellingPrice = $costPrice;
    if ($percentageMarkup > 0) {
        $sellingPrice = $sellingPrice + ($sellingPrice * ($percentageMarkup / 100));
    }
    if ($fixedMarkup > 0) {
        $sellingPrice = $sellingPrice + $fixedMarkup;
    }
    
    $profit = $sellingPrice - $costPrice;
    
    // Round to 2 decimal places
    $sellingPrice = round($sellingPrice, 2);
    $profit = round($profit, 2);
}

// Check balance (user pays selling_price, we send cost_price to Flutterwave)
$balance = getUserBalance($userId);
if ($balance < $sellingPrice) {
    jsonResponse(false, 'Insufficient balance. Your balance is ' . formatCurrency($balance) . '. Required: ' . formatCurrency($sellingPrice), [
        'balance' => $balance,
        'required' => $sellingPrice,
        'cost_price' => $costPrice,
        'profit' => $profit
    ], 400);
}

// Get user info
$stmt = $db->prepare("SELECT first_name, last_name, email, phone_number FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    jsonResponse(false, 'User not found', null, 404);
}

$reference = 'BILL-' . $userId . '-' . time() . '-' . rand(1000, 9999);

// Validate bill type before processing
if ($category === 'data') {
    // Data MUST use MOBILEDATA type
    $expectedType = 'MOBILEDATA';
} elseif ($category === 'airtime') {
    // Airtime MUST use AIRTIME type
    $expectedType = 'AIRTIME';
} else {
    $expectedType = strtoupper($category === 'tv' ? 'CABLE' : ($category === 'electricity' ? 'ELECTRICITY' : ''));
}

// Start transaction for rollback capability
$db->beginTransaction();

try {
    // Process bill payment based on category
    // Pass cost_price to Flutterwave, not selling_price
    // For data bundles, also pass bundle details
    $billResult = processBillPayment(
        $category, 
        $costPrice, 
        $phoneNumber, 
        $network, 
        $tvProvider, 
        $electricityProvider, 
        $smartCard, 
        $reference, 
        $user, 
        $expectedType,
        $bundleItemCode,
        $bundleBillerCode,
        $bundleName
    );

    if (!$billResult['success']) {
        $db->rollBack();
        jsonResponse(false, $billResult['message'], $billResult['data'] ?? null, 400);
    }

    // Validate response matches expected type (only if type/product is present in response)
    // Note: Some Flutterwave responses don't include type/product fields, so we only validate if present
    $responseData = $billResult['data'] ?? [];
    $hasTypeInfo = isset($responseData['product']) || isset($responseData['type']);
    
    if ($hasTypeInfo) {
        $responseProduct = strtoupper($responseData['product'] ?? $responseData['type'] ?? '');
        $responseType = strtoupper($responseData['type'] ?? '');
        
        // Only validate if we have actual type information (not empty)
        if (!empty($responseProduct) || !empty($responseType)) {
            // Check if response matches expected type
            if ($category === 'data' && $responseType !== 'MOBILEDATA' && $responseProduct !== 'DATA' && $responseProduct !== 'MOBILEDATA') {
                error_log('Bill payment type mismatch: Expected MOBILEDATA, got ' . $responseType . ' / ' . $responseProduct);
                $db->rollBack();
                jsonResponse(false, 'Payment type mismatch detected. Transaction rolled back for security.', null, 400);
            }
            if ($category === 'airtime' && $responseType !== 'AIRTIME' && $responseProduct !== 'AIRTIME') {
                error_log('Bill payment type mismatch: Expected AIRTIME, got ' . $responseType . ' / ' . $responseProduct);
                $db->rollBack();
                jsonResponse(false, 'Payment type mismatch detected. Transaction rolled back for security.', null, 400);
            }
        } else {
            // Type fields are present but empty - log for monitoring but don't fail
            error_log('Flutterwave response has type/product fields but they are empty. Response: ' . json_encode($responseData));
        }
    } else {
        // No type information in response - this is common for some Flutterwave responses
        // Trust Flutterwave's success status and proceed
        error_log('Flutterwave response does not include type/product fields. This is normal for some response formats. Response keys: ' . json_encode(array_keys($responseData)));
    }

    // Deduct selling_price from user balance (user pays more, we send cost_price to Flutterwave)
    $currentBalance = getUserBalance($userId);
    $newBalance = updateUserBalance($userId, $sellingPrice, 'subtract');

// Create transaction record (use selling_price as the amount charged to user)
$transactionId = createTransaction(
    $userId,
    'bill_payment',
    $sellingPrice, // User pays selling_price
    null,
    $billResult['description'],
    'completed'
);

// Update transaction with balance and bill payment metadata
$billType = $category === 'data' ? 'MOBILEDATA' : ($category === 'airtime' ? 'AIRTIME' : strtoupper($category === 'tv' ? 'CABLE' : 'ELECTRICITY'));
$itemCode = $billResult['item_code'] ?? null;
$billerCode = $billResult['biller_code'] ?? null;
$productName = $billResult['product_name'] ?? ($billResult['data']['product'] ?? null);

$stmt = $db->prepare("
    UPDATE transactions 
    SET balance_before = ?, 
        balance_after = ?,
        bill_type = ?,
        cost_price = ?,
        selling_price = ?,
        profit = ?,
        item_code = ?,
        biller_code = ?,
        product_name = ?
    WHERE id = ?
");
    $stmt->execute([
        $currentBalance, 
        $newBalance,
        $billType,
        $costPrice,
        $sellingPrice,
        $profit,
        $itemCode,
        $billerCode,
        $productName,
        $transactionId
    ]);

    // Commit transaction
    $db->commit();

    jsonResponse(true, 'Bill payment successful', [
        'transaction_id' => $transactionId,
        'amount_charged' => $sellingPrice,
        'amount_sent' => $costPrice,
        'profit' => $profit,
        'new_balance' => $newBalance,
        'reference' => $reference,
        'bill_type' => $billType,
        'bill_details' => $billResult['data'] ?? []
    ]);

} catch (Exception $e) {
    // Rollback on any error
    $db->rollBack();
    error_log('Bill payment error: ' . $e->getMessage());
    
    // Refund user if balance was deducted
    if (isset($newBalance)) {
        updateUserBalance($userId, $sellingPrice, 'add');
    }
    
    jsonResponse(false, 'An error occurred processing your bill payment. Your account has been refunded if any deduction was made.', null, 500);
}

/**
 * Process bill payment via Flutterwave
 * @param string $category - Bill category (airtime, data, tv, electricity)
 * @param float $amount - Cost price to send to Flutterwave
 * @param string $phoneNumber - Phone number
 * @param string $network - Network name
 * @param string $tvProvider - TV provider
 * @param string $electricityProvider - Electricity provider
 * @param string $smartCard - Smart card/meter number
 * @param string $reference - Transaction reference
 * @param array $user - User data
 * @param string $expectedType - Expected bill type for validation
 * @param string $bundleItemCode - Item code for data bundles
 * @param string $bundleBillerCode - Biller code for data bundles
 * @param string $bundleName - Bundle name for data bundles
 * @return array
 */
function processBillPayment($category, $amount, $phoneNumber, $network, $tvProvider, $electricityProvider, $smartCard, $reference, $user, $expectedType = '', $bundleItemCode = '', $bundleBillerCode = '', $bundleName = '') {
    if (empty(FLUTTERWAVE_SECRET_KEY)) {
        return [
            'success' => false,
            'message' => 'Flutterwave secret key not configured'
        ];
    }

    // Map categories to Flutterwave item codes
    $itemCodes = [
        'airtime' => 'BIL136', // Airtime
        'data' => 'BIL136',    // Data (same as airtime)
        'tv' => 'BIL136',      // TV subscription
        'electricity' => 'BIL136' // Electricity
    ];

    $itemCode = $itemCodes[$category] ?? 'BIL136';
    
    // Map networks/providers to Flutterwave biller names/codes
    // Flutterwave uses specific biller identifiers - these are the standard ones for Nigeria
    // Note: If these don't work, you may need to fetch billers from /bills endpoint first
    $networkCodes = [
        'MTN' => 'MTN',         // MTN Airtime
        'AIRTEL' => 'AIRTEL',   // Airtel Airtime  
        'GLO' => 'GLO',         // Glo Airtime
        '9MOBILE' => '9MOBILE'  // 9mobile Airtime
    ];
    
    // For data, Flutterwave typically uses the same biller as airtime
    // but with product=DATA. However, some accounts might have separate data billers
    $dataNetworkCodes = [
        'MTN' => 'MTN',         // MTN Data
        'AIRTEL' => 'AIRTEL',   // Airtel Data
        'GLO' => 'GLO',         // Glo Data
        '9MOBILE' => '9MOBILE'  // 9mobile Data
    ];
    
    $tvCodes = [
        'DSTV' => 'BIL140',     // DSTV
        'GOTV' => 'BIL141',     // GOTV
        'STARTIMES' => 'BIL142' // Startimes
    ];
    
    $electricityCodes = [
        'AEDC' => 'BIL143',     // Abuja Electricity
        'EEDC' => 'BIL144',     // Enugu Electricity
        'EKEDC' => 'BIL145',    // Eko Electricity
        'IKEDC' => 'BIL146',    // Ikeja Electricity
        'KEDCO' => 'BIL147',    // Kano Electricity
        'PHED' => 'BIL148'      // Port Harcourt Electricity
    ];

    // Build payload based on category
    // Flutterwave v3 bill payment API structure
    // IMPORTANT: DATA uses type=MOBILEDATA, not AIRTIME
    $billType = '';
    if ($category === 'airtime') {
        $billType = 'AIRTIME';
    } elseif ($category === 'data') {
        $billType = 'MOBILEDATA'; // Fixed: Data MUST use MOBILEDATA type
    } elseif ($category === 'tv') {
        $billType = 'CABLE';
    } elseif ($category === 'electricity') {
        $billType = 'ELECTRICITY';
    }
    
    // Validate type matches expected
    if (!empty($expectedType) && $billType !== $expectedType) {
        return [
            'success' => false,
            'message' => 'Bill type validation failed. Expected: ' . $expectedType . ', Got: ' . $billType
        ];
    }
    
    // Build base payload
    $payload = [
        'country' => 'NG',
        'customer' => $user['email'],
        'recurrence' => 'ONCE',
        'type' => $billType,
        'reference' => $reference
    ];
    
    // For data bundles, DO NOT include amount field - use item_code instead
    // For airtime and other bills, include amount
    if ($category !== 'data') {
        $payload['amount'] = $amount; // Cost price sent to Flutterwave
    }

    // Add category-specific fields
    if ($category === 'airtime') {
        if (empty($phoneNumber) || empty($network)) {
            return [
                'success' => false,
                'message' => 'Phone number and network are required'
            ];
        }
        
        // Clean phone number (remove spaces, dashes, etc.)
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // Accept 10, 11, or 13 digits (already formatted from frontend)
        if (strlen($phoneNumber) < 10 || (strlen($phoneNumber) > 11 && strlen($phoneNumber) !== 13)) {
            return [
                'success' => false,
                'message' => 'Invalid phone number format. Please enter 10 or 11 digits (e.g., 09060990946, 08012345678).'
            ];
        }
        
        // Format phone number to international format (234XXXXXXXXXX)
        if (strlen($phoneNumber) === 10) {
            // 10 digits: 8012345678 -> 2348012345678
            $phoneNumber = '234' . $phoneNumber;
        } elseif (strlen($phoneNumber) === 11) {
            // 11 digits: could be 09060990946
            if (substr($phoneNumber, 0, 1) === '0') {
                // Remove leading 0 and add 234
                $phoneNumber = '234' . substr($phoneNumber, 1);
            } else {
                // Already 11 digits without 0, add 234
                $phoneNumber = '234' . $phoneNumber;
            }
        } elseif (strlen($phoneNumber) === 13 && substr($phoneNumber, 0, 3) === '234') {
            // Already in international format: 2349060990946
            // Keep as is
        } else {
            return [
                'success' => false,
                'message' => 'Invalid phone number format. Please enter 10 or 11 digits (e.g., 09060990946, 08012345678).'
            ];
        }
        
        // Final validation: must be 13 digits starting with 2347, 2348, or 2349
        if (strlen($phoneNumber) !== 13 || !preg_match('/^234[789]\d{9}$/', $phoneNumber)) {
            return [
                'success' => false,
                'message' => 'Invalid phone number. Must be a valid Nigerian number starting with 0 followed by 7, 8, or 9 (e.g., 09060990946, 08012345678, 07012345678).'
            ];
        }
        
        $billerCode = $networkCodes[$network] ?? null;
        if (!$billerCode) {
            return [
                'success' => false,
                'message' => 'Invalid network selected'
            ];
        }
        
        $payload['biller_name'] = $billerCode;
        $payload['customer'] = $phoneNumber;
        $payload['product'] = 'AIRTIME';
        
        // Store biller code and item code for database
        $billerCodeForDb = $billerCode;
        $itemCodeForDb = 'BIL136'; // Standard airtime item code
        
    } else if ($category === 'data') {
        if (empty($phoneNumber) || empty($network)) {
            return [
                'success' => false,
                'message' => 'Phone number and network are required'
            ];
        }
        
        // Clean phone number (remove spaces, dashes, etc.)
        $phoneNumber = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // Accept 10, 11, or 13 digits (already formatted)
        if (strlen($phoneNumber) < 10 || (strlen($phoneNumber) > 11 && strlen($phoneNumber) !== 13)) {
            return [
                'success' => false,
                'message' => 'Invalid phone number format. Please enter 10 or 11 digits (e.g., 09060990946, 08012345678).'
            ];
        }
        
        // Format phone number to international format (234XXXXXXXXXX)
        if (strlen($phoneNumber) === 10) {
            // 10 digits: 8012345678 -> 2348012345678
            $phoneNumber = '234' . $phoneNumber;
        } elseif (strlen($phoneNumber) === 11) {
            // 11 digits: could be 09060990946 or already formatted
            if (substr($phoneNumber, 0, 1) === '0') {
                // Remove leading 0 and add 234
                $phoneNumber = '234' . substr($phoneNumber, 1);
            } else {
                // Already 11 digits without 0, add 234
                $phoneNumber = '234' . $phoneNumber;
            }
        } elseif (strlen($phoneNumber) === 13 && substr($phoneNumber, 0, 3) === '234') {
            // Already in international format: 2349060990946
            // Keep as is
        } else {
            return [
                'success' => false,
                'message' => 'Invalid phone number format. Please enter 10 or 11 digits (e.g., 09060990946, 08012345678).'
            ];
        }
        
        // Final validation: must be 13 digits starting with 2347, 2348, or 2349
        if (strlen($phoneNumber) !== 13 || !preg_match('/^234[789]\d{9}$/', $phoneNumber)) {
            return [
                'success' => false,
                'message' => 'Invalid phone number. Must be a valid Nigerian number starting with 0 followed by 7, 8, or 9 (e.g., 09060990946, 08012345678, 07012345678).'
            ];
        }
        
        // For data, we need to use the correct biller code
        // Note: Flutterwave might handle data differently - some networks use same biller as airtime
        $billerCode = $dataNetworkCodes[$network] ?? $networkCodes[$network] ?? null;
        if (!$billerCode) {
            return [
                'success' => false,
                'message' => 'Invalid network selected for data'
            ];
        }
        
        // For data bundles, use provided bundle details
        if (empty($bundleItemCode) || empty($bundleBillerCode)) {
            return [
                'success' => false,
                'message' => 'Data bundle item_code and biller_code are required. Please select a bundle.'
            ];
        }
        
        // For data bundles: use item_code and biller_code, NO amount field
        $payload['biller_name'] = $bundleBillerCode;
        $payload['customer'] = $phoneNumber; // Use the formatted phone number
        $payload['item_code'] = $bundleItemCode; // Required for data bundles
        $payload['product'] = 'DATA';
        
        // Store biller code and item code for database
        $billerCodeForDb = $bundleBillerCode;
        $itemCodeForDb = $bundleItemCode;
    } else if ($category === 'tv') {
        if (empty($tvProvider) || empty($smartCard)) {
            return [
                'success' => false,
                'message' => 'TV provider and smart card number are required'
            ];
        }
        
        $billerCode = $tvCodes[$tvProvider] ?? null;
        if (!$billerCode) {
            return [
                'success' => false,
                'message' => 'Invalid TV provider selected'
            ];
        }
        
        $payload['biller_name'] = $billerCode;
        $payload['customer'] = preg_replace('/[^0-9]/', '', $smartCard);
        $payload['product'] = 'CABLE';
        
        $billerCodeForDb = $billerCode;
        $itemCodeForDb = 'BIL140'; // TV item code
    } else if ($category === 'electricity') {
        if (empty($electricityProvider) || empty($smartCard)) {
            return [
                'success' => false,
                'message' => 'Electricity provider and meter number are required'
            ];
        }
        
        $billerCode = $electricityCodes[$electricityProvider] ?? null;
        if (!$billerCode) {
            return [
                'success' => false,
                'message' => 'Invalid electricity provider selected'
            ];
        }
        
        $payload['biller_name'] = $billerCode;
        $payload['customer'] = preg_replace('/[^0-9]/', '', $smartCard);
        $payload['product'] = 'ELECTRICITY';
        
        $billerCodeForDb = $billerCode;
        $itemCodeForDb = 'BIL143'; // Electricity item code
    }

    // Log payload for debugging
    error_log('Flutterwave bill payment payload: ' . json_encode($payload));
    error_log('Expected bill type: ' . $expectedType . ', Actual type in payload: ' . $billType);

    // Final validation: Ensure type matches expected
    if (!empty($expectedType) && $payload['type'] !== $expectedType) {
        return [
            'success' => false,
            'message' => 'Bill type mismatch: Expected ' . $expectedType . ' but payload has ' . $payload['type']
        ];
    }

    // Call Flutterwave bill payment API
    $response = callFlutterwaveApi('POST', '/bills', $payload);
    
    // Log full response for debugging
    $responseDataForLog = $response['data'] ?? null;
    $dataKeys = [];
    if (is_array($responseDataForLog) && !empty($responseDataForLog)) {
        $dataKeys = array_keys($responseDataForLog);
    }
    error_log('Flutterwave bill payment response: ' . json_encode([
        'success' => $response['success'],
        'message' => $response['message'],
        'status_code' => $response['status_code'] ?? null,
        'data_keys' => $dataKeys
    ]));
    
    if (!$response['success']) {
        $errorMsg = $response['message'] ?? 'Unknown error';
        $statusCode = $response['status_code'] ?? 0;
        
        // Extract more detailed error from response data
        $responseData = $response['data'] ?? null;
        if (is_array($responseData)) {
            if (isset($responseData['message'])) {
                $errorMsg = $responseData['message'];
            } elseif (isset($responseData['response_message'])) {
                $errorMsg = $responseData['response_message'];
            }
        }
        
        error_log('Flutterwave bill payment failed: ' . json_encode([
            'category' => $category,
            'amount' => $amount,
            'message' => $errorMsg,
            'status_code' => $statusCode,
            'payload_sent' => $payload,
            'response_data' => $responseData
        ]));
        
        // Provide user-friendly error messages
        if ($statusCode === 400) {
            if (stripos($errorMsg, 'account administrator') !== false || 
                stripos($errorMsg, 'cannot be processed') !== false ||
                stripos($errorMsg, 'not allowed') !== false) {
                $errorMsg = 'Bill payment service is not enabled on your Flutterwave account. Please contact Flutterwave support to enable bill payments, or contact CardSwapHub support for assistance.';
            } elseif (stripos($errorMsg, 'insufficient') !== false) {
                $errorMsg = 'Insufficient balance in Flutterwave wallet. Please fund your Flutterwave account.';
            } elseif (stripos($errorMsg, 'invalid biller') !== false || 
                      stripos($errorMsg, 'biller selected') !== false ||
                      stripos($errorMsg, 'invalid') !== false) {
                if ($category === 'data') {
                    $errorMsg = 'Data purchases may not be supported through Flutterwave bill payments for your account. Please try purchasing airtime instead, or contact support for assistance.';
                } else {
                    $errorMsg = 'Invalid bill payment details. Please verify the network/provider and try again. If the issue persists, contact support.';
                }
            }
        } elseif ($statusCode === 401 || $statusCode === 403) {
            $errorMsg = 'Flutterwave authentication failed. Please verify your Flutterwave API keys are correct.';
        }
        
        return [
            'success' => false,
            'message' => 'Bill payment failed: ' . $errorMsg,
            'data' => $responseData,
            'status_code' => $statusCode
        ];
    }

    $billData = $response['data'] ?? [];
    
    // Validate response type matches expected (only if type/product is present and not empty)
    $responseType = strtoupper($billData['type'] ?? $billData['product'] ?? '');
    $responseProduct = strtoupper($billData['product'] ?? '');
    
    // Only validate if we have actual type information in the response
    // Some Flutterwave responses don't include type/product fields, which is normal
    if (!empty($expectedType) && (!empty($responseType) || !empty($responseProduct))) {
        if ($category === 'data' && $responseType !== 'MOBILEDATA' && $responseProduct !== 'DATA' && $responseProduct !== 'MOBILEDATA') {
            error_log('Flutterwave response type mismatch for DATA: Expected MOBILEDATA/DATA, got ' . $responseType . ' / ' . $responseProduct);
            return [
                'success' => false,
                'message' => 'Payment type mismatch: Expected DATA/MOBILEDATA but received ' . ($responseType ?: $responseProduct ?: 'unknown') . '. Transaction may be invalid.',
                'data' => $billData
            ];
        }
        if ($category === 'airtime' && $responseType !== 'AIRTIME' && $responseProduct !== 'AIRTIME') {
            error_log('Flutterwave response type mismatch for AIRTIME: Expected AIRTIME, got ' . $responseType . ' / ' . $responseProduct);
            return [
                'success' => false,
                'message' => 'Payment type mismatch: Expected AIRTIME but received ' . ($responseType ?: $responseProduct ?: 'unknown') . '. Transaction may be invalid.',
                'data' => $billData
            ];
        }
    } elseif (!empty($expectedType) && empty($responseType) && empty($responseProduct)) {
        // Type fields are missing or empty - log for monitoring but don't fail
        // This is common for some Flutterwave response formats (e.g., USSD responses)
        error_log('Flutterwave response does not include type/product fields. Response structure: ' . json_encode(array_keys($billData)));
        // Proceed with transaction since Flutterwave confirmed success
    }
    
    // Build description
    $description = "Bill payment - ";
    if ($category === 'airtime') {
        $description .= "Airtime ({$network}) - {$phoneNumber}";
    } else if ($category === 'data') {
        $bundleDisplayName = !empty($bundleName) ? $bundleName : 'Data Bundle';
        $description .= "Data Bundle ({$network} - {$bundleDisplayName}) - {$phoneNumber}";
    } else if ($category === 'tv') {
        $description .= "TV Subscription ({$tvProvider}) - {$smartCard}";
    } else if ($category === 'electricity') {
        $description .= "Electricity ({$electricityProvider}) - {$smartCard}";
    }
    $description .= " - Reference: {$reference}";
    
    // Extract product name from response
    $productName = $billData['product'] ?? $billData['product_name'] ?? $billData['name'] ?? $bundleName ?? null;
    
    // For data bundles, validate that response product name matches selected bundle
    if ($category === 'data' && !empty($bundleName)) {
        $responseProductName = $productName ?? '';
        error_log('Data bundle validation: Selected bundle: ' . $bundleName . ', Response product: ' . $responseProductName);
        
        // Check if response product matches (allowing for slight variations)
        if (!empty($responseProductName) && 
            stripos($responseProductName, $bundleName) === false && 
            stripos($bundleName, $responseProductName) === false) {
            error_log('Warning: Response product name does not exactly match selected bundle. Selected: ' . $bundleName . ', Response: ' . $responseProductName);
            // Don't fail transaction, but log the mismatch for review
        }
    }

    return [
        'success' => true,
        'message' => 'Bill payment successful',
        'description' => $description,
        'data' => $billData,
        'item_code' => $itemCodeForDb ?? null,
        'biller_code' => $billerCodeForDb ?? null,
        'product_name' => $productName,
        'response_type' => $responseType,
        'response_product' => $responseProduct
    ];
}


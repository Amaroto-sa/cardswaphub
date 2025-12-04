<?php
/**
 * General Utility Functions
 */

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Read SMTP response (handles multi-line responses)
 */
function readSMTPResponse($smtp) {
    $response = '';
    while ($line = fgets($smtp, 515)) {
        $response .= $line;
        if (substr($line, 3, 1) == ' ') {
            break;
        }
    }
    return $response;
}

/**
 * Send email via SMTP
 */
function sendEmail($to, $subject, $message, $isHTML = true) {
    try {
        // Create socket connection
        $smtp = @fsockopen(SMTP_HOST, SMTP_PORT, $errno, $errstr, 30);
        
        if (!$smtp) {
            error_log("SMTP Connection Error: $errstr ($errno)");
            return false;
        }
        
        // Set timeout
        stream_set_timeout($smtp, 30);
        
        // Read server greeting
        $response = readSMTPResponse($smtp);
        if (substr($response, 0, 3) != '220') {
            error_log("SMTP Error: $response");
            fclose($smtp);
            return false;
        }
        
        // Send EHLO
        fputs($smtp, "EHLO " . SMTP_HOST . "\r\n");
        $response = readSMTPResponse($smtp);
        
        // Start TLS if port is 587
        if (SMTP_PORT == 587) {
            fputs($smtp, "STARTTLS\r\n");
            $response = readSMTPResponse($smtp);
            if (substr($response, 0, 3) == '220') {
                if (!stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    error_log("SMTP TLS Error");
                    fclose($smtp);
                    return false;
                }
                fputs($smtp, "EHLO " . SMTP_HOST . "\r\n");
                $response = readSMTPResponse($smtp);
            }
        }
        
        // Authenticate
        fputs($smtp, "AUTH LOGIN\r\n");
        $response = readSMTPResponse($smtp);
        
        fputs($smtp, base64_encode(SMTP_USER) . "\r\n");
        $response = readSMTPResponse($smtp);
        
        fputs($smtp, base64_encode(SMTP_PASS) . "\r\n");
        $response = readSMTPResponse($smtp);
        
        if (substr($response, 0, 3) != '235') {
            error_log("SMTP Authentication failed: $response");
            fclose($smtp);
            return false;
        }
        
        // Set sender
        fputs($smtp, "MAIL FROM: <" . SMTP_FROM_EMAIL . ">\r\n");
        $response = readSMTPResponse($smtp);
        if (substr($response, 0, 3) != '250') {
            error_log("SMTP MAIL FROM Error: $response");
            fclose($smtp);
            return false;
        }
        
        // Set recipient
        fputs($smtp, "RCPT TO: <" . $to . ">\r\n");
        $response = readSMTPResponse($smtp);
        if (substr($response, 0, 3) != '250') {
            error_log("SMTP RCPT TO Error: $response");
            fclose($smtp);
            return false;
        }
        
        // Send data
        fputs($smtp, "DATA\r\n");
        $response = readSMTPResponse($smtp);
        if (substr($response, 0, 3) != '354') {
            error_log("SMTP DATA Error: $response");
            fclose($smtp);
            return false;
        }
        
        // Build email headers
        $headers = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
        $headers .= "To: <" . $to . ">\r\n";
        $headers .= "Subject: " . $subject . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        if ($isHTML) {
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        } else {
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        }
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "\r\n";
        
        // Send email content
        fputs($smtp, $headers . $message . "\r\n.\r\n");
        $response = readSMTPResponse($smtp);
        
        // Quit
        fputs($smtp, "QUIT\r\n");
        fclose($smtp);
        
        if (substr($response, 0, 3) == '250') {
            return true;
        } else {
            error_log("SMTP Send Error: $response");
            return false;
        }
        
    } catch (Exception $e) {
        error_log("Email Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Format currency
 */
function formatCurrency($amount, $currency = 'NGN') {
    $safeAmount = is_numeric($amount) ? (float)$amount : 0.0;
    return $currency . ' ' . number_format($safeAmount, 2);
}

/**
 * Format date
 */
function formatDate($date, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($date));
}

/**
 * Get user balance
 */
function getUserBalance($userId) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT balance FROM user_balances WHERE user_id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result ? (float)$result['balance'] : 0.00;
}

/**
 * Update user balance
 */
function updateUserBalance($userId, $amount, $type = 'add') {
    $db = Database::getInstance()->getConnection();
    
    // Get current balance
    $currentBalance = getUserBalance($userId);
    
    // Calculate new balance
    if ($type === 'add') {
        $newBalance = $currentBalance + $amount;
    } else {
        $newBalance = $currentBalance - $amount;
    }
    
    // Update or insert balance
    $stmt = $db->prepare("
        INSERT INTO user_balances (user_id, balance) 
        VALUES (?, ?) 
        ON DUPLICATE KEY UPDATE balance = ?
    ");
    $stmt->execute([$userId, $newBalance, $newBalance]);
    
    return $newBalance;
}

/**
 * Get user reward points
 */
function getUserRewardPoints($userId) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT total_points FROM user_reward_points WHERE user_id = ?");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result ? (int)$result['total_points'] : 0;
}

/**
 * Add reward points
 */
function addRewardPoints($userId, $points, $type = 'earned', $sourceType = 'other', $sourceId = null, $description = '') {
    $db = Database::getInstance()->getConnection();
    
    // Insert points transaction
    $stmt = $db->prepare("
        INSERT INTO reward_points (user_id, points, points_type, source_type, source_id, description) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $points, $type, $sourceType, $sourceId, $description]);
    
    // Update total points
    $currentPoints = getUserRewardPoints($userId);
    $newPoints = ($type === 'earned') ? $currentPoints + $points : $currentPoints - $points;
    
    $stmt = $db->prepare("
        INSERT INTO user_reward_points (user_id, total_points) 
        VALUES (?, ?) 
        ON DUPLICATE KEY UPDATE total_points = ?
    ");
    $stmt->execute([$userId, $newPoints, $newPoints]);
    
    return $newPoints;
}

/**
 * Create transaction record
 * Note: This function does NOT update the balance - balance should be updated separately using updateUserBalance
 */
function createTransaction($userId, $type, $amount, $giftCardId = null, $description = '', $status = 'pending') {
    $db = Database::getInstance()->getConnection();
    
    $currentBalance = getUserBalance($userId);
    // Only calculate new balance if status is completed, otherwise keep same balance
    $newBalance = ($status === 'completed' && ($type === 'redemption' || $type === 'adjustment' || $type === 'deposit'))
        ? $currentBalance + $amount 
        : (($status === 'completed' && ($type === 'withdrawal' || $type === 'reward'))
            ? $currentBalance - $amount
            : $currentBalance); // Keep same balance for pending transactions
    
    $stmt = $db->prepare("
        INSERT INTO transactions (user_id, gift_card_id, transaction_type, amount, balance_before, balance_after, description, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $giftCardId, $type, $amount, $currentBalance, $newBalance, $description, $status]);
    
    return $db->lastInsertId();
}

/**
 * Upload file
 */
function uploadFile($file, $directory = 'uploads/') {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'message' => 'File size exceeds maximum allowed'];
    }
    
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $uploadPath = UPLOAD_DIR . $directory . $filename;
    
    if (!is_dir(dirname($uploadPath))) {
        mkdir(dirname($uploadPath), 0755, true);
    }
    
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }
    
    return ['success' => true, 'filename' => $filename, 'path' => $directory . $filename];
}

/**
 * Get JSON response
 */
function jsonResponse($success, $message, $data = null, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

/**
 * Attempt to decrypt a bank account number, repairing legacy records when possible.
 *
 * @param array $account Full bank account row (must include id, account_number, nuban_validation_response)
 * @param bool $attemptRepair If true, try to recover the number from stored Paystack payloads
 * @return string Decrypted account number or empty string if unavailable
 */
function getDecryptedBankAccountNumber(array $account, $attemptRepair = true) {
    $accountNumber = Security::decrypt($account['account_number']);

    if (!empty($accountNumber) || !$attemptRepair) {
        return $accountNumber ?: '';
    }

    $recovered = null;

    if (!empty($account['nuban_validation_response'])) {
        $payload = json_decode($account['nuban_validation_response'], true);

        if (is_array($payload)) {
            $candidates = [
                $payload['account_number'] ?? null,
                $payload['data']['account_number'] ?? null,
                $payload['response']['data']['account_number'] ?? null,
            ];

            foreach ($candidates as $candidate) {
                if (!empty($candidate) && preg_match('/^\d{10}$/', $candidate)) {
                    $recovered = $candidate;
                    break;
                }
            }
        }
    }

    if (!empty($recovered)) {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("UPDATE bank_accounts SET account_number = ? WHERE id = ?");
            $stmt->execute([Security::encrypt($recovered), $account['id']]);
        } catch (Exception $e) {
            // Silently ignore re-encryption issues
        }
        return $recovered;
    }

    return '';
}

/**
 * Convenience helper to get masked bank account info for UI rendering.
 *
 * @param array $account
 * @return array{account_number:string, masked:string, is_corrupted:bool}
 */
function getMaskedBankAccountDetails(array $account) {
    $number = getDecryptedBankAccountNumber($account, true);
    if (!empty($number)) {
        return [
            'account_number' => $number,
            'masked' => '****' . substr($number, -4),
            'is_corrupted' => false,
        ];
    }

    return [
        'account_number' => '',
        'masked' => '****',
        'is_corrupted' => true,
    ];
}

/**
 * Check if a database table has a specific column (cached per request).
 */
function databaseTableHasColumn($table, $column) {
    static $cache = [];
    $cacheKey = "{$table}.{$column}";

    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $db = Database::getInstance()->getConnection();
    $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeColumn = preg_replace('/[^a-zA-Z0-9_]/', '', $column);

    if ($safeTable === '' || $safeColumn === '') {
        $cache[$cacheKey] = false;
        return false;
    }

    $sql = "SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'";
    $stmt = $db->query($sql);
    $exists = $stmt && $stmt->fetch() ? true : false;

    $cache[$cacheKey] = $exists;
    return $exists;
}

/**
 * Get list of Nigerian banks from Paystack API (with caching).
 * Falls back to hardcoded list if API fails.
 * 
 * @param bool $forceRefresh Force refresh cache
 * @return array Array of banks with 'code' and 'name'
 */
function getNigerianBanks($forceRefresh = false) {
    static $cachedBanks = null;
    
    if ($cachedBanks !== null && !$forceRefresh) {
        return $cachedBanks;
    }
    
    // Try to fetch from Paystack API
    $response = callPaystackApi('GET', '/bank', ['country' => 'nigeria']);
    
    if ($response['success'] && !empty($response['data']['data'])) {
        $banks = [];
        foreach ($response['data']['data'] as $bank) {
            if (!empty($bank['code']) && !empty($bank['name'])) {
                $banks[] = [
                    'code' => $bank['code'],
                    'name' => $bank['name'],
                    'slug' => $bank['slug'] ?? strtolower(str_replace(' ', '-', $bank['name']))
                ];
            }
        }
        
        // Sort alphabetically by name
        usort($banks, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });
        
        $cachedBanks = $banks;
        return $banks;
    }
    
    // Fallback to hardcoded list from bank_codes.php
    $bankCodes = require __DIR__ . '/bank_codes.php';
    $banks = [];
    foreach ($bankCodes as $name => $code) {
        $banks[] = [
            'code' => $code,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name))
        ];
    }
    
    // Sort alphabetically
    usort($banks, function($a, $b) {
        return strcmp($a['name'], $b['name']);
    });
    
    $cachedBanks = $banks;
    return $banks;
}

/**
 * Call Paystack API with automatic authentication handling.
 *
 * @param string $method HTTP method (GET, POST, etc.)
 * @param string $endpoint Either the absolute URL or the relative path (e.g. /transfer)
 * @param array|null $payload Request payload
 * @return array{success:bool,message:string,data:mixed|null,status_code:int|null}
 */
function callPaystackApi($method, $endpoint, $payload = null) {
    $url = (str_starts_with($endpoint, 'http'))
        ? $endpoint
        : 'https://api.paystack.co' . $endpoint;

    $method = strtoupper($method);

    if ($method === 'GET' && !empty($payload)) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($payload);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Content-Type: application/json'
        ],
    ]);

    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload !== null ? json_encode($payload) : null);
    }

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        return [
            'success' => false,
            'message' => $curlError ?: 'Unable to reach Paystack',
            'data' => null,
            'status_code' => $statusCode
        ];
    }

    $decoded = json_decode($response, true);

    if ($statusCode < 200 || $statusCode >= 300 || !isset($decoded['status']) || !$decoded['status']) {
        return [
            'success' => false,
            'message' => $decoded['message'] ?? 'Paystack request failed',
            'data' => $decoded,
            'status_code' => $statusCode
        ];
    }

    return [
        'success' => true,
        'message' => $decoded['message'] ?? 'OK',
        'data' => $decoded,
        'status_code' => $statusCode
    ];
}

/**
 * Register a bank account as a Paystack transfer recipient.
 */
function createPaystackTransferRecipient($accountName, $accountNumber, $bankCode) {
    $payload = [
        'type' => 'nuban',
        'name' => $accountName ?: 'CardSwapHub User',
        'account_number' => $accountNumber,
        'bank_code' => $bankCode,
        'currency' => 'NGN'
    ];

    $response = callPaystackApi('POST', '/transferrecipient', $payload);
    if (!$response['success']) {
        return $response;
    }

    $recipientCode = $response['data']['data']['recipient_code'] ?? null;
    if (empty($recipientCode)) {
        return [
            'success' => false,
            'message' => 'Paystack did not return a recipient code',
            'data' => $response['data'],
            'status_code' => $response['status_code']
        ];
    }

    return [
        'success' => true,
        'message' => 'Recipient created',
        'data' => $response['data']
    ];
}

/**
 * Initiate a transfer via Paystack.
 */
function initiatePaystackTransfer($amount, $recipientCode, $reference, $reason = '') {
    $amountInKobo = (int) round($amount * 100);
    $payload = [
        'amount' => $amountInKobo,
        'recipient' => $recipientCode,
        'reference' => $reference,
        'currency' => 'NGN',
        'reason' => $reason ?: 'CardSwapHub Withdrawal'
    ];

    return callPaystackApi('POST', '/transfer', $payload);
}

/**
 * Create (or recreate) a Paystack transfer recipient.
 */
function paystackCreateTransferRecipient($accountNumber, $bankCode, $accountName = '') {
    if (empty($accountNumber) || empty($bankCode)) {
        return ['success' => false, 'message' => 'Missing account number or bank code'];
    }

    $payload = [
        'type' => 'nuban',
        'name' => $accountName ?: 'CardSwapHub User',
        'account_number' => $accountNumber,
        'bank_code' => $bankCode,
        'currency' => 'NGN',
    ];

    $ch = curl_init('https://api.paystack.co/transferrecipient');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        ],
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['success' => false, 'message' => $curlError];
    }

    $body = json_decode($response, true);

    if ($httpCode !== 200 || !isset($body['status']) || !$body['status']) {
        $message = $body['message'] ?? 'Failed to create Paystack recipient';
        return ['success' => false, 'message' => $message, 'response' => $body];
    }

    return [
        'success' => true,
        'recipient_code' => $body['data']['recipient_code'] ?? null,
        'data' => $body['data'] ?? [],
    ];
}

/**
 * Initiate a Paystack transfer to a recipient.
 */
function paystackInitiateTransfer($amountNaira, $recipientCode, $reference, $reason = '') {
    if (empty($recipientCode)) {
        return ['success' => false, 'message' => 'Missing recipient code'];
    }

    $amountKobo = (int) round($amountNaira * 100);
    if ($amountKobo <= 0) {
        return ['success' => false, 'message' => 'Invalid transfer amount'];
    }

    $payload = [
        'source' => 'balance',
        'amount' => $amountKobo,
        'recipient' => $recipientCode,
        'reference' => $reference,
        'reason' => $reason ?: 'CardSwapHub Withdrawal',
    ];

    $ch = curl_init('https://api.paystack.co/transfer');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
        ],
        CURLOPT_TIMEOUT => 60,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['success' => false, 'message' => $curlError];
    }

    $body = json_decode($response, true);

    if ($httpCode !== 200 || !isset($body['status']) || !$body['status']) {
        $message = $body['message'] ?? 'Paystack transfer failed';
        return ['success' => false, 'message' => $message, 'response' => $body];
    }

    return [
        'success' => true,
        'message' => $body['message'] ?? 'Transfer queued',
        'data' => $body['data'] ?? [],
        'response' => $body,
    ];
}

/**
 * Convert Paystack bank code to Flutterwave bank code.
 * NOTE: Flutterwave uses the same bank codes as Paystack for Nigerian banks.
 * This function is kept for backward compatibility but just returns the same code.
 * 
 * @deprecated Use getFlutterwaveBankCode() instead
 */
function convertToFlutterwaveBankCode($paystackBankCode) {
    return getFlutterwaveBankCode($paystackBankCode);
}

/**
 * Call Flutterwave API
 */
function callFlutterwaveApi($method, $endpoint, $payload = null) {
    if (empty(FLUTTERWAVE_SECRET_KEY)) {
        return [
            'success' => false,
            'message' => 'Flutterwave secret key not configured',
            'data' => null,
            'status_code' => 0
        ];
    }

    $url = (str_starts_with($endpoint, 'http'))
        ? $endpoint
        : FLUTTERWAVE_API_URL . $endpoint;

    $method = strtoupper($method);

    // Log request details
    $logData = [
        'method' => $method,
        'endpoint' => $endpoint,
        'full_url' => $url,
        'has_payload' => $payload !== null
    ];
    
    if ($method === 'GET' && !empty($payload)) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($payload);
        $logData['query_params'] = $payload;
    } elseif ($method !== 'GET' && $payload !== null) {
        $logData['payload'] = $payload;
    }
    
    error_log('[FLUTTERWAVE_API] Request: ' . json_encode($logData));

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . FLUTTERWAVE_SECRET_KEY,
            'Content-Type: application/json'
        ],
    ]);

    if ($method === 'GET' && !empty($payload)) {
        curl_setopt($ch, CURLOPT_URL, $url);
    } elseif ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($payload !== null) {
            $payloadJson = json_encode($payload);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payloadJson);
            error_log('[FLUTTERWAVE_API] POST payload: ' . $payloadJson);
        }
    }

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlInfo = curl_getinfo($ch);
    curl_close($ch);
    
    // Log response details
    error_log('[FLUTTERWAVE_API] Response: HTTP ' . $statusCode . ', URL: ' . $curlInfo['url']);
    if ($curlError) {
        error_log('[FLUTTERWAVE_API] cURL Error: ' . $curlError);
    }
    if ($response) {
        $responsePreview = strlen($response) > 500 ? substr($response, 0, 500) . '...' : $response;
        error_log('[FLUTTERWAVE_API] Response body (preview): ' . $responsePreview);
    }

    if ($response === false) {
        return [
            'success' => false,
            'message' => $curlError ?: 'Unable to reach Flutterwave',
            'data' => null,
            'status_code' => $statusCode
        ];
    }

    $decoded = json_decode($response, true);

    // Flutterwave uses 'status' field with 'success' value for success
    // But some endpoints return data directly without wrapping in 'data'
    $apiStatus = $decoded['status'] ?? '';
    
    if ($statusCode < 200 || $statusCode >= 300) {
        $errorMsg = $decoded['message'] ?? 'Flutterwave request failed';
        
        // Extract more detailed error message if available
        if (isset($decoded['data']['message'])) {
            $errorMsg = $decoded['data']['message'];
        } elseif (isset($decoded['data']['response_message'])) {
            $errorMsg = $decoded['data']['response_message'];
        }
        
        return [
            'success' => false,
            'message' => $errorMsg,
            'data' => $decoded,
            'status_code' => $statusCode
        ];
    }
    
    // For bill payments, check if status is success or if we have bill data
    // Bill payment responses might have different structure
    if ($apiStatus === 'success') {
        return [
            'success' => true,
            'message' => $decoded['message'] ?? 'OK',
            'data' => $decoded['data'] ?? $decoded,
            'status_code' => $statusCode,
            'raw_response' => $decoded
        ];
    }
    
    // For verification endpoints, data might be directly in response or in 'data' field
    // Check if status is success or if we have transaction data
    if (isset($decoded['data'])) {
        // Check if data contains bill payment info
        $data = $decoded['data'];
        if (isset($data['status']) && in_array(strtolower($data['status']), ['successful', 'success', 'completed'])) {
            return [
                'success' => true,
                'message' => $decoded['message'] ?? 'OK',
                'data' => $data,
                'status_code' => $statusCode,
                'raw_response' => $decoded
            ];
        }
    }
    
    // If no success status but we have transaction/bill data, still return it
    if (isset($decoded['id']) || isset($decoded['tx_ref']) || isset($decoded['product'])) {
        return [
            'success' => true,
            'message' => $decoded['message'] ?? 'OK',
            'data' => $decoded,
            'status_code' => $statusCode,
            'raw_response' => $decoded
        ];
    }

    return [
        'success' => false,
        'message' => $decoded['message'] ?? 'Flutterwave request failed',
        'data' => $decoded,
        'status_code' => $statusCode
    ];
}

/**
 * Fetch Flutterwave bank list for a country/currency (cached per request).
 */
function getFlutterwaveBanks($forceRefresh = false, $country = 'NG', $currency = 'NGN') {
    static $cachedFlutterwaveBanks = [];
    $cacheKey = "{$country}_{$currency}";

    if (!$forceRefresh && isset($cachedFlutterwaveBanks[$cacheKey])) {
        return $cachedFlutterwaveBanks[$cacheKey];
    }

    $response = callFlutterwaveApi('GET', "/banks/{$country}", ['currency' => $currency]);
    if ($response['success'] && !empty($response['data'])) {
        $banks = [];
        foreach ($response['data'] as $bank) {
            if (!empty($bank['code']) && !empty($bank['name'])) {
                $banks[] = [
                    'code' => (string)$bank['code'],
                    'name' => $bank['name'],
                    'id'   => $bank['id'] ?? null,
                    'country' => $bank['country'] ?? $country,
                ];
            }
        }
        // Sort alphabetically by name for deterministic ordering
        usort($banks, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });
        $cachedFlutterwaveBanks[$cacheKey] = $banks;
        return $banks;
    }

    // Fallback: empty list on failure (callers should handle)
    $cachedFlutterwaveBanks[$cacheKey] = [];
    return [];
}

/**
 * Get Flutterwave bank code from Paystack bank code.
 * Flutterwave uses the same bank codes as Paystack for most banks.
 */
function getFlutterwaveBankCode($paystackBankCode) {
    // Flutterwave uses the same bank codes as Paystack for Nigerian banks
    // No conversion needed - they use the same NUBAN codes
    return $paystackBankCode;
}

/**
 * Initiate a transfer via Flutterwave.
 * Flutterwave allows direct transfers without pre-creating recipients.
 */
function initiateFlutterwaveTransfer($amount, $accountNumber, $bankCode, $accountName, $reference, $reason = '') {
    if (empty(FLUTTERWAVE_SECRET_KEY)) {
        return [
            'success' => false,
            'message' => 'Flutterwave secret key not configured',
            'data' => null
        ];
    }

    // Validate inputs
    if (empty($accountNumber) || empty($bankCode)) {
        return [
            'success' => false,
            'message' => 'Account number and bank code are required',
            'data' => null
        ];
    }

    // Validate bank code format (3-6 digits for Nigerian banks - some fintech banks use longer codes)
    if (empty($bankCode) || !preg_match('/^\d{3,6}$/', $bankCode)) {
        return [
            'success' => false,
            'message' => 'Invalid bank code. Bank code must be 3-6 digits (e.g., 044, 057, 058, or 999991 for PalmPay). Received: ' . ($bankCode ?: 'empty'),
            'data' => null
        ];
    }
    
    // Note: Some banks like PalmPay (999991) and Kuda (50211) use longer codes
    // Flutterwave may not support all fintech banks for direct transfers
    if (strlen($bankCode) > 3 && in_array($bankCode, ['999991', '50211'])) {
        error_log("Warning: Attempting transfer to fintech bank with code {$bankCode}. Flutterwave may not support this bank for direct transfers.");
    }
    
    // Flutterwave uses same bank codes as Paystack
    $flutterwaveBankCode = getFlutterwaveBankCode($bankCode);
    
    // Flutterwave amount is in Naira (not kobo)
    $amountNaira = (float) $amount;
    if ($amountNaira <= 0) {
        return [
            'success' => false,
            'message' => 'Invalid transfer amount',
            'data' => null
        ];
    }

    // Clean and validate account number (must be 10 digits)
    $accountNumber = preg_replace('/[^0-9]/', '', $accountNumber);
    if (strlen($accountNumber) !== 10) {
        return [
            'success' => false,
            'message' => 'Account number must be exactly 10 digits',
            'data' => null
        ];
    }

    // Clean beneficiary name (remove special characters, limit length)
    $beneficiaryName = trim($accountName ?: 'CardSwapHub User');
    $beneficiaryName = preg_replace('/[^a-zA-Z0-9\s\-\.]/', '', $beneficiaryName);
    $beneficiaryName = substr($beneficiaryName, 0, 100); // Flutterwave limit
    
    if (empty($beneficiaryName)) {
        $beneficiaryName = 'CardSwapHub User';
    }

    // Build payload - only include required fields and non-empty optional fields
    $payload = [
        'account_bank' => $flutterwaveBankCode,
        'account_number' => $accountNumber,
        'amount' => $amountNaira,
        'narration' => substr($reason ?: 'CardSwapHub Withdrawal', 0, 100),
        'currency' => 'NGN',
        'reference' => substr($reference, 0, 100),
        'beneficiary_name' => $beneficiaryName
    ];

    // Log the payload for debugging (remove in production if needed)
    error_log('Flutterwave Transfer Payload: ' . json_encode($payload));

    $response = callFlutterwaveApi('POST', '/transfers', $payload);
    
    if (!$response['success']) {
        // Log detailed error
        error_log('Flutterwave Transfer Error: ' . json_encode([
            'message' => $response['message'],
            'status_code' => $response['status_code'],
            'data' => $response['data'],
            'payload_sent' => $payload
        ]));
        
        // Extract more detailed error message
        $errorMessage = $response['message'] ?? 'Transfer creation failed';
        $responseData = $response['data'] ?? null;
        
        if (is_array($responseData)) {
            if (isset($responseData['message'])) {
                $errorMessage = $responseData['message'];
            } elseif (isset($responseData['data']['message']) && is_array($responseData['data'])) {
                $errorMessage = $responseData['data']['message'];
            }
        }
        
        // Provide more helpful error messages for common issues
        $statusCode = $response['status_code'] ?? 0;
        if ($statusCode === 400) {
            if (stripos($errorMessage, 'account administrator') !== false || 
                stripos($errorMessage, 'cannot be processed') !== false) {
                $errorMessage = 'Flutterwave account restriction: Your Flutterwave account may need verification, have transfer limits, or require additional setup. Please check your Flutterwave dashboard or contact Flutterwave support.';
            } elseif (stripos($errorMessage, 'insufficient') !== false) {
                $errorMessage = 'Insufficient balance in Flutterwave wallet. Please fund your Flutterwave account.';
            } elseif (stripos($errorMessage, 'invalid') !== false || stripos($errorMessage, 'bank') !== false) {
                $errorMessage = 'Invalid bank account details. Please verify the account number and bank code are correct.';
            }
        } elseif ($statusCode === 401 || $statusCode === 403) {
            $errorMessage = 'Flutterwave authentication failed. Please verify your Flutterwave secret key is correct and has the necessary permissions.';
        } elseif ($statusCode === 503) {
            $errorMessage = 'Flutterwave timed out while processing the transfer. Please check the transaction status in your Flutterwave dashboard before retrying.';
        }
        
        return [
            'success' => false,
            'message' => $errorMessage,
            'data' => $response['data'],
            'status_code' => $statusCode,
            'raw_response' => $response
        ];
    }

    // Flutterwave response structure
    $transferData = $response['data'];
    
    return [
        'success' => true,
        'message' => $response['message'] ?? 'Transfer initiated',
        'data' => [
            'transfer_id' => $transferData['id'] ?? null,
            'reference' => $transferData['reference'] ?? $reference,
            'status' => $transferData['status'] ?? 'NEW',
            'transfer_code' => $transferData['id'] ?? null,
            'full_response' => $transferData
        ],
        'response' => $response['data']
    ];
}


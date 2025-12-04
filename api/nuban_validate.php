<?php
/**
 * NUBAN API Bank Account Validation
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$accountNumber = $input['account_number'] ?? '';
$bankCode = $input['bank_code'] ?? '';

if (empty($accountNumber) || empty($bankCode)) {
    jsonResponse(false, 'Account number and bank code are required', null, 400);
}

// Call NUBAN API (GET request with query parameters)
$params = [
    'account_number' => $accountNumber,
    'bank_code' => $bankCode
];

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => NUBAN_API_URL . '?' . http_build_query($params),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . NUBAN_API_KEY
    ],
    CURLOPT_RETURNTRANSFER => true
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($response === false || !empty($curlError)) {
    jsonResponse(false, 'Bank validation service unavailable: ' . $curlError, null, 500);
}

if ($httpCode !== 200) {
    jsonResponse(false, 'Bank validation failed', null, $httpCode);
}

$result = json_decode($response, true);

// Check if account name exists (success indicator)
$isValid = isset($result['account_name']) && !empty($result['account_name']);

// Return validation result
jsonResponse(true, 'Validation completed', [
    'valid' => $isValid,
    'account_name' => $result['account_name'] ?? '',
    'first_name' => $result['first_name'] ?? '',
    'last_name' => $result['last_name'] ?? '',
    'bank_name' => $result['Bank_name'] ?? $result['bank_name'] ?? '',
    'response' => $result
]);


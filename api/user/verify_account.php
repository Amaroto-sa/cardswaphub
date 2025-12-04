<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security.php';

Security::startSession();
Security::requireLogin();

header('Content-Type: application/json');

// Read JSON body
$input = json_decode(file_get_contents('php://input'), true);

$accountNumber = $input['account_number'] ?? '';
$bankCode = $input['bank_code'] ?? '';

if (empty($accountNumber) || empty($bankCode)) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing parameters'
    ]);
    exit;
}

// === FIXED: Paystack direct resolve URL ===
$url = "https://api.paystack.co/bank/resolve?account_number={$accountNumber}&bank_code={$bankCode}";

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer " . PAYSTACK_SECRET_KEY,
        "Content-Type: application/json"
    ]
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Curl failed
if ($error) {
    echo json_encode([
        'success' => false,
        'message' => 'Network error: ' . $error
    ]);
    exit;
}

$result = json_decode($response, true);

// Paystack failed
if ($httpCode !== 200 || !isset($result['status']) || !$result['status']) {
    echo json_encode([
        'success' => false,
        'message' => $result['message'] ?? 'Invalid account details'
    ]);
    exit;
}

// SUCCESS
echo json_encode([
    'success' => true,
    'data' => [
        'account_name' => $result['data']['account_name'],
        'bank_code' => $bankCode,
        'account_number' => $accountNumber
    ]
]);

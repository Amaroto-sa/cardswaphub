<?php
/**
 * Fetch Data Bundles from Flutterwave
 * Returns available data bundles for a network
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

Security::startSession();
Security::requireLogin();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$network = Security::sanitize($_GET['network'] ?? '');
$bundleType = Security::sanitize($_GET['bundle_type'] ?? '');

if (empty($network)) {
    jsonResponse(false, 'Network is required', null, 400);
}

if (empty(FLUTTERWAVE_SECRET_KEY)) {
    jsonResponse(false, 'Flutterwave secret key not configured', null, 500);
}

// Map network to known Flutterwave biller codes for MOBILEDATA
// Correct mapping: MTN = BIL108, Airtel = BIL110, Glo = BIL109, 9mobile = BIL111
$networkBillerCodeMap = [
    'MTN' => 'BIL108',
    'AIRTEL' => 'BIL110',  // Fixed: was BIL109 (GLO)
    'GLO' => 'BIL109',      // Fixed: was BIL110 (Airtel)
    '9MOBILE' => 'BIL111'
];

$expectedBillerCode = $networkBillerCodeMap[$network] ?? null;
if (!$expectedBillerCode) {
    jsonResponse(false, 'Invalid network selected', null, 400);
}

// Performance optimization: Skip biller lookup since we have the correct biller_code mapping
// Use the biller_code directly to fetch items - this saves 1-2 API calls and ~5-10 seconds
$startTime = microtime(true);
$foundBillerCode = $expectedBillerCode;
$foundBillerId = null; // Not needed when using biller_code directly

error_log('[BUNDLES] Starting bundle fetch. Network: ' . $network . ', Biller_code: ' . $foundBillerCode . ' (using direct mapping, skipping biller lookup)');

// Step 2: Get items (bundles) for this biller
// Performance optimization: Try the most common endpoint format first
// Flutterwave API accepts biller_code (e.g., BIL108) in the URL path

$apiCallStart = microtime(true);
$endpointsTried = [];

// Try endpoint format 1: /bills/{biller_code}/items (most common format)
$itemsEndpoint1 = '/bills/' . urlencode($foundBillerCode) . '/items';
$endpointsTried[] = $itemsEndpoint1;
error_log('[BUNDLES] [PERF] Fetching items. Endpoint: ' . $itemsEndpoint1);
$itemsResponse = callFlutterwaveApi('GET', $itemsEndpoint1);
$apiCallTime1 = microtime(true) - $apiCallStart;
error_log('[BUNDLES] [PERF] API call 1 completed in ' . round($apiCallTime1, 3) . 's');

// If that fails, try endpoint format 2: /billers/{biller_code}/items
if (!$itemsResponse['success']) {
    $apiCallStart2 = microtime(true);
    $itemsEndpoint2 = '/billers/' . urlencode($foundBillerCode) . '/items';
    $endpointsTried[] = $itemsEndpoint2;
    error_log('[BUNDLES] [PERF] Endpoint 1 failed. Trying endpoint 2: ' . $itemsEndpoint2);
    $itemsResponse = callFlutterwaveApi('GET', $itemsEndpoint2);
    $apiCallTime2 = microtime(true) - $apiCallStart2;
    error_log('[BUNDLES] [PERF] API call 2 completed in ' . round($apiCallTime2, 3) . 's');
}

if (!$itemsResponse['success']) {
    $errorMsg = $itemsResponse['message'] ?? 'Unknown error';
    $statusCode = $itemsResponse['status_code'] ?? 0;
    
    error_log('[BUNDLES] ❌ Failed to fetch items. Biller_code: ' . $foundBillerCode . ', Network: ' . $network);
    error_log('[BUNDLES] Error response: ' . json_encode([
        'status_code' => $statusCode,
        'message' => $errorMsg,
        'response_keys' => isset($itemsResponse['data']) ? array_keys($itemsResponse['data']) : 'no_data'
    ]));
    error_log('[BUNDLES] Full error response: ' . json_encode($itemsResponse));
    
    // Check if it's an invalid biller code error
    if (stripos($errorMsg, 'invalid biller') !== false || stripos($errorMsg, 'invalid biller code') !== false) {
        jsonResponse(false, 'Invalid biller code for ' . $network . '. The biller_code "' . $foundBillerCode . '" is not recognized by Flutterwave. This may indicate: 1) MOBILEDATA service is not enabled in your Flutterwave account, 2) The biller is not configured for your account, or 3) Your account tier does not support data bundles. Please contact Flutterwave support to enable data bundles.', [
            'network' => $network,
            'biller_code_used' => $foundBillerCode,
            'biller_id' => $foundBillerId,
            'error' => $errorMsg,
            'status_code' => $statusCode,
            'debug_info' => [
                'expected_biller_code' => $expectedBillerCode,
                'endpoints_tried' => $endpointsTried ?? [],
                'optimization' => 'Direct biller_code mapping used (biller lookup skipped for performance)'
            ]
        ], 400);
    }
    
    // Return empty array for other errors (might be temporary)
    jsonResponse(true, 'No bundles available for this network at the moment', [
        'bundles' => [],
        'biller_code' => $foundBillerCode,
        'network' => $network,
        'biller_id' => $foundBillerId,
        'error' => $errorMsg
    ]);
}

$items = $itemsResponse['data'] ?? [];

$processingStart = microtime(true);
error_log('[BUNDLES] ✓ Successfully fetched items. Count: ' . (is_array($items) ? count($items) : 'N/A'));

// Filter bundles by type if specified
$filteredBundles = [];
foreach ($items as $item) {
    $itemName = strtoupper($item['name'] ?? $item['label'] ?? '');
    $itemAmount = floatval($item['amount'] ?? $item['fee'] ?? 0);
    $itemCode = $item['item_code'] ?? $item['code'] ?? '';
    
    // Skip if no item_code
    if (empty($itemCode)) {
        continue;
    }
    
    // Filter by bundle type
    if (!empty($bundleType) && $bundleType !== 'all') {
        $matches = false;
        switch (strtolower($bundleType)) {
            case 'daily':
                $matches = stripos($itemName, 'DAILY') !== false || 
                          stripos($itemName, 'DAY') !== false ||
                          stripos($itemName, '24H') !== false;
                break;
            case 'weekly':
                $matches = stripos($itemName, 'WEEKLY') !== false || 
                          stripos($itemName, 'WEEK') !== false ||
                          stripos($itemName, '7 DAY') !== false;
                break;
            case 'monthly':
                $matches = stripos($itemName, 'MONTHLY') !== false || 
                          stripos($itemName, 'MONTH') !== false ||
                          stripos($itemName, '30 DAY') !== false;
                break;
            case 'night':
                $matches = stripos($itemName, 'NIGHT') !== false || 
                          stripos($itemName, 'MIDNIGHT') !== false;
                break;
            case 'social':
                $matches = stripos($itemName, 'SOCIAL') !== false || 
                          stripos($itemName, 'WHATSAPP') !== false ||
                          stripos($itemName, 'FACEBOOK') !== false;
                break;
            case 'corporate':
            case 'sme':
                $matches = stripos($itemName, 'CORPORATE') !== false || 
                          stripos($itemName, 'SME') !== false ||
                          stripos($itemName, 'BUSINESS') !== false;
                break;
        }
        
        if (!$matches) {
            continue;
        }
    }
    
    // Extract validity from name or use default
    $validity = 'N/A';
    if (preg_match('/(\d+)\s*(DAY|DAYS|HOUR|HOURS|MONTH|MONTHS)/i', $itemName, $matches)) {
        $validity = $matches[1] . ' ' . strtolower($matches[2]);
    }
    
    $filteredBundles[] = [
        'item_code' => $itemCode,
        'biller_code' => $foundBillerCode,
        'name' => $item['name'] ?? $item['label'] ?? 'Data Bundle',
        'cost_price' => $itemAmount,
        'validity' => $validity,
        'description' => $item['description'] ?? $item['label'] ?? ''
    ];
}

// Sort by cost price
usort($filteredBundles, function($a, $b) {
    return $a['cost_price'] <=> $b['cost_price'];
});

$processingTime = microtime(true) - $processingStart;
$totalTime = microtime(true) - $startTime;

error_log('[BUNDLES] [PERF] Processing completed in ' . round($processingTime, 3) . 's');
error_log('[BUNDLES] [PERF] Total execution time: ' . round($totalTime, 3) . 's');
error_log('[BUNDLES] ✓ Returning ' . count($filteredBundles) . ' filtered bundles for network: ' . $network . ', bundle_type: ' . $bundleType . ', biller_code: ' . $foundBillerCode);

jsonResponse(true, 'Bundles fetched successfully', [
    'bundles' => $filteredBundles,
    'biller_code' => $foundBillerCode,
    'network' => $network,
    'bundle_type' => $bundleType,
    'performance' => [
        'total_time_seconds' => round($totalTime, 3),
        'api_call_time_seconds' => round($apiCallTime1 ?? 0, 3),
        'processing_time_seconds' => round($processingTime, 3)
    ]
]);


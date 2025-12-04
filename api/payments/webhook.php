<?php
/**
 * Payment Webhook Handler
 * Handles callbacks from Paystack and Flutterwave
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();

// Get provider from query string or header
$provider = $_GET['provider'] ?? 'paystack';

if ($provider === 'paystack') {
    // Paystack webhook
    $input = file_get_contents('php://input');
    $event = json_decode($input, true);
    
    if (!isset($event['event']) || $event['event'] !== 'charge.success') {
        http_response_code(200);
        echo json_encode(['status' => 'ignored']);
        exit;
    }
    
    $data = $event['data'] ?? [];
    $reference = $data['reference'] ?? '';
    $amount = (float) ($data['amount'] / 100); // Convert from kobo
    
    if (empty($reference)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing reference']);
        exit;
    }
    
    // Extract user ID from reference (format: FUND-{userId}-{timestamp}-{random})
    preg_match('/^FUND-(\d+)-/', $reference, $matches);
    $userId = $matches[1] ?? null;
    
    if (!$userId) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid reference format']);
        exit;
    }
    
    // Check if already processed
    $stmt = $db->prepare("
        SELECT * FROM transactions 
        WHERE description LIKE ? AND status = 'completed'
        LIMIT 1
    ");
    $stmt->execute(["%{$reference}%"]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        http_response_code(200);
        echo json_encode(['status' => 'already_processed']);
        exit;
    }
    
    // Process payment
    $currentBalance = getUserBalance($userId);
    $newBalance = updateUserBalance($userId, $amount, 'add');
    
    createTransaction(
        $userId,
        'deposit',
        $amount,
        null,
        "Account funding via Paystack - Reference: {$reference}",
        'completed'
    );
    
    // Update transaction balance
    $stmt = $db->prepare("
        UPDATE transactions 
        SET balance_before = ?, balance_after = ?
        WHERE user_id = ? AND description LIKE ? AND status = 'completed'
        ORDER BY created_at DESC LIMIT 1
    ");
    $stmt->execute([$currentBalance, $newBalance, $userId, "%{$reference}%"]);
    
    http_response_code(200);
    echo json_encode(['status' => 'success']);
    
} else {
    // Flutterwave webhook
    $input = file_get_contents('php://input');
    $event = json_decode($input, true);
    
    // Log webhook for debugging
    error_log('Flutterwave webhook received: ' . json_encode([
        'event' => $event['event'] ?? 'unknown',
        'has_data' => isset($event['data']),
        'raw_input' => substr($input, 0, 500) // First 500 chars for debugging
    ]));
    
    // Flutterwave sends different event types:
    // - charge.completed (for card payments)
    // - transfer.completed (for bank transfers)
    // - payment.completed (alternative)
    $validEvents = ['charge.completed', 'transfer.completed', 'payment.completed'];
    $eventType = $event['event'] ?? '';
    
    if (!in_array($eventType, $validEvents)) {
        http_response_code(200);
        echo json_encode(['status' => 'ignored', 'event' => $eventType]);
        exit;
    }
    
    $data = $event['data'] ?? [];
    
    // Flutterwave can send tx_ref or reference
    $reference = $data['tx_ref'] ?? $data['reference'] ?? '';
    $amount = (float) ($data['amount'] ?? $data['charged_amount'] ?? 0);
    $status = strtolower($data['status'] ?? '');
    
    // For bank transfers, status might be different
    // Accept: successful, success, completed, sent
    if (!in_array($status, ['successful', 'success', 'completed', 'sent'])) {
        error_log('Flutterwave webhook: Payment not successful. Status: ' . $status . ', Reference: ' . $reference);
        http_response_code(200);
        echo json_encode(['status' => 'ignored', 'reason' => 'not_successful', 'payment_status' => $status]);
        exit;
    }
    
    if (empty($reference)) {
        error_log('Flutterwave webhook: Missing reference. Event: ' . json_encode($event));
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing reference']);
        exit;
    }
    
    // Extract user ID from reference (format: FUND-{userId}-{timestamp}-{random})
    preg_match('/^FUND-(\d+)-/', $reference, $matches);
    $userId = $matches[1] ?? null;
    
    if (!$userId) {
        error_log('Flutterwave webhook: Invalid reference format. Reference: ' . $reference);
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid reference format', 'reference' => $reference]);
        exit;
    }
    
    // Check if already processed
    $stmt = $db->prepare("
        SELECT * FROM transactions 
        WHERE description LIKE ? AND status = 'completed'
        LIMIT 1
    ");
    $stmt->execute(["%{$reference}%"]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        error_log('Flutterwave webhook: Payment already processed. Reference: ' . $reference);
        http_response_code(200);
        echo json_encode(['status' => 'already_processed', 'transaction_id' => $existing['id']]);
        exit;
    }
    
    // Also check for pending transactions that need to be updated
    $stmt = $db->prepare("
        SELECT * FROM transactions 
        WHERE description LIKE ? AND status = 'pending'
        ORDER BY created_at DESC LIMIT 1
    ");
    $stmt->execute(["%{$reference}%"]);
    $pending = $stmt->fetch();
    
    // Process payment
    $currentBalance = getUserBalance($userId);
    $newBalance = updateUserBalance($userId, $amount, 'add');
    
    if ($pending) {
        // Update existing pending transaction
        $stmt = $db->prepare("
            UPDATE transactions 
            SET status = 'completed',
                balance_before = ?,
                balance_after = ?,
                description = ?
            WHERE id = ?
        ");
        $description = "Account funding via Flutterwave - Reference: {$reference}";
        $stmt->execute([$currentBalance, $newBalance, $description, $pending['id']]);
        $transactionId = $pending['id'];
        
        error_log('Flutterwave webhook: Updated pending transaction. Transaction ID: ' . $transactionId . ', Reference: ' . $reference);
    } else {
        // Create new transaction
        $transactionId = createTransaction(
            $userId,
            'deposit',
            $amount,
            null,
            "Account funding via Flutterwave - Reference: {$reference}",
            'completed'
        );
        
        // Update transaction balance
        $stmt = $db->prepare("
            UPDATE transactions 
            SET balance_before = ?, balance_after = ?
            WHERE id = ?
        ");
        $stmt->execute([$currentBalance, $newBalance, $transactionId]);
        
        error_log('Flutterwave webhook: Created new transaction. Transaction ID: ' . $transactionId . ', Reference: ' . $reference . ', Amount: ' . $amount);
    }
    
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'transaction_id' => $transactionId,
        'reference' => $reference,
        'amount' => $amount
    ]);
}


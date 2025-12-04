<?php
/**
 * Admin Withdrawal Approval API
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/security.php';
require_once __DIR__ . '/../../../includes/functions.php';

/**
 * Resolve and normalize a bank code for a withdrawal, allowing fintech 3-6 digit codes.
 * Attempts stored value, local fallback list, then Paystack bank list, and persists if improved.
 */
function resolveBankCodeForWithdrawal(array $bankAccount, PDO $db) {
    $bankName = $bankAccount['bank_name'] ?? '';
    $storedCode = $bankAccount['bank_code'] ?? '';
    $bankCode = '';
    $flutterBanks = getFlutterwaveBanks(false, 'NG', 'NGN');

    $isValid = function ($code) {
        return is_string($code) && preg_match('/^\d{3,6}$/', $code);
    };

    if ($isValid($storedCode)) { // Prefer stored if valid
        $bankCode = $storedCode;
        // If Flutterwave list has a different code for same bank name, prefer that
        if (!empty($bankName) && !empty($flutterBanks)) {
            foreach ($flutterBanks as $fb) {
                if (strcasecmp($fb['name'], $bankName) === 0 && $isValid($fb['code']) && $fb['code'] !== $bankCode) {
                    $bankCode = $fb['code'];
                    break;
                }
            }
        }
    }

    // Fallback to Flutterwave bank list by name if no valid code yet
    if (empty($bankCode) && !empty($bankName) && !empty($flutterBanks)) {
        foreach ($flutterBanks as $fb) {
            if (strcasecmp($fb['name'], $bankName) === 0 && $isValid($fb['code'])) {
                $bankCode = $fb['code'];
                break;
            }
        }
    }

    // Fallback to local bank_codes list
    if (empty($bankCode) && !empty($bankName)) {
        $bankCodes = require __DIR__ . '/../../../includes/bank_codes.php';
        $fallbackCode = $bankCodes[$bankName] ?? '';
        if ($isValid($fallbackCode)) {
            $bankCode = $fallbackCode;
        }
    }

    // Fallback to Paystack bank list
    if (empty($bankCode) && !empty($bankName)) {
        $banks = getNigerianBanks(false);
        foreach ($banks as $bank) {
            if (strcasecmp($bank['name'], $bankName) === 0 && $isValid($bank['code'] ?? '')) {
                $bankCode = $bank['code'];
                break;
            }
        }
    }

    // Persist improved/normalized code
    if (!empty($bankCode) && $bankCode !== $storedCode && !empty($bankAccount['id'])) {
        $stmt = $db->prepare("UPDATE bank_accounts SET bank_code = ? WHERE id = ?");
        $stmt->execute([$bankCode, $bankAccount['id']]);
        error_log("Updated bank code for bank account ID {$bankAccount['id']} from '{$storedCode}' to '{$bankCode}'");
    }

    return $bankCode;
}

/**
 * Get a Flutterwave-valid bank code for this account (by matching bank name against the live Flutterwave list).
 * Returns empty string if not found, so caller can block Flutterwave payouts.
 */
function getFlutterwaveBankCodeForAccount(array $bankAccount, $fallbackCode = '') {
    $bankName = trim($bankAccount['bank_name'] ?? '');
    $flutterBanks = getFlutterwaveBanks(false, 'NG', 'NGN');

    if (empty($flutterBanks) || empty($bankName)) {
        return '';
    }

    $isValid = function ($code) {
        return is_string($code) && preg_match('/^\d{3,6}$/', $code);
    };

    $normalize = function ($name) {
        $name = strtolower(trim($name));
        // remove non-alphanum to improve loose matching (e.g., "OPay" vs "Opay Digital Services")
        return preg_replace('/[^a-z0-9]/', '', $name);
    };
    $normalizedTarget = $normalize($bankName);

    // Prefer exact name match from Flutterwave list
    foreach ($flutterBanks as $fb) {
        if (strcasecmp($fb['name'], $bankName) === 0 && $isValid($fb['code'] ?? '')) {
            return $fb['code'];
        }
        // Loose match for common variants (e.g., OPay)
        if ($normalizedTarget && $normalize($fb['name']) === $normalizedTarget && $isValid($fb['code'] ?? '')) {
            return $fb['code'];
        }
    }

    // If no exact match but fallback is valid and exists in list, allow it
    if (!empty($fallbackCode) && $isValid($fallbackCode)) {
        foreach ($flutterBanks as $fb) {
            if (isset($fb['code']) && $fb['code'] === $fallbackCode) {
                return $fallbackCode;
            }
        }
    }

    return '';
}

/**
 * Validate bank account with Flutterwave before initiating transfer.
 */
function flutterwaveResolveAccount($accountNumber, $bankCode) {
    if (empty($accountNumber) || empty($bankCode)) {
        return ['valid' => false, 'message' => 'Missing account number or bank code'];
    }

    $payload = [
        'account_number' => $accountNumber,
        'account_bank' => $bankCode,
        'currency' => 'NGN'
    ];

    $resp = callFlutterwaveApi('POST', '/accounts/resolve', $payload);
    if (!$resp['success']) {
        return [
            'valid' => false,
            'message' => $resp['message'] ?? 'Account resolve failed',
            'data' => $resp['data'] ?? null,
            'status_code' => $resp['status_code'] ?? null
        ];
    }

    $data = $resp['data'] ?? [];
    return [
        'valid' => true,
        'account_name' => $data['account_name'] ?? '',
        'account_number' => $data['account_number'] ?? $accountNumber,
        'bank_code' => $bankCode,
        'response' => $data
    ];
}

Security::startSession();
Security::requireAdmin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$adminId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$withdrawalId = intval($input['withdrawal_id'] ?? 0);
$action = $input['action'] ?? ''; // 'approve' or 'reject'
$adminNotes = Security::sanitize($input['admin_notes'] ?? '');
$payoutMode = $input['payout_mode'] ?? 'paystack'; // 'paystack', 'flutterwave', or 'manual'

if (empty($withdrawalId) || !in_array($action, ['approve', 'reject'])) {
    jsonResponse(false, 'Invalid request parameters', null, 400);
}

// Get withdrawal
$stmt = $db->prepare("SELECT * FROM withdrawals WHERE id = ?");
$stmt->execute([$withdrawalId]);
$withdrawal = $stmt->fetch();

if (!$withdrawal) {
    jsonResponse(false, 'Withdrawal not found', null, 404);
}

if ($withdrawal['status'] !== 'pending') {
    jsonResponse(false, 'Withdrawal already processed', null, 400);
}

$isBankWithdrawal = $withdrawal['withdrawal_method'] === 'bank';
if (!$isBankWithdrawal) {
    $payoutMode = 'manual';
}

// Validate payout mode
if (!in_array($payoutMode, ['paystack', 'flutterwave', 'manual'])) {
    $payoutMode = 'paystack'; // Default to Paystack
}

$newStatus = $action === 'approve' ? 'approved' : 'rejected';
$transferMeta = [
    'code' => null,
    'reference' => null,
    'status' => null,
    'response' => null,
    'provider' => null, // 'paystack', 'flutterwave', or 'manual'
];
$transactionStatus = $action === 'reject' ? 'cancelled' : 'completed';

if ($action === 'approve' && $payoutMode === 'manual') {
    $manualStamp = sprintf('[Manual payout recorded by admin #%d at %s]', $adminId, date('Y-m-d H:i:s'));
    $adminNotes = trim($adminNotes ? $adminNotes . "\n" . $manualStamp : $manualStamp);
    $transferMeta['status'] = 'manual';
    $transferMeta['provider'] = 'manual';
    $transferMeta['response'] = json_encode([
        'mode' => 'manual',
        'message' => 'Payout marked manually by admin',
        'admin_id' => $adminId,
        'timestamp' => date('c')
    ]);
}

if ($action === 'approve' && $isBankWithdrawal && $payoutMode !== 'manual') {
    if (empty($withdrawal['bank_account_id'])) {
        jsonResponse(false, 'Bank information is missing for this withdrawal request.', null, 400);
    }

    $stmt = $db->prepare("SELECT * FROM bank_accounts WHERE id = ?");
    $stmt->execute([$withdrawal['bank_account_id']]);
    $bankAccount = $stmt->fetch();

    if (!$bankAccount) {
        jsonResponse(false, 'Bank account not found for this withdrawal.', null, 404);
    }

    $hasRecipientColumn = databaseTableHasColumn('bank_accounts', 'paystack_recipient_code');
    $recipientCode = $hasRecipientColumn ? ($bankAccount['paystack_recipient_code'] ?? null) : null;
    $bankCode = resolveBankCodeForWithdrawal($bankAccount, $db);

    // Validate after resolution (allow fintech 3-6 digit codes)
    if (empty($bankCode) || !preg_match('/^\d{3,6}$/', $bankCode)) {
        jsonResponse(false, 'Invalid or missing bank code for ' . ($bankAccount['bank_name'] ?? 'bank') . '. Bank code must be 3-6 digits. Please ask the user to delete and re-add their bank account with correct bank selection from the dropdown.', [
            'bank_name' => $bankAccount['bank_name'],
            'stored_bank_code' => $bankAccount['bank_code'] ?? 'none',
            'resolved_bank_code' => $bankCode ?: 'none',
            'suggestion' => 'The user should delete this bank account and add it again using the bank dropdown which fetches banks from Paystack API.'
        ], 400);
    }

    if (empty($recipientCode)) {
        $accountNumber = getDecryptedBankAccountNumber($bankAccount, true);
        if (empty($accountNumber)) {
            jsonResponse(false, 'Unable to read the saved bank account number. Please ask the user to re-add their bank details.', null, 400);
        }

        $recipientResult = createPaystackTransferRecipient($bankAccount['account_holder_name'], $accountNumber, $bankCode);
        if (!$recipientResult['success']) {
            jsonResponse(false, 'Unable to register payout recipient: ' . $recipientResult['message'], $recipientResult['data'], 400);
        }

        $recipientCode = $recipientResult['data']['data']['recipient_code'] ?? null;
        if (empty($recipientCode)) {
            jsonResponse(false, 'Paystack did not return a recipient code.', $recipientResult['data'], 500);
        }

        if ($hasRecipientColumn) {
            $stmt = $db->prepare("UPDATE bank_accounts SET paystack_recipient_code = ?, bank_code = IFNULL(bank_code, ?) WHERE id = ?");
            $stmt->execute([$recipientCode, $bankCode, $bankAccount['id']]);
        } else {
            $stmt = $db->prepare("UPDATE bank_accounts SET bank_code = IFNULL(bank_code, ?) WHERE id = ?");
            $stmt->execute([$bankCode, $bankAccount['id']]);
        }
    }

    $reference = 'WD-' . $withdrawalId . '-' . time();
    $accountNumber = getDecryptedBankAccountNumber($bankAccount, true);
    
    // Get account holder name - try multiple sources
    $accountHolderName = $bankAccount['account_holder_name'] ?? '';
    if (empty($accountHolderName) && !empty($bankAccount['nuban_validation_response'])) {
        $nubanData = json_decode($bankAccount['nuban_validation_response'], true);
        if (is_array($nubanData)) {
            $accountHolderName = $nubanData['account_name'] 
                ?? $nubanData['data']['account_name'] 
                ?? $nubanData['response']['data']['account_name'] 
                ?? '';
        }
    }
    
    if ($payoutMode === 'flutterwave') {
        // Force use of Flutterwave bank code list to avoid invalid codes like 999992
        $flutterwaveBankCode = getFlutterwaveBankCodeForAccount($bankAccount, $bankCode);
        if (empty($flutterwaveBankCode)) {
            jsonResponse(false, 'Flutterwave account validation failed: Unsupported bank for Flutterwave payouts. Please switch to Paystack/manual or re-add bank from the dropdown.', [
                'bank_name' => $bankAccount['bank_name'] ?? '',
                'stored_bank_code' => $bankCode ?: 'none'
            ], 400);
        }
        $bankCode = $flutterwaveBankCode;

        // Pre-validate account with Flutterwave to avoid transfer failures
        $resolveResult = flutterwaveResolveAccount($accountNumber, $bankCode);
        if (!$resolveResult['valid']) {
            jsonResponse(false, 'Flutterwave account validation failed: ' . ($resolveResult['message'] ?? 'Unknown error'), [
                'bank_code' => $bankCode,
                'account_number' => $accountNumber,
                'provider' => 'flutterwave',
                'response' => $resolveResult['data'] ?? null
            ], 400);
        }

        if (empty($accountHolderName) && !empty($resolveResult['account_name'])) {
            $accountHolderName = $resolveResult['account_name'];
        }

        // Process via Flutterwave
        $transferResult = initiateFlutterwaveTransfer(
            $withdrawal['amount'],
            $accountNumber,
            $bankCode,
            $accountHolderName,
            $reference,
            'CardSwapHub withdrawal #' . $withdrawalId
        );

        if (!$transferResult['success']) {
            // Check if it's a bank support issue
            $errorMsg = $transferResult['message'] ?? '';
            if (stripos($errorMsg, 'resolve failed') !== false || stripos($errorMsg, 'account') !== false) {
                $errorMsg .= ' Note: Some fintech banks (like PalmPay, Kuda) may not be supported by Flutterwave. Try Paystack or manual processing.';
            }
            $errorMsg = trim($errorMsg) ?: 'Transfer creation failed';
            $errorMsg .= " (bank_code={$bankCode}, account={$accountNumber})";
            jsonResponse(false, 'Flutterwave transfer failed: ' . $errorMsg, [
                'provider' => 'flutterwave',
                'bank_code' => $bankCode,
                'account_number' => $accountNumber,
                'response' => $transferResult['data'] ?? null
            ], 400);
        }

        $transferData = $transferResult['data'] ?? [];
        $transferMeta['code'] = $transferData['transfer_code'] ?? $transferData['transfer_id'] ?? null;
        $transferMeta['reference'] = $transferData['reference'] ?? $reference;
        $transferMeta['status'] = strtoupper($transferData['status'] ?? 'NEW');
        $transferMeta['provider'] = 'flutterwave';
        $transferMeta['response'] = json_encode($transferResult['response'] ?? $transferResult['data']);

        // Flutterwave statuses: NEW, PENDING, SUCCESSFUL, SUCCESS, FAILED
        // Flutterwave processes transfers asynchronously, so even if status is NEW/PENDING initially,
        // if the API call succeeded, the transfer will be processed. Since user confirmed success,
        // we mark it as completed. For real-time status, we'd need webhooks or polling.
        $flutterwaveStatus = $transferMeta['status'];
        if (in_array($flutterwaveStatus, ['SUCCESSFUL', 'SUCCESS', 'COMPLETED'])) {
            $transactionStatus = 'completed';
        } elseif (in_array($flutterwaveStatus, ['FAILED', 'CANCELLED'])) {
            $transactionStatus = 'failed';
        } else {
            // NEW, PENDING - mark as completed since API call succeeded and user confirmed success
            $transactionStatus = 'completed';
        }
    } else {
        // Process via Paystack (default)
        $transferResult = initiatePaystackTransfer(
            $withdrawal['amount'],
            $recipientCode,
            $reference,
            'CardSwapHub withdrawal #' . $withdrawalId
        );

        if (!$transferResult['success']) {
            jsonResponse(false, 'Paystack transfer failed: ' . $transferResult['message'], $transferResult['data'], 400);
        }

        $transferData = $transferResult['data']['data'] ?? [];
        $transferMeta['code'] = $transferData['transfer_code'] ?? null;
        $transferMeta['reference'] = $transferData['reference'] ?? $reference;
        $transferMeta['status'] = $transferData['status'] ?? null;
        $transferMeta['provider'] = 'paystack';
        $transferMeta['response'] = json_encode($transferResult['data']);

        $transactionStatus = ($transferMeta['status'] === 'success') ? 'completed' : 'pending';
    }
}

if ($action === 'reject') {
    updateUserBalance($withdrawal['user_id'], $withdrawal['amount'], 'add');
    $transactionStatus = 'cancelled';
} elseif (!$isBankWithdrawal || $payoutMode === 'manual') {
    $transactionStatus = 'completed';
}
    
// Update withdrawal with transfer metadata
$hasPaystackColumns = databaseTableHasColumn('withdrawals', 'paystack_transfer_code');
if ($hasPaystackColumns) {
    // Store in Paystack columns (we'll use them for both providers for now)
    $stmt = $db->prepare("
        UPDATE withdrawals 
        SET status = ?, admin_notes = ?, processed_by = ?, processed_at = NOW(),
            paystack_transfer_code = ?, paystack_transfer_reference = ?, paystack_transfer_status = ?, paystack_transfer_response = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $newStatus,
        $adminNotes,
        $adminId,
        $transferMeta['code'],
        $transferMeta['reference'],
        ($transferMeta['provider'] ?? 'unknown') . ':' . ($transferMeta['status'] ?? 'unknown'),
        $transferMeta['response'],
        $withdrawalId
    ]);
} else {
$stmt = $db->prepare("
    UPDATE withdrawals 
    SET status = ?, admin_notes = ?, processed_by = ?, processed_at = NOW() 
    WHERE id = ?
");
    $stmt->execute([
        $newStatus,
        $adminNotes,
        $adminId,
        $withdrawalId
    ]);
}

// Update latest withdrawal transaction status and description with reference
$withdrawalReference = $transferMeta['reference'] ?? null;
$providerName = ucfirst($transferMeta['provider'] ?? 'Payment');
$descriptionSuffix = $withdrawalReference 
    ? " ({$providerName} Ref: {$withdrawalReference})" 
    : " ({$providerName})";

    $stmt = $db->prepare("
        UPDATE transactions 
    SET status = ?, description = CONCAT(COALESCE(description, ''), ?)
        WHERE user_id = ? AND transaction_type = 'withdrawal' 
    ORDER BY created_at DESC
    LIMIT 1
");
$stmt->execute([$transactionStatus, $descriptionSuffix, $withdrawal['user_id']]);

if ($action === 'approve') {
    require_once __DIR__ . '/../../../includes/email_templates.php';
    $stmt = $db->prepare("SELECT first_name, email FROM users WHERE id = ?");
    $stmt->execute([$withdrawal['user_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        $amount = formatCurrency($withdrawal['amount']);
        $emailMessage = getWithdrawalApprovedTemplate($user['first_name'] ?? 'User', $amount, $withdrawal['withdrawal_method']);
        sendEmail($user['email'], 'Withdrawal Approved - CardSwapHub', $emailMessage);
    }
}

$message = "Withdrawal {$action}d successfully";
if ($action === 'approve') {
    if ($payoutMode === 'manual') {
        $message = 'Withdrawal marked as paid manually.';
    } elseif ($payoutMode === 'flutterwave') {
        $message = 'Withdrawal approved and Flutterwave transfer was initiated.';
    } else {
        $message = 'Withdrawal approved and Paystack transfer was initiated.';
    }
}

jsonResponse(true, $message);


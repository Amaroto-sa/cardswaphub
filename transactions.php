<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::requireLogin();

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Get filter parameters
$type = $_GET['type'] ?? '';
$status = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query with withdrawal references (if columns exist)
$hasTransferColumns = databaseTableHasColumn('withdrawals', 'paystack_transfer_reference');
if ($hasTransferColumns) {
    $query = "SELECT t.*, 
                     w.paystack_transfer_reference as transfer_reference,
                     w.paystack_transfer_status as transfer_status
              FROM transactions t
              LEFT JOIN withdrawals w ON t.user_id = w.user_id 
                  AND t.transaction_type = 'withdrawal' 
                  AND t.amount = w.amount 
                  AND ABS(TIMESTAMPDIFF(SECOND, t.created_at, w.created_at)) < 10
              WHERE t.user_id = ?";
} else {
    $query = "SELECT t.*, 
                     NULL as transfer_reference,
                     NULL as transfer_status
              FROM transactions t
              WHERE t.user_id = ?";
}
$params = [$userId];

if (!empty($type)) {
    $query .= " AND t.transaction_type = ?";
    $params[] = $type;
}

if (!empty($status)) {
    $query .= " AND t.status = ?";
    $params[] = $status;
}

$query .= " ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Fetch gift card details for redemption transactions
foreach ($transactions as &$transaction) {
    if ($transaction['transaction_type'] === 'redemption' && $transaction['gift_card_id']) {
        $stmt = $db->prepare("
            SELECT gc.*, 
                   COALESCE(gct.name, gc.custom_card_name, 'Custom Card') as gift_card_type_name,
                   COALESCE(gc.currency, gc.custom_currency, 'USD') as display_currency
            FROM gift_cards gc
            LEFT JOIN gift_card_types gct ON gc.gift_card_type_id = gct.id
            WHERE gc.id = ?
        ");
        $stmt->execute([$transaction['gift_card_id']]);
        $giftCard = $stmt->fetch();
        
        if ($giftCard) {
            // Get currency symbol
            $stmt = $db->prepare("SELECT symbol FROM supported_currencies WHERE code = ? LIMIT 1");
            $stmt->execute([$giftCard['display_currency'] ?? 'USD']);
            $currencyData = $stmt->fetch();
            $currencySymbol = $currencyData['symbol'] ?? ($giftCard['display_currency'] ?? 'USD');
            
            $transaction['gift_card_details'] = [
                'type_name' => $giftCard['gift_card_type_name'],
                'original_amount' => $giftCard['custom_card_name'] ? $giftCard['custom_original_amount'] : $giftCard['original_amount'],
                'currency' => $giftCard['display_currency'],
                'currency_symbol' => $currencySymbol,
                'calculated_amount' => $giftCard['calculated_amount'],
                'card_code' => $giftCard['card_code'],
                'card_image' => $giftCard['card_image'],
                'is_custom' => !empty($giftCard['custom_card_name'])
            ];
        }
    }
}
unset($transaction);

// Get total count for pagination
$countQuery = "SELECT COUNT(*) as total FROM transactions t WHERE t.user_id = ?";
$countParams = [$userId];

if (!empty($type)) {
    $countQuery .= " AND t.transaction_type = ?";
    $countParams[] = $type;
}

if (!empty($status)) {
    $countQuery .= " AND t.status = ?";
    $countParams[] = $status;
}

$stmt = $db->prepare($countQuery);
$stmt->execute($countParams);
$total = $stmt->fetch()['total'];
$totalPages = ceil($total / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1E40AF;
            --primary-light: #3B82F6;
            --accent: #10B981;
            --dark: #111827;
            --light: #F9FAFB;
            --card-bg: #FFFFFF;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #F8FAFC 0%, #E2E8F0 100%);
            min-height: 100vh;
            color: #1F2937;
        }

        .fintech-gradient {
            background: linear-gradient(135deg, #1E40AF 0%, #3B82F6 100%);
        }

        .accent-gradient {
            background: linear-gradient(135deg, #10B981 0%, #34D399 100%);
        }

        .card-shadow {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .hover-lift {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-completed {
            background-color: #D1FAE5;
            color: #065F46;
            border: 1px solid #A7F3D0;
        }

        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
            border: 1px solid #FDE68A;
        }

        .status-failed {
            background-color: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        .status-cancelled {
            background-color: #F3F4F6;
            color: #374151;
            border: 1px solid #D1D5DB;
        }

        .transaction-item {
            transition: all 0.3s ease;
            border-bottom: 1px solid #F3F4F6;
            cursor: pointer;
        }

        .transaction-item:hover {
            background: #F9FAFB;
        }

        .select-style {
            background: white;
            border: 2px solid #E5E7EB;
            color: #1F2937;
            transition: all 0.3s ease;
        }

        .select-style:focus {
            outline: none;
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .pagination-btn {
            background: white;
            border: 2px solid #E5E7EB;
            color: #1F2937;
            transition: all 0.3s ease;
        }

        .pagination-btn:hover {
            background: #EFF6FF;
            border-color: #3B82F6;
        }

        .pagination-active {
            background: linear-gradient(135deg, #1E40AF 0%, #3B82F6 100%);
            border-color: transparent;
            color: white;
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 1rem;
        }

        .modal-content {
            background: white;
            border-radius: 1.5rem;
            width: 100%;
            max-width: 400px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(20px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 50%;
            background: #F3F4F6;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: #E5E7EB;
        }

        .receipt-header {
            background: linear-gradient(135deg, #1E40AF 0%, #3B82F6 100%);
            color: white;
            padding: 2rem 1.5rem 1.5rem;
            border-radius: 1.5rem 1.5rem 0 0;
            text-align: center;
            position: relative;
        }

        .receipt-body {
            padding: 1.5rem;
        }

        .receipt-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #F3F4F6;
        }

        .receipt-item:last-child {
            border-bottom: none;
        }

        .receipt-label {
            color: #6B7280;
            font-weight: 500;
        }

        .receipt-value {
            color: #1F2937;
            font-weight: 600;
            text-align: right;
        }

        .amount-large {
            font-size: 2rem;
            font-weight: 700;
            margin: 1rem 0;
        }

        .type-badge {
            padding: 0.5rem 1rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
            margin: 0.5rem 0;
        }

        .type-deposit {
            background: #D1FAE5;
            color: #065F46;
        }

        .type-withdrawal {
            background: #FEE2E2;
            color: #991B1B;
        }

        .type-redemption {
            background: #DBEAFE;
            color: #1E40AF;
        }

        .type-bill {
            background: #EDE9FE;
            color: #5B21B6;
        }

        .mobile-only {
            display: block;
        }

        .desktop-only {
            display: none;
        }

        @media (min-width: 768px) {
            .mobile-only {
                display: none;
            }
            .desktop-only {
                display: block;
            }
            .modal-content {
                max-width: 500px;
            }
        }
    </style>
</head>
<body class="text-gray-800">
    <!-- Header/Navigation -->
    <header class="fintech-gradient text-white">
        <div class="max-w-7xl mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <a href="dashboard.php" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center hover:bg-white/30 transition-colors">
                        <i class="fas fa-arrow-left text-white"></i>
                    </a>
            <div>
                        <h1 class="text-xl font-bold">Transaction History</h1>
                        <p class="text-blue-100 text-sm">Track all your transactions</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <button id="notificationBell" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center hover:bg-white/30 transition-colors relative">
                            <i class="fas fa-bell"></i>
                            <span id="notificationBadge" class="hidden absolute -top-1 -right-1 w-5 h-5 bg-red-500 rounded-full flex items-center justify-center text-white text-xs font-bold">0</span>
                        </button>
                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-2xl z-50 border border-gray-200" style="max-height: 400px; overflow-y: auto;">
                            <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                                <h3 class="font-bold text-gray-800">Notifications</h3>
                                <button onclick="markAllNotificationsRead()" class="text-blue-600 text-sm hover:text-blue-700">Mark all read</button>
                            </div>
                            <div id="notificationList" class="divide-y divide-gray-100">
                                <div class="p-4 text-center text-gray-500">
                                    <i class="fas fa-spinner fa-spin mb-2"></i>
                                    <p>Loading...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a href="profile.php" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center hover:bg-white/30 transition-colors">
                        <i class="fas fa-user"></i>
                    </a>
            </div>
            </div>
        </div>
    </header>
        
    <main class="max-w-7xl mx-auto px-4 py-6 -mt-6 relative z-10">
        <!-- Stats Summary -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl p-4 text-center card-shadow">
                <p class="text-xl font-bold text-gray-800"><?php echo $total; ?></p>
                <p class="text-gray-600 text-sm">Total</p>
            </div>
            <div class="bg-white rounded-xl p-4 text-center card-shadow">
                <p class="text-xl font-bold text-gray-800">
                    <?php 
                        $completedCount = 0;
                        foreach($transactions as $t) {
                            if($t['status'] === 'completed') $completedCount++;
                        }
                        echo $completedCount;
                    ?>
                </p>
                <p class="text-gray-600 text-sm">Completed</p>
            </div>
            <div class="bg-white rounded-xl p-4 text-center card-shadow">
                <p class="text-xl font-bold text-gray-800">
                    <?php 
                        $pendingCount = 0;
                        foreach($transactions as $t) {
                            if($t['status'] === 'pending') $pendingCount++;
                        }
                        echo $pendingCount;
                    ?>
                </p>
                <p class="text-gray-600 text-sm">Pending</p>
            </div>
            <div class="bg-white rounded-xl p-4 text-center card-shadow">
                <p class="text-xl font-bold text-gray-800">
                    <?php 
                        $failedCount = 0;
                        foreach($transactions as $t) {
                            if($t['status'] === 'failed') $failedCount++;
                        }
                        echo $failedCount;
                    ?>
                </p>
                <p class="text-gray-600 text-sm">Failed</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl p-4 card-shadow mb-6">
            <div class="flex flex-col md:flex-row gap-4">
                <select id="typeFilter" class="select-style px-4 py-3 rounded-lg flex-1">
                    <option value="">All Types</option>
                    <option value="deposit" <?php echo $type === 'deposit' ? 'selected' : ''; ?>>Deposit</option>
                    <option value="redemption" <?php echo $type === 'redemption' ? 'selected' : ''; ?>>Redemption</option>
                    <option value="withdrawal" <?php echo $type === 'withdrawal' ? 'selected' : ''; ?>>Withdrawal</option>
                    <option value="bill_payment" <?php echo $type === 'bill_payment' ? 'selected' : ''; ?>>Bill Payment</option>
                    <option value="adjustment" <?php echo $type === 'adjustment' ? 'selected' : ''; ?>>Adjustment</option>
                    <option value="reward" <?php echo $type === 'reward' ? 'selected' : ''; ?>>Reward</option>
                </select>
                <select id="statusFilter" class="select-style px-4 py-3 rounded-lg flex-1">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                    <option value="cancelled" <?php echo $status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
        </div>

        <!-- Mobile Transactions List -->
        <div class="mobile-only">
            <div class="bg-white rounded-xl card-shadow overflow-hidden">
                <?php if (empty($transactions)): ?>
                    <div class="text-center py-12 px-4">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-exchange-alt text-gray-400 text-xl"></i>
                        </div>
                        <p class="text-gray-600 text-lg mb-2">No transactions found</p>
                        <p class="text-gray-500 text-sm">Your transaction history will appear here</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($transactions as $transaction): ?>
                        <div class="transaction-item p-4" onclick="showReceipt(<?php echo htmlspecialchars(json_encode($transaction, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>)">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-xl <?php 
                                        echo $transaction['transaction_type'] === 'deposit' ? 'bg-green-100' : 
                                            ($transaction['transaction_type'] === 'redemption' ? 'bg-green-100' : 
                                            ($transaction['transaction_type'] === 'withdrawal' ? 'bg-blue-100' : 
                                            ($transaction['transaction_type'] === 'bill_payment' ? 'bg-purple-100' :
                                            ($transaction['transaction_type'] === 'reward' ? 'bg-purple-100' : 'bg-gray-100'))));
                                    ?> flex items-center justify-center mr-3">
                                        <i class="fas <?php 
                                            echo $transaction['transaction_type'] === 'deposit' ? 'fa-arrow-down text-green-600' : 
                                                ($transaction['transaction_type'] === 'redemption' ? 'fa-gift text-green-600' : 
                                                ($transaction['transaction_type'] === 'withdrawal' ? 'fa-arrow-up text-blue-600' : 
                                                ($transaction['transaction_type'] === 'bill_payment' ? 'fa-receipt text-purple-600' :
                                                ($transaction['transaction_type'] === 'reward' ? 'fa-star text-purple-600' : 'fa-adjust text-gray-600'))));
                                        ?>"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-800">
                                            <?php echo $transaction['transaction_type'] === 'bill_payment' ? 'Bill Payment' : ucfirst(str_replace('_', ' ', $transaction['transaction_type'])); ?>
                                        </p>
                                        <p class="text-gray-500 text-sm"><?php echo formatDate($transaction['created_at']); ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold <?php 
                                        echo $transaction['transaction_type'] === 'deposit' || $transaction['transaction_type'] === 'redemption' || $transaction['transaction_type'] === 'reward' 
                                            ? 'text-green-600' : 
                                            ($transaction['transaction_type'] === 'bill_payment' ? 'text-purple-600' : 'text-red-600');
                                    ?>">
                                        <?php echo ($transaction['transaction_type'] === 'deposit' || $transaction['transaction_type'] === 'redemption' || $transaction['transaction_type'] === 'reward') ? '+' : '-'; ?>
                                        <?php echo formatCurrency($transaction['amount']); ?>
                                    </p>
                                    <span class="status-badge <?php 
                                        echo $transaction['status'] === 'completed' ? 'status-completed' : 
                                            ($transaction['status'] === 'pending' ? 'status-pending' : 
                                            ($transaction['status'] === 'failed' ? 'status-failed' : 'status-cancelled'));
                                    ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </div>
                            </div>
                            <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($transaction['description'] ?? '-'); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Desktop Transactions Table -->
        <div class="desktop-only">
            <div class="bg-white rounded-2xl card-shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Transaction</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Balance</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                        <tbody class="divide-y divide-gray-200">
                        <?php if (empty($transactions)): ?>
                            <tr>
                                    <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                            <i class="fas fa-exchange-alt text-gray-400 text-xl"></i>
                                        </div>
                                            <p class="text-gray-600 text-lg mb-2">No transactions found</p>
                                        <p class="text-gray-500 text-sm">Your transaction history will appear here</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $transaction): ?>
                                    <tr class="transaction-item" onclick="showReceipt(<?php echo htmlspecialchars(json_encode($transaction, JSON_HEX_APOS | JSON_HEX_QUOT)); ?>)">
                                        <td class="px-6 py-4">
                                        <div class="flex items-center">
                                                <div class="w-10 h-10 rounded-xl <?php 
                                                    echo $transaction['transaction_type'] === 'deposit' ? 'bg-green-100' : 
                                                        ($transaction['transaction_type'] === 'redemption' ? 'bg-green-100' : 
                                                        ($transaction['transaction_type'] === 'withdrawal' ? 'bg-blue-100' : 
                                                        ($transaction['transaction_type'] === 'bill_payment' ? 'bg-purple-100' :
                                                        ($transaction['transaction_type'] === 'reward' ? 'bg-purple-100' : 'bg-gray-100'))));
                                            ?> flex items-center justify-center mr-3">
                                                <i class="fas <?php 
                                                        echo $transaction['transaction_type'] === 'deposit' ? 'fa-arrow-down text-green-600' : 
                                                            ($transaction['transaction_type'] === 'redemption' ? 'fa-gift text-green-600' : 
                                                            ($transaction['transaction_type'] === 'withdrawal' ? 'fa-arrow-up text-blue-600' : 
                                                            ($transaction['transaction_type'] === 'bill_payment' ? 'fa-receipt text-purple-600' :
                                                            ($transaction['transaction_type'] === 'reward' ? 'fa-star text-purple-600' : 'fa-adjust text-gray-600'))));
                                                    ?>"></i>
                                                </div>
                                                <div>
                                                    <p class="font-semibold text-gray-800">
                                                        <?php echo $transaction['transaction_type'] === 'bill_payment' ? 'Bill Payment' : ucfirst(str_replace('_', ' ', $transaction['transaction_type'])); ?>
                                                    </p>
                                                    <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($transaction['description'] ?? '-'); ?></p>
                                                </div>
                                        </div>
                                    </td>
                                        <td class="px-6 py-4">
                                            <span class="font-semibold <?php 
                                                echo $transaction['transaction_type'] === 'deposit' || $transaction['transaction_type'] === 'redemption' || $transaction['transaction_type'] === 'reward' 
                                                    ? 'text-green-600' : 
                                                    ($transaction['transaction_type'] === 'bill_payment' ? 'text-purple-600' : 'text-red-600');
                                            ?>">
                                                <?php echo ($transaction['transaction_type'] === 'deposit' || $transaction['transaction_type'] === 'redemption' || $transaction['transaction_type'] === 'reward') ? '+' : '-'; ?>
                                            <?php echo formatCurrency($transaction['amount']); ?>
                                        </span>
                                    </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-gray-600">
                                                <div>Before: <?php echo formatCurrency($transaction['balance_before']); ?></div>
                                                <div class="font-semibold">After: <?php echo formatCurrency($transaction['balance_after']); ?></div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                        <span class="status-badge <?php 
                                            echo $transaction['status'] === 'completed' ? 'status-completed' : 
                                                ($transaction['status'] === 'pending' ? 'status-pending' : 
                                                ($transaction['status'] === 'failed' ? 'status-failed' : 'status-cancelled'));
                                        ?>">
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </span>
                                    </td>
                                        <td class="px-6 py-4 text-sm text-gray-600"><?php echo formatDate($transaction['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="mt-6 flex justify-center gap-2">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&type=<?php echo $type; ?>&status=<?php echo $status; ?>" 
                       class="pagination-btn px-4 py-2 rounded-lg flex items-center">
                        <i class="fas fa-chevron-left mr-2"></i> Previous
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&type=<?php echo $type; ?>&status=<?php echo $status; ?>" 
                       class="px-4 py-2 rounded-lg <?php echo $i === $page ? 'pagination-active text-white' : 'pagination-btn'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&type=<?php echo $type; ?>&status=<?php echo $status; ?>" 
                       class="pagination-btn px-4 py-2 rounded-lg flex items-center">
                        Next <i class="fas fa-chevron-right ml-2"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Receipt Modal -->
    <div id="receiptModal" class="modal-overlay hidden">
        <div class="modal-content">
            <button class="modal-close" onclick="closeReceipt()">
                <i class="fas fa-times text-gray-600"></i>
            </button>
            
            <div class="receipt-header">
                <div class="flex items-center justify-center mb-4">
                    <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center">
                        <div class="w-12 h-12 bg-white rounded-xl flex items-center justify-center">
                            <i class="fas fa-exchange-alt text-blue-600 text-2xl"></i>
                        </div>
                    </div>
                </div>
                <h2 class="text-xl font-bold">CardSwapHub</h2>
                <p class="text-blue-100 text-sm mt-1">Transaction Receipt</p>
                <p class="text-blue-100 mt-1" id="receiptTransactionId"></p>
            </div>
            
            <div class="receipt-body">
                <div class="text-center mb-6">
                    <div id="receiptTypeBadge" class="type-badge inline-block"></div>
                    <div id="receiptAmount" class="amount-large"></div>
                    <div id="receiptStatus" class="status-badge inline-block"></div>
                </div>
                
                <div class="space-y-3">
                    <div class="receipt-item">
                        <span class="receipt-label">Description</span>
                        <span class="receipt-value" id="receiptDescription"></span>
                    </div>
                    <div class="receipt-item">
                        <span class="receipt-label">Transaction Type</span>
                        <span class="receipt-value" id="receiptTransactionType"></span>
                    </div>
                    <div class="receipt-item">
                        <span class="receipt-label">Balance Before</span>
                        <span class="receipt-value" id="receiptBalanceBefore"></span>
                    </div>
                    <div class="receipt-item">
                        <span class="receipt-label">Balance After</span>
                        <span class="receipt-value" id="receiptBalanceAfter"></span>
                    </div>
                    <div class="receipt-item">
                        <span class="receipt-label">Date & Time</span>
                        <span class="receipt-value" id="receiptDate"></span>
                    </div>
                    <div class="receipt-item" id="receiptReferenceContainer" style="display: none;">
                        <span class="receipt-label">Reference</span>
                        <span class="receipt-value font-mono text-sm" id="receiptReference"></span>
                    </div>
                    
                    <!-- Gift Card Details (for redemption transactions) -->
                    <div id="receiptGiftCardContainer" style="display: none;">
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <h3 class="font-bold text-gray-800 mb-3">Gift Card Details</h3>
                            <div class="space-y-3">
                                <div class="receipt-item">
                                    <span class="receipt-label">Card Type</span>
                                    <span class="receipt-value" id="receiptCardType"></span>
                                </div>
                                <div class="receipt-item">
                                    <span class="receipt-label">Original Amount</span>
                                    <span class="receipt-value" id="receiptOriginalAmount"></span>
                                </div>
                                <div class="receipt-item">
                                    <span class="receipt-label">Payout Amount</span>
                                    <span class="receipt-value font-bold text-green-600" id="receiptPayoutAmount"></span>
                                </div>
                                <div class="receipt-item" id="receiptCardCodeContainer" style="display: none;">
                                    <span class="receipt-label">Card Code</span>
                                    <span class="receipt-value font-mono text-sm" id="receiptCardCode"></span>
                                </div>
                                <div class="receipt-item" id="receiptCardImageContainer" style="display: none;">
                                    <span class="receipt-label">Card Image</span>
                                    <div class="mt-2">
                                        <img id="receiptCardImage" src="" alt="Gift Card" class="max-w-full h-auto rounded-lg border border-gray-200 cursor-pointer" onclick="window.open(this.src, '_blank')">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
    </div>
    
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <div class="flex justify-between items-center">
                        <button onclick="closeReceipt()" class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50 transition-colors">
                            Close
                        </button>
                        <button onclick="printReceipt()" class="px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors flex items-center">
                            <i class="fas fa-print mr-2"></i> Print
                        </button>
                    </div>
                </div>
        </div>
        </div>
    </div>

    <script>
        // Filter functionality
        document.getElementById('typeFilter').addEventListener('change', function() {
            const type = this.value;
            const status = document.getElementById('statusFilter').value;
            window.location.href = `?type=${type}&status=${status}`;
        });
        
        document.getElementById('statusFilter').addEventListener('change', function() {
            const status = this.value;
            const type = document.getElementById('typeFilter').value;
            window.location.href = `?type=${type}&status=${status}`;
        });

        // Receipt modal functionality
        function showReceipt(transaction) {
            const modal = document.getElementById('receiptModal');
            const type = transaction.transaction_type;
            const status = transaction.status;
            
            // Set transaction ID
            document.getElementById('receiptTransactionId').textContent = 
                `#${String(transaction.id).padStart(8, '0')}`;
            
            // Set type badge
            const typeBadge = document.getElementById('receiptTypeBadge');
            const typeText = type === 'bill_payment' ? 'Bill Payment' : 
                            type.charAt(0).toUpperCase() + type.slice(1).replace('_', ' ');
            
            typeBadge.textContent = typeText;
            typeBadge.className = 'type-badge inline-block ';
            typeBadge.classList.add(
                type === 'deposit' || type === 'redemption' ? 'type-deposit' :
                type === 'withdrawal' ? 'type-withdrawal' :
                type === 'bill_payment' ? 'type-bill' : 'type-deposit'
            );
            
            // Set amount
            const amountEl = document.getElementById('receiptAmount');
            const sign = (type === 'deposit' || type === 'redemption' || type === 'reward') ? '+' : '-';
            amountEl.textContent = `${sign} ${formatCurrency(transaction.amount)}`;
            amountEl.className = 'amount-large ' + (
                type === 'deposit' || type === 'redemption' || type === 'reward' ? 'text-green-600' :
                type === 'bill_payment' ? 'text-purple-600' : 'text-red-600'
            );
            
            // Set status
            const statusEl = document.getElementById('receiptStatus');
            statusEl.textContent = status.charAt(0).toUpperCase() + status.slice(1);
            statusEl.className = 'status-badge inline-block ';
            statusEl.classList.add(
                status === 'completed' ? 'status-completed' :
                status === 'pending' ? 'status-pending' :
                status === 'failed' ? 'status-failed' : 'status-cancelled'
            );
            
            // Set other details
            document.getElementById('receiptDescription').textContent = transaction.description || '-';
            document.getElementById('receiptTransactionType').textContent = typeText;
            document.getElementById('receiptBalanceBefore').textContent = formatCurrency(transaction.balance_before);
            document.getElementById('receiptBalanceAfter').textContent = formatCurrency(transaction.balance_after);
            document.getElementById('receiptDate').textContent = new Date(transaction.created_at).toLocaleString();
            
            // Set reference if available
            const refContainer = document.getElementById('receiptReferenceContainer');
            const refEl = document.getElementById('receiptReference');
            if (transaction.transfer_reference) {
                refContainer.style.display = 'flex';
                refEl.textContent = transaction.transfer_reference;
            } else {
                refContainer.style.display = 'none';
            }
            
            // Set gift card details if redemption transaction
            const giftCardContainer = document.getElementById('receiptGiftCardContainer');
            if (type === 'redemption' && transaction.gift_card_details) {
                const gc = transaction.gift_card_details;
                giftCardContainer.style.display = 'block';
                document.getElementById('receiptCardType').textContent = gc.type_name || 'N/A';
                document.getElementById('receiptOriginalAmount').textContent = 
                    (gc.currency_symbol || gc.currency || '$') + ' ' + parseFloat(gc.original_amount || 0).toFixed(2) + 
                    (gc.currency ? ' (' + gc.currency + ')' : '');
                document.getElementById('receiptPayoutAmount').textContent = formatCurrency(gc.calculated_amount || 0);
                
                // Card code
                const cardCodeContainer = document.getElementById('receiptCardCodeContainer');
                if (gc.card_code) {
                    cardCodeContainer.style.display = 'flex';
                    document.getElementById('receiptCardCode').textContent = gc.card_code;
                } else {
                    cardCodeContainer.style.display = 'none';
                }
                
                // Card image
                const cardImageContainer = document.getElementById('receiptCardImageContainer');
                if (gc.card_image) {
                    cardImageContainer.style.display = 'block';
                    document.getElementById('receiptCardImage').src = '/cardswaphubs/uploads/' + gc.card_image;
                } else {
                    cardImageContainer.style.display = 'none';
                }
            } else {
                giftCardContainer.style.display = 'none';
            }
            
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeReceipt() {
            const modal = document.getElementById('receiptModal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        function printReceipt() {
            // In a real app, you might want to generate a proper printable receipt
            window.print();
        }

        // Close modal when clicking outside
        document.getElementById('receiptModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReceipt();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeReceipt();
            }
        });

        // Helper function to format currency (assuming PHP formatCurrency is similar)
        function formatCurrency(amount) {
            return '₦' + parseFloat(amount).toLocaleString('en-NG', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // Notification functionality
        let notificationDropdownOpen = false;
        
        document.getElementById('notificationBell').addEventListener('click', function(e) {
            e.stopPropagation();
            notificationDropdownOpen = !notificationDropdownOpen;
            const dropdown = document.getElementById('notificationDropdown');
            if (notificationDropdownOpen) {
                dropdown.classList.remove('hidden');
                loadNotifications();
            } else {
                dropdown.classList.add('hidden');
            }
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#notificationBell') && !e.target.closest('#notificationDropdown')) {
                document.getElementById('notificationDropdown').classList.add('hidden');
                notificationDropdownOpen = false;
            }
        });
        
        async function loadNotifications() {
            try {
                const response = await fetch('/cardswaphubs/api/notifications/get.php');
                const data = await response.json();
                
                if (data.success) {
                    const notifications = data.data.notifications || [];
                    const unreadCount = data.data.unread_count || 0;
                    
                    // Update badge
                    const badge = document.getElementById('notificationBadge');
                    if (unreadCount > 0) {
                        badge.textContent = unreadCount > 99 ? '99+' : unreadCount;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                    
                    // Update list
                    const list = document.getElementById('notificationList');
                    if (notifications.length === 0) {
                        list.innerHTML = '<div class="p-8 text-center text-gray-500"><i class="fas fa-bell-slash text-2xl mb-2"></i><p>No notifications</p></div>';
                    } else {
                        list.innerHTML = notifications.map(notif => `
                            <div class="p-4 hover:bg-gray-50 cursor-pointer ${!notif.is_read ? 'bg-blue-50' : ''}" onclick="handleNotificationClick(${notif.id}, '${notif.link || ''}')">
                                <div class="flex items-start">
                                    <div class="w-10 h-10 rounded-lg ${notif.type === 'success' ? 'bg-green-100 text-green-600' : notif.type === 'error' ? 'bg-red-100 text-red-600' : notif.type === 'warning' ? 'bg-yellow-100 text-yellow-600' : 'bg-blue-100 text-blue-600'} flex items-center justify-center mr-3 flex-shrink-0">
                                        <i class="fas ${notif.type === 'success' ? 'fa-check-circle' : notif.type === 'error' ? 'fa-exclamation-circle' : notif.type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle'}"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-semibold text-gray-800 text-sm">${notif.title}</p>
                                        <p class="text-gray-600 text-xs mt-1">${notif.message}</p>
                                        <p class="text-gray-400 text-xs mt-1">${new Date(notif.created_at).toLocaleString()}</p>
                                    </div>
                                    ${!notif.is_read ? '<div class="w-2 h-2 bg-blue-600 rounded-full ml-2 flex-shrink-0"></div>' : ''}
                                </div>
                            </div>
                        `).join('');
                    }
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
            }
        }
        
        async function handleNotificationClick(notificationId, link) {
            // Mark as read
            try {
                await fetch('/cardswaphubs/api/notifications/mark-read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ notification_id: notificationId })
                });
                
                // Reload notifications
                loadNotifications();
                
                // Navigate if link provided
                if (link) {
                    window.location.href = link;
                }
            } catch (error) {
                console.error('Error marking notification as read:', error);
            }
        }
        
        async function markAllNotificationsRead() {
            try {
                await fetch('/cardswaphubs/api/notifications/mark-all-read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' }
                });
                loadNotifications();
            } catch (error) {
                console.error('Error marking all as read:', error);
            }
        }
        
        // Load notifications on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadNotifications();
            // Refresh notifications every 30 seconds
            setInterval(loadNotifications, 30000);
            
            const items = document.querySelectorAll('.transaction-item');
            items.forEach((item, index) => {
                item.style.opacity = '0';
                item.style.transform = 'translateY(10px)';
                setTimeout(() => {
                    item.style.transition = 'all 0.4s ease';
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, index * 50);
            });
        });
    </script>
</body>
</html>
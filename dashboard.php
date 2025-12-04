<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';

Security::requireLogin();

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Get user data
$stmt = $db->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$balance = getUserBalance($userId);
$rewardPoints = getUserRewardPoints($userId);

// Get recent transactions with withdrawal references (if columns exist)
$hasTransferColumns = databaseTableHasColumn('withdrawals', 'paystack_transfer_reference');
if ($hasTransferColumns) {
    $stmt = $db->prepare("
        SELECT t.*, 
               w.paystack_transfer_reference as transfer_reference,
               w.paystack_transfer_status as transfer_status
        FROM transactions t
        LEFT JOIN withdrawals w ON t.user_id = w.user_id 
            AND t.transaction_type = 'withdrawal' 
            AND t.amount = w.amount 
            AND ABS(TIMESTAMPDIFF(SECOND, t.created_at, w.created_at)) < 10
        WHERE t.user_id = ? 
        ORDER BY t.created_at DESC 
        LIMIT 10
    ");
} else {
$stmt = $db->prepare("
        SELECT t.*, 
               NULL as transfer_reference,
               NULL as transfer_status
        FROM transactions t
        WHERE t.user_id = ? 
        ORDER BY t.created_at DESC 
    LIMIT 10
");
}
$stmt->execute([$userId]);
$transactions = $stmt->fetchAll();

// Get pending gift cards
$stmt = $db->prepare("
    SELECT gc.*, gct.name as gift_card_type_name 
    FROM gift_cards gc
    JOIN gift_card_types gct ON gc.gift_card_type_id = gct.id
    WHERE gc.user_id = ? AND gc.status = 'pending'
    ORDER BY gc.created_at DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$pendingCards = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #7C3AED;
            --primary-light: #8B5CF6;
            --accent: #10B981;
            --secondary: #F59E0B;
            --dark: #1F2937;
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
            background: linear-gradient(135deg, #F8FAFC 0%, #F1F5F9 100%);
            min-height: 100vh;
            color: #1F2937;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .primary-gradient {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        }

        .accent-gradient {
            background: linear-gradient(135deg, var(--accent) 0%, #34D399 100%);
        }

        .secondary-gradient {
            background: linear-gradient(135deg, var(--secondary) 0%, #FBBF24 100%);
        }

        .card-shadow {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        }

        .hover-lift {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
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
        }

        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
        }

        .status-failed {
            background-color: #FEE2E2;
            color: #991B1B;
        }

        .balance-hidden {
            filter: blur(6px);
            user-select: none;
        }

        .nav-active {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
        }

        .quick-action-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .floating {
            animation: floating 3s ease-in-out infinite;
        }

        @keyframes floating {
            0% { transform: translate(0, 0px); }
            50% { transform: translate(0, -8px); }
            100% { transform: translate(0, 0px); }
        }

        .pulse-ring {
            animation: pulse-ring 2s infinite;
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.8); opacity: 1; }
            80%, 100% { transform: scale(1.4); opacity: 0; }
        }

        .smooth-appear {
            animation: smoothAppear 0.5s ease-out;
        }

        @keyframes smoothAppear {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .nav-tab {
            position: relative;
            transition: all 0.3s;
        }

        .nav-tab.active::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background-color: white;
        }

        .progress-ring {
            transform: rotate(-90deg);
        }

        .progress-ring-circle {
            stroke-dasharray: 283;
            stroke-dashoffset: 283;
            transition: stroke-dashoffset 0.5s ease;
        }
    </style>
</head>
<body class="text-gray-800">
    <!-- Header/Navigation -->
    <header class="primary-gradient text-white sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center floating">
                        <i class="fas fa-wallet text-white"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold">CardSwapHub</h1>
                        <p class="text-purple-100 text-sm">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>!</p>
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
                                <button onclick="markAllNotificationsRead()" class="text-purple-600 text-sm hover:text-purple-700">Mark all read</button>
                            </div>
                            <div id="notificationList" class="divide-y divide-gray-100">
                                <div class="p-4 text-center text-gray-500">
                                    <i class="fas fa-spinner fa-spin mb-2"></i>
                                    <p>Loading...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a href="profile.php" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center active:scale-95 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M6 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-6 relative z-10">
        <!-- Main Balance Card -->
        <div class="primary-gradient text-white rounded-2xl p-6 mb-6 card-shadow relative overflow-hidden smooth-appear">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -translate-y-16 translate-x-16"></div>
            <div class="absolute bottom-0 left-0 w-24 h-24 bg-white/10 rounded-full translate-y-12 -translate-x-12"></div>
            
            <div class="relative z-10">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="text-purple-100 text-sm">Total Balance</p>
                        <div class="flex items-center space-x-3">
                            <h2 id="balanceAmount" class="text-3xl font-bold transition-all duration-300">
                                <?php echo formatCurrency($balance); ?>
                            </h2>
                            <button id="balanceToggle" class="eye-toggle text-purple-100 hover:text-white transition-colors">
                                <i id="balanceEyeIcon" class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="relative">
                        <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center pulse-ring">
                            <i class="fas fa-wallet text-2xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <a href="fund-account.php" class="flex items-center space-x-2 bg-white/20 rounded-xl px-4 py-2 hover:bg-white/30 transition-colors">
                            <div class="w-6 h-6 bg-white/20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-arrow-down text-green-300"></i>
                            </div>
                            <span class="text-white text-sm font-medium">Fund</span>
                        </a>
                        <a href="withdraw.php" class="flex items-center space-x-2 bg-white/20 rounded-xl px-4 py-2 hover:bg-white/30 transition-colors">
                            <div class="w-6 h-6 bg-white/20 rounded-lg flex items-center justify-center">
                                <i class="fas fa-arrow-up text-purple-100"></i>
                            </div>
                            <span class="text-white text-sm font-medium">Withdraw</span>
                        </a>
                    </div>
                    <div class="text-right">
                        <p class="text-purple-100 text-sm">Reward Points</p>
                        <div class="flex items-center space-x-2 justify-end">
                            <p id="pointsAmount" class="text-white font-semibold transition-all duration-300">
                                <?php echo number_format($rewardPoints); ?>
                            </p>
                            <button id="pointsToggle" class="eye-toggle text-purple-100 hover:text-white transition-colors">
                                <i id="pointsEyeIcon" class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-5 gap-4 mb-8 smooth-appear">
            <a href="submit-giftcard.php" class="glass-effect rounded-2xl p-4 text-center hover-lift card-shadow">
                <div class="quick-action-icon bg-purple-50 text-purple-600 mx-auto mb-3">
                    <i class="fas fa-upload"></i>
                </div>
                <p class="text-sm font-medium text-gray-700">Submit Card</p>
            </a>
            
            <a href="fund-account.php" class="glass-effect rounded-2xl p-4 text-center hover-lift card-shadow">
                <div class="quick-action-icon bg-green-50 text-green-600 mx-auto mb-3">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <p class="text-sm font-medium text-gray-700">Fund</p>
            </a>
            
            <a href="withdraw.php" class="glass-effect rounded-2xl p-4 text-center hover-lift card-shadow">
                <div class="quick-action-icon bg-blue-50 text-blue-600 mx-auto mb-3">
                    <i class="fas fa-arrow-up"></i>
                </div>
                <p class="text-sm font-medium text-gray-700">Withdraw</p>
            </a>
            
            <a href="bills.php" class="glass-effect rounded-2xl p-4 text-center hover-lift card-shadow">
                <div class="quick-action-icon bg-orange-50 text-orange-600 mx-auto mb-3">
                    <i class="fas fa-receipt"></i>
                </div>
                <p class="text-sm font-medium text-gray-700">Bills</p>
            </a>

            <!-- New Rewards Gift Button -->
            <a href="rewards.php" class="glass-effect rounded-2xl p-4 text-center hover-lift card-shadow">
                <div class="quick-action-icon bg-pink-50 text-pink-600 mx-auto mb-3">
                    <i class="fas fa-gift"></i>
                </div>
                <p class="text-sm font-medium text-gray-700">Rewards Gift</p>
            </a>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8 smooth-appear">
            <!-- Pending Cards -->
            <div class="glass-effect rounded-2xl p-6 card-shadow hover-lift">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Pending Cards</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo count($pendingCards); ?></p>
                        <p class="text-orange-500 text-xs mt-1 flex items-center">
                            <i class="fas fa-clock mr-1"></i> Under review
                        </p>
                    </div>
                    <div class="relative">
                        <svg class="w-12 h-12" viewBox="0 0 36 36">
                            <path d="M18 2.0845
                                a 15.9155 15.9155 0 0 1 0 31.831
                                a 15.9155 15.9155 0 0 1 0 -31.831" 
                                fill="none" stroke="#F59E0B" stroke-width="3" 
                                stroke-dasharray="<?php echo min(100, count($pendingCards) * 20); ?>, 100" 
                                class="progress-ring-circle"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <i class="fas fa-hourglass-half text-orange-500 text-sm"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Success Rate -->
            <div class="glass-effect rounded-2xl p-6 card-shadow hover-lift">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Success Rate</p>
                        <p class="text-2xl font-bold text-gray-800">98%</p>
                        <p class="text-green-500 text-xs mt-1 flex items-center">
                            <i class="fas fa-chart-line mr-1"></i> Excellent
                        </p>
                    </div>
                    <div class="relative">
                        <svg class="w-12 h-12" viewBox="0 0 36 36">
                            <path d="M18 2.0845
                                a 15.9155 15.9155 0 0 1 0 31.831
                                a 15.9155 15.9155 0 0 1 0 -31.831" 
                                fill="none" stroke="#10B981" stroke-width="3" 
                                stroke-dasharray="98, 100" 
                                class="progress-ring-circle"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <i class="fas fa-trophy text-green-500 text-sm"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Avg. Payout -->
            <div class="glass-effect rounded-2xl p-6 card-shadow hover-lift">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm font-medium">Avg. Payout</p>
                        <p class="text-2xl font-bold text-gray-800">5min</p>
                        <p class="text-blue-500 text-xs mt-1 flex items-center">
                            <i class="fas fa-bolt mr-1"></i> Fast processing
                        </p>
                    </div>
                    <div class="relative">
                        <svg class="w-12 h-12" viewBox="0 0 36 36">
                            <path d="M18 2.0845
                                a 15.9155 15.9155 0 0 1 0 31.831
                                a 15.9155 15.9155 0 0 1 0 -31.831" 
                                fill="none" stroke="#3B82F6" stroke-width="3" 
                                stroke-dasharray="90, 100" 
                                class="progress-ring-circle"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <i class="fas fa-bolt text-blue-500 text-sm"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 smooth-appear">
            <!-- Recent Transactions -->
            <div class="glass-effect rounded-2xl p-6 card-shadow">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-bold text-gray-800">Recent Transactions</h3>
                    <a href="transactions.php" class="text-purple-600 hover:text-purple-700 text-sm font-semibold flex items-center">
                        View All <i class="fas fa-arrow-right ml-2 text-xs"></i>
                    </a>
                </div>
                <div class="space-y-4">
                    <?php if (empty($transactions)): ?>
                        <div class="text-center py-8">
                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-exchange-alt text-gray-400 text-xl"></i>
                            </div>
                            <p class="text-gray-500 font-medium">No transactions yet</p>
                            <p class="text-gray-400 text-sm mt-1">Your transaction history will appear here</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($transactions as $transaction): ?>
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl border border-gray-100 hover:bg-white transition-colors">
                                <div class="flex items-center flex-1 min-w-0">
                                    <div class="w-10 h-10 rounded-xl <?php 
                                        echo $transaction['transaction_type'] === 'deposit' ? 'bg-green-100 text-green-600' : 
                                            ($transaction['transaction_type'] === 'redemption' ? 'bg-green-100 text-green-600' :
                                            ($transaction['transaction_type'] === 'withdrawal' ? 'bg-blue-100 text-blue-600' : 
                                            ($transaction['transaction_type'] === 'bill_payment' ? 'bg-purple-100 text-purple-600' : 'bg-purple-100 text-purple-600')));
                                    ?> flex items-center justify-center mr-3 flex-shrink-0">
                                        <i class="fas <?php 
                                            echo $transaction['transaction_type'] === 'deposit' ? 'fa-arrow-down' : 
                                                ($transaction['transaction_type'] === 'redemption' ? 'fa-gift' :
                                                ($transaction['transaction_type'] === 'withdrawal' ? 'fa-arrow-up' : 
                                                ($transaction['transaction_type'] === 'bill_payment' ? 'fa-receipt' : 'fa-gift')));
                                        ?> text-sm"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-semibold text-gray-800 text-sm truncate">
                                            <?php echo $transaction['transaction_type'] === 'bill_payment' ? 'Bill Payment' : ucfirst(str_replace('_', ' ', $transaction['transaction_type'])); ?>
                                        </p>
                                        <p class="text-gray-500 text-xs"><?php echo formatDate($transaction['created_at']); ?></p>
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0 ml-3">
                                    <p class="font-semibold text-sm <?php 
                                        echo $transaction['transaction_type'] === 'deposit' || $transaction['transaction_type'] === 'redemption' ? 'text-green-600' : 
                                            ($transaction['transaction_type'] === 'withdrawal' ? 'text-blue-600' : 
                                            ($transaction['transaction_type'] === 'bill_payment' ? 'text-purple-600' : 'text-purple-600'));
                                    ?>">
                                        <?php echo ($transaction['transaction_type'] === 'deposit' || $transaction['transaction_type'] === 'redemption' ? '+' : '-') . formatCurrency($transaction['amount']); ?>
                                    </p>
                                    <span class="status-badge text-xs <?php 
                                        echo $transaction['status'] === 'completed' ? 'status-completed' : 
                                            ($transaction['status'] === 'pending' ? 'status-pending' : 'status-failed');
                                    ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Pending Gift Cards -->
            <div class="glass-effect rounded-2xl p-6 card-shadow">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-bold text-gray-800">Pending Gift Cards</h3>
                    <a href="gift-cards.php" class="text-purple-600 hover:text-purple-700 text-sm font-semibold flex items-center">
                        View All <i class="fas fa-arrow-right ml-2 text-xs"></i>
                    </a>
                </div>
                <div class="space-y-4">
                    <?php if (empty($pendingCards)): ?>
                        <div class="text-center py-8">
                            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-credit-card text-gray-400 text-xl"></i>
                            </div>
                            <p class="text-gray-500 font-medium">No pending gift cards</p>
                            <p class="text-gray-400 text-sm mt-1">Submit your first gift card to get started</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendingCards as $card): ?>
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl border border-gray-100 hover:bg-white transition-colors">
                                <div class="flex items-center flex-1 min-w-0">
                                    <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center mr-3 flex-shrink-0">
                                        <i class="fas fa-clock text-orange-500 text-sm"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <?php 
                                            $pendingAmount = $card['amount'] 
                                                ?? $card['original_amount'] 
                                                ?? $card['calculated_amount'] 
                                                ?? 0;
                                        ?>
                                        <p class="font-semibold text-gray-800 text-sm truncate"><?php echo htmlspecialchars($card['gift_card_type_name']); ?></p>
                                        <p class="text-gray-500 text-sm"><?php echo formatCurrency($pendingAmount); ?></p>
                                    </div>
                                </div>
                                <div class="text-right flex-shrink-0 ml-3">
                                    <span class="status-badge status-pending text-xs">Reviewing</span>
                                    <p class="text-gray-400 text-xs mt-1"><?php echo formatDate($card['created_at']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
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
                    
                    const badge = document.getElementById('notificationBadge');
                    if (unreadCount > 0) {
                        badge.textContent = unreadCount > 99 ? '99+' : unreadCount;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                    
                    const list = document.getElementById('notificationList');
                    if (notifications.length === 0) {
                        list.innerHTML = '<div class="p-8 text-center text-gray-500"><i class="fas fa-bell-slash text-2xl mb-2"></i><p>No notifications</p></div>';
                    } else {
                        list.innerHTML = notifications.map(notif => `
                            <div class="p-4 hover:bg-gray-50 cursor-pointer ${!notif.is_read ? 'bg-purple-50' : ''}" onclick="handleNotificationClick(${notif.id}, '${notif.link || ''}')">
                                <div class="flex items-start">
                                    <div class="w-10 h-10 rounded-lg ${notif.type === 'success' ? 'bg-green-100 text-green-600' : notif.type === 'error' ? 'bg-red-100 text-red-600' : notif.type === 'warning' ? 'bg-yellow-100 text-yellow-600' : 'bg-purple-100 text-purple-600'} flex items-center justify-center mr-3 flex-shrink-0">
                                        <i class="fas ${notif.type === 'success' ? 'fa-check-circle' : notif.type === 'error' ? 'fa-exclamation-circle' : notif.type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle'}"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="font-semibold text-gray-800 text-sm">${notif.title}</p>
                                        <p class="text-gray-600 text-xs mt-1">${notif.message}</p>
                                        <p class="text-gray-400 text-xs mt-1">${new Date(notif.created_at).toLocaleString()}</p>
                                    </div>
                                    ${!notif.is_read ? '<div class="w-2 h-2 bg-purple-600 rounded-full ml-2 flex-shrink-0"></div>' : ''}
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
            try {
                await fetch('/cardswaphubs/api/notifications/mark-read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ notification_id: notificationId })
                });
                loadNotifications();
                if (link) window.location.href = link;
            } catch (error) {
                console.error('Error:', error);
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
                console.error('Error:', error);
            }
        }
        
        // Balance and Points Toggle Functionality
        document.addEventListener('DOMContentLoaded', () => {
            loadNotifications();
            setInterval(loadNotifications, 30000);
            const balanceToggle = document.getElementById('balanceToggle');
            const balanceEyeIcon = document.getElementById('balanceEyeIcon');
            const balanceAmount = document.getElementById('balanceAmount');
            const originalBalance = balanceAmount.textContent;
            
            const pointsToggle = document.getElementById('pointsToggle');
            const pointsEyeIcon = document.getElementById('pointsEyeIcon');
            const pointsAmount = document.getElementById('pointsAmount');
            const originalPoints = pointsAmount.textContent;
            
            let balanceVisible = true;
            let pointsVisible = true;
            
            // Balance toggle functionality
            balanceToggle.addEventListener('click', () => {
                balanceVisible = !balanceVisible;
                
                if (balanceVisible) {
                    balanceAmount.textContent = originalBalance;
                    balanceAmount.classList.remove('balance-hidden');
                    balanceEyeIcon.className = 'fas fa-eye';
                } else {
                    balanceAmount.textContent = '••••••';
                    balanceAmount.classList.add('balance-hidden');
                    balanceEyeIcon.className = 'fas fa-eye-slash';
                }
            });
            
            // Points toggle functionality
            pointsToggle.addEventListener('click', () => {
                pointsVisible = !pointsVisible;
                
                if (pointsVisible) {
                    pointsAmount.textContent = originalPoints;
                    pointsAmount.classList.remove('balance-hidden');
                    pointsEyeIcon.className = 'fas fa-eye';
                } else {
                    pointsAmount.textContent = '•••••';
                    pointsAmount.classList.add('balance-hidden');
                    pointsEyeIcon.className = 'fas fa-eye-slash';
                }
            });
        });
    </script>
</body>
</html>
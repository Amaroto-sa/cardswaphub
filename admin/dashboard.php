<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::requireAdmin();

$db = Database::getInstance()->getConnection();

// Get statistics
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE is_admin = FALSE");
$totalUsers = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM gift_cards WHERE status = 'pending'");
$pendingCards = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM withdrawals WHERE status = 'pending'");
$pendingWithdrawals = $stmt->fetch()['total'];

$stmt = $db->query("SELECT SUM(balance) as total FROM user_balances");
$totalBalance = $stmt->fetch()['total'] ?? 0;

// Get recent transactions
$stmt = $db->query("
    SELECT t.*, u.email as user_email 
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    ORDER BY t.created_at DESC 
    LIMIT 10
");
$recentTransactions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <nav class="bg-white shadow-lg mb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="dashboard.php" class="text-2xl font-bold text-blue-600">CardSwapHub Admin</a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="../dashboard.php" class="text-gray-700 hover:text-blue-600">User Dashboard</a>
                    <a href="users.php" class="text-gray-700 hover:text-blue-600">Users</a>
                    <a href="giftcards.php" class="text-gray-700 hover:text-blue-600">Gift Cards</a>
                    <a href="withdrawals.php" class="text-gray-700 hover:text-blue-600">Withdrawals</a>
                    <a href="exchange-rates.php" class="text-gray-700 hover:text-blue-600">Exchange Rates</a>
                    <a href="reward-points.php" class="text-gray-700 hover:text-blue-600">Reward Points</a>
                    <a href="fraud-alerts.php" class="text-gray-700 hover:text-blue-600">Fraud Alerts</a>
                    <a href="../api/auth/logout.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Logout</a>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <h2 class="text-3xl font-bold text-gray-800 mb-8">Admin Dashboard</h2>
        
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-gray-600 text-sm mb-2">Total Users</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo number_format($totalUsers); ?></p>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-gray-600 text-sm mb-2">Pending Gift Cards</p>
                <p class="text-3xl font-bold text-yellow-600"><?php echo number_format($pendingCards); ?></p>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-gray-600 text-sm mb-2">Pending Withdrawals</p>
                <p class="text-3xl font-bold text-orange-600"><?php echo number_format($pendingWithdrawals); ?></p>
            </div>
            
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-gray-600 text-sm mb-2">Total Platform Balance</p>
                <p class="text-3xl font-bold text-green-600"><?php echo formatCurrency($totalBalance); ?></p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <a href="giftcards.php" class="bg-blue-600 text-white p-6 rounded-lg shadow hover:bg-blue-700 transition text-center">
                <h3 class="text-xl font-bold mb-2">Review Gift Cards</h3>
                <p class="text-blue-100">Approve or reject pending submissions</p>
            </a>
            
            <a href="withdrawals.php" class="bg-green-600 text-white p-6 rounded-lg shadow hover:bg-green-700 transition text-center">
                <h3 class="text-xl font-bold mb-2">Process Withdrawals</h3>
                <p class="text-green-100">Review and approve withdrawal requests</p>
            </a>
            
            <a href="exchange-rates.php" class="bg-purple-600 text-white p-6 rounded-lg shadow hover:bg-purple-700 transition text-center">
                <h3 class="text-xl font-bold mb-2">Manage Exchange Rates</h3>
                <p class="text-purple-100">Update gift card exchange rates</p>
            </a>
        </div>
        
        <!-- Recent Transactions -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Recent Transactions</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($recentTransactions as $transaction): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($transaction['user_email']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo ucfirst($transaction['transaction_type']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo formatCurrency($transaction['amount']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs rounded-full <?php 
                                        echo $transaction['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                            ($transaction['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800');
                                    ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo formatDate($transaction['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>


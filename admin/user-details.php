<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::requireAdmin();

$db = Database::getInstance()->getConnection();
$userId = intval($_GET['id'] ?? 0);

if (empty($userId)) {
    header('Location: users.php');
    exit;
}

// Get user details
$stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND is_admin = FALSE");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: users.php');
    exit;
}

// Get user balance and reward points
$balance = getUserBalance($userId);
$rewardPoints = getUserRewardPoints($userId);

// Get bank accounts
$stmt = $db->prepare("SELECT * FROM bank_accounts WHERE user_id = ?");
$stmt->execute([$userId]);
$bankAccounts = $stmt->fetchAll();

// Get transactions
$stmt = $db->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$userId]);
$transactions = $stmt->fetchAll();

// Get gift cards
$stmt = $db->prepare("
    SELECT gc.*, gct.name as gift_card_type_name 
    FROM gift_cards gc
    JOIN gift_card_types gct ON gc.gift_card_type_id = gct.id
    WHERE gc.user_id = ?
    ORDER BY gc.created_at DESC
    LIMIT 10
");
$stmt->execute([$userId]);
$giftCards = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - Admin - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <a href="users.php" class="text-blue-600 hover:text-blue-800 mb-4 inline-block">← Back to Users</a>
            <h2 class="text-3xl font-bold text-gray-800">User Details</h2>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-gray-600 text-sm mb-2">Balance</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo formatCurrency($balance); ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-gray-600 text-sm mb-2">Reward Points</p>
                <p class="text-2xl font-bold text-purple-600"><?php echo number_format($rewardPoints); ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-gray-600 text-sm mb-2">Status</p>
                <p class="text-xl font-bold <?php echo $user['is_active'] ? 'text-green-600' : 'text-red-600'; ?>">
                    <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                </p>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- User Info -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">User Information</h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-600">Name</p>
                        <p class="font-semibold"><?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Email</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Phone</p>
                        <p class="font-semibold"><?php echo htmlspecialchars($user['phone_number'] ?? '-'); ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Email Verified</p>
                        <p class="font-semibold"><?php echo $user['email_verified'] ? 'Yes' : 'No'; ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">2FA Enabled</p>
                        <p class="font-semibold"><?php echo $user['two_factor_enabled'] ? 'Yes' : 'No'; ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Joined</p>
                        <p class="font-semibold"><?php echo formatDate($user['created_at']); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Bank Accounts -->
            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Bank Accounts</h3>
                <?php if (empty($bankAccounts)): ?>
                    <p class="text-gray-500">No bank accounts</p>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($bankAccounts as $account): ?>
                            <div class="border border-gray-200 rounded-lg p-3">
                                <p class="font-semibold"><?php echo htmlspecialchars($account['bank_name']); ?></p>
                                <p class="text-sm text-gray-600">****<?php echo substr(Security::decrypt($account['account_number']), -4); ?></p>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($account['account_holder_name']); ?></p>
                                <div class="mt-2">
                                    <?php if ($account['is_verified']): ?>
                                        <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs">Verified</span>
                                    <?php else: ?>
                                        <button onclick="verifyBankAccount(<?php echo $account['id']; ?>)" class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700">
                                            Verify
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Transactions -->
        <div class="bg-white rounded-lg shadow p-6 mt-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Recent Transactions</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($transactions as $transaction): ?>
                            <tr>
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
    
    <script>
        async function verifyBankAccount(accountId) {
            try {
                const response = await fetch('/cardswaphubs/api/admin/bank-accounts/verify.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ bank_account_id: accountId })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            } catch (error) {
                alert('An error occurred');
            }
        }
    </script>
</body>
</html>


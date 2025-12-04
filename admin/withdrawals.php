<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::requireAdmin();

$db = Database::getInstance()->getConnection();

$status = $_GET['status'] ?? 'pending';

// Get withdrawals
$stmt = $db->prepare("
    SELECT w.*, u.email as user_email, u.first_name, u.last_name,
           ba.bank_name, ba.account_number, ba.account_holder_name, ba.bank_code, ba.nuban_validation_response
    FROM withdrawals w
    JOIN users u ON w.user_id = u.id
    LEFT JOIN bank_accounts ba ON w.bank_account_id = ba.id
    WHERE w.status = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$status]);
$withdrawals = $stmt->fetchAll();

// Decrypt account numbers for display using the repair function
foreach ($withdrawals as &$withdrawal) {
    if ($withdrawal['withdrawal_method'] === 'bank' && !empty($withdrawal['account_number'])) {
        // Use the helper function that handles decryption and repair
        $bankAccountData = [
            'id' => $withdrawal['bank_account_id'] ?? null,
            'account_number' => $withdrawal['account_number'],
            'nuban_validation_response' => $withdrawal['nuban_validation_response'] ?? null
        ];
        $decrypted = getDecryptedBankAccountNumber($bankAccountData, true);
        $withdrawal['account_number_display'] = $decrypted ?: 'Unable to decrypt';
    }
}
unset($withdrawal);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawals - Admin - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Withdrawal Management</h2>
            <div class="flex gap-2">
                <a href="?status=pending" class="px-4 py-2 <?php echo $status === 'pending' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700'; ?> rounded-lg">Pending</a>
                <a href="?status=approved" class="px-4 py-2 <?php echo $status === 'approved' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700'; ?> rounded-lg">Approved</a>
                <a href="?status=rejected" class="px-4 py-2 <?php echo $status === 'rejected' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700'; ?> rounded-lg">Rejected</a>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Method</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Details</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($withdrawals as $withdrawal): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($withdrawal['user_email']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo ucfirst($withdrawal['withdrawal_method']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo formatCurrency($withdrawal['amount']); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <?php 
                                    if ($withdrawal['withdrawal_method'] === 'bank' && $withdrawal['bank_name']) {
                                        // Show full bank account details for manual transfers
                                        echo '<div class="space-y-1">';
                                        echo '<div class="font-semibold">' . htmlspecialchars($withdrawal['bank_name']) . '</div>';
                                        if (!empty($withdrawal['account_holder_name'])) {
                                            echo '<div class="text-gray-600">Account: ' . htmlspecialchars($withdrawal['account_holder_name']) . '</div>';
                                        }
                                        if (!empty($withdrawal['account_number_display'])) {
                                            echo '<div class="text-gray-600 font-mono">Number: ' . htmlspecialchars($withdrawal['account_number_display']) . '</div>';
                                        }
                                        if (!empty($withdrawal['bank_code'])) {
                                            echo '<div class="text-gray-500 text-xs">Bank Code: ' . htmlspecialchars($withdrawal['bank_code']) . '</div>';
                                        }
                                        echo '</div>';
                                    } else {
                                        echo htmlspecialchars($withdrawal['withdrawal_details']);
                                    }
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full <?php 
                                    echo $withdrawal['status'] === 'approved' ? 'bg-green-100 text-green-800' : 
                                        ($withdrawal['status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800');
                                ?>">
                                    <?php echo ucfirst($withdrawal['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($withdrawal['created_at']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <?php if ($withdrawal['status'] === 'pending'): ?>
                                    <div class="flex flex-col gap-2">
                                        <?php if ($withdrawal['withdrawal_method'] === 'bank'): ?>
                                            <button onclick="approveWithdrawal(<?php echo $withdrawal['id']; ?>, 'paystack')" class="text-green-600 hover:text-green-800 text-left font-medium">
                                                <i class="fas fa-money-bill-wave mr-1"></i> Pay via Paystack
                                            </button>
                                            <?php if (!empty(FLUTTERWAVE_SECRET_KEY)): ?>
                                                <button onclick="approveWithdrawal(<?php echo $withdrawal['id']; ?>, 'flutterwave')" class="text-purple-600 hover:text-purple-800 text-left font-medium">
                                                    <i class="fas fa-money-check-alt mr-1"></i> Pay via Flutterwave
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <button onclick="approveWithdrawal(<?php echo $withdrawal['id']; ?>, 'manual')" class="text-blue-600 hover:text-blue-800 text-left font-medium">
                                            <i class="fas fa-hand-holding-usd mr-1"></i> Mark Paid Manually
                                        </button>
                                        <button onclick="rejectWithdrawal(<?php echo $withdrawal['id']; ?>)" class="text-red-600 hover:text-red-800 text-left font-medium">
                                            <i class="fas fa-times-circle mr-1"></i> Reject
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        async function approveWithdrawal(withdrawalId, payoutMode = 'paystack') {
            if (payoutMode === 'manual') {
                const confirmManual = confirm('Mark this withdrawal as paid manually? This will skip payment gateway and immediately complete the transaction.');
                if (!confirmManual) {
                    return;
                }
            } else if (payoutMode === 'flutterwave') {
                const confirmFlutterwave = confirm('Process this withdrawal via Flutterwave?');
                if (!confirmFlutterwave) {
                    return;
                }
            } else if (payoutMode === 'paystack') {
                const confirmPaystack = confirm('Process this withdrawal via Paystack?');
                if (!confirmPaystack) {
                    return;
                }
            }

            const response = await fetch('/cardswaphubs/api/admin/withdrawals/approve.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    withdrawal_id: withdrawalId,
                    action: 'approve',
                    admin_notes: '',
                    payout_mode: payoutMode
                })
            });
            
            const data = await response.json();
            alert(data.message);
            if (data.success) location.reload();
        }
        
        async function rejectWithdrawal(withdrawalId) {
            const notes = prompt('Enter rejection reason:');
            
            const response = await fetch('/cardswaphubs/api/admin/withdrawals/approve.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    withdrawal_id: withdrawalId,
                    action: 'reject',
                    admin_notes: notes || ''
                })
            });
            
            const data = await response.json();
            alert(data.message);
            if (data.success) location.reload();
        }
    </script>
</body>
</html>


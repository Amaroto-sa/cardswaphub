<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::requireAdmin();

$db = Database::getInstance()->getConnection();

$status = $_GET['status'] ?? 'pending';

// Get gift cards (including custom cards)
$stmt = $db->prepare("
    SELECT gc.*, 
           COALESCE(gct.name, gc.custom_card_name, 'Custom Card') as gift_card_type_name,
           COALESCE(gc.currency, gc.custom_currency, 'USD') as display_currency,
           u.email as user_email, u.first_name, u.last_name
    FROM gift_cards gc
    LEFT JOIN gift_card_types gct ON gc.gift_card_type_id = gct.id
    JOIN users u ON gc.user_id = u.id
    WHERE gc.status = ?
    ORDER BY gc.created_at DESC
");
$stmt->execute([$status]);
$giftCards = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gift Cards - Admin - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Gift Card Management</h2>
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Original Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Calculated/Set Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($giftCards as $card): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($card['user_email']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($card['gift_card_type_name']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php 
                                if ($card['custom_card_name']): 
                                    echo htmlspecialchars($card['custom_currency'] ?? 'USD') . ' ' . number_format($card['custom_original_amount'] ?? 0, 2);
                                else:
                                    // Get currency symbol if available
                                    $currencyCode = $card['display_currency'] ?? 'USD';
                                    $stmt = $db->prepare("SELECT symbol FROM supported_currencies WHERE code = ? LIMIT 1");
                                    $stmt->execute([$currencyCode]);
                                    $currencyData = $stmt->fetch();
                                    $currencySymbol = $currencyData['symbol'] ?? $currencyCode;
                                    echo htmlspecialchars($currencySymbol) . ' ' . number_format($card['original_amount'], 2) . ' (' . htmlspecialchars($currencyCode) . ')';
                                endif; 
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php 
                                if ($card['custom_card_name'] && $card['calculated_amount'] == 0):
                                    echo '<span class="text-yellow-600 font-semibold">Requires Admin Set Amount</span>';
                                else:
                                    echo formatCurrency($card['calculated_amount']);
                                endif; 
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full <?php 
                                    echo $card['status'] === 'approved' ? 'bg-green-100 text-green-800' : 
                                        ($card['status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800');
                                ?>">
                                    <?php echo ucfirst($card['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($card['created_at']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <button onclick="viewCardDetails(<?php echo $card['id']; ?>)" class="text-blue-600 hover:text-blue-800 mr-2">View</button>
                                <?php if ($card['status'] === 'pending'): ?>
                                    <button onclick="approveCard(<?php echo $card['id']; ?>, <?php echo $card['calculated_amount']; ?>)" class="text-green-600 hover:text-green-800 mr-2">Approve</button>
                                    <button onclick="rejectCard(<?php echo $card['id']; ?>)" class="text-red-600 hover:text-red-800">Reject</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Card Details Modal -->
    <div id="cardModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-2xl font-bold text-gray-800">Gift Card Details</h3>
                    <button onclick="closeCardModal()" class="text-gray-500 hover:text-gray-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div id="cardDetails" class="space-y-4">
                    <!-- Content will be loaded here -->
                </div>
            </div>
        </div>
    </div>
    
    <script>
        async function viewCardDetails(cardId) {
            try {
                const response = await fetch(`/cardswaphubs/api/admin/giftcards/details.php?id=${cardId}`);
                const data = await response.json();
                
                if (data.success) {
                    const card = data.data;
                    const detailsDiv = document.getElementById('cardDetails');
                    
                    let html = `
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <p class="text-sm text-gray-600">User</p>
                                <p class="font-semibold">${card.user_email}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Card Type</p>
                                <p class="font-semibold">${card.gift_card_type_name}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Original Amount</p>
                                <p class="font-semibold">
                                    ${card.original_amount_formatted || (card.custom_card_name ? 
                                        (card.custom_currency || 'USD') + ' ' + parseFloat(card.custom_original_amount || 0).toFixed(2) : 
                                        '$' + parseFloat(card.original_amount || 0).toFixed(2))
                                    }
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">${card.custom_card_name ? 'Admin Set Amount' : 'Calculated Amount'}</p>
                                <p class="font-semibold">
                                    ${card.custom_card_name && card.calculated_amount == 0 ? 
                                        '<span class="text-yellow-600">Requires Admin Set Amount</span>' : 
                                        card.calculated_amount_formatted
                                    }
                                </p>
                            </div>
                            ${card.custom_card_name ? `
                            <div>
                                <p class="text-sm text-gray-600">Custom Card Name</p>
                                <p class="font-semibold">${card.custom_card_name}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Currency</p>
                                <p class="font-semibold">${card.custom_currency || 'N/A'}</p>
                            </div>
                            ` : ''}
                            <div>
                                <p class="text-sm text-gray-600">Status</p>
                                <span class="px-2 py-1 text-xs rounded-full ${card.status === 'approved' ? 'bg-green-100 text-green-800' : (card.status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800')}">
                                    ${card.status.charAt(0).toUpperCase() + card.status.slice(1)}
                                </span>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Submitted</p>
                                <p class="font-semibold">${card.created_at}</p>
                            </div>
                        </div>
                    `;
                    
                    if (card.card_code) {
                        html += `
                            <div class="mb-4">
                                <p class="text-sm text-gray-600 mb-2">Card Code / E-Code</p>
                                <div class="flex items-center gap-2">
                                    <input type="text" id="cardCode" value="${card.card_code}" readonly 
                                        class="flex-1 px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 font-mono">
                                    <button onclick="copyToClipboard('${card.card_code}')" 
                                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                        Copy
                                    </button>
                                </div>
                            </div>
                        `;
                    }
                    
                    if (card.card_image) {
                        html += `
                            <div class="mb-4">
                                <p class="text-sm text-gray-600 mb-2">Card Image</p>
                                <div class="border border-gray-300 rounded-lg p-4 bg-gray-50">
                                    <img src="/cardswaphubs/uploads/${card.card_image}" 
                                        alt="Gift Card Image" 
                                        class="max-w-full h-auto rounded-lg cursor-pointer"
                                        onclick="window.open('/cardswaphubs/uploads/${card.card_image}', '_blank')">
                                </div>
                            </div>
                        `;
                    }
                    
                    if (card.admin_notes) {
                        html += `
                            <div class="mb-4">
                                <p class="text-sm text-gray-600 mb-2">Admin Notes</p>
                                <p class="px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg">${card.admin_notes}</p>
                            </div>
                        `;
                    }
                    
                    detailsDiv.innerHTML = html;
                    document.getElementById('cardModal').classList.remove('hidden');
                } else {
                    alert('Failed to load card details');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while loading card details');
            }
        }
        
        function closeCardModal() {
            document.getElementById('cardModal').classList.add('hidden');
        }
        
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Copied to clipboard!');
            });
        }
        
        async function approveCard(cardId, calculatedAmount) {
            let promptText = `Enter payout amount in NGN:`;
            if (calculatedAmount > 0) {
                promptText = `Enter adjusted amount (or leave empty to use calculated amount: ${calculatedAmount}):`;
            } else {
                promptText = `This is a custom card. Enter the payout amount in NGN:`;
            }
            
            const adjustedAmount = prompt(promptText);
            
            if (adjustedAmount === null) return; // User cancelled
            
            const response = await fetch('/cardswaphubs/api/admin/giftcards/approve.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    gift_card_id: cardId,
                    action: 'approve',
                    adjusted_amount: adjustedAmount && adjustedAmount.trim() !== '' ? parseFloat(adjustedAmount) : null,
                    admin_notes: ''
                })
            });
            
            const data = await response.json();
            if (!data.success) {
                alert(data.message);
            } else {
                alert(data.message);
                location.reload();
            }
        }
        
        async function rejectCard(cardId) {
            const notes = prompt('Enter rejection reason:');
            
            const response = await fetch('/cardswaphubs/api/admin/giftcards/approve.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    gift_card_id: cardId,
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


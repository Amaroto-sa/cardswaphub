<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::requireAdmin();

$db = Database::getInstance()->getConnection();

// Get gift card types
$stmt = $db->query("SELECT * FROM gift_card_types WHERE is_active = TRUE");
$giftCardTypes = $stmt->fetchAll();

// Get supported currencies
$stmt = $db->query("SELECT * FROM supported_currencies WHERE is_active = TRUE ORDER BY name");
$currencies = $stmt->fetchAll();

// Get exchange rates
$stmt = $db->query("
    SELECT er.*, gct.name as gift_card_type_name 
    FROM exchange_rates er
    JOIN gift_card_types gct ON er.gift_card_type_id = gct.id
    ORDER BY er.created_at DESC
");
$exchangeRates = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exchange Rates - Admin - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Exchange Rate Management</h2>
            <button onclick="showAddRateForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                Add New Rate
            </button>
        </div>
        
        <!-- Add Rate Form -->
        <div id="addRateForm" class="hidden bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-xl font-bold mb-4">Add New Exchange Rate</h3>
            <form id="rateForm" class="space-y-4">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="gift_card_type_id">Gift Card Type</label>
                    <select id="gift_card_type_id" name="gift_card_type_id" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        <option value="">Select gift card type</option>
                        <?php foreach ($giftCardTypes as $type): ?>
                            <option value="<?php echo $type['id']; ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="currency">Currency</label>
                        <select id="currency" name="currency" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            <option value="">Select currency</option>
                            <?php foreach ($currencies as $currency): ?>
                                <option value="<?php echo htmlspecialchars($currency['code']); ?>" 
                                    <?php echo $currency['code'] === 'USD' ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($currency['name'] . ' (' . $currency['code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="rate">Rate (NGN per 1 unit)</label>
                        <input type="number" id="rate" name="rate" step="0.01" min="0" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg"
                            placeholder="e.g., 350.00">
                        <p class="text-xs text-gray-500 mt-1">Amount in NGN for 1 unit of selected currency</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">Add Rate</button>
                    <button type="button" onclick="hideAddRateForm()" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Cancel</button>
                </div>
            </form>
        </div>
        
        <!-- Exchange Rates Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Gift Card Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rate</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Currency</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Created</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($exchangeRates as $rate): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($rate['gift_card_type_name']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo number_format($rate['rate'], 2); ?> NGN
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($rate['currency']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $rate['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                    <?php echo $rate['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($rate['created_at']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <button onclick="editRate(<?php echo $rate['id']; ?>, <?php echo $rate['rate']; ?>, <?php echo $rate['is_active'] ? 'true' : 'false'; ?>, '<?php echo htmlspecialchars($rate['currency'] ?? 'USD'); ?>')" 
                                    class="text-blue-600 hover:text-blue-800">Edit</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        function showAddRateForm() {
            document.getElementById('addRateForm').classList.remove('hidden');
        }
        
        function hideAddRateForm() {
            document.getElementById('addRateForm').classList.add('hidden');
            document.getElementById('rateForm').reset();
        }
        
        document.getElementById('rateForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const currency = document.getElementById('currency').value;
            if (!currency) {
                alert('Please select a currency');
                return;
            }
            
            const formData = {
                gift_card_type_id: parseInt(document.getElementById('gift_card_type_id').value),
                rate: parseFloat(document.getElementById('rate').value),
                currency: currency
            };
            
            try {
                const response = await fetch('/cardswaphubs/api/admin/exchange_rates.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                
                const data = await response.json();
                alert(data.message);
                if (data.success) location.reload();
            } catch (error) {
                alert('An error occurred');
            }
        });
        
        function editRate(rateId, currentRate, isActive, currentCurrency) {
            const newRate = prompt(`Enter new rate for ${currentCurrency} (NGN per 1 ${currentCurrency}):`, currentRate);
            if (newRate === null) return;
            
            fetch('/cardswaphubs/api/admin/exchange_rates.php', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    rate_id: rateId,
                    rate: parseFloat(newRate),
                    is_active: isActive,
                    currency: currentCurrency
                })
            })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                if (data.success) location.reload();
            });
        }
    </script>
</body>
</html>


<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::requireAdmin();

$db = Database::getInstance()->getConnection();

// Get all users with reward points
$stmt = $db->query("
    SELECT u.id, u.email, u.first_name, u.last_name, urp.total_points 
    FROM users u
    LEFT JOIN user_reward_points urp ON u.id = urp.user_id
    WHERE u.is_admin = FALSE
    ORDER BY urp.total_points DESC
    LIMIT 50
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reward Points Management - Admin - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Reward Points Management</h2>
            <button onclick="showAddPointsForm()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                Award Points
            </button>
        </div>
        
        <!-- Add Points Form -->
        <div id="addPointsForm" class="hidden bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-xl font-bold mb-4">Award Points to User</h3>
            <form id="pointsForm" class="space-y-4">
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="user_email">User Email</label>
                    <input type="email" id="user_email" name="user_email" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="points">Points</label>
                    <input type="number" id="points" name="points" required min="1"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="description">Description</label>
                    <textarea id="description" name="description" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg" rows="3"></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">Award Points</button>
                    <button type="button" onclick="hideAddPointsForm()" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Cancel</button>
                </div>
            </form>
        </div>
        
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Points</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($user['email']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-purple-600">
                                <?php echo number_format($user['total_points'] ?? 0); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <button onclick="viewPointsHistory(<?php echo $user['id']; ?>)" class="text-blue-600 hover:text-blue-800">View History</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        function showAddPointsForm() {
            document.getElementById('addPointsForm').classList.remove('hidden');
        }
        
        function hideAddPointsForm() {
            document.getElementById('addPointsForm').classList.add('hidden');
            document.getElementById('pointsForm').reset();
        }
        
        document.getElementById('pointsForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = {
                user_email: document.getElementById('user_email').value,
                points: parseInt(document.getElementById('points').value),
                description: document.getElementById('description').value
            };
            
            try {
                const response = await fetch('/cardswaphubs/api/admin/reward-points/award.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Points awarded successfully');
                    location.reload();
                } else {
                    alert(data.message);
                }
            } catch (error) {
                alert('An error occurred');
            }
        });
        
        function viewPointsHistory(userId) {
            window.location.href = `points-history.php?user_id=${userId}`;
        }
    </script>
</body>
</html>


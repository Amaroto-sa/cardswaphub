<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

Security::requireAdmin();

$db = Database::getInstance()->getConnection();

// Get filter parameters
$severity = $_GET['severity'] ?? '';
$resolved = $_GET['resolved'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$query = "SELECT fa.*, u.email as user_email FROM fraud_alerts fa LEFT JOIN users u ON fa.user_id = u.id WHERE 1=1";
$params = [];

if (!empty($severity)) {
    $query .= " AND fa.severity = ?";
    $params[] = $severity;
}

if ($resolved === 'yes') {
    $query .= " AND fa.is_resolved = TRUE";
} elseif ($resolved === 'no') {
    $query .= " AND fa.is_resolved = FALSE";
}

$query .= " ORDER BY fa.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$alerts = $stmt->fetchAll();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM fraud_alerts WHERE 1=1";
$countParams = [];

if (!empty($severity)) {
    $countQuery .= " AND severity = ?";
    $countParams[] = $severity;
}

if ($resolved === 'yes') {
    $countQuery .= " AND is_resolved = TRUE";
} elseif ($resolved === 'no') {
    $countQuery .= " AND is_resolved = FALSE";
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
    <title>Fraud Alerts - Admin - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <?php include '../includes/navbar.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-3xl font-bold text-gray-800">Fraud Alerts</h2>
            <div class="flex gap-2">
                <select id="severityFilter" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">All Severities</option>
                    <option value="low" <?php echo $severity === 'low' ? 'selected' : ''; ?>>Low</option>
                    <option value="medium" <?php echo $severity === 'medium' ? 'selected' : ''; ?>>Medium</option>
                    <option value="high" <?php echo $severity === 'high' ? 'selected' : ''; ?>>High</option>
                    <option value="critical" <?php echo $severity === 'critical' ? 'selected' : ''; ?>>Critical</option>
                </select>
                <select id="resolvedFilter" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">All Alerts</option>
                    <option value="no" <?php echo $resolved === 'no' ? 'selected' : ''; ?>>Unresolved</option>
                    <option value="yes" <?php echo $resolved === 'yes' ? 'selected' : ''; ?>>Resolved</option>
                </select>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Alert Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Severity</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($alerts as $alert): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($alert['user_email'] ?? 'System'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $alert['alert_type']))); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <?php echo htmlspecialchars($alert['description']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full <?php 
                                    echo $alert['severity'] === 'critical' ? 'bg-red-100 text-red-800' : 
                                        ($alert['severity'] === 'high' ? 'bg-orange-100 text-orange-800' : 
                                        ($alert['severity'] === 'medium' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800'));
                                ?>">
                                    <?php echo ucfirst($alert['severity']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($alert['is_resolved']): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Resolved</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Unresolved</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($alert['created_at']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <?php if (!$alert['is_resolved']): ?>
                                    <button onclick="resolveAlert(<?php echo $alert['id']; ?>)" class="text-green-600 hover:text-green-800">Resolve</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($totalPages > 1): ?>
            <div class="mt-6 flex justify-center gap-2">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&severity=<?php echo $severity; ?>&resolved=<?php echo $resolved; ?>" class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&severity=<?php echo $severity; ?>&resolved=<?php echo $resolved; ?>" 
                       class="px-4 py-2 <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-white border border-gray-300'; ?> rounded-lg hover:bg-blue-50">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&severity=<?php echo $severity; ?>&resolved=<?php echo $resolved; ?>" class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        document.getElementById('severityFilter').addEventListener('change', function() {
            const severity = this.value;
            const resolved = document.getElementById('resolvedFilter').value;
            window.location.href = `?severity=${severity}&resolved=${resolved}`;
        });
        
        document.getElementById('resolvedFilter').addEventListener('change', function() {
            const resolved = this.value;
            const severity = document.getElementById('severityFilter').value;
            window.location.href = `?severity=${severity}&resolved=${resolved}`;
        });
        
        async function resolveAlert(alertId) {
            if (!confirm('Mark this alert as resolved?')) {
                return;
            }
            
            try {
                const response = await fetch('/cardswaphubs/api/admin/fraud-alerts/resolve.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ alert_id: alertId })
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


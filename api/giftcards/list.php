<?php
/**
 * Gift Cards List API
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

Security::startSession();
Security::requireLogin();
header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$isAdmin = Security::isAdmin();

$status = $_GET['status'] ?? '';
$limit = intval($_GET['limit'] ?? 50);
$offset = intval($_GET['offset'] ?? 0);

$query = "
    SELECT gc.*, gct.name as gift_card_type_name, 
           u.email as user_email, u.first_name, u.last_name
    FROM gift_cards gc
    JOIN gift_card_types gct ON gc.gift_card_type_id = gct.id
    JOIN users u ON gc.user_id = u.id
    WHERE 1=1
";

$params = [];

if (!$isAdmin) {
    $query .= " AND gc.user_id = ?";
    $params[] = $userId;
}

if (!empty($status)) {
    $query .= " AND gc.status = ?";
    $params[] = $status;
}

$query .= " ORDER BY gc.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($query);
$stmt->execute($params);
$giftCards = $stmt->fetchAll();

jsonResponse(true, 'Gift cards retrieved', $giftCards);


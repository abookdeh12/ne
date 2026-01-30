<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

if (!$client_id) {
    echo json_encode(['success' => false, 'has_unpaid' => false]);
    exit();
}

// Find the last package end date
$stmt = $pdo->prepare("SELECT end_date FROM client_packages WHERE client_id = ? ORDER BY end_date DESC LIMIT 1");
$stmt->execute([$client_id]);
$last_pkg = $stmt->fetch();

$check_from = $last_pkg ? $last_pkg['end_date'] : '2000-01-01';

// Count attendance after the last package expired
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT DATE(check_in_time)) as count, MIN(DATE(check_in_time)) as first_date 
    FROM attendance 
    WHERE client_id = ? AND DATE(check_in_time) > ?
");
$stmt->execute([$client_id, $check_from]);
$unpaid = $stmt->fetch();

echo json_encode([
    'success' => true,
    'has_unpaid' => $unpaid['count'] > 0,
    'count' => $unpaid['count'],
    'first_date' => $unpaid['first_date']
]);

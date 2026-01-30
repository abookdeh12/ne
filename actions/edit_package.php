<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;
$name = trim($data['name'] ?? '');
$price = floatval($data['price'] ?? 0);
$currency = strtoupper($data['currency'] ?? 'USD');
$duration = intval($data['duration'] ?? 0);
$active = intval($data['active'] ?? 1);

if (!$id || !$name || $price <= 0 || $duration <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit();
}

if (!in_array($currency, ['USD', 'LBP'])) {
    $currency = 'USD';
}

try {
    $stmt = $pdo->prepare("UPDATE packages SET name = ?, price = ?, currency = ?, duration = ?, active = ? WHERE id = ?");
    $stmt->execute([$name, $price, $currency, $duration, $active, $id]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

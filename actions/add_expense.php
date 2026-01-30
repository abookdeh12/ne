<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['description']) || !isset($data['amount'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request - missing required fields']);
    exit();
}

$description = trim($data['description']);
$amount = floatval($data['amount']);
$currency = $data['currency'] ?? 'USD';
$expense_date = $data['expense_date'] ?? date('Y-m-d');

if (empty($description) || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Description and amount are required']);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO expenses (description, amount, currency, expense_date) 
                           VALUES (?, ?, ?, ?)");
    $stmt->execute([$description, $amount, $currency, $expense_date]);
    
    echo json_encode(['success' => true, 'message' => 'Expense added successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

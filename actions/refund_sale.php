<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$sale_id = $data['sale_id'];

try {
    // Get sale details
    $stmt = $pdo->prepare("SELECT * FROM pos_sales WHERE id = ? AND refunded = 0");
    $stmt->execute([$sale_id]);
    $sale = $stmt->fetch();
    
    if (!$sale) {
        echo json_encode(['success' => false, 'message' => 'Sale not found or already refunded']);
        exit();
    }
    
    $pdo->beginTransaction();
    
    // Mark sale as refunded
    $stmt = $pdo->prepare("UPDATE pos_sales SET refunded = 1 WHERE id = ?");
    $stmt->execute([$sale_id]);
    
    // Check if this sale was a debt payment
    if ($sale['item_id'] === NULL && $sale['client_id'] !== NULL) {
        // This was likely a debt payment (recorded in pay_debt.php)
        // We should find the last paid debts for this client and mark them as unpaid again
        // Note: This is a bit tricky since pay_debt.php doesn't link pos_sales to specific debts.
        // We'll mark debts paid on the same day as the sale as unpaid.
        $stmt = $pdo->prepare("UPDATE debts SET paid = 0, paid_date = NULL 
                               WHERE client_id = ? AND DATE(paid_date) = DATE(?) AND paid = 1");
        $stmt->execute([$sale['client_id'], $sale['sale_date']]);
    }
    
    // Restore stock
    if ($sale['item_id']) {
        $stmt = $pdo->prepare("UPDATE items SET stock = stock + ? WHERE id = ?");
        $stmt->execute([$sale['quantity'], $sale['item_id']]);
    }
    
    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

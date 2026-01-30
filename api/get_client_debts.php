<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

if (!$client_id) {
    echo json_encode(['success' => false, 'message' => 'Client ID required']);
    exit();
}

try {
    // Ensure quantity column exists
    try {
        $pdo->exec("ALTER TABLE debts ADD COLUMN quantity INT DEFAULT 1");
    } catch (Exception $e) {
        // Column might already exist
    }
    
    // Get all unpaid debts for this client with item details and quantity
    $stmt = $pdo->prepare("
        SELECT d.id, d.client_id, d.item_id, d.amount, 
               IFNULL(d.quantity, 1) as quantity, 
               d.created_at,
               IFNULL(i.name, 'Unknown Item') as item_name 
        FROM debts d
        LEFT JOIN items i ON d.item_id = i.id
        WHERE d.client_id = ? AND d.paid = 0
        ORDER BY d.created_at DESC
    ");
    $stmt->execute([$client_id]);
    $debts = $stmt->fetchAll();
    
    // Get client name
    $stmt = $pdo->prepare("SELECT name, family_name FROM clients WHERE id = ?");
    $stmt->execute([$client_id]);
    $client = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'client' => $client,
        'debts' => $debts
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

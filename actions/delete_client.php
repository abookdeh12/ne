<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$client_id = $data['id'] ?? 0;

if (!$client_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid client ID']);
    exit();
}

// Check if client has active package
$stmt = $pdo->prepare("SELECT id FROM client_packages WHERE client_id = ? AND end_date >= CURDATE()");
$stmt->execute([$client_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete client with active package']);
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Delete related records first
    $pdo->prepare("DELETE FROM attendance WHERE client_id = ?")->execute([$client_id]);
    $pdo->prepare("DELETE FROM debts WHERE client_id = ?")->execute([$client_id]);
    $pdo->prepare("DELETE FROM whatsapp_logs WHERE client_id = ?")->execute([$client_id]);
    
    // Delete package sales related to this client
    $stmt = $pdo->prepare("SELECT id FROM client_packages WHERE client_id = ?");
    $stmt->execute([$client_id]);
    while ($cp = $stmt->fetch()) {
        $pdo->prepare("DELETE FROM package_sales WHERE client_package_id = ?")->execute([$cp['id']]);
    }
    
    // Delete client packages
    $pdo->prepare("DELETE FROM client_packages WHERE client_id = ?")->execute([$client_id]);
    
    // Delete client
    $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$client_id]);
    
    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error deleting client: ' . $e->getMessage()]);
}
?>

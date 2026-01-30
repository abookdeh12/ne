<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$client_id = $data['client_id'];

try {
    $pdo->beginTransaction();
    
    // Get the latest package for this client
    $stmt = $pdo->prepare("
        SELECT cp.id as cp_id, ps.id as ps_id, ps.amount, ps.currency
        FROM client_packages cp
        LEFT JOIN package_sales ps ON ps.client_package_id = cp.id
        WHERE cp.client_id = ?
        ORDER BY cp.end_date DESC
        LIMIT 1
    ");
    $stmt->execute([$client_id]);
    $package = $stmt->fetch();
    
    if (!$package) {
        echo json_encode(['success' => false, 'message' => 'No package found for this client']);
        exit();
    }
    
    // Delete the package sale (this removes from dashboard)
    if ($package['ps_id']) {
        $stmt = $pdo->prepare("DELETE FROM package_sales WHERE id = ?");
        $stmt->execute([$package['ps_id']]);
    }
    
    // Delete the client package
    $stmt = $pdo->prepare("DELETE FROM client_packages WHERE id = ?");
    $stmt->execute([$package['cp_id']]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Package refunded successfully']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

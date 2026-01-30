<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

try {
    // Update expired packages status
    $stmt = $pdo->exec("UPDATE client_packages SET status = 'expired' WHERE end_date < CURDATE() AND status = 'active'");
    
    // Get active clients count
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT c.id) as total FROM clients c 
                          JOIN client_packages cp ON c.id = cp.client_id 
                          WHERE cp.end_date >= CURDATE() AND cp.status = 'active'");
    $stmt->execute();
    $active = $stmt->fetch()['total'];
    
    // Get expired clients count
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT c.id) as total FROM clients c 
                          JOIN client_packages cp ON c.id = cp.client_id 
                          WHERE cp.end_date < CURDATE()");
    $stmt->execute();
    $expired = $stmt->fetch()['total'];
    
    echo json_encode(['success' => true, 'active' => $active, 'expired' => $expired]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid package ID']);
    exit();
}

// Check if package is used by any active client
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM client_packages WHERE package_id = ? AND end_date >= CURDATE()");
$stmt->execute([$id]);
$activeCount = $stmt->fetch()['count'];

if ($activeCount > 0) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete package. It is assigned to ' . $activeCount . ' active client(s). Deactivate it instead.']);
    exit();
}

try {
    // Set package as inactive instead of deleting if it has history
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM client_packages WHERE package_id = ?");
    $stmt->execute([$id]);
    $historyCount = $stmt->fetch()['count'];
    
    if ($historyCount > 0) {
        // Just deactivate
        $stmt = $pdo->prepare("UPDATE packages SET active = 0 WHERE id = ?");
        $stmt->execute([$id]);
    } else {
        // Safe to delete
        $stmt = $pdo->prepare("DELETE FROM packages WHERE id = ?");
        $stmt->execute([$id]);
    }
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

$name = $data['name'];
$price = $data['price'];
$currency = $data['currency'];
$duration = $data['duration'];
$visits_allowed = isset($data['visits_allowed']) ? intval($data['visits_allowed']) : 0;

try {
    // Ensure visits_allowed column exists
    try {
        $pdo->exec("ALTER TABLE packages ADD COLUMN visits_allowed INT DEFAULT 0");
    } catch (Exception $e) {
        // Column might already exist
    }
    
    $stmt = $pdo->prepare("INSERT INTO packages (name, price, currency, duration, visits_allowed) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $price, $currency, $duration, $visits_allowed]);
    
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

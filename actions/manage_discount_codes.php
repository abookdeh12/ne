<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

try {
    // Create table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS discount_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(50) UNIQUE NOT NULL,
        discount_amount DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    if ($action == 'add') {
        $code = strtoupper(trim($data['code']));
        $amount = floatval($data['amount']);
        
        if (empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Code is required']);
            exit();
        }
        
        if ($amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'Discount amount must be greater than 0']);
            exit();
        }
        
        $stmt = $pdo->prepare("INSERT INTO discount_codes (code, discount_amount) VALUES (?, ?)");
        $stmt->execute([$code, $amount]);
        
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
        
    } elseif ($action == 'delete') {
        $id = intval($data['id']);
        
        $stmt = $pdo->prepare("DELETE FROM discount_codes WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true]);
        
    } elseif ($action == 'validate') {
        $code = strtoupper(trim($data['code']));
        
        $stmt = $pdo->prepare("SELECT * FROM discount_codes WHERE code = ?");
        $stmt->execute([$code]);
        $discount = $stmt->fetch();
        
        if ($discount) {
            echo json_encode([
                'success' => true, 
                'valid' => true, 
                'discount_amount' => $discount['discount_amount']
            ]);
        } else {
            echo json_encode([
                'success' => true, 
                'valid' => false, 
                'message' => 'Invalid discount code'
            ]);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        echo json_encode(['success' => false, 'message' => 'This code already exists']);
    } else {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>

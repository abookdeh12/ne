<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'];

// Get client ID
if (isset($data['client_id']) && $data['client_id']) {
    $client_id = $data['client_id'];
} else {
    $search = $data['search'];
    $stmt = $pdo->prepare("SELECT id FROM clients WHERE name LIKE ? OR family_name LIKE ? OR phone LIKE ? LIMIT 1");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
    $client = $stmt->fetch();
    
    if (!$client) {
        echo json_encode(['success' => false, 'message' => 'Client not found']);
        exit();
    }
    $client_id = $client['id'];
}

// Get active package
$stmt = $pdo->prepare("SELECT id, end_date FROM client_packages WHERE client_id = ? ORDER BY end_date DESC LIMIT 1");
$stmt->execute([$client_id]);
$package = $stmt->fetch();

if (!$package) {
    echo json_encode(['success' => false, 'message' => 'No package found for this client']);
    exit();
}

try {
    if ($action == 'extend') {
        $days = intval($data['days']);
        $stmt = $pdo->prepare("UPDATE client_packages SET end_date = DATE_ADD(end_date, INTERVAL ? DAY), status = 'active' WHERE id = ?");
        $stmt->execute([$days, $package['id']]);
    } else {
        // change_dates - set new start and end date
        $new_start_date = $data['start_date'];
        $new_end_date = $data['end_date'];
        $stmt = $pdo->prepare("UPDATE client_packages SET start_date = ?, end_date = ?, status = 'active' WHERE id = ?");
        $stmt->execute([$new_start_date, $new_end_date, $package['id']]);
    }
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

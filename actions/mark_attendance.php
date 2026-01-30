<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

// Get client ID either directly or by search
if (isset($data['client_id'])) {
    $client_id = $data['client_id'];
} else {
    $search = $data['search'];
    // Find client
    $stmt = $pdo->prepare("SELECT id FROM clients WHERE name LIKE ? OR family_name LIKE ? OR phone LIKE ? LIMIT 1");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
    $client = $stmt->fetch();
    
    if (!$client) {
        echo json_encode(['success' => false, 'message' => 'Client not found']);
        exit();
    }
    $client_id = $client['id'];
}

// Check if already marked today
$stmt = $pdo->prepare("SELECT id FROM attendance WHERE client_id = ? AND DATE(check_in_time) = CURDATE()");
$stmt->execute([$client_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Attendance already marked today']);
    exit();
}

// Get any package (active or expired) - allow all clients to check in
$stmt = $pdo->prepare("SELECT cp.id as client_package_id, cp.package_id, cp.status, cp.visits_remaining, p.visits_allowed 
                       FROM client_packages cp 
                       LEFT JOIN packages p ON cp.package_id = p.id
                       WHERE cp.client_id = ? ORDER BY cp.end_date DESC LIMIT 1");
$stmt->execute([$client_id]);
$package = $stmt->fetch();

// If no package, use package_id = 0 or null
$package_id = $package ? $package['package_id'] : null;
$status = $package ? $package['status'] : 'none';
$visits_remaining = null;

// Check if this is a visit-based package
if ($package && isset($package['visits_remaining']) && $package['visits_remaining'] !== null) {
    $visits_remaining = intval($package['visits_remaining']);
    
    // Check if visits are exhausted
    if ($visits_remaining <= 0) {
        echo json_encode(['success' => false, 'message' => 'No visits remaining on this package!']);
        exit();
    }
    
    // Decrement visits
    $new_visits = $visits_remaining - 1;
    $stmt = $pdo->prepare("UPDATE client_packages SET visits_remaining = ? WHERE id = ?");
    $stmt->execute([$new_visits, $package['client_package_id']]);
    $visits_remaining = $new_visits;
}

// Mark attendance
$stmt = $pdo->prepare("INSERT INTO attendance (client_id, package_id) VALUES (?, ?)");
$stmt->execute([$client_id, $package_id]);

$status_msg = '';
if ($visits_remaining !== null) {
    $status_msg = " ($visits_remaining visits remaining)";
} elseif ($status == 'expired') {
    $status_msg = ' (Note: Client package is expired!)';
} elseif ($status == 'none') {
    $status_msg = ' (Note: Client has no package!)';
}

echo json_encode([
    'success' => true, 
    'message' => 'Attendance marked' . $status_msg,
    'visits_remaining' => $visits_remaining
]);
?>

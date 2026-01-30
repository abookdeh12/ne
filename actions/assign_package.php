<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$data = $_POST;
$client_id = $data['client_id'];
$package_id = $data['package_id'];
$discount = isset($data['discount']) ? floatval($data['discount']) : 0;
$note = isset($data['note']) ? trim($data['note']) : '';
$backdate = isset($data['backdate']) && $data['backdate'] == '1';

// Get package details
$stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
$stmt->execute([$package_id]);
$package = $stmt->fetch();

if (!$package) {
    echo json_encode(['success' => false, 'message' => 'Package not found']);
    exit();
}

// Calculate final price after discount
$final_price = $package['price'];
if ($discount > 0 && $package['currency'] == 'USD') {
    $final_price = max(0, $package['price'] - $discount);
}

// Calculate dates
$start_date = date('Y-m-d');

// Check for existing active package and add remaining days
$stmt = $pdo->prepare("SELECT end_date FROM client_packages WHERE client_id = ? AND end_date >= CURDATE() ORDER BY end_date DESC LIMIT 1");
$stmt->execute([$client_id]);
$existing_package = $stmt->fetch();

if ($existing_package) {
    // If there's an active package, start the new one after it
    $start_date = $existing_package['end_date'];
} elseif ($backdate) {
    // If user wants to backdate to cover unpaid days
    $stmt = $pdo->prepare("SELECT MIN(DATE(check_in_time)) as first_date FROM attendance 
                           WHERE client_id = ? AND DATE(check_in_time) > (
                               SELECT COALESCE(MAX(end_date), '2000-01-01') FROM client_packages WHERE client_id = ?
                           )");
    $stmt->execute([$client_id, $client_id]);
    $first_unpaid = $stmt->fetch();
    if ($first_unpaid && $first_unpaid['first_date']) {
        $start_date = $first_unpaid['first_date'];
    }
}

$end_date = date('Y-m-d', strtotime($start_date . " + {$package['duration']} days"));

// Check if this is a visit-based package
$visits_allowed = isset($package['visits_allowed']) ? intval($package['visits_allowed']) : 0;

try {
    // Ensure visits_remaining column exists in client_packages
    try {
        $pdo->exec("ALTER TABLE client_packages ADD COLUMN visits_remaining INT DEFAULT NULL");
    } catch (Exception $e) {
        // Column might already exist
    }
    
    // Insert client package with final price and visits
    $stmt = $pdo->prepare("INSERT INTO client_packages (client_id, package_id, start_date, end_date, payment_amount, visits_remaining, note) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)");
    $visits_remaining = $visits_allowed > 0 ? $visits_allowed : null;
    $stmt->execute([$client_id, $package_id, $start_date, $end_date, $final_price, $visits_remaining, $note]);
    
    $client_package_id = $pdo->lastInsertId();
    
    // Record package sale with final price
    $stmt = $pdo->prepare("INSERT INTO package_sales (client_package_id, amount, currency, sale_date) 
                           VALUES (?, ?, ?, CURDATE())");
    $stmt->execute([$client_package_id, $final_price, $package['currency']]);
    
    echo json_encode([
        'success' => true, 
        'final_price' => $final_price, 
        'discount' => $discount,
        'visits_remaining' => $visits_remaining
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

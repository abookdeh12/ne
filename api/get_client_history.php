<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

if (!$client_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid client ID']);
    exit();
}

// Get client details
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$client_id]);
$client = $stmt->fetch();

if (!$client) {
    echo json_encode(['success' => false, 'message' => 'Client not found']);
    exit();
}

// Get attendance history
$stmt = $pdo->prepare("
    SELECT a.*, p.name as package_name
    FROM attendance a
    LEFT JOIN packages p ON a.package_id = p.id
    WHERE a.client_id = ?
    ORDER BY a.check_in_time DESC
");
$stmt->execute([$client_id]);
$attendance = $stmt->fetchAll();

// Get package history
$stmt = $pdo->prepare("
    SELECT ps.*, p.name as package_name, cp.start_date, cp.end_date, cp.note
    FROM package_sales ps
    JOIN client_packages cp ON ps.client_package_id = cp.id
    JOIN packages p ON cp.package_id = p.id
    WHERE cp.client_id = ?
    ORDER BY ps.sale_date DESC
");
$stmt->execute([$client_id]);
$packages = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'client' => $client,
    'attendance' => $attendance,
    'packages' => $packages
]);

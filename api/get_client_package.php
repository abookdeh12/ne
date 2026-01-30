<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    exit();
}

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;

$stmt = $pdo->prepare("
    SELECT cp.*, p.name, p.price as amount, p.currency
    FROM client_packages cp
    JOIN packages p ON cp.package_id = p.id
    WHERE cp.client_id = ?
    ORDER BY cp.end_date DESC
    LIMIT 1
");
$stmt->execute([$client_id]);
$package = $stmt->fetch();

if ($package) {
    echo json_encode([
        'success' => true,
        'package' => $package
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No package found'
    ]);
}
?>

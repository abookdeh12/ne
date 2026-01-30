<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    exit();
}

$target = isset($_GET['target']) ? $_GET['target'] : 'all';

switch ($target) {
    case 'active':
        $stmt = $pdo->query("
            SELECT DISTINCT c.id, c.name, c.family_name, c.phone
            FROM clients c
            JOIN client_packages cp ON c.id = cp.client_id
            WHERE cp.end_date >= CURDATE() AND c.phone IS NOT NULL AND c.phone != ''
            ORDER BY c.name
        ");
        break;
        
    case 'expired':
        $stmt = $pdo->query("
            SELECT DISTINCT c.id, c.name, c.family_name, c.phone
            FROM clients c
            JOIN client_packages cp ON c.id = cp.client_id
            WHERE cp.end_date < CURDATE() AND c.phone IS NOT NULL AND c.phone != ''
            ORDER BY c.name
        ");
        break;
        
    default: // all
        $stmt = $pdo->query("
            SELECT c.id, c.name, c.family_name, c.phone
            FROM clients c
            WHERE c.phone IS NOT NULL AND c.phone != ''
            ORDER BY c.name
        ");
        break;
}

$clients = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'clients' => $clients,
    'count' => count($clients)
]);
?>

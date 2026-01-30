<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    exit();
}

$search = isset($_GET['q']) ? $_GET['q'] : '';

if (strlen($search) < 1) {
    echo json_encode([]);
    exit();
}

$stmt = $pdo->prepare("
    SELECT c.id, c.name, c.family_name, c.phone 
    FROM clients c
    WHERE c.name LIKE ? 
       OR c.family_name LIKE ? 
       OR c.phone LIKE ? 
       OR CONCAT(c.name, ' ', c.family_name) LIKE ?
    ORDER BY 
        CASE 
            WHEN c.name LIKE ? THEN 1
            WHEN c.family_name LIKE ? THEN 2
            ELSE 3
        END, c.name
    LIMIT 20
");
$searchTerm = "%$search%";
$startsWithTerm = "$search%";
$stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $startsWithTerm, $startsWithTerm]);
$clients = $stmt->fetchAll();

echo json_encode($clients);
?>

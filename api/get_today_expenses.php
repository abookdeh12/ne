<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode([]);
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM expenses WHERE expense_date = CURDATE() ORDER BY created_at DESC");
$stmt->execute();
$expenses = $stmt->fetchAll();

echo json_encode($expenses);
?>

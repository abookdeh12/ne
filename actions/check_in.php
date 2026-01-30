<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $client_id = $_POST['client_id'];
    $package_id = $_POST['package_id'] ?? null;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO attendance (client_id, package_id) VALUES (?, ?)");
        $stmt->execute([$client_id, $package_id]);
        
        header('Location: ../attendance.php?success=1');
    } catch (Exception $e) {
        header('Location: ../attendance.php?error=1');
    }
} else {
    header('Location: ../attendance.php');
}
?>

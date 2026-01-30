<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if ($_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Only admins can disable staff accounts']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'];

try {
    // Remove all permissions to effectively disable the account
    $stmt = $pdo->prepare("UPDATE staff_permissions SET 
                          dashboard_access = 0,
                          clients_access = 0,
                          gym_access = 0,
                          pos_access = 0,
                          reports_access = 0,
                          packages_items_access = 0,
                          social_media_access = 0,
                          settings_access = 0
                          WHERE user_id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Staff account disabled']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

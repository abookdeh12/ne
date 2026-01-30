<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? 0;
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';
$permissions = $data['permissions'] ?? [];

if (!$id || !$username) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Check if username already exists for another user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmt->execute([$username, $id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Username already exists']);
        exit();
    }
    
    // Update user
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, plain_password = ? WHERE id = ?");
        $stmt->execute([$username, $hashed_password, $password, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->execute([$username, $id]);
    }
    
    // Update permissions
    $stmt = $pdo->prepare("UPDATE staff_permissions SET 
        dashboard_access = ?,
        clients_access = ?,
        gym_access = ?,
        pos_access = ?,
        reports_access = ?,
        packages_items_access = ?,
        social_media_access = ?,
        settings_access = ?
        WHERE user_id = ?");
    
    $stmt->execute([
        isset($permissions['dashboard_access']) && $permissions['dashboard_access'] ? 1 : 0,
        isset($permissions['clients_access']) && $permissions['clients_access'] ? 1 : 0,
        isset($permissions['gym_access']) && $permissions['gym_access'] ? 1 : 0,
        isset($permissions['pos_access']) && $permissions['pos_access'] ? 1 : 0,
        isset($permissions['reports_access']) && $permissions['reports_access'] ? 1 : 0,
        isset($permissions['packages_items_access']) && $permissions['packages_items_access'] ? 1 : 0,
        isset($permissions['social_media_access']) && $permissions['social_media_access'] ? 1 : 0,
        isset($permissions['settings_access']) && $permissions['settings_access'] ? 1 : 0,
        $id
    ]);
    
    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>

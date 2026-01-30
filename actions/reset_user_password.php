<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $data['user_id'] ?? 0;
$new_password = $data['new_password'] ?? '';

if (empty($user_id) || empty($new_password)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

// Hash the new password
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

// Update password (both hashed and plain)
$stmt = $pdo->prepare("UPDATE users SET password = ?, plain_password = ? WHERE id = ?");
$stmt->execute([$hashed_password, $new_password, $user_id]);

echo json_encode(['success' => true]);
?>

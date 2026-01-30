<?php
// Setup script - Run this once to create admin user with correct password
$host = 'localhost';
$dbname = 'u947795727_gym';
$username = 'u947795727_gym';
$password = '#rBWa?bnZR3';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Add plain_password column if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN plain_password VARCHAR(255) DEFAULT NULL");
    } catch (PDOException $e) {}
    
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $plain_password = 'admin123';
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        $stmt = $pdo->prepare("UPDATE users SET password = ?, plain_password = ? WHERE username = 'admin'");
        $stmt->execute([$admin_password, $plain_password]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, plain_password, role) VALUES ('admin', ?, ?, 'admin')");
        $stmt->execute([$admin_password, $plain_password]);
        $user_id = $pdo->lastInsertId();
        $stmt = $pdo->prepare("INSERT INTO staff_permissions (user_id, dashboard_access, clients_access, gym_access, pos_access, reports_access, packages_items_access, social_media_access, settings_access) VALUES (?, 1, 1, 1, 1, 1, 1, 1, 1)");
        $stmt->execute([$user_id]);
    }
    
    // Update existing users plain_password
    $stmt = $pdo->query("SELECT id, username FROM users WHERE plain_password IS NULL OR plain_password = ''");
    while ($user = $stmt->fetch()) {
        $pdo->prepare("UPDATE users SET plain_password = ? WHERE id = ?")->execute([$user['username'] . '123', $user['id']]);
    }
    
} catch(PDOException $e) {}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Setup Complete</title>
    <style>
        body { font-family: Arial; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .btn { background: #667eea; color: white; padding: 20px 40px; font-size: 18px; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; }
        .btn:hover { background: #5a6fd6; }
    </style>
</head>
<body>
    <a href="index.php" class="btn">Go to Login Page</a>
</body>
</html>

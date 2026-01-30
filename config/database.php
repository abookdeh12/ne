<?php
// Start session first - before any $_SESSION usage
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
// For Hostinger: Update these credentials with your actual database credentials from Hostinger
// Try localhost first (for local development), then use Hostinger remote host
$host = 'localhost';  // Use localhost for local/Hostinger shared hosting
$dbname = 'u947795727_gym';  // Change to your actual database name
$username = 'u947795727_gym';  // Change to your actual database username
$password = '#rBWa?bnZR3';  // Change to your actual database password

// If localhost doesn't work, uncomment the line below and use the remote host
// $host = 'gymo.absystem.io';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_TIMEOUT => 1,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true
        ]
    );
    
    // Only update expired packages once per hour (cache in session)
    if (!isset($_SESSION['last_package_update']) || (time() - $_SESSION['last_package_update']) > 3600) {
        $pdo->exec("UPDATE client_packages SET status = 'expired' WHERE end_date < CURDATE() AND status = 'active'");
        $_SESSION['last_package_update'] = time();
    }
    
    // Auto-migration for note column - ensure it exists
    try {
        $pdo->exec("ALTER TABLE client_packages ADD COLUMN note TEXT AFTER payment_amount");
    } catch (Exception $e) {
        // Column might already exist
    }
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// Check user permissions
function hasAccess($page) {
    if ($_SESSION['role'] == 'admin') {
        return true;
    }
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM staff_permissions WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $permissions = $stmt->fetch();
    
    $access_map = [
        'dashboard' => 'dashboard_access',
        'clients' => 'clients_access',
        'gym' => 'gym_access',
        'pos' => 'pos_access',
        'reports' => 'reports_access',
        'packages_items' => 'packages_items_access',
        'social_media' => 'social_media_access',
        'settings' => 'settings_access'
    ];
    
    return isset($access_map[$page]) && $permissions[$access_map[$page]];
}
?>

<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $family_name = $_POST['family_name'] ?? '';
    $phone = $_POST['phone'];
    $gender = $_POST['gender'];
    $location = $_POST['location'] ?? '';
    $referral = $_POST['referral'] ?? '';
    $referral_other = $_POST['referral_other'] ?? '';
    $note = $_POST['note'] ?? '';
    
    // Birthday fields
    $birth_year = $_POST['birth_year'] ?? null;
    $birth_month = $_POST['birth_month'] ?? null;
    $birth_day = $_POST['birth_day'] ?? null;
    $birthday = null;
    if ($birth_year && $birth_month && $birth_day) {
        $birthday = sprintf('%04d-%02d-%02d', $birth_year, $birth_month, $birth_day);
    }
    
    // If "Other" is selected, use the referral_other field
    if ($referral == 'Other') {
        $referral = null;
    }
    
    try {
        // Add birthday column if it doesn't exist
        try {
            $pdo->exec("ALTER TABLE clients ADD COLUMN birthday DATE NULL");
        } catch (Exception $e) {
            // Column might already exist
        }
        
        $stmt = $pdo->prepare("INSERT INTO clients (name, family_name, phone, gender, location, referral, referral_other, note, birthday) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $family_name, $phone, $gender, $location, $referral, $referral_other, $note, $birthday]);
        
        header('Location: ../clients.php?success=1');
    } catch (Exception $e) {
        header('Location: ../clients.php?error=1');
    }
} else {
    header('Location: ../clients.php');
}
?>

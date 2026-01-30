<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    die('Unauthorized');
}

$sale_id = isset($_GET['sale_id']) ? intval($_GET['sale_id']) : 0;

if (!$sale_id) {
    die('Invalid Sale ID');
}

// Get sale details
$stmt = $pdo->prepare("
    SELECT ps.*, p.name as package_name, c.name as client_name, c.family_name, cp.start_date, cp.end_date, cp.note
    FROM package_sales ps
    JOIN client_packages cp ON ps.client_package_id = cp.id
    JOIN packages p ON cp.package_id = p.id
    JOIN clients c ON cp.client_id = c.id
    WHERE ps.id = ?
");
$stmt->execute([$sale_id]);
$sale = $stmt->fetch();

if (!$sale) {
    die('Sale not found');
}

// Get system settings
$system_name = 'Gym System';
$phone = '';
$address = '';
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('system_name', 'phone', 'address')");
    while($row = $stmt->fetch()) {
        if ($row['setting_key'] == 'system_name') $system_name = $row['setting_value'];
        if ($row['setting_key'] == 'phone') $phone = $row['setting_value'];
        if ($row['setting_key'] == 'address') $address = $row['setting_value'];
    }
} catch (Exception $e) {}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - <?php echo $sale['id']; ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; width: 80mm; margin: 0 auto; padding: 10px; }
        .header { text-align: center; border-bottom: 1px dashed #000; padding-bottom: 10px; margin-bottom: 10px; }
        .details { margin-bottom: 10px; font-size: 14px; }
        .details div { display: flex; justify-content: space-between; margin-bottom: 5px; }
        .footer { text-align: center; border-top: 1px dashed #000; padding-top: 10px; margin-top: 10px; font-size: 12px; }
        .total { font-weight: bold; font-size: 16px; margin-top: 10px; border-top: 1px solid #000; padding-top: 5px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <h2><?php echo htmlspecialchars($system_name); ?></h2>
        <?php if ($address): ?><p><?php echo htmlspecialchars($address); ?></p><?php endif; ?>
        <?php if ($phone): ?><p>Phone: <?php echo htmlspecialchars($phone); ?></p><?php endif; ?>
    </div>
    
    <div class="details">
        <div><span>Receipt #:</span> <span><?php echo $sale['id']; ?></span></div>
        <div><span>Date:</span> <span><?php echo date('d/m/Y h:i A', strtotime($sale['sale_date'])); ?></span></div>
        <hr>
        <div><span>Client:</span> <span><?php echo htmlspecialchars($sale['client_name'] . ' ' . $sale['family_name']); ?></span></div>
        <div><span>Package:</span> <span><?php echo htmlspecialchars($sale['package_name']); ?></span></div>
        <div><span>Valid:</span> <span><?php echo date('d/m/Y', strtotime($sale['start_date'])); ?> - <?php echo date('d/m/Y', strtotime($sale['end_date'])); ?></span></div>
        <?php if ($sale['note']): ?>
            <div style="font-style: italic; font-size: 12px; margin-top: 5px;">Note: <?php echo htmlspecialchars($sale['note']); ?></div>
        <?php endif; ?>
        <div class="total">
            <span>Total Paid:</span>
            <span><?php echo $sale['currency'] == 'USD' ? '$' : 'L.L. '; ?><?php echo number_format($sale['amount'], $sale['currency'] == 'USD' ? 2 : 0); ?></span>
        </div>
    </div>
    
    <div class="footer">
        <p>Thank you for your business!</p>
    </div>
    
    <div class="no-print" style="margin-top: 20px; text-align: center;">
        <button onclick="window.close()">Close Window</button>
    </div>
</body>
</html>

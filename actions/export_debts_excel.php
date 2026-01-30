<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

// Ensure quantity column exists
try {
    $pdo->exec("ALTER TABLE debts ADD COLUMN quantity INT DEFAULT 1");
} catch (Exception $e) {
    // Column might already exist
}

// Get all debt details with item names and quantities
try {
    $stmt = $pdo->query("
        SELECT c.id, c.name, c.family_name, c.phone, 
               d.amount, IFNULL(d.quantity, 1) as quantity, d.created_at,
               IFNULL(i.name, 'Unknown Item') as item_name
        FROM clients c
        JOIN debts d ON c.id = d.client_id
        LEFT JOIN items i ON d.item_id = i.id
        WHERE d.paid = 0
        ORDER BY c.name, d.created_at DESC
    ");
    $debts = $stmt->fetchAll();
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="pending_debts_' . date('Y-m-d') . '.xls"');
header('Cache-Control: max-age=0');

// Output Excel content
echo "<table border='1'>";
echo "<tr style='background-color: #f0f0f0; font-weight: bold;'>";
echo "<th>#</th>";
echo "<th>Client Name</th>";
echo "<th>Family Name</th>";
echo "<th>Phone</th>";
echo "<th>Item Name</th>";
echo "<th>Quantity</th>";
echo "<th>Amount (L.L.)</th>";
echo "<th>Date</th>";
echo "</tr>";

$counter = 1;
$grandTotal = 0;
foreach ($debts as $debt) {
    echo "<tr>";
    echo "<td>" . $counter++ . "</td>";
    echo "<td>" . htmlspecialchars($debt['name']) . "</td>";
    echo "<td>" . htmlspecialchars($debt['family_name'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($debt['phone']) . "</td>";
    echo "<td>" . htmlspecialchars($debt['item_name'] ?? 'N/A') . "</td>";
    echo "<td>" . ($debt['quantity'] ?? 1) . "</td>";
    echo "<td>" . number_format($debt['amount'], 0) . "</td>";
    echo "<td>" . date('Y-m-d', strtotime($debt['created_at'])) . "</td>";
    echo "</tr>";
    $grandTotal += $debt['amount'];
}

echo "<tr style='background-color: #fff3cd; font-weight: bold;'>";
echo "<td colspan='6' style='text-align: right;'>Grand Total:</td>";
echo "<td>" . number_format($grandTotal, 0) . "</td>";
echo "<td></td>";
echo "</tr>";

echo "</table>";
?>

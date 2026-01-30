<?php
// Clean any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

require_once '../config/database.php';

// Get system settings
$system_name = 'Gym System';
try {
    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'system_name'");
    $res = $stmt->fetch();
    if ($res) {
        $system_name = $res['setting_value'];
    }
} catch (Exception $e) {
    // Table might not exist yet
}

// Get today's date
$today = date('Y-m-d');
$todayFormatted = date('d/m/Y');
$dayName = date('l');

// Initialize arrays
$package_sales = [];
$pos_sales = [];
$expenses = [];

// Check if user is logged in
if (!isLoggedIn()) {
    // If not logged in, still allow export but show empty data
    // Arrays are already empty
} else {

    // Get package sales - with error handling
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.name as client_name,
                c.family_name as client_family,
                p.name as package_name,
                ps.amount,
                ps.currency,
                ps.sale_date,
                'Package' as type,
                cp.note
            FROM package_sales ps
            JOIN client_packages cp ON ps.client_package_id = cp.id
            JOIN clients c ON cp.client_id = c.id
            JOIN packages p ON cp.package_id = p.id
            WHERE ps.sale_date = CURDATE()
        ");
        $stmt->execute();
        $package_sales = $stmt->fetchAll();
    } catch (Exception $e) {
        // Table doesn't exist or other error - keep empty array
    }

    // Get POS sales - with error handling
    try {
        $stmt = $pdo->prepare("
            SELECT 
                IFNULL(c.name, 'Walk-in') as client_name,
                IFNULL(c.family_name, '') as client_family,
                i.name as item_name,
                pos.total_amount as amount,
                pos.currency,
                pos.sale_date,
                pos.quantity,
                CASE WHEN pos.refunded = 1 THEN 'Refunded' ELSE 'POS' END as type,
                '' as note
            FROM pos_sales pos
            LEFT JOIN items i ON pos.item_id = i.id
            LEFT JOIN clients c ON pos.client_id = c.id
            WHERE DATE(pos.sale_date) = CURDATE()
        ");
        $stmt->execute();
        $pos_sales = $stmt->fetchAll();
    } catch (Exception $e) {
        // Table doesn't exist or other error - keep empty array
    }

    // Get expenses - with error handling
    try {
        $stmt = $pdo->prepare("SELECT * FROM expenses WHERE expense_date = CURDATE()");
        $stmt->execute();
        $expenses = $stmt->fetchAll();
    } catch (Exception $e) {
        // Table doesn't exist or other error - keep empty array
    }
}

// Calculate totals
$total_usd = 0;
$total_lbp = 0;

foreach ($package_sales as $sale) {
    if ($sale['currency'] == 'USD') $total_usd += $sale['amount'];
    else $total_lbp += $sale['amount'];
}

foreach ($pos_sales as $sale) {
    if ($sale['type'] != 'Refunded') {
        if ($sale['currency'] == 'USD') $total_usd += $sale['amount'];
        else $total_lbp += $sale['amount'];
    }
}

$total_expenses_usd = 0;
$total_expenses_lbp = 0;
foreach ($expenses as $exp) {
    if ($exp['currency'] == 'USD') $total_expenses_usd += $exp['amount'];
    else $total_expenses_lbp += $exp['amount'];
}

// Generate Excel file - with proper headers
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $system_name . '_Dashboard_' . $today . '.xls"');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: 0');
header('Pragma: public');

echo "<html><head><meta charset='UTF-8'></head><body>";
echo "<h1>" . htmlspecialchars($system_name) . "</h1>";
echo "<h2>Daily Report - $todayFormatted ($dayName)</h2>";

echo "<h2>Summary</h2>";
echo "<table border='1'>";
echo "<tr><th>Description</th><th>USD</th><th>LBP</th></tr>";
echo "<tr><td>Total Sales</td><td>\$" . number_format($total_usd, 2) . "</td><td>L.L. " . number_format($total_lbp, 0) . "</td></tr>";
echo "<tr><td>Total Expenses</td><td>\$" . number_format($total_expenses_usd, 2) . "</td><td>L.L. " . number_format($total_expenses_lbp, 0) . "</td></tr>";
echo "<tr><td><strong>Net Total</strong></td><td><strong>\$" . number_format($total_usd - $total_expenses_usd, 2) . "</strong></td><td><strong>L.L. " . number_format($total_lbp - $total_expenses_lbp, 0) . "</strong></td></tr>";
echo "</table>";

echo "<h2>Package Sales</h2>";
echo "<table border='1'>";
echo "<tr><th>Time</th><th>Client Name</th><th>Family Name</th><th>Package</th><th>Amount</th><th>Currency</th><th>Note</th></tr>";
foreach ($package_sales as $sale) {
    echo "<tr>";
    echo "<td>" . date('d/m/Y h:i A', strtotime($sale['sale_date'])) . "</td>";
    echo "<td>" . htmlspecialchars($sale['client_name']) . "</td>";
    echo "<td>" . htmlspecialchars($sale['client_family']) . "</td>";
    echo "<td>" . htmlspecialchars($sale['package_name']) . "</td>";
    echo "<td>" . number_format($sale['amount'], 2) . "</td>";
    echo "<td>" . $sale['currency'] . "</td>";
    echo "<td>" . htmlspecialchars($sale['note'] ?? '') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>POS Sales</h2>";
echo "<table border='1'>";
echo "<tr><th>Time</th><th>Client Name</th><th>Family Name</th><th>Item</th><th>Qty</th><th>Amount</th><th>Currency</th><th>Status</th></tr>";
foreach ($pos_sales as $sale) {
    echo "<tr>";
    echo "<td>" . date('d/m/Y h:i A', strtotime($sale['sale_date'])) . "</td>";
    echo "<td>" . htmlspecialchars($sale['client_name']) . "</td>";
    echo "<td>" . htmlspecialchars($sale['client_family']) . "</td>";
    echo "<td>" . htmlspecialchars($sale['item_name']) . "</td>";
    echo "<td>" . $sale['quantity'] . "</td>";
    echo "<td>" . number_format($sale['amount'], 0) . "</td>";
    echo "<td>" . $sale['currency'] . "</td>";
    echo "<td>" . $sale['type'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h2>Expenses</h2>";
echo "<table border='1'>";
echo "<tr><th>Description</th><th>Amount</th><th>Currency</th></tr>";
foreach ($expenses as $exp) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($exp['description']) . "</td>";
    echo "<td>" . number_format($exp['amount'], 2) . "</td>";
    echo "<td>" . $exp['currency'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "</body></html>";

// Ensure no extra output
exit();
?>

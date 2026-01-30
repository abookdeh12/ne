<?php
require_once '../config/database.php';

if (!isLoggedIn()) {
    header('Location: ../index.php');
    exit();
}

$type = isset($_GET['type']) ? $_GET['type'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $type . '_' . date('Y-m-d') . '.xls"');
header('Cache-Control: max-age=0');

// Get system settings
$system_name = 'Gym System';
try {
    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'system_name'");
    $res = $stmt->fetch();
    if ($res) {
        $system_name = $res['setting_value'];
    }
} catch (Exception $e) {
}

echo "<html><head><meta charset='UTF-8'></head><body>";
echo "<h1>" . htmlspecialchars($system_name) . "</h1>";

switch ($type) {
    case 'all_clients':
        $stmt = $pdo->query("
            SELECT c.*, 
                   COALESCE(cp.status, 'No Package') as membership_status,
                   cp.end_date as membership_ends
            FROM clients c
            LEFT JOIN (
                SELECT client_id, status, end_date 
                FROM client_packages 
                WHERE id IN (SELECT MAX(id) FROM client_packages GROUP BY client_id)
            ) cp ON c.id = cp.client_id
            ORDER BY c.name
        ");
        $clients = $stmt->fetchAll();
        
        echo "<h2>All Clients Report - " . date('d/m/Y') . "</h2>";
        echo "<table border='1'>";
        echo "<tr><th>#</th><th>Name</th><th>Family Name</th><th>Phone</th><th>Gender</th><th>Referral</th><th>Status</th><th>Membership Ends</th><th>Joined</th></tr>";
        $i = 1;
        foreach ($clients as $c) {
            echo "<tr>";
            echo "<td>" . $i++ . "</td>";
            echo "<td>" . htmlspecialchars($c['name']) . "</td>";
            echo "<td>" . htmlspecialchars($c['family_name']) . "</td>";
            echo "<td>" . $c['phone'] . "</td>";
            echo "<td>" . ucfirst($c['gender']) . "</td>";
            echo "<td>" . htmlspecialchars($c['referral'] ?: $c['referral_other']) . "</td>";
            echo "<td>" . ucfirst($c['membership_status']) . "</td>";
            echo "<td>" . ($c['membership_ends'] ?: '-') . "</td>";
            echo "<td>" . date('Y-m-d', strtotime($c['created_at'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        break;

    case 'expiring_on':
        $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
        $stmt = $pdo->prepare("
            SELECT c.*, cp.end_date as membership_ends, p.name as package_name, cp.note
            FROM clients c
            JOIN client_packages cp ON c.id = cp.client_id
            JOIN packages p ON cp.package_id = p.id
            WHERE cp.end_date = ?
            ORDER BY c.name
        ");
        $stmt->execute([$date]);
        $clients = $stmt->fetchAll();
        
        echo "<h2>Clients Expiring on " . date('d/m/Y', strtotime($date)) . "</h2>";
        echo "<table border='1'>";
        echo "<tr><th>#</th><th>Name</th><th>Family Name</th><th>Phone</th><th>Gender</th><th>Package</th><th>Expiry Date</th><th>Note</th></tr>";
        $i = 1;
        foreach ($clients as $c) {
            echo "<tr>";
            echo "<td>" . $i++ . "</td>";
            echo "<td>" . htmlspecialchars($c['name']) . "</td>";
            echo "<td>" . htmlspecialchars($c['family_name']) . "</td>";
            echo "<td>" . $c['phone'] . "</td>";
            echo "<td>" . ucfirst($c['gender']) . "</td>";
            echo "<td>" . htmlspecialchars($c['package_name']) . "</td>";
            echo "<td>" . date('d/m/Y', strtotime($c['membership_ends'])) . "</td>";
            echo "<td>" . htmlspecialchars($c['note'] ?? '') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        break;
        
    case 'active_clients':
        $stmt = $pdo->query("
            SELECT c.*, cp.end_date as membership_ends, p.name as package_name
            FROM clients c
            JOIN client_packages cp ON c.id = cp.client_id
            JOIN packages p ON cp.package_id = p.id
            WHERE cp.end_date >= CURDATE()
            AND cp.id IN (SELECT MAX(id) FROM client_packages GROUP BY client_id)
            ORDER BY c.name
        ");
        $clients = $stmt->fetchAll();
        
        echo "<h2>Active Clients Report - " . date('d/m/Y') . "</h2>";
        echo "<table border='1'>";
        echo "<tr><th>#</th><th>Name</th><th>Family Name</th><th>Phone</th><th>Gender</th><th>Package</th><th>Membership Ends</th></tr>";
        $i = 1;
        foreach ($clients as $c) {
            echo "<tr>";
            echo "<td>" . $i++ . "</td>";
            echo "<td>" . htmlspecialchars($c['name']) . "</td>";
            echo "<td>" . htmlspecialchars($c['family_name']) . "</td>";
            echo "<td>" . $c['phone'] . "</td>";
            echo "<td>" . ucfirst($c['gender']) . "</td>";
            echo "<td>" . htmlspecialchars($c['package_name']) . "</td>";
            echo "<td>" . ($c['membership_ends'] ? date('d/m/Y', strtotime($c['membership_ends'])) : '-') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        break;
        
    case 'expired_clients':
        $stmt = $pdo->query("
            SELECT c.*, cp.end_date as membership_ends, p.name as package_name
            FROM clients c
            JOIN client_packages cp ON c.id = cp.client_id
            JOIN packages p ON cp.package_id = p.id
            WHERE cp.end_date < CURDATE()
            AND c.id NOT IN (
                SELECT client_id FROM client_packages WHERE end_date >= CURDATE()
            )
            AND cp.id IN (SELECT MAX(id) FROM client_packages GROUP BY client_id)
            ORDER BY cp.end_date DESC
        ");
        $clients = $stmt->fetchAll();
        
        echo "<h2>Expired Clients Report - " . date('d/m/Y') . "</h2>";
        echo "<table border='1'>";
        echo "<tr><th>#</th><th>Name</th><th>Family Name</th><th>Phone</th><th>Gender</th><th>Last Package</th><th>Expired On</th></tr>";
        $i = 1;
        foreach ($clients as $c) {
            echo "<tr>";
            echo "<td>" . $i++ . "</td>";
            echo "<td>" . htmlspecialchars($c['name']) . "</td>";
            echo "<td>" . htmlspecialchars($c['family_name']) . "</td>";
            echo "<td>" . $c['phone'] . "</td>";
            echo "<td>" . ucfirst($c['gender']) . "</td>";
            echo "<td>" . htmlspecialchars($c['package_name']) . "</td>";
            echo "<td>" . ($c['membership_ends'] ? date('d/m/Y', strtotime($c['membership_ends'])) : '-') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        break;
        
    case 'new_members':
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   COALESCE(cp.status, 'No Package') as membership_status,
                   p.name as package_name
            FROM clients c
            LEFT JOIN client_packages cp ON c.id = cp.client_id
            LEFT JOIN packages p ON cp.package_id = p.id
            WHERE DATE(c.created_at) BETWEEN ? AND ?
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$start_date, $end_date]);
        $clients = $stmt->fetchAll();
        
        echo "<h2>New Members Report (" . date('d/m/Y', strtotime($start_date)) . " to " . date('d/m/Y', strtotime($end_date)) . ")</h2>";
        echo "<table border='1'>";
        echo "<tr><th>#</th><th>Name</th><th>Family Name</th><th>Phone</th><th>Gender</th><th>Referral</th><th>Package</th><th>Status</th><th>Joined Date</th></tr>";
        $i = 1;
        foreach ($clients as $c) {
            echo "<tr>";
            echo "<td>" . $i++ . "</td>";
            echo "<td>" . htmlspecialchars($c['name']) . "</td>";
            echo "<td>" . htmlspecialchars($c['family_name']) . "</td>";
            echo "<td>" . $c['phone'] . "</td>";
            echo "<td>" . ucfirst($c['gender']) . "</td>";
            echo "<td>" . htmlspecialchars($c['referral'] ?: $c['referral_other']) . "</td>";
            echo "<td>" . htmlspecialchars($c['package_name'] ?: '-') . "</td>";
            echo "<td>" . ucfirst($c['membership_status']) . "</td>";
            echo "<td>" . date('d/m/Y H:i', strtotime($c['created_at'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        break;
        
    case 'daily_revenue':
        // Summary by day
        $stmt = $pdo->prepare("
            SELECT 
                DATE(sale_date) as date,
                SUM(CASE WHEN currency = 'USD' THEN amount ELSE 0 END) as usd_total,
                SUM(CASE WHEN currency = 'LBP' THEN amount ELSE 0 END) as lbp_total
            FROM (
                SELECT sale_date, amount, currency FROM package_sales
                WHERE sale_date BETWEEN ? AND ?
                UNION ALL
                SELECT sale_date, total_amount as amount, currency FROM pos_sales
                WHERE DATE(sale_date) BETWEEN ? AND ? AND refunded = 0
            ) combined
            GROUP BY DATE(sale_date)
            ORDER BY date DESC
        ");
        $stmt->execute([$start_date, $end_date, $start_date, $end_date]);
        $daily = $stmt->fetchAll();
        
        $total_usd = 0;
        $total_lbp = 0;
        
        echo "<h2>Daily Revenue Summary (" . date('d/m/Y', strtotime($start_date)) . " to " . date('d/m/Y', strtotime($end_date)) . ")</h2>";
        echo "<table border='1'>";
        echo "<tr><th>Date</th><th>Day</th><th>USD Total</th><th>LBP Total</th></tr>";
        foreach ($daily as $d) {
            $total_usd += $d['usd_total'];
            $total_lbp += $d['lbp_total'];
            echo "<tr>";
            echo "<td>" . date('d/m/Y', strtotime($d['date'])) . "</td>";
            echo "<td>" . date('l', strtotime($d['date'])) . "</td>";
            echo "<td>\$" . number_format($d['usd_total'], 2) . "</td>";
            echo "<td>L.L. " . number_format($d['lbp_total'], 0) . "</td>";
            echo "</tr>";
        }
        echo "<tr style='font-weight: bold; background: #f0f0f0;'>";
        echo "<td colspan='2'>TOTAL</td>";
        echo "<td>\$" . number_format($total_usd, 2) . "</td>";
        echo "<td>L.L. " . number_format($total_lbp, 0) . "</td>";
        echo "</tr>";
        echo "</table>";
        break;
        
    case 'daily_revenue_details':
        // All days with full details
        $stmt = $pdo->prepare("
            SELECT 
                ps.sale_date as date,
                c.name as client_name,
                c.family_name,
                p.name as item_name,
                ps.amount,
                ps.currency,
                'Package' as type
            FROM package_sales ps
            JOIN client_packages cp ON ps.client_package_id = cp.id
            JOIN clients c ON cp.client_id = c.id
            JOIN packages p ON cp.package_id = p.id
            WHERE ps.sale_date BETWEEN ? AND ?
            
            UNION ALL
            
            SELECT 
                DATE(pos.sale_date) as date,
                IFNULL(c.name, 'Walk-in') as client_name,
                IFNULL(c.family_name, '') as family_name,
                IFNULL(i.name, 'Item') as item_name,
                pos.total_amount as amount,
                pos.currency,
                CASE WHEN pos.refunded = 1 THEN 'Refunded' ELSE 'POS' END as type
            FROM pos_sales pos
            LEFT JOIN items i ON pos.item_id = i.id
            LEFT JOIN clients c ON pos.client_id = c.id
            WHERE DATE(pos.sale_date) BETWEEN ? AND ?
            
            ORDER BY date DESC, type
        ");
        $stmt->execute([$start_date, $end_date, $start_date, $end_date]);
        $sales = $stmt->fetchAll();
        
        $total_usd = 0;
        $total_lbp = 0;
        
        echo "<h2>Daily Revenue Details (" . date('d/m/Y', strtotime($start_date)) . " to " . date('d/m/Y', strtotime($end_date)) . ")</h2>";
        echo "<table border='1'>";
        echo "<tr><th>Date</th><th>Client</th><th>Family Name</th><th>Item/Package</th><th>Amount</th><th>Currency</th><th>Type</th></tr>";
        foreach ($sales as $s) {
            if ($s['type'] != 'Refunded') {
                if ($s['currency'] == 'USD') $total_usd += $s['amount'];
                else $total_lbp += $s['amount'];
            }
            echo "<tr>";
            echo "<td>" . date('d/m/Y', strtotime($s['date'])) . "</td>";
            echo "<td>" . htmlspecialchars($s['client_name']) . "</td>";
            echo "<td>" . htmlspecialchars($s['family_name']) . "</td>";
            echo "<td>" . htmlspecialchars($s['item_name']) . "</td>";
            echo "<td>" . number_format($s['amount'], $s['currency'] == 'USD' ? 2 : 0) . "</td>";
            echo "<td>" . $s['currency'] . "</td>";
            echo "<td>" . $s['type'] . "</td>";
            echo "</tr>";
        }
        echo "<tr style='font-weight: bold; background: #f0f0f0;'>";
        echo "<td colspan='4'>TOTAL</td>";
        echo "<td colspan='3'>USD: \$" . number_format($total_usd, 2) . " | LBP: L.L. " . number_format($total_lbp, 0) . "</td>";
        echo "</tr>";
        echo "</table>";
        break;
        
    case 'single_day':
        $date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
        
        // Package sales for this day
        $stmt = $pdo->prepare("
            SELECT 
                ps.sale_date as time,
                c.name as client_name,
                c.family_name,
                c.phone,
                p.name as item_name,
                ps.amount,
                ps.currency,
                'Package' as type
            FROM package_sales ps
            JOIN client_packages cp ON ps.client_package_id = cp.id
            JOIN clients c ON cp.client_id = c.id
            JOIN packages p ON cp.package_id = p.id
            WHERE ps.sale_date = ?
            
            UNION ALL
            
            SELECT 
                pos.sale_date as time,
                IFNULL(c.name, 'Walk-in') as client_name,
                IFNULL(c.family_name, '') as family_name,
                IFNULL(c.phone, '-') as phone,
                IFNULL(i.name, 'Item') as item_name,
                pos.total_amount as amount,
                pos.currency,
                CASE WHEN pos.refunded = 1 THEN 'Refunded' ELSE 'POS' END as type
            FROM pos_sales pos
            LEFT JOIN items i ON pos.item_id = i.id
            LEFT JOIN clients c ON pos.client_id = c.id
            WHERE DATE(pos.sale_date) = ?
            
            ORDER BY time DESC
        ");
        $stmt->execute([$date, $date]);
        $sales = $stmt->fetchAll();
        
        // Expenses for this day
        $stmt = $pdo->prepare("SELECT * FROM expenses WHERE expense_date = ?");
        $stmt->execute([$date]);
        $expenses = $stmt->fetchAll();
        
        $total_usd = 0;
        $total_lbp = 0;
        $expense_usd = 0;
        $expense_lbp = 0;
        
        echo "<h2>Daily Report - " . date('d/m/Y', strtotime($date)) . " (" . date('l', strtotime($date)) . ")</h2>";
        
        echo "<h3>Sales</h3>";
        echo "<table border='1'>";
        echo "<tr><th>Time</th><th>Client</th><th>Family Name</th><th>Phone</th><th>Item/Package</th><th>Amount</th><th>Currency</th><th>Type</th></tr>";
        foreach ($sales as $s) {
            if ($s['type'] != 'Refunded') {
                if ($s['currency'] == 'USD') $total_usd += $s['amount'];
                else $total_lbp += $s['amount'];
            }
            echo "<tr>";
            echo "<td>" . date('d/m/Y h:i A', strtotime($s['time'])) . "</td>";
            echo "<td>" . htmlspecialchars($s['client_name']) . "</td>";
            echo "<td>" . htmlspecialchars($s['family_name']) . "</td>";
            echo "<td>" . $s['phone'] . "</td>";
            echo "<td>" . htmlspecialchars($s['item_name']) . "</td>";
            echo "<td>" . number_format($s['amount'], $s['currency'] == 'USD' ? 2 : 0) . "</td>";
            echo "<td>" . $s['currency'] . "</td>";
            echo "<td>" . $s['type'] . "</td>";
            echo "</tr>";
        }
        echo "<tr style='font-weight: bold; background: #d4edda;'>";
        echo "<td colspan='5'>SALES TOTAL</td>";
        echo "<td colspan='3'>USD: \$" . number_format($total_usd, 2) . " | LBP: L.L. " . number_format($total_lbp, 0) . "</td>";
        echo "</tr>";
        echo "</table>";
        
        echo "<br><h3>Expenses</h3>";
        echo "<table border='1'>";
        echo "<tr><th>Description</th><th>Amount</th><th>Currency</th></tr>";
        foreach ($expenses as $e) {
            if ($e['currency'] == 'USD') $expense_usd += $e['amount'];
            else $expense_lbp += $e['amount'];
            echo "<tr>";
            echo "<td>" . htmlspecialchars($e['description']) . "</td>";
            echo "<td>" . number_format($e['amount'], 2) . "</td>";
            echo "<td>" . $e['currency'] . "</td>";
            echo "</tr>";
        }
        echo "<tr style='font-weight: bold; background: #f8d7da;'>";
        echo "<td>EXPENSES TOTAL</td>";
        echo "<td colspan='2'>USD: \$" . number_format($expense_usd, 2) . " | LBP: L.L. " . number_format($expense_lbp, 0) . "</td>";
        echo "</tr>";
        echo "</table>";
        
        echo "<br><h3>Net Total</h3>";
        echo "<table border='1'>";
        echo "<tr style='font-weight: bold; background: #cce5ff;'>";
        echo "<td>NET (Sales - Expenses)</td>";
        echo "<td>USD: \$" . number_format($total_usd - $expense_usd, 2) . " | LBP: L.L. " . number_format($total_lbp - $expense_lbp, 0) . "</td>";
        echo "</tr>";
        echo "</table>";
        break;
        
    default:
        echo "<p>Invalid report type</p>";
}

echo "</body></html>";
?>

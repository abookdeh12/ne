<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if (!hasAccess('reports')) {
    die('Access denied');
}

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$dayName = date('l', strtotime($date));

// Get package sales for this date
$stmt = $pdo->prepare("
    SELECT 
        ps.sale_date,
        c.name as client_name,
        c.family_name,
        c.phone,
        p.name as package_name,
        ps.amount,
        ps.currency
    FROM package_sales ps
    JOIN client_packages cp ON ps.client_package_id = cp.id
    JOIN clients c ON cp.client_id = c.id
    JOIN packages p ON cp.package_id = p.id
    WHERE ps.sale_date = ?
    ORDER BY ps.sale_date DESC
");
$stmt->execute([$date]);
$package_sales = $stmt->fetchAll();

// Get POS sales for this date
$stmt = $pdo->prepare("
    SELECT 
        pos.sale_date,
        IFNULL(c.name, 'Walk-in') as client_name,
        IFNULL(c.family_name, '') as family_name,
        IFNULL(c.phone, '-') as phone,
        IFNULL(i.name, 'Item') as item_name,
        pos.quantity,
        pos.total_amount,
        pos.currency,
        pos.refunded
    FROM pos_sales pos
    LEFT JOIN items i ON pos.item_id = i.id
    LEFT JOIN clients c ON pos.client_id = c.id
    WHERE DATE(pos.sale_date) = ?
    ORDER BY pos.sale_date DESC
");
$stmt->execute([$date]);
$pos_sales = $stmt->fetchAll();

// Get expenses for this date
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE expense_date = ?");
$stmt->execute([$date]);
$expenses = $stmt->fetchAll();

// Calculate totals
$total_package_usd = 0;
$total_pos_lbp = 0;
$total_expenses_usd = 0;
$total_expenses_lbp = 0;

foreach ($package_sales as $s) {
    if ($s['currency'] == 'USD') $total_package_usd += $s['amount'];
}
foreach ($pos_sales as $s) {
    if (!$s['refunded']) {
        if ($s['currency'] == 'LBP') $total_pos_lbp += $s['total_amount'];
    }
}
foreach ($expenses as $e) {
    if ($e['currency'] == 'USD') $total_expenses_usd += $e['amount'];
    else $total_expenses_lbp += $e['amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Details - <?php echo $date; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .details-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .summary-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .summary-card.expense {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .summary-card h4 {
            margin: 0 0 10px 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .summary-card .amount {
            font-size: 24px;
            font-weight: bold;
        }
        .refunded {
            text-decoration: line-through;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Report Details - <?php echo $date; ?> (<?php echo $dayName; ?>)</h1>
            <div class="user-info">
                <a href="reports.php" class="btn-logout" style="background: #6c757d;">Back to Reports</a>
            </div>
        </div>
        
        <div class="summary-cards">
            <div class="summary-card">
                <h4>Package Sales (USD)</h4>
                <div class="amount">$<?php echo number_format($total_package_usd, 2); ?></div>
            </div>
            <div class="summary-card">
                <h4>POS Sales (LBP)</h4>
                <div class="amount">L.L. <?php echo number_format($total_pos_lbp, 0); ?></div>
            </div>
            <div class="summary-card expense">
                <h4>Expenses (USD)</h4>
                <div class="amount">$<?php echo number_format($total_expenses_usd, 2); ?></div>
            </div>
            <div class="summary-card expense">
                <h4>Expenses (LBP)</h4>
                <div class="amount">L.L. <?php echo number_format($total_expenses_lbp, 0); ?></div>
            </div>
        </div>
        
        <!-- Package Sales -->
        <div class="details-section">
            <h2>Package Sales</h2>
            <?php if (count($package_sales) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Client</th>
                        <th>Family Name</th>
                        <th>Phone</th>
                        <th>Package</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($package_sales as $sale): ?>
                    <tr>
                        <td><?php echo date('h:i A', strtotime($sale['sale_date'])); ?></td>
                        <td><?php echo htmlspecialchars($sale['client_name']); ?></td>
                        <td><?php echo htmlspecialchars($sale['family_name']); ?></td>
                        <td><?php echo $sale['phone']; ?></td>
                        <td><?php echo htmlspecialchars($sale['package_name']); ?></td>
                        <td>$<?php echo number_format($sale['amount'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No package sales on this date.</p>
            <?php endif; ?>
        </div>
        
        <!-- POS Sales -->
        <div class="details-section">
            <h2>POS Sales</h2>
            <?php if (count($pos_sales) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Client</th>
                        <th>Family Name</th>
                        <th>Phone</th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pos_sales as $sale): ?>
                    <tr class="<?php echo $sale['refunded'] ? 'refunded' : ''; ?>">
                        <td><?php echo date('h:i A', strtotime($sale['sale_date'])); ?></td>
                        <td><?php echo htmlspecialchars($sale['client_name']); ?></td>
                        <td><?php echo htmlspecialchars($sale['family_name']); ?></td>
                        <td><?php echo $sale['phone']; ?></td>
                        <td><?php echo htmlspecialchars($sale['item_name']); ?></td>
                        <td><?php echo $sale['quantity']; ?></td>
                        <td>L.L. <?php echo number_format($sale['total_amount'], 0); ?></td>
                        <td>
                            <?php if ($sale['refunded']): ?>
                                <span class="badge badge-danger">Refunded</span>
                            <?php else: ?>
                                <span class="badge badge-success">Completed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No POS sales on this date.</p>
            <?php endif; ?>
        </div>
        
        <!-- Expenses -->
        <div class="details-section">
            <h2>Expenses</h2>
            <?php if (count($expenses) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Currency</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expenses as $expense): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($expense['description']); ?></td>
                        <td><?php echo number_format($expense['amount'], 2); ?></td>
                        <td><?php echo $expense['currency']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p>No expenses on this date.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

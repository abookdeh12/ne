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

// Get package sales for the day (USD)
$stmt = $pdo->prepare("
    SELECT SUM(amount) as total FROM package_sales 
    WHERE sale_date = ? AND currency = 'USD'
");
$stmt->execute([$date]);
$usd_package_sales = $stmt->fetch()['total'] ?? 0;

// Get package sales for the day (LBP)
$stmt = $pdo->prepare("
    SELECT SUM(amount) as total FROM package_sales 
    WHERE sale_date = ? AND currency = 'LBP'
");
$stmt->execute([$date]);
$lbp_package_sales = $stmt->fetch()['total'] ?? 0;

// Get POS sales for the day (USD)
$stmt = $pdo->prepare("
    SELECT SUM(total_amount) as total FROM pos_sales 
    WHERE DATE(sale_date) = ? AND currency = 'USD' AND refunded = FALSE
");
$stmt->execute([$date]);
$usd_pos_sales = $stmt->fetch()['total'] ?? 0;

// Get POS sales for the day (LBP)
$stmt = $pdo->prepare("
    SELECT SUM(total_amount) as total FROM pos_sales 
    WHERE DATE(sale_date) = ? AND currency = 'LBP' AND refunded = FALSE
");
$stmt->execute([$date]);
$lbp_pos_sales = $stmt->fetch()['total'] ?? 0;

// Get expenses for the day (USD)
$stmt = $pdo->prepare("
    SELECT SUM(amount) as total FROM expenses 
    WHERE expense_date = ? AND currency = 'USD'
");
$stmt->execute([$date]);
$usd_expenses = $stmt->fetch()['total'] ?? 0;

// Get expenses for the day (LBP)
$stmt = $pdo->prepare("
    SELECT SUM(amount) as total FROM expenses 
    WHERE expense_date = ? AND currency = 'LBP'
");
$stmt->execute([$date]);
$lbp_expenses = $stmt->fetch()['total'] ?? 0;

// Calculate totals
$total_usd_revenue = $usd_package_sales + $usd_pos_sales;
$total_lbp_revenue = $lbp_package_sales + $lbp_pos_sales;

$net_usd = $total_usd_revenue - $usd_expenses;
$net_lbp = $total_lbp_revenue - $lbp_expenses;

// Get detailed sales breakdown
$stmt = $pdo->prepare("
    SELECT 'Package' as type, SUM(amount) as amount, currency 
    FROM package_sales 
    WHERE sale_date = ?
    GROUP BY currency
    UNION ALL
    SELECT 'POS' as type, SUM(total_amount) as amount, currency 
    FROM pos_sales 
    WHERE DATE(sale_date) = ? AND refunded = FALSE
    GROUP BY currency
");
$stmt->execute([$date, $date]);
$sales_breakdown = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Revenue Report - Gym System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .report-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            max-width: 900px;
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 20px;
        }
        
        .date-picker {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .revenue-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .revenue-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .revenue-card.usd {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .revenue-card.lbp {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .revenue-card.net {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        
        .revenue-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        
        .revenue-amount {
            font-size: 32px;
            font-weight: bold;
        }
        
        .breakdown-section {
            margin-top: 30px;
        }
        
        .breakdown-section h3 {
            margin-bottom: 15px;
            color: #333;
        }
        
        .breakdown-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .breakdown-table th,
        .breakdown-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .breakdown-table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        .breakdown-table tr:hover {
            background-color: #f8f9fa;
        }
        
        .btn-print {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-print:hover {
            background: #0056b3;
        }
        
        @media print {
            .report-header, .btn-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Daily Revenue Report</h1>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                <a href="auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <div class="report-container">
            <div class="report-header">
                <div>
                    <h2>Revenue for <?php echo date('F d, Y', strtotime($date)); ?></h2>
                </div>
                <div>
                    <input type="date" class="date-picker" value="<?php echo $date; ?>" onchange="changeDate(this.value)">
                    <button class="btn-print" onclick="window.print()">Print Report</button>
                </div>
            </div>
            
            <div class="revenue-grid">
                <div class="revenue-card usd">
                    <div class="revenue-label">Total USD Revenue</div>
                    <div class="revenue-amount">$<?php echo number_format($total_usd_revenue, 2); ?></div>
                </div>
                
                <div class="revenue-card lbp">
                    <div class="revenue-label">Total LBP Revenue</div>
                    <div class="revenue-amount">ل.ل <?php echo number_format($total_lbp_revenue, 0); ?></div>
                </div>
                
                <div class="revenue-card usd">
                    <div class="revenue-label">USD Expenses</div>
                    <div class="revenue-amount">$<?php echo number_format($usd_expenses, 2); ?></div>
                </div>
                
                <div class="revenue-card lbp">
                    <div class="revenue-label">LBP Expenses</div>
                    <div class="revenue-amount">ل.ل <?php echo number_format($lbp_expenses, 0); ?></div>
                </div>
                
                <div class="revenue-card net">
                    <div class="revenue-label">Net USD (After Expenses)</div>
                    <div class="revenue-amount">$<?php echo number_format($net_usd, 2); ?></div>
                </div>
                
                <div class="revenue-card net">
                    <div class="revenue-label">Net LBP (After Expenses)</div>
                    <div class="revenue-amount">ل.ل <?php echo number_format($net_lbp, 0); ?></div>
                </div>
            </div>
            
            <div class="breakdown-section">
                <h3>Revenue Breakdown</h3>
                <table class="breakdown-table">
                    <thead>
                        <tr>
                            <th>Source</th>
                            <th>Currency</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Package Sales</td>
                            <td>USD</td>
                            <td>$<?php echo number_format($usd_package_sales, 2); ?></td>
                        </tr>
                        <tr>
                            <td>Package Sales</td>
                            <td>LBP</td>
                            <td>ل.ل <?php echo number_format($lbp_package_sales, 0); ?></td>
                        </tr>
                        <tr>
                            <td>POS Sales</td>
                            <td>USD</td>
                            <td>$<?php echo number_format($usd_pos_sales, 2); ?></td>
                        </tr>
                        <tr>
                            <td>POS Sales</td>
                            <td>LBP</td>
                            <td>ل.ل <?php echo number_format($lbp_pos_sales, 0); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="breakdown-section">
                <h3>Expenses Breakdown</h3>
                <table class="breakdown-table">
                    <thead>
                        <tr>
                            <th>Currency</th>
                            <th>Total Expenses</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>USD</td>
                            <td>$<?php echo number_format($usd_expenses, 2); ?></td>
                        </tr>
                        <tr>
                            <td>LBP</td>
                            <td>ل.ل <?php echo number_format($lbp_expenses, 0); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        function changeDate(newDate) {
            window.location.href = 'daily_revenue.php?date=' + newDate;
        }
    </script>
</body>
</html>

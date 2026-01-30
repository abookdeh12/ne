<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if (!hasAccess('reports')) {
    die('Access denied');
}

// Get date range
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// Get all clients
$stmt = $pdo->query("SELECT COUNT(*) as total FROM clients");
$all_clients = $stmt->fetch()['total'];

// Get active clients (check by end_date)
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT c.id) as total FROM clients c 
                       JOIN client_packages cp ON c.id = cp.client_id 
                       WHERE cp.end_date >= CURDATE() AND cp.id IN (SELECT MAX(id) FROM client_packages GROUP BY client_id)");
$stmt->execute();
$active_clients = $stmt->fetch()['total'];

// Get expired clients (check by end_date)
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT c.id) as total FROM clients c 
                       JOIN client_packages cp ON c.id = cp.client_id 
                       WHERE cp.end_date < CURDATE() AND c.id NOT IN (
                           SELECT client_id FROM client_packages WHERE end_date >= CURDATE()
                       )");
$stmt->execute();
$expired_clients = $stmt->fetch()['total'];

// Get new members in date range
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM clients 
                       WHERE DATE(created_at) BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$new_members = $stmt->fetch()['total'];

// Get new members details
$stmt = $pdo->prepare("
    SELECT c.*, COALESCE(cp.status, 'No Package') as membership_status, p.name as package_name
    FROM clients c
    LEFT JOIN client_packages cp ON c.id = cp.client_id
    LEFT JOIN packages p ON cp.package_id = p.id
    WHERE DATE(c.created_at) BETWEEN ? AND ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$start_date, $end_date]);
$new_members_list = $stmt->fetchAll();

// Get daily revenue with expenses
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
    ) as combined_sales
    GROUP BY DATE(sale_date)
    ORDER BY date DESC
");
$stmt->execute([$start_date, $end_date, $start_date, $end_date]);
$daily_revenue = $stmt->fetchAll();

// Get daily expenses
$stmt = $pdo->prepare("
    SELECT 
        expense_date as date,
        SUM(CASE WHEN currency = 'USD' THEN amount ELSE 0 END) as usd_expenses,
        SUM(CASE WHEN currency = 'LBP' THEN amount ELSE 0 END) as lbp_expenses
    FROM expenses
    WHERE expense_date BETWEEN ? AND ?
    GROUP BY expense_date
");
$stmt->execute([$start_date, $end_date]);
$daily_expenses = [];
foreach ($stmt->fetchAll() as $exp) {
    $daily_expenses[$exp['date']] = $exp;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Gym System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .report-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .report-card h3 {
            color: #333;
            margin-bottom: 15px;
        }
        
        .report-stat {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
            margin: 10px 0;
        }
        
        .date-filter {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }
        
        .date-filter input {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .export-btn {
            background: #28a745;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .revenue-table {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .table-wrapper {
            overflow-x: auto;
            width: 100%;
        }
        
        .total-row {
            font-weight: bold;
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Reports</h1>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                <a href="auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <div class="reports-grid">
            <!-- All Clients -->
            <div class="report-card">
                <h3>All Clients</h3>
                <div class="report-stat"><?php echo $all_clients; ?></div>
                <div class="date-filter">
                    <button class="export-btn" onclick="exportReport('all_clients')">Export to Excel</button>
                </div>
            </div>
            
            <!-- Active Clients -->
            <div class="report-card">
                <h3>Active Clients</h3>
                <div class="report-stat"><?php echo $active_clients; ?></div>
                <div class="date-filter">
                    <button class="export-btn" onclick="exportReport('active_clients')">Export to Excel</button>
                </div>
            </div>
            
            <!-- Expired Clients -->
            <div class="report-card">
                <h3>Expired Clients</h3>
                <div class="report-stat"><?php echo $expired_clients; ?></div>
                <div class="date-filter">
                    <button class="export-btn" onclick="exportReport('expired_clients')">Export to Excel</button>
                </div>
            </div>

            <!-- Expiry Date Filter (NEW) -->
            <div class="report-card">
                <h3>Expiry Date Search</h3>
                <p style="font-size: 13px; color: #666; margin-bottom: 10px;">Find clients whose package expires on a specific date</p>
                <div class="date-filter">
                    <input type="date" id="expiryDateFilter" value="<?php echo date('Y-m-d'); ?>">
                    <button class="export-btn" onclick="exportExpiryReport()">Export to Excel</button>
                </div>
            </div>
            
            <!-- New Members -->
            <div class="report-card">
                <h3>New Members</h3>
                <div class="report-stat"><?php echo $new_members; ?></div>
                <div class="date-filter">
                    <input type="date" id="newMemberStart" value="<?php echo $start_date; ?>">
                    <input type="date" id="newMemberEnd" value="<?php echo $end_date; ?>">
                    <button onclick="filterNewMembers()">Filter</button>
                </div>
                <button class="export-btn" onclick="exportReport('new_members')">Export to Excel</button>
            </div>
        </div>
        
        <!-- New Members Details Table -->
        <?php if (count($new_members_list) > 0): ?>
        <div class="revenue-table" style="margin-bottom: 30px;">
            <h2>New Members Details (<?php echo $start_date; ?> to <?php echo $end_date; ?>)</h2>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Family Name</th>
                            <th>Phone</th>
                            <th>Gender</th>
                            <th>Referral</th>
                            <th>Package</th>
                            <th>Status</th>
                            <th>Joined Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; foreach ($new_members_list as $member): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><?php echo htmlspecialchars($member['name']); ?></td>
                            <td><?php echo htmlspecialchars($member['family_name']); ?></td>
                            <td><?php echo $member['phone']; ?></td>
                            <td><?php echo ucfirst($member['gender']); ?></td>
                            <td><?php echo htmlspecialchars($member['referral'] ?: $member['referral_other']); ?></td>
                            <td><?php echo htmlspecialchars($member['package_name'] ?: '-'); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $member['membership_status'] == 'active' ? 'success' : ($member['membership_status'] == 'expired' ? 'danger' : 'warning'); ?>">
                                    <?php echo ucfirst($member['membership_status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('Y-m-d H:i', strtotime($member['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Daily Revenue Report -->
        <div class="revenue-table">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                <h2>Daily Revenue Report</h2>
                <div class="date-filter" style="flex-wrap: wrap;">
                    <input type="date" id="revenueStart" value="<?php echo $start_date; ?>">
                    <input type="date" id="revenueEnd" value="<?php echo $end_date; ?>">
                    <button onclick="filterRevenue()">Filter</button>
                    <button class="export-btn" onclick="exportReport('daily_revenue')">Export All Days (Summary)</button>
                    <button class="export-btn" onclick="exportReport('daily_revenue_details')" style="background: #17a2b8;">Export All Days (Details)</button>
                </div>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Day</th>
                            <th>USD Total</th>
                            <th>USD Expenses</th>
                            <th>Net USD</th>
                            <th>LBP Total</th>
                            <th>LBP Expenses</th>
                            <th>Net LBP</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_usd = 0;
                        $total_lbp = 0;
                        $total_usd_expenses = 0;
                        $total_lbp_expenses = 0;
                        foreach ($daily_revenue as $revenue): 
                            $usd_exp = isset($daily_expenses[$revenue['date']]) ? $daily_expenses[$revenue['date']]['usd_expenses'] : 0;
                            $lbp_exp = isset($daily_expenses[$revenue['date']]) ? $daily_expenses[$revenue['date']]['lbp_expenses'] : 0;
                            $net_usd = $revenue['usd_total'] - $usd_exp;
                            $net_lbp = $revenue['lbp_total'] - $lbp_exp;
                            
                            $total_usd += $revenue['usd_total'];
                            $total_lbp += $revenue['lbp_total'];
                            $total_usd_expenses += $usd_exp;
                            $total_lbp_expenses += $lbp_exp;
                        ?>
                        <tr>
                            <td><?php echo $revenue['date']; ?></td>
                            <td><?php echo date('l', strtotime($revenue['date'])); ?></td>
                            <td>$<?php echo number_format($revenue['usd_total'], 2); ?></td>
                            <td>$<?php echo number_format($usd_exp, 2); ?></td>
                            <td style="color: <?php echo $net_usd >= 0 ? 'green' : 'red'; ?>; font-weight: bold;">$<?php echo number_format($net_usd, 2); ?></td>
                            <td>L.L. <?php echo number_format($revenue['lbp_total'], 0); ?></td>
                            <td>L.L. <?php echo number_format($lbp_exp, 0); ?></td>
                            <td style="color: <?php echo $net_lbp >= 0 ? 'green' : 'red'; ?>; font-weight: bold;">L.L. <?php echo number_format($net_lbp, 0); ?></td>
                            <td style="white-space: nowrap;">
                                <button onclick="viewDetails('<?php echo $revenue['date']; ?>')" class="btn-primary" style="padding: 4px 8px; font-size: 12px;">
                                    View
                                </button>
                                <button onclick="exportDayDetails('<?php echo $revenue['date']; ?>')" class="export-btn" style="padding: 4px 8px; font-size: 12px; background: #28a745;">
                                    Excel
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="2">TOTAL</td>
                            <td>$<?php echo number_format($total_usd, 2); ?></td>
                            <td>$<?php echo number_format($total_usd_expenses, 2); ?></td>
                            <td style="font-weight: bold;">$<?php echo number_format($total_usd - $total_usd_expenses, 2); ?></td>
                            <td>L.L. <?php echo number_format($total_lbp, 0); ?></td>
                            <td>L.L. <?php echo number_format($total_lbp_expenses, 0); ?></td>
                            <td style="font-weight: bold;">L.L. <?php echo number_format($total_lbp - $total_lbp_expenses, 0); ?></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        function exportReport(type) {
            const params = new URLSearchParams({
                type: type,
                start_date: document.getElementById('revenueStart')?.value || '<?php echo $start_date; ?>',
                end_date: document.getElementById('revenueEnd')?.value || '<?php echo $end_date; ?>'
            });
            window.location.href = 'exports/export_report.php?' + params.toString();
        }
        
        function filterNewMembers() {
            const start = document.getElementById('newMemberStart').value;
            const end = document.getElementById('newMemberEnd').value;
            window.location.href = `reports.php?start_date=${start}&end_date=${end}`;
        }
        
        function filterRevenue() {
            const start = document.getElementById('revenueStart').value;
            const end = document.getElementById('revenueEnd').value;
            window.location.href = `reports.php?start_date=${start}&end_date=${end}`;
        }
        
        function viewDetails(date) {
            window.location.href = `report_details.php?date=${date}`;
        }
        
        function exportDayDetails(date) {
            window.location.href = `exports/export_report.php?type=single_day&date=${date}`;
        }

        function exportExpiryReport() {
            const date = document.getElementById('expiryDateFilter').value;
            if (!date) {
                alert('Please select a date');
                return;
            }
            window.location.href = `exports/export_report.php?type=expiring_on&date=${date}`;
        }
    </script>
</body>
</html>

<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if (!hasAccess('dashboard')) {
    die('Access denied');
}

// Get today's package sales (USD)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM package_sales WHERE sale_date = CURDATE() AND currency = 'USD'");
$stmt->execute();
$package_sales_usd = $stmt->fetch()['total'];

// Get today's POS sales (LBP)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM pos_sales WHERE DATE(sale_date) = CURDATE() AND currency = 'LBP' AND refunded = 0");
$stmt->execute();
$pos_sales_lbp = $stmt->fetch()['total'];

// Get today's expenses
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE expense_date = CURDATE() ORDER BY created_at DESC");
$stmt->execute();
$expenses = $stmt->fetchAll();

// Get latest sales details (including refunded)
$stmt = $pdo->prepare("
    SELECT 
        CONCAT(c.name, ' ', IFNULL(c.family_name, '')) as client_name,
        p.name as package_name,
        ps.amount,
        ps.currency,
        ps.sale_date,
        'package' as type,
        0 as refunded,
        cp.note
    FROM package_sales ps
    JOIN client_packages cp ON ps.client_package_id = cp.id
    JOIN clients c ON cp.client_id = c.id
    JOIN packages p ON cp.package_id = p.id
    WHERE ps.sale_date = CURDATE()
    
    UNION ALL
    
    SELECT 
        IFNULL(CONCAT(c.name, ' ', IFNULL(c.family_name, '')), 'Walk-in') as client_name,
        IFNULL(i.name, 'Item') as package_name,
        pos.total_amount as amount,
        pos.currency,
        pos.sale_date,
        'pos' as type,
        pos.refunded,
        '' as note
    FROM pos_sales pos
    LEFT JOIN items i ON pos.item_id = i.id
    LEFT JOIN clients c ON pos.client_id = c.id
    WHERE DATE(pos.sale_date) = CURDATE()
    
    ORDER BY sale_date DESC
");
$stmt->execute();
$latest_sales = $stmt->fetchAll();

// Get system settings for dashboard image
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('image_success', 'image_default', 'target_usd', 'target_lbp')");
    while($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch(Exception $e) {}

$target_usd = floatval($settings['target_usd'] ?? 100);
$target_lbp = floatval($settings['target_lbp'] ?? 5000000);

// الشرط الجديد: تظهر صورة النجاح فقط إذا تحقق شرط الـ USD والـ LBP معاً
// وتظهر الصورة الثانية فقط إذا فشل الاثنان معاً
$show_success = ($package_sales_usd >= $target_usd && $pos_sales_lbp >= $target_lbp);

$dashboard_image = $show_success ? ($settings['image_success'] ?? '') : ($settings['image_default'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gym System</title>
    <link rel="stylesheet" href="assets/css/style.css?v=1.3">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=1.3">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Dashboard</h1>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                <a href="auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>

        <div style="display: flex; justify-content: center; width: 100%; margin-bottom: 20px;">
            <?php if ($dashboard_image): ?>
            <div class="dashboard-banner-container" style="margin-bottom: 0;">
                <div class="dashboard-banner-card">
                    <img src="<?php echo $dashboard_image; ?>" class="interactive-banner" id="dashboardBanner">
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="dashboard-cards">
            <div class="card">
                <div class="card-header">
                    <h3>Package Sales (USD)</h3>
                    <span class="date">Today</span>
                </div>
                <div class="card-body">
                    <div class="amount">$<?php echo number_format($package_sales_usd, 2); ?></div>
                    <div class="description">Total package sales for today</div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>POS Sales (LBP)</h3>
                    <span class="date">Today</span>
                </div>
                <div class="card-body">
                    <div class="amount">L.L. <?php echo number_format($pos_sales_lbp, 0); ?></div>
                    <div class="description">Total POS sales for today</div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Expenses</h3>
                    <button class="btn-add-expense" onclick="showExpenseModal()">Add Expense</button>
                </div>
                <div class="card-body">
                    <div class="expense-list">
                        <?php foreach ($expenses as $expense): ?>
                            <div class="expense-item">
                                <div class="expense-desc"><?php echo htmlspecialchars($expense['description']); ?></div>
                                <div class="expense-amount">
                                    <?php echo $expense['currency'] == 'USD' ? '$' : 'L.L. '; ?>
                                    <?php echo number_format($expense['amount'], $expense['currency'] == 'USD' ? 2 : 0); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="sales-details">
            <div class="section-header">
                <h2>Latest Sales Today</h2>
                <button class="btn-export" onclick="exportToExcel()">Export to Excel</button>
            </div>
            
            <div class="table-wrapper">
                <table class="sales-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Client</th>
                            <th>Item/Package</th>
                            <th>Amount</th>
                            <th>Type</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($latest_sales as $sale): ?>
                            <tr style="<?php echo $sale['refunded'] ? 'background: #ffe6e6; text-decoration: line-through;' : ''; ?>">
                                <td data-label="Time"><?php echo date('h:i A', strtotime($sale['sale_date'])); ?></td>
                                <td data-label="Client"><?php echo htmlspecialchars($sale['client_name']); ?></td>
                                <td data-label="Item"><?php echo htmlspecialchars($sale['package_name']); ?></td>
                                <td data-label="Amount" style="<?php echo $sale['refunded'] ? 'color: #dc3545;' : ''; ?>">
                                    <?php if ($sale['refunded']): ?><strong>-</strong><?php endif; ?>
                                    <?php echo $sale['currency'] == 'USD' ? '$' : 'L.L. '; ?>
                                    <?php echo number_format($sale['amount'], $sale['currency'] == 'USD' ? 2 : 0); ?>
                                </td>
                                <td data-label="Type">
                                    <span class="badge <?php echo $sale['type'] == 'package' ? 'badge-primary' : 'badge-success'; ?>">
                                        <?php echo ucfirst($sale['type']); ?>
                                    </span>
                                </td>
                                <td data-label="Note" style="font-size: 13px; color: #666; font-style: italic;">
                                    <?php echo htmlspecialchars($sale['note'] ?? ''); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Expense Modal -->
    <div id="expenseModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeExpenseModal()">&times;</span>
            <h2>Add Expense</h2>
            <form onsubmit="addExpenseFromDashboard(event)">
                <div class="form-group">
                    <label>Description</label>
                    <textarea id="dashboardExpenseDesc" required></textarea>
                </div>
                <div class="form-group">
                    <label>Amount</label>
                    <input type="number" id="dashboardExpenseAmount" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label>Currency</label>
                    <select id="dashboardExpenseCurrency">
                        <option value="USD">USD</option>
                        <option value="LBP">LBP</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary">Add Expense</button>
            </form>
        </div>
    </div>
    
    <script>
        // Interactive Dashboard Banner Effect
        const card = document.querySelector('.dashboard-banner-card');
        if (card) {
            card.classList.add('banner-animate');
        }

        function showExpenseModal() {
            document.getElementById('expenseModal').style.display = 'block';
        }
        
        function closeExpenseModal() {
            document.getElementById('expenseModal').style.display = 'none';
        }
        
        function addExpenseFromDashboard(event) {
            event.preventDefault();
            
            const description = document.getElementById('dashboardExpenseDesc').value.trim();
            const amount = document.getElementById('dashboardExpenseAmount').value;
            const currency = document.getElementById('dashboardExpenseCurrency').value;
            
            if (!description || !amount) {
                alert('Please fill in all fields');
                return;
            }
            
            const data = {
                description: description,
                amount: parseFloat(amount),
                currency: currency,
                expense_date: new Date().toISOString().split('T')[0]
            };
            
            fetch('actions/add_expense.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Expense added successfully!');
                    document.getElementById('dashboardExpenseDesc').value = '';
                    document.getElementById('dashboardExpenseAmount').value = '';
                    closeExpenseModal();
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }
        
        window.onclick = function(event) {
            var modal = document.getElementById('expenseModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
        
        function exportToExcel() {
            window.location.href = 'exports/export_dashboard.php';
        }
    </script>
</body>
</html>

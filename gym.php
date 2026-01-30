<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if (!hasAccess('gym')) {
    die('Access denied');
}

// Get system name
$system_name = 'Gym System';
try {
    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'system_name'");
    $res = $stmt->fetch();
    if ($res) {
        $system_name = $res['setting_value'];
    }
} catch (Exception $e) {}

// Get all packages for assignment
$stmt = $pdo->query("SELECT * FROM packages WHERE active = 1");
$packages = $stmt->fetchAll();

// Ensure visits columns exist
try {
    $pdo->exec("ALTER TABLE packages ADD COLUMN visits_allowed INT DEFAULT 0");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE client_packages ADD COLUMN visits_remaining INT DEFAULT NULL");
} catch (Exception $e) {}

// Get today's attendance with expired status check (including clients without package)
// Filter to show only the latest check-in per client for a specific date
$attendance_date = isset($_GET['attendance_date']) ? $_GET['attendance_date'] : date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT a.*, c.name as client_name, c.family_name, c.phone, 
           IFNULL(p.name, 'No Package') as package_name,
           cp.start_date, cp.end_date, cp.visits_remaining,
           p.visits_allowed,
           CASE 
               WHEN cp.id IS NULL THEN 'none'
               WHEN cp.visits_remaining IS NOT NULL AND cp.visits_remaining <= 0 THEN 'expired'
               WHEN cp.end_date < ? THEN 'expired' 
               ELSE IFNULL(cp.status, 'none') 
           END as status
    FROM attendance a
    JOIN clients c ON a.client_id = c.id
    LEFT JOIN packages p ON a.package_id = p.id
    LEFT JOIN (
        SELECT cp1.*
        FROM client_packages cp1
        WHERE cp1.id IN (SELECT MAX(id) FROM client_packages GROUP BY client_id)
    ) cp ON cp.client_id = c.id
    WHERE a.id IN (
        SELECT MAX(id) 
        FROM attendance 
        WHERE DATE(check_in_time) = ? 
        GROUP BY client_id
    )
    ORDER BY a.check_in_time DESC
");
$stmt->execute([$attendance_date, $attendance_date]);
$attendance_today = $stmt->fetchAll();

// Search for specific date attendance or client attendance
$search_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$client_id_filter = isset($_GET['client_id']) ? $_GET['client_id'] : null;

if ($client_id_filter) {
    // Show all attendance for a specific client
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as client_name, c.family_name, c.phone, 
               IFNULL(p.name, 'No Package') as package_name,
               CASE WHEN cp.end_date < CURDATE() THEN 'expired' ELSE IFNULL(cp.status, 'none') END as status
        FROM attendance a
        JOIN clients c ON a.client_id = c.id
        LEFT JOIN packages p ON a.package_id = p.id
        LEFT JOIN client_packages cp ON cp.client_id = c.id AND cp.package_id = p.id
        WHERE a.client_id = ?
        ORDER BY a.check_in_time DESC
        LIMIT 100
    ");
    $stmt->execute([$client_id_filter]);
    $attendance_history = $stmt->fetchAll();
    
    // Get client name for display
    $stmt = $pdo->prepare("SELECT name, family_name FROM clients WHERE id = ?");
    $stmt->execute([$client_id_filter]);
    $filter_client = $stmt->fetch();
} elseif ($search_date != date('Y-m-d')) {
    $stmt = $pdo->prepare("
        SELECT a.*, c.name as client_name, c.family_name, c.phone, 
               IFNULL(p.name, 'No Package') as package_name,
               CASE WHEN cp.end_date < CURDATE() THEN 'expired' ELSE IFNULL(cp.status, 'none') END as status
        FROM attendance a
        JOIN clients c ON a.client_id = c.id
        LEFT JOIN packages p ON a.package_id = p.id
        LEFT JOIN client_packages cp ON cp.client_id = c.id AND cp.package_id = p.id
        WHERE DATE(a.check_in_time) = ?
        ORDER BY a.check_in_time DESC
    ");
    $stmt->execute([$search_date]);
    $attendance_history = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym - Gym System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .gym-sections {
            display: grid;
            gap: 20px;
        }
        
        .section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .assign-form {
            display: flex;
            gap: 10px;
            align-items: end;
            flex-wrap: wrap;
        }
        
        .assign-form .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .attendance-search {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .whatsapp-btn {
            background: #25D366;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .delete-btn {
            background: #dc3545;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .debt-indicator {
            display: inline-block;
            margin-left: 10px;
            font-size: 20px;
        }
        
        .search-results {
            margin-top: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            display: none;
        }
        
        .client-result {
            padding: 10px;
            background: white;
            margin-bottom: 5px;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .client-result:hover {
            background: #e9ecef;
        }
    .debt-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .debt-modal {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .debt-modal h3 {
            margin-top: 0;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 10px;
        }
        
        .debt-detail-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .debt-detail-item:last-child {
            border-bottom: none;
        }
        
        .debt-total {
            font-weight: bold;
            font-size: 18px;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 2px solid #333;
            text-align: right;
            color: #dc3545;
        }

        /* Client History Modal */
        .history-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }
        
        .history-modal {
            background: white;
            padding: 25px;
            border-radius: 15px;
            max-width: 800px;
            width: 95%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .history-section {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .history-section h4 {
            margin-bottom: 15px;
            color: #4a5568;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .receipt-btn {
            background: #667eea;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 11px;
        }

        @media print {
            .no-print { display: none !important; }
            .history-modal { width: 100%; max-height: none; box-shadow: none; padding: 0; }
            .history-modal-overlay { background: white; position: static; display: block; }
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Gym Management</h1>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                <a href="auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <div class="gym-sections">
            <!-- Assign Monthly Package -->
            <div class="section">
                <h2>Assign Monthly Package</h2>
                <form class="assign-form" onsubmit="assignPackage(event)">
                    <div class="form-group">
                        <label>Search Client</label>
                        <input type="text" id="clientSearch" placeholder="Name or phone..." onkeyup="searchClient()">
                        <div id="searchResults" class="search-results"></div>
                        <input type="hidden" id="selectedClientId">
                    </div>
                    
                    <div class="form-group">
                        <label>Select Package</label>
                        <select id="packageSelect" required onchange="updatePackagePrice()">
                            <option value="">Choose package...</option>
                            <?php foreach ($packages as $package): ?>
                                <option value="<?php echo $package['id']; ?>" 
                                        data-duration="<?php echo $package['duration']; ?>"
                                        data-price="<?php echo $package['price']; ?>"
                                        data-currency="<?php echo $package['currency']; ?>">
                                    <?php echo htmlspecialchars($package['name']); ?> - 
                                    <?php echo $package['currency'] == 'USD' ? '$' : 'L.L. '; ?>
                                    <?php echo number_format($package['price'], $package['currency'] == 'USD' ? 2 : 0); ?>
                                    (<?php echo $package['duration']; ?> days)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Discount Code (Optional)</label>
                        <div style="display: flex; gap: 10px;">
                            <input type="text" id="discountCode" placeholder="Enter code..." style="flex: 1; text-transform: uppercase;">
                            <button type="button" onclick="applyDiscountCode()" class="btn-success" style="padding: 8px 15px;">Apply</button>
                        </div>
                        <div id="discountInfo" style="margin-top: 5px; font-size: 13px;"></div>
                    </div>
                    
                    <div id="priceDisplay" style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin-bottom: 15px; display: none;">
                        <div style="display: flex; justify-content: space-between;">
                            <span>Original Price:</span>
                            <span id="originalPrice">$0.00</span>
                        </div>
                        <div id="discountRow" style="display: none; justify-content: space-between; color: #28a745;">
                            <span>Discount:</span>
                            <span id="discountAmount">-$0.00</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-weight: bold; border-top: 1px solid #ddd; padding-top: 5px; margin-top: 5px;">
                            <span>Final Price:</span>
                            <span id="finalPrice">$0.00</span>
                        </div>
                    </div>
                    
                    <div class="form-group" style="width: 100%; margin-top: 10px;">
                        <label>Note (Shows on Dashboard)</label>
                        <textarea id="packageNote" placeholder="Add a note for this package..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;"></textarea>
                    </div>
                    
                    <input type="hidden" id="appliedDiscount" value="0">
                    <div id="backdateOption" style="display: none; margin-top: 10px; background: #fff3cd; padding: 10px; border-radius: 5px; border: 1px solid #ffeeba;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; color: #856404; font-size: 14px;">
                            <input type="checkbox" id="backdatePackage" style="width: auto;">
                            Deduct unpaid attendance days from this package?
                        </label>
                    </div>
                    <button type="submit" class="btn-primary" style="margin-top: 10px;">Assign Package</button>
                </form>
            </div>
            
            <!-- Attendance Today -->
            <div class="section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                    <h2>Attendance (<?php echo count($attendance_today); ?> unique clients)</h2>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="date" id="attendanceDateFilter" value="<?php echo $attendance_date; ?>" onchange="filterByAttendanceDate()" style="padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                        <button onclick="exportAttendance()" class="btn-primary" style="background: #28a745;">📥 Export Excel</button>
                    </div>
                </div>
                <div class="attendance-search">
                    <input type="text" id="attendanceSearch" placeholder="Search client name, family name or phone..." oninput="autoSearchAttendance()">
                    <button onclick="markAttendanceFromSearch()" class="btn-success">Mark Attendance</button>
                </div>
                <div id="attendanceSearchResults" class="search-results" style="margin-bottom: 15px;"></div>
                
                <!-- Search in table -->
                <div style="margin-bottom: 15px;">
                    <input type="text" id="tableSearch" placeholder="Search in attendance table..." oninput="filterAttendanceTable()" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Client Name</th>
                            <th>Family Name</th>
                            <th>Phone</th>
                            <th>Package</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="attendanceTable">
                        <?php foreach ($attendance_today as $att): ?>
                        <tr>
                            <td><?php echo date('h:i A', strtotime($att['check_in_time'] . ' +2 hours')); ?></td>
                            <td>
                                <a href="javascript:void(0)" onclick="showClientHistory(<?php echo $att['client_id']; ?>)" style="color: #667eea; text-decoration: none; font-weight: bold;" title="Click to see history and receipts">
                                    <?php echo htmlspecialchars($att['client_name']); ?>
                                </a>
                                <?php
                                // Check if client has debt
                                $debtStmt = $pdo->prepare("SELECT COUNT(*) as debt_count, SUM(amount) as total_debt FROM debts WHERE client_id = ? AND paid = 0");
                                $debtStmt->execute([$att['client_id']]);
                                $debtInfo = $debtStmt->fetch();
                                $hasDebt = $debtInfo['debt_count'] > 0;
                                if ($hasDebt): ?>
                                    <span class="debt-indicator" style="cursor: pointer;" onclick="showDebtDetails(<?php echo $att['client_id']; ?>, '<?php echo htmlspecialchars($att['client_name']); ?>')" title="Has unpaid debt - Click to see details">💰</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($att['family_name'] ?? ''); ?></td>
                            <td><?php echo $att['phone']; ?></td>
                            <td><?php echo htmlspecialchars($att['package_name']); ?></td>
                            <td><?php echo $att['start_date'] ? date('Y-m-d', strtotime($att['start_date'])) : '-'; ?></td>
                            <td>
                                <?php 
                                // Show visits remaining for visit-based packages, or end date for duration-based
                                if (isset($att['visits_remaining']) && $att['visits_remaining'] !== null) {
                                    echo '<span style="color: ' . ($att['visits_remaining'] > 0 ? '#28a745' : '#dc3545') . '; font-weight: bold;">' . $att['visits_remaining'] . ' visits left</span>';
                                } else {
                                    echo $att['end_date'] ? date('Y-m-d', strtotime($att['end_date'])) : '-';
                                }
                                ?>
                            </td>
                            <td>
                                <?php 
                                $statusClass = 'badge-warning';
                                $statusText = 'No Package';
                                if ($att['status'] == 'active') {
                                    $statusClass = 'badge-success';
                                    $statusText = 'Active';
                                    // Show visits remaining in status for visit-based packages
                                    if (isset($att['visits_remaining']) && $att['visits_remaining'] !== null) {
                                        $statusText = $att['visits_remaining'] . ' visits';
                                    }
                                } elseif ($att['status'] == 'expired') {
                                    $statusClass = 'badge-danger';
                                    $statusText = 'Expired';
                                }
                                ?>
                                <span class="badge <?php echo $statusClass; ?>">
                                    <?php echo $statusText; ?>
                                </span>
                            </td>
                            <td>
                                <button onclick="sendWhatsApp('<?php echo $att['phone']; ?>', '<?php echo $att['client_name']; ?>')" class="whatsapp-btn">WhatsApp</button>
                                <button onclick="deleteAttendance(<?php echo $att['id']; ?>)" class="delete-btn">Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Attendance History -->
            <div class="section">
                <h2>Attendance History 
                    <?php if (isset($filter_client)): ?>
                        - <?php echo htmlspecialchars($filter_client['name'] . ' ' . $filter_client['family_name']); ?> 
                        <a href="gym.php" style="font-size: 14px; color: #dc3545;">[Clear Filter]</a>
                    <?php endif; ?>
                </h2>
                <div class="attendance-search" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                    <input type="date" id="historyDate" value="<?php echo $search_date; ?>" onchange="searchHistory()">
                    <button onclick="searchHistory()" class="btn-primary">Search by Date</button>
                    <input type="text" id="historySearch" placeholder="Search by name, family, or phone..." style="flex: 1; min-width: 200px;" oninput="filterHistoryTable()">
                </div>
                
                <?php if (isset($attendance_history)): ?>
                <p style="margin: 10px 0; color: #666;">Found <?php echo count($attendance_history); ?> records</p>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Client Name</th>
                            <th>Family Name</th>
                            <th>Phone</th>
                            <th>Package</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="historyTableBody">
                        <?php foreach ($attendance_history as $att): ?>
                        <tr data-name="<?php echo strtolower($att['client_name']); ?>" data-family="<?php echo strtolower($att['family_name'] ?? ''); ?>" data-phone="<?php echo $att['phone'] ?? ''; ?>">
                            <td><?php echo date('Y-m-d', strtotime($att['check_in_time'])); ?></td>
                            <td><?php echo date('h:i A', strtotime($att['check_in_time'] . ' +2 hours')); ?></td>
                            <td><?php echo htmlspecialchars($att['client_name']); ?></td>
                            <td><?php echo htmlspecialchars($att['family_name'] ?? ''); ?></td>
                            <td><?php echo $att['phone'] ?? ''; ?></td>
                            <td><?php echo htmlspecialchars($att['package_name']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $att['status'] == 'active' ? 'success' : 'danger'; ?>">
                                    <?php echo ucfirst($att['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Debt Details Modal -->
    <div id="debtModal" class="debt-modal-overlay" onclick="closeDebtModal(event)">
        <div class="debt-modal" onclick="event.stopPropagation()">
            <h3>💰 Debt Details - <span id="debtClientName"></span></h3>
            <div id="debtDetailsList"></div>
            <div id="debtTotalAmount" class="debt-total"></div>
            <button onclick="document.getElementById('debtModal').style.display='none'" class="btn-secondary" style="margin-top: 15px; width: 100%;">Close</button>
        </div>
    </div>
    
    <!-- History Modal -->
    <div id="historyModal" class="history-modal-overlay" onclick="closeHistoryModal(event)">
        <div class="history-modal" onclick="event.stopPropagation()">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px;">
                <div>
                    <h3 style="margin: 0; color: #2d3748;" id="historyClientName">Client History</h3>
                    <p style="margin: 5px 0 0 0; color: #718096; font-size: 14px;" id="historyClientPhone"></p>
                </div>
                <div class="no-print">
                    <button onclick="window.print()" class="btn-primary" style="padding: 8px 15px; font-size: 13px;">🖨️ Print History</button>
                    <button onclick="document.getElementById('historyModal').style.display='none'" class="btn-secondary" style="padding: 8px 15px; font-size: 13px;">Close</button>
                </div>
            </div>

            <div class="history-section">
                <h4>Recent Attendance</h4>
                <div id="historyAttendanceList"></div>
            </div>

            <div class="history-section">
                <h4>Package & Payment History</h4>
                <div id="historyPackageList"></div>
            </div>
        </div>
    </div>

    <script>
        function showClientHistory(clientId) {
            const modal = document.getElementById('historyModal');
            modal.style.display = 'flex';
            
            document.getElementById('historyAttendanceList').innerHTML = '<p>Loading attendance...</p>';
            document.getElementById('historyPackageList').innerHTML = '<p>Loading packages...</p>';
            
            fetch(`api/get_client_history.php?client_id=${clientId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('historyClientName').textContent = data.client.name + ' ' + (data.client.family_name || '');
                        document.getElementById('historyClientPhone').textContent = data.client.phone;
                        
                        // Attendance
                        let attHtml = '<table style="font-size: 13px;"><thead><tr><th>Date</th><th>Time</th><th>Package</th></tr></thead><tbody>';
                        if (data.attendance.length > 0) {
                            data.attendance.forEach(a => {
                                const date = new Date(a.check_in_time).toLocaleDateString();
                                const time = new Date(a.check_in_time).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                                attHtml += `<tr><td>${date}</td><td>${time}</td><td>${a.package_name || '-'}</td></tr>`;
                            });
                        } else {
                            attHtml += '<tr><td colspan="3">No attendance records</td></tr>';
                        }
                        attHtml += '</tbody></table>';
                        document.getElementById('historyAttendanceList').innerHTML = attHtml;
                        
                        // Packages
                        let pkgHtml = '<table style="font-size: 13px;"><thead><tr><th>Date</th><th>Package</th><th>Amount</th><th>Valid Until</th><th>Note</th><th class="no-print">Receipt</th></tr></thead><tbody>';
                        if (data.packages.length > 0) {
                            data.packages.forEach(p => {
                                const date = new Date(p.sale_date).toLocaleDateString();
                                const end = p.end_date ? new Date(p.end_date).toLocaleDateString() : '-';
                                const symbol = p.currency === 'USD' ? '$' : 'L.L. ';
                                pkgHtml += `<tr>
                                    <td>${date}</td>
                                    <td>${p.package_name}</td>
                                    <td style="font-weight: bold;">${symbol}${Number(p.amount).toLocaleString()}</td>
                                    <td>${end}</td>
                                    <td style="font-style: italic; color: #666; font-size: 12px;">${p.note || ''}</td>
                                    <td class="no-print"><button onclick="printReceipt(${p.id})" class="receipt-btn">Print Receipt</button></td>
                                </tr>`;
                            });
                        } else {
                            pkgHtml += '<tr><td colspan="6">No package records</td></tr>';
                        }
                        pkgHtml += '</tbody></table>';
                        document.getElementById('historyPackageList').innerHTML = pkgHtml;
                    }
                });
        }

        function printReceipt(saleId) {
            window.open(`print_receipt.php?sale_id=${saleId}`, '_blank', 'width=400,height=600');
        }

        function closeHistoryModal(event) {
            if (event.target.id === 'historyModal') {
                document.getElementById('historyModal').style.display = 'none';
            }
        }

        function filterByAttendanceDate() {
            const date = document.getElementById('attendanceDateFilter').value;
            window.location.href = 'gym.php?attendance_date=' + date;
        }

        function exportAttendance() {
            const date = document.getElementById('attendanceDateFilter').value;
            window.location.href = 'exports/export_attendance.php?date=' + date;
        }

        function showDebtDetails(clientId, clientName) {
            document.getElementById('debtClientName').textContent = clientName;
            document.getElementById('debtModal').style.display = 'flex';
            document.getElementById('debtDetailsList').innerHTML = '<p>Loading...</p>';
            
            fetch('api/get_client_debts.php?client_id=' + clientId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.debts.length > 0) {
                        let html = '';
                        let total = 0;
                        data.debts.forEach(debt => {
                            const itemName = debt.item_name || 'Unknown Item';
                            const quantity = debt.quantity || 1;
                            const date = new Date(debt.created_at).toLocaleDateString();
                            html += `
                                <div class="debt-detail-item">
                                    <div>
                                        <strong>${itemName}</strong> x${quantity}
                                        <div style="font-size: 12px; color: #666;">${date}</div>
                                    </div>
                                    <div style="color: #dc3545; font-weight: bold;">
                                        L.L. ${Number(debt.amount).toLocaleString()}
                                    </div>
                                </div>
                            `;
                            total += parseFloat(debt.amount);
                        });
                        document.getElementById('debtDetailsList').innerHTML = html;
                        document.getElementById('debtTotalAmount').innerHTML = 'Total: L.L. ' + total.toLocaleString();
                    } else {
                        document.getElementById('debtDetailsList').innerHTML = '<p>No debts found.</p>';
                        document.getElementById('debtTotalAmount').innerHTML = '';
                    }
                })
                .catch(err => {
                    document.getElementById('debtDetailsList').innerHTML = '<p>Error loading debts.</p>';
                });
        }
        
        function closeDebtModal(event) {
            if (event.target.id === 'debtModal') {
                document.getElementById('debtModal').style.display = 'none';
            }
        }
        
        function searchClient() {
            const search = document.getElementById('clientSearch').value;
            const resultsDiv = document.getElementById('searchResults');
            
            if (search.length < 1) { // Start from first character
                resultsDiv.style.display = 'none';
                return;
            }
            
            fetch('api/search_clients.php?q=' + encodeURIComponent(search))
                .then(response => response.json())
                .then(data => {
                    resultsDiv.innerHTML = '';
                    if (data.length > 0) {
                        resultsDiv.style.display = 'block';
                        data.forEach(client => {
                            const div = document.createElement('div');
                            div.className = 'client-result';
                            div.style.padding = '10px';
                            div.style.borderBottom = '1px solid #eee';
                            div.innerHTML = `<strong>${client.name} ${client.family_name || ''}</strong> - ${client.phone}`;
                            div.onclick = () => selectClient(client);
                            resultsDiv.appendChild(div);
                        });
                    } else {
                        resultsDiv.innerHTML = '<div style="padding: 10px; color: #999;">No clients found</div>';
                        resultsDiv.style.display = 'block';
                    }
                });
        }
        
        function selectClient(client) {
            document.getElementById('clientSearch').value = client.name + ' ' + (client.family_name || '') + ' - ' + client.phone;
            document.getElementById('selectedClientId').value = client.id;
            document.getElementById('searchResults').style.display = 'none';
            
            // Check for unpaid attendance
            fetch(`api/check_unpaid_attendance.php?client_id=${client.id}`)
                .then(r => r.json())
                .then(data => {
                    const backdateDiv = document.getElementById('backdateOption');
                    if (data.has_unpaid) {
                        backdateDiv.style.display = 'block';
                        backdateDiv.querySelector('label').innerHTML = `
                            <input type="checkbox" id="backdatePackage" style="width: auto;">
                            Deduct ${data.count} unpaid days (since ${data.first_date}) from this package?
                        `;
                    } else {
                        backdateDiv.style.display = 'none';
                    }
                });
        }
        
        let currentDiscount = 0;
        let currentPackagePrice = 0;
        let currentPackageCurrency = 'USD';
        
        function updatePackagePrice() {
            const select = document.getElementById('packageSelect');
            const option = select.options[select.selectedIndex];
            const priceDisplay = document.getElementById('priceDisplay');
            
            if (option.value) {
                currentPackagePrice = parseFloat(option.dataset.price);
                currentPackageCurrency = option.dataset.currency;
                
                priceDisplay.style.display = 'block';
                const symbol = currentPackageCurrency === 'USD' ? '$' : 'L.L. ';
                document.getElementById('originalPrice').textContent = symbol + currentPackagePrice.toLocaleString(undefined, {minimumFractionDigits: currentPackageCurrency === 'USD' ? 2 : 0});
                
                updateFinalPrice();
            } else {
                priceDisplay.style.display = 'none';
                currentPackagePrice = 0;
            }
        }
        
        function updateFinalPrice() {
            const symbol = currentPackageCurrency === 'USD' ? '$' : 'L.L. ';
            const finalPrice = Math.max(0, currentPackagePrice - currentDiscount);
            document.getElementById('finalPrice').textContent = symbol + finalPrice.toLocaleString(undefined, {minimumFractionDigits: currentPackageCurrency === 'USD' ? 2 : 0});
            document.getElementById('appliedDiscount').value = currentDiscount;
        }
        
        function applyDiscountCode() {
            const code = document.getElementById('discountCode').value.trim().toUpperCase();
            const discountInfo = document.getElementById('discountInfo');
            
            if (!code) {
                discountInfo.innerHTML = '<span style="color: #dc3545;">Please enter a code</span>';
                return;
            }
            
            if (currentPackageCurrency !== 'USD') {
                discountInfo.innerHTML = '<span style="color: #dc3545;">Discount codes only work with USD packages</span>';
                return;
            }
            
            fetch('actions/manage_discount_codes.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'validate', code: code})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.valid) {
                    currentDiscount = parseFloat(data.discount_amount);
                    discountInfo.innerHTML = '<span style="color: #28a745;">✓ Code applied! Discount: $' + currentDiscount.toFixed(2) + '</span>';
                    document.getElementById('discountRow').style.display = 'flex';
                    document.getElementById('discountAmount').textContent = '-$' + currentDiscount.toFixed(2);
                    updateFinalPrice();
                } else {
                    currentDiscount = 0;
                    discountInfo.innerHTML = '<span style="color: #dc3545;">✗ Invalid discount code</span>';
                    document.getElementById('discountRow').style.display = 'none';
                    updateFinalPrice();
                }
            });
        }
        
        function assignPackage(event) {
            event.preventDefault();
            const clientId = document.getElementById('selectedClientId').value;
            const packageId = document.getElementById('packageSelect').value;
            const discount = document.getElementById('appliedDiscount').value;
            const note = document.getElementById('packageNote').value;
            const backdate = document.getElementById('backdatePackage')?.checked ? 1 : 0;
            
            if (!clientId || !packageId) {
                alert('Please select a client and package');
                return;
            }
            
            const formData = new FormData();
            formData.append('client_id', clientId);
            formData.append('package_id', packageId);
            formData.append('discount', discount);
            formData.append('note', note);
            formData.append('backdate', backdate);
            
            fetch('actions/assign_package.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Package assigned successfully!' + (discount > 0 ? ' (Discount applied: $' + parseFloat(discount).toFixed(2) + ')' : ''));
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        let selectedAttendanceClientId = null;
        
        function autoSearchAttendance() {
            const search = document.getElementById('attendanceSearch').value;
            const resultsDiv = document.getElementById('attendanceSearchResults');
            
            if (search.length < 1) { // Start from first character
                resultsDiv.style.display = 'none';
                return;
            }
            
            fetch('api/search_clients_full.php?q=' + encodeURIComponent(search))
                .then(response => response.json())
                .then(data => {
                    resultsDiv.innerHTML = '';
                    if (data.length > 0) {
                        resultsDiv.style.display = 'block';
                        data.forEach(client => {
                            const div = document.createElement('div');
                            div.className = 'client-result';
                            div.style.padding = '10px';
                            div.style.borderBottom = '1px solid #eee';
                            const statusBadge = client.status == 'active' 
                                ? '<span class="badge badge-success">Active</span>' 
                                : (client.status == 'expired' ? '<span class="badge badge-danger">Expired</span>' : '<span class="badge badge-warning">No Package</span>');
                            div.innerHTML = `<strong>${client.name} ${client.family_name || ''}</strong> - ${client.phone} ${statusBadge}`;
                            div.onclick = () => selectAttendanceClient(client);
                            resultsDiv.appendChild(div);
                        });
                    } else {
                        resultsDiv.innerHTML = '<div style="padding: 10px; color: #999;">No clients found</div>';
                        resultsDiv.style.display = 'block';
                    }
                });
        }
        
        function selectAttendanceClient(client) {
            document.getElementById('attendanceSearch').value = client.name + ' ' + (client.family_name || '') + ' - ' + client.phone;
            selectedAttendanceClientId = client.id;
            document.getElementById('attendanceSearchResults').style.display = 'none';
        }
        
        function markAttendanceFromSearch() {
            if (!selectedAttendanceClientId) {
                const search = document.getElementById('attendanceSearch').value;
                if (!search) {
                    alert('Please search and select a client');
                    return;
                }
                // Try to mark by search term
                fetch('actions/mark_attendance.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({search: search})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Attendance marked successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
                return;
            }
            
            fetch('actions/mark_attendance.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({client_id: selectedAttendanceClientId})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Attendance marked successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function sendWhatsApp(phone, name) {
            // Get custom message from localStorage or use default
            let message = localStorage.getItem('gymWhatsAppMessage') || 'Hello {name}, your gym subscription is about to expire. Please renew to continue enjoying our services!';
            message = message.replace('{name}', name);
            window.open(`https://wa.me/${phone}?text=${encodeURIComponent(message)}`, '_blank');
        }
        
        function deleteAttendance(id) {
            if (confirm('Are you sure you want to delete this attendance record?')) {
                fetch('actions/delete_attendance.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }
        
        function searchHistory() {
            const date = document.getElementById('historyDate').value;
            window.location.href = 'gym.php?date=' + date;
        }
        
        function filterAttendanceTable() {
            const search = document.getElementById('tableSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#attendanceTable tr');
            
            rows.forEach(function(row) {
                const text = row.textContent.toLowerCase();
                if (text.includes(search)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        function filterHistoryTable() {
            const search = document.getElementById('historySearch').value.toLowerCase();
            const rows = document.querySelectorAll('#historyTableBody tr');
            
            rows.forEach(function(row) {
                const name = row.getAttribute('data-name') || '';
                const family = row.getAttribute('data-family') || '';
                const phone = row.getAttribute('data-phone') || '';
                
                if (name.includes(search) || family.includes(search) || phone.includes(search)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Close search results when clicking outside
        document.addEventListener('click', function(event) {
            const results1 = document.getElementById('searchResults');
            const search1 = document.getElementById('clientSearch');
            const results2 = document.getElementById('attendanceSearchResults');
            const search2 = document.getElementById('attendanceSearch');
            
            if (!search1.contains(event.target) && !results1.contains(event.target)) {
                results1.style.display = 'none';
            }
            if (!search2.contains(event.target) && !results2.contains(event.target)) {
                results2.style.display = 'none';
            }
        });
    </script>
</body>
</html>

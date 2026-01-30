<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if (!hasAccess('clients')) {
    die('Access denied');
}

// Get total clients
$stmt = $pdo->query("SELECT COUNT(*) as total FROM clients");
$total_clients = $stmt->fetch()['total'];

// Get expired clients (check by end_date)
$stmt = $pdo->query("SELECT COUNT(DISTINCT c.id) as total FROM clients c 
                     JOIN client_packages cp ON c.id = cp.client_id 
                     WHERE cp.end_date < CURDATE()");
$expired_clients = $stmt->fetch()['total'];

// Get active clients
$stmt = $pdo->query("SELECT COUNT(DISTINCT c.id) as total FROM clients c 
                     JOIN client_packages cp ON c.id = cp.client_id 
                     WHERE cp.end_date >= CURDATE() AND cp.status = 'active'");
$active_clients = $stmt->fetch()['total'];

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$params = [];

// Get all packages for filter dropdown
$packagesStmt = $pdo->query("SELECT * FROM packages ORDER BY name");
$allPackages = $packagesStmt->fetchAll();

// Package filter
$packageFilter = isset($_GET['package']) ? $_GET['package'] : '';

// Date filter
$startDateFilter = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$endDateFilter = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Get all clients with real-time status check and package name
$sql = "
    SELECT c.*, 
           cp.end_date as membership_ends,
           p.name as package_name,
           p.id as package_id,
           CASE 
               WHEN cp.end_date IS NULL THEN 'none'
               WHEN cp.end_date < CURDATE() THEN 'expired'
               ELSE 'active'
           END as status
    FROM clients c
    LEFT JOIN (
        SELECT cp1.client_id, cp1.package_id, cp1.end_date, cp1.start_date
        FROM client_packages cp1
        WHERE cp1.id IN (SELECT MAX(id) FROM client_packages GROUP BY client_id)
    ) cp ON c.id = cp.client_id
    LEFT JOIN packages p ON cp.package_id = p.id
    WHERE 1=1
";

if ($search) {
    $sql .= " AND (c.name LIKE ? OR c.family_name LIKE ? OR c.phone LIKE ? OR c.referral LIKE ? OR c.location LIKE ? OR p.name LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%", "%$search%"]);
}

if ($packageFilter) {
    $sql .= " AND p.id = ?";
    $params[] = $packageFilter;
}

if ($startDateFilter) {
    $sql .= " AND cp.start_date >= ?";
    $params[] = $startDateFilter;
}

if ($endDateFilter) {
    $sql .= " AND cp.start_date <= ?";
    $params[] = $endDateFilter;
}

$sql .= " ORDER BY c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients - Gym System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #333;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .clients-section {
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
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .btn-add-client {
            background: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .referral-checkbox {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 10px;
        }
        
        .referral-checkbox label {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .referral-checkbox input {
            width: auto;
            margin-right: 5px;
        }
        
        #otherReferralText {
            display: none;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Clients</h1>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                <a href="auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_clients; ?></div>
                <div class="stat-label">Total Clients</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $expired_clients; ?></div>
                <div class="stat-label">Expired Total</div>
            </div>
        </div>
        
        <div class="clients-section">
            <div class="section-header">
                <h2>Client List</h2>
                <button class="btn-add-client" onclick="showAddClientModal()">Add Client</button>
            </div>
            
            <div class="search-bar" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 15px;">
                <input type="text" id="searchInput" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, family, phone, or package..." oninput="autoSearchClients()" style="flex: 1; min-width: 200px;">
                <div style="display: flex; gap: 5px; align-items: center;">
                    <label style="font-size: 12px; color: #666;">From:</label>
                    <input type="date" id="startDateFilter" value="<?php echo $startDateFilter; ?>" onchange="filterByPackage()" style="padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                    <label style="font-size: 12px; color: #666;">To:</label>
                    <input type="date" id="endDateFilter" value="<?php echo $endDateFilter; ?>" onchange="filterByPackage()" style="padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                </div>
                <select id="packageFilter" onchange="filterByPackage()" style="padding: 10px; border: 1px solid #ddd; border-radius: 5px; min-width: 150px;">
                    <option value="">All Packages</option>
                    <?php foreach ($allPackages as $pkg): ?>
                    <option value="<?php echo $pkg['id']; ?>" <?php echo $packageFilter == $pkg['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($pkg['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <button onclick="exportToExcel()" class="btn-primary" style="background: #28a745; padding: 10px 15px;">
                    📥 Export Excel
                </button>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Family Name</th>
                            <th>Phone</th>
                            <th>Location</th>
                            <th>Birthday</th>
                            <th>Gender</th>
                            <th>Referral</th>
                            <th>Note</th>
                            <th>Package</th>
                            <th>Membership Ends</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="clientsTableBody">
                        <?php 
                        $counter = 1;
                        foreach ($clients as $client): 
                        ?>
                        <tr data-name="<?php echo strtolower($client['name']); ?>" 
                            data-family="<?php echo strtolower($client['family_name']); ?>" 
                            data-phone="<?php echo $client['phone']; ?>"
                            data-package="<?php echo strtolower($client['package_name'] ?? ''); ?>"
                            data-id="<?php echo $client['id']; ?>">
                            <td><?php echo $counter++; ?></td>
                            <td><?php echo htmlspecialchars($client['name']); ?></td>
                            <td><?php echo htmlspecialchars($client['family_name']); ?></td>
                            <td><?php echo htmlspecialchars($client['phone']); ?></td>
                            <td><?php echo htmlspecialchars($client['location'] ?? ''); ?></td>
                            <td><?php echo isset($client['birthday']) && $client['birthday'] ? date('Y-m-d', strtotime($client['birthday'])) : '-'; ?></td>
                            <td><?php echo ucfirst($client['gender']); ?></td>
                            <td><?php echo htmlspecialchars($client['referral'] ?: $client['referral_other']); ?></td>
                            <td><?php echo htmlspecialchars($client['note']); ?></td>
                            <td><?php echo htmlspecialchars($client['package_name'] ?? 'No Package'); ?></td>
                            <td><?php echo $client['membership_ends'] ? date('Y-m-d', strtotime($client['membership_ends'])) : '-'; ?></td>
                            <td>
                                <?php if ($client['status']): ?>
                                    <span class="badge badge-<?php echo $client['status'] == 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($client['status']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-warning">No Package</span>
                                <?php endif; ?>
                            </td>
                            <td style="white-space: nowrap;">
                                <button onclick="editClient(<?php echo $client['id']; ?>)" class="btn-primary" style="padding: 4px 8px; font-size: 12px;">Edit</button>
                                <?php if ($client['status'] != 'active'): ?>
                                <button onclick="deleteClient(<?php echo $client['id']; ?>, '<?php echo htmlspecialchars($client['name']); ?>')" class="btn-danger" style="padding: 4px 8px; font-size: 12px;">Delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Add Client Modal -->
    <div id="addClientModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddClientModal()">&times;</span>
            <h2>Add New Client</h2>
            <form action="actions/add_client.php" method="POST">
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" required>
                </div>
                
                <div class="form-group">
                    <label>Family Name</label>
                    <input type="text" name="family_name">
                </div>
                
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="text" name="phone" required>
                </div>
                
                <div class="form-group">
                    <label>Gender *</label>
                    <select name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location" placeholder="Where is the client located?">
                </div>
                
                <div class="form-group">
                    <label>How did you hear about us?</label>
                    <div class="referral-checkbox">
                        <label><input type="radio" name="referral" value="Instagram"> Instagram</label>
                        <label><input type="radio" name="referral" value="Facebook"> Facebook</label>
                        <label><input type="radio" name="referral" value="Roof"> Roof</label>
                        <label><input type="radio" name="referral" value="WOM"> Word of Mouth</label>
                        <label><input type="radio" name="referral" value="Board"> Board</label>
                        <label><input type="radio" name="referral" value="Other" onclick="toggleOtherReferral()"> Other</label>
                    </div>
                    <input type="text" name="referral_other" id="otherReferralText" placeholder="Please specify...">
                </div>
                
                <div class="form-group">
                    <label>Birthday</label>
                    <div style="display: flex; gap: 10px;">
                        <select name="birth_year" style="flex: 1;">
                            <option value="">Year</option>
                            <?php for ($y = date('Y'); $y >= 1940; $y--): ?>
                            <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                        <select name="birth_month" style="flex: 1;">
                            <option value="">Month</option>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>"><?php echo date('F', mktime(0, 0, 0, $m, 1)); ?></option>
                            <?php endfor; ?>
                        </select>
                        <select name="birth_day" style="flex: 1;">
                            <option value="">Day</option>
                            <?php for ($d = 1; $d <= 31; $d++): ?>
                            <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Note</label>
                    <textarea name="note" rows="3"></textarea>
                </div>
                
                <button type="submit" class="btn-primary">Add Client</button>
            </form>
        </div>
    </div>
    
    <script>
        function showAddClientModal() {
            document.getElementById('addClientModal').style.display = 'block';
        }
        
        function closeAddClientModal() {
            document.getElementById('addClientModal').style.display = 'none';
        }
        
        function toggleOtherReferral() {
            var otherText = document.getElementById('otherReferralText');
            if (document.querySelector('input[name="referral"]:checked').value === 'Other') {
                otherText.style.display = 'block';
                otherText.required = true;
            } else {
                otherText.style.display = 'none';
                otherText.required = false;
            }
        }
        
        function autoSearchClients() {
            var search = document.getElementById('searchInput').value.toLowerCase();
            var rows = document.querySelectorAll('#clientsTableBody tr');
            
            rows.forEach(function(row) {
                var name = row.getAttribute('data-name') || '';
                var family = row.getAttribute('data-family') || '';
                var phone = row.getAttribute('data-phone') || '';
                var packageName = row.getAttribute('data-package') || '';
                
                if (name.includes(search) || family.includes(search) || phone.includes(search) || packageName.includes(search)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        function filterByPackage() {
            var packageId = document.getElementById('packageFilter').value;
            var search = document.getElementById('searchInput').value;
            var startDate = document.getElementById('startDateFilter').value;
            var endDate = document.getElementById('endDateFilter').value;
            
            var url = 'clients.php?';
            if (packageId) url += 'package=' + packageId + '&';
            if (search) url += 'search=' + encodeURIComponent(search) + '&';
            if (startDate) url += 'start_date=' + startDate + '&';
            if (endDate) url += 'end_date=' + endDate + '&';
            window.location.href = url;
        }
        
        function exportToExcel() {
            var table = document.querySelector('table');
            var rows = table.querySelectorAll('tr');
            var csv = [];
            
            // Get visible rows only
            rows.forEach(function(row, index) {
                if (index === 0 || row.style.display !== 'none') {
                    var cols = row.querySelectorAll('td, th');
                    var rowData = [];
                    cols.forEach(function(col, colIndex) {
                        // Skip Actions column (last column)
                        if (colIndex < cols.length - 1) {
                            var text = col.innerText.replace(/"/g, '""');
                            rowData.push('"' + text + '"');
                        }
                    });
                    csv.push(rowData.join(','));
                }
            });
            
            var csvContent = '\uFEFF' + csv.join('\n'); // BOM for UTF-8
            var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            var link = document.createElement('a');
            var url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'clients_export_' + new Date().toISOString().slice(0,10) + '.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        function editClient(id) {
            window.location.href = 'edit_client.php?id=' + id;
        }
        
        function deleteClient(id, name) {
            if (confirm('Are you sure you want to delete client "' + name + '"? This action cannot be undone.')) {
                fetch('actions/delete_client.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Client deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('addClientModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>

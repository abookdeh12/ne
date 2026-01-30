<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if (!hasAccess('gym')) {
    die('Access denied');
}

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Get today's attendance
$stmt = $pdo->prepare("
    SELECT a.*, c.name, c.family_name, c.phone, p.name as package_name
    FROM attendance a
    JOIN clients c ON a.client_id = c.id
    LEFT JOIN packages p ON a.package_id = p.id
    WHERE DATE(a.check_in_time) = ?
    ORDER BY a.check_in_time DESC
");
$stmt->execute([$date]);
$attendance_records = $stmt->fetchAll();

// Get total attendance for today
$total_today = count($attendance_records);

// Get active clients count
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT c.id) as total FROM clients c 
    JOIN client_packages cp ON c.id = cp.client_id 
    WHERE cp.end_date >= CURDATE() AND cp.status = 'active'
");
$stmt->execute();
$active_clients = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - Gym System</title>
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
        
        .attendance-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .date-picker {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .table-wrapper {
            overflow-x: auto;
            width: 100%;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        .btn-check-in {
            background: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-check-in:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Attendance</h1>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                <a href="auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_today; ?></div>
                <div class="stat-label">Check-ins Today</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $active_clients; ?></div>
                <div class="stat-label">Active Clients</div>
            </div>
        </div>
        
        <div class="attendance-section">
            <div class="section-header">
                <h2>Attendance Records</h2>
                <div>
                    <input type="date" id="dateFilter" class="date-picker" value="<?php echo $date; ?>" onchange="filterByDate()">
                    <button class="btn-check-in" onclick="showCheckInModal()">Check In Client</button>
                </div>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Client Name</th>
                            <th>Phone</th>
                            <th>Package</th>
                            <th>Check-in Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1;
                        foreach ($attendance_records as $record): 
                        ?>
                        <tr>
                            <td><?php echo $counter++; ?></td>
                            <td><?php echo htmlspecialchars($record['name'] . ' ' . $record['family_name']); ?></td>
                            <td><?php echo htmlspecialchars($record['phone']); ?></td>
                            <td><?php echo htmlspecialchars($record['package_name'] ?? '-'); ?></td>
                            <td><?php echo date('H:i:s', strtotime($record['check_in_time'])); ?></td>
                            <td>
                                <button onclick="deleteAttendance(<?php echo $record['id']; ?>)" class="btn-danger" style="padding: 4px 8px; font-size: 12px;">Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Check In Modal -->
    <div id="checkInModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeCheckInModal()">&times;</span>
            <h2>Check In Client</h2>
            <form action="actions/check_in.php" method="POST">
                <div class="form-group">
                    <label>Client *</label>
                    <input type="text" id="clientSearch" placeholder="Search client by name or phone..." required>
                    <input type="hidden" id="clientId" name="client_id" required>
                    <div id="clientSuggestions" style="border: 1px solid #ddd; margin-top: 5px; max-height: 200px; overflow-y: auto; display: none;"></div>
                </div>
                
                <div class="form-group">
                    <label>Package</label>
                    <select name="package_id">
                        <option value="">Select Package</option>
                        <?php 
                        $stmt = $pdo->query("SELECT * FROM packages WHERE active = TRUE ORDER BY name");
                        foreach ($stmt->fetchAll() as $pkg): 
                        ?>
                        <option value="<?php echo $pkg['id']; ?>"><?php echo htmlspecialchars($pkg['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn-primary">Check In</button>
            </form>
        </div>
    </div>
    
    <script>
        function showCheckInModal() {
            document.getElementById('checkInModal').style.display = 'block';
        }
        
        function closeCheckInModal() {
            document.getElementById('checkInModal').style.display = 'none';
        }
        
        function filterByDate() {
            var date = document.getElementById('dateFilter').value;
            window.location.href = 'attendance.php?date=' + date;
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
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        // Client search autocomplete
        document.getElementById('clientSearch').addEventListener('input', function() {
            var search = this.value;
            if (search.length < 1) {
                document.getElementById('clientSuggestions').style.display = 'none';
                return;
            }
            
            fetch('api/search_clients.php?q=' + encodeURIComponent(search))
                .then(response => response.json())
                .then(data => {
                    var suggestions = document.getElementById('clientSuggestions');
                    suggestions.innerHTML = '';
                    
                    if (data.length === 0) {
                        suggestions.style.display = 'none';
                        return;
                    }
                    
                    data.forEach(function(client) {
                        var div = document.createElement('div');
                        div.style.padding = '10px';
                        div.style.cursor = 'pointer';
                        div.style.borderBottom = '1px solid #eee';
                        div.textContent = client.name + ' ' + client.family_name + ' (' + client.phone + ')';
                        div.onclick = function() {
                            document.getElementById('clientSearch').value = client.name + ' ' + client.family_name;
                            document.getElementById('clientId').value = client.id;
                            suggestions.style.display = 'none';
                        };
                        suggestions.appendChild(div);
                    });
                    
                    suggestions.style.display = 'block';
                });
        });
        
        window.onclick = function(event) {
            var modal = document.getElementById('checkInModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>

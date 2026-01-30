<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if (!hasAccess('packages_items')) {
    die('Access denied');
}

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Get all packages
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM packages WHERE name LIKE ? ORDER BY id DESC");
    $stmt->execute(["%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM packages ORDER BY id DESC");
}
$packages = $stmt->fetchAll();

// Get all items
if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE name LIKE ? ORDER BY id DESC");
    $stmt->execute(["%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM items ORDER BY id DESC");
}
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packages & Items - Gym System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .management-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .management-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .add-form {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .items-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .item-row, .package-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .item-row:hover, .package-row:hover {
            background: #f8f9fa;
        }
        
        .update-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        @media (max-width: 768px) {
            .management-grid {
                grid-template-columns: 1fr;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Packages & Items Management</h1>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                <a href="auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); margin-bottom: 20px;">
            <input type="text" id="searchInput" placeholder="Search packages and items..." style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;" oninput="searchPackagesItems()">
        </div>
        
        <div class="management-grid">
            <!-- Items Management -->
            <div class="management-section">
                <div class="section-header">
                    <h2>Items</h2>
                </div>
                
                <div class="add-form">
                    <h4>Create New Item</h4>
                    <form onsubmit="addItem(event)">
                        <div class="form-group">
                            <label>Item Name</label>
                            <input type="text" id="itemName" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Price (LBP)</label>
                                <input type="number" id="itemPrice" step="1000" required>
                            </div>
                            <div class="form-group">
                                <label>Stock</label>
                                <input type="number" id="itemStock" min="0" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary">Add Item</button>
                    </form>
                </div>
                
                <div class="items-list">
                    <?php foreach ($items as $item): ?>
                    <div class="item-row" id="item_<?php echo $item['id']; ?>">
                        <div>
                            <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                            <small>L.L. <?php echo number_format($item['price'], 0); ?> | Stock: <?php echo $item['stock']; ?></small>
                        </div>
                        <div>
                            <button onclick="editItem(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>', <?php echo $item['price']; ?>, <?php echo $item['stock']; ?>)" class="btn-secondary" style="padding: 4px 8px; font-size: 12px;">Edit</button>
                            <button onclick="deleteItem(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')" class="btn-danger" style="padding: 4px 8px; font-size: 12px;">Delete</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Packages Management -->
            <div class="management-section">
                <div class="section-header">
                    <h2>Packages</h2>
                </div>
                
                <div class="add-form">
                    <h4>Create New Package</h4>
                    <form onsubmit="addPackage(event)">
                        <div class="form-group">
                            <label>Package Name</label>
                            <input type="text" id="packageName" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Price</label>
                                <input type="number" id="packagePrice" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label>Currency</label>
                                <select id="packageCurrency" required>
                                    <option value="USD">USD</option>
                                    <option value="LBP">LBP</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Package Type</label>
                            <select id="packageType" onchange="togglePackageFields()" required>
                                <option value="duration">Duration Based (Days)</option>
                                <option value="visits">Visit Based (Card)</option>
                            </select>
                        </div>
                        <div class="form-group" id="durationField">
                            <label>Duration (days)</label>
                            <input type="number" id="packageDuration" min="1" value="30">
                        </div>
                        <div class="form-group" id="visitsField" style="display: none;">
                            <label>Number of Visits</label>
                            <input type="number" id="packageVisits" min="1" value="10" placeholder="e.g., 10 visits">
                        </div>
                        <button type="submit" class="btn-primary">Add Package</button>
                    </form>
                </div>
                
                <div class="items-list">
                    <?php foreach ($packages as $package): ?>
                    <div class="package-row" id="package_<?php echo $package['id']; ?>">
                        <div>
                            <strong><?php echo htmlspecialchars($package['name']); ?></strong><br>
                            <small>
                                <?php echo $package['currency'] == 'USD' ? '$' : 'L.L. '; ?>
                                <?php echo number_format($package['price'], $package['currency'] == 'USD' ? 2 : 0); ?>
                                | <?php 
                                    if (isset($package['visits_allowed']) && $package['visits_allowed'] > 0) {
                                        echo $package['visits_allowed'] . ' visits';
                                    } else {
                                        echo $package['duration'] . ' days';
                                    }
                                ?>
                                | <?php echo $package['active'] ? '<span style="color:green;">Active</span>' : '<span style="color:red;">Inactive</span>'; ?>
                            </small>
                        </div>
                        <div>
                            <button onclick="editPackage(<?php echo $package['id']; ?>, '<?php echo htmlspecialchars($package['name']); ?>', <?php echo $package['price']; ?>, '<?php echo $package['currency']; ?>', <?php echo $package['duration']; ?>, <?php echo $package['active']; ?>)" class="btn-secondary" style="padding: 4px 8px; font-size: 12px;">Edit</button>
                            <button onclick="deletePackage(<?php echo $package['id']; ?>, '<?php echo htmlspecialchars($package['name']); ?>')" class="btn-danger" style="padding: 4px 8px; font-size: 12px;">Delete</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Update Client Membership -->
        <div class="update-section">
            <h2>Update Client Membership</h2>
            <form onsubmit="updateMembership(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label>Search Client</label>
                        <input type="text" id="clientSearch" placeholder="Name, family name, or phone..." oninput="searchClientForUpdate()" required>
                        <div id="clientSearchResults" style="display: none; background: #f8f9fa; border-radius: 5px; margin-top: 5px; max-height: 200px; overflow-y: auto;"></div>
                        <input type="hidden" id="selectedClientId">
                    </div>
                    <div class="form-group">
                        <label>Action</label>
                        <select id="updateAction" onchange="toggleUpdateFields()">
                            <option value="extend">Extend Membership (Add Days)</option>
                            <option value="change_dates">Set New Start & End Dates</option>
                        </select>
                    </div>
                </div>
                
                <div id="extendFields" class="form-row">
                    <div class="form-group">
                        <label>Additional Days</label>
                        <input type="number" id="additionalDays" min="1" value="30">
                    </div>
                </div>
                
                <div id="changeDateFields" class="form-row" style="display: none;">
                    <div class="form-group">
                        <label>New Start Date</label>
                        <input type="date" id="newStartDate">
                    </div>
                    <div class="form-group">
                        <label>New End Date</label>
                        <input type="date" id="newEndDate">
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">Update Membership</button>
            </form>
        </div>
        
        <!-- Today's Expenses -->
        <div class="update-section" style="background: #f0f8ff;">
            <h2>Today's Expenses</h2>
            <form onsubmit="addExpense(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label>Description</label>
                        <input type="text" id="expenseDescription" placeholder="e.g., Electricity, Maintenance..." required>
                    </div>
                    <div class="form-group">
                        <label>Amount</label>
                        <input type="number" id="expenseAmount" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Currency</label>
                        <select id="expenseCurrency" required>
                            <option value="USD">USD</option>
                            <option value="LBP">LBP</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-primary">Add Expense</button>
            </form>
            
            <div id="todayExpensesList" style="margin-top: 20px;">
                <h3>Expenses for Today</h3>
                <div id="expensesTable" style="max-height: 300px; overflow-y: auto;"></div>
            </div>
        </div>
        
        <!-- Refund Package -->
        <div class="update-section" style="background: #fff3cd;">
            <h2>Refund Package</h2>
            <p style="color: #856404; margin-bottom: 15px;">Search for a client to refund their package. This will remove the package and deduct the amount from dashboard sales.</p>
            <form onsubmit="refundPackage(event)">
                <div class="form-row">
                    <div class="form-group">
                        <label>Search Client</label>
                        <input type="text" id="refundClientSearch" placeholder="Name, family name, or phone..." oninput="searchClientForRefund()" required>
                        <div id="refundClientResults" style="display: none; background: white; border-radius: 5px; margin-top: 5px; max-height: 200px; overflow-y: auto;"></div>
                        <input type="hidden" id="refundClientId">
                    </div>
                    <div class="form-group">
                        <label>Client Package Info</label>
                        <div id="refundPackageInfo" style="padding: 10px; background: white; border-radius: 5px; min-height: 40px;">
                            Select a client to see package info
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn-danger" style="background: #dc3545; color: white;">Refund Package</button>
            </form>
        </div>
    </div>
    
    <script>
        function addItem(event) {
            event.preventDefault();
            
            const data = {
                name: document.getElementById('itemName').value,
                price: document.getElementById('itemPrice').value,
                stock: document.getElementById('itemStock').value
            };
            
            fetch('actions/add_item.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Item added successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
        
        function togglePackageFields() {
            const type = document.getElementById('packageType').value;
            document.getElementById('durationField').style.display = type === 'duration' ? 'block' : 'none';
            document.getElementById('visitsField').style.display = type === 'visits' ? 'block' : 'none';
        }
        
        function addPackage(event) {
            event.preventDefault();
            
            const packageType = document.getElementById('packageType').value;
            const data = {
                name: document.getElementById('packageName').value,
                price: document.getElementById('packagePrice').value,
                currency: document.getElementById('packageCurrency').value,
                package_type: packageType,
                duration: packageType === 'duration' ? document.getElementById('packageDuration').value : 365,
                visits_allowed: packageType === 'visits' ? document.getElementById('packageVisits').value : 0
            };
            
            fetch('actions/add_package.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Package added successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
        
        function toggleUpdateFields() {
            const action = document.getElementById('updateAction').value;
            document.getElementById('extendFields').style.display = action === 'extend' ? 'grid' : 'none';
            document.getElementById('changeDateFields').style.display = action === 'change_dates' ? 'grid' : 'none';
        }
        
        function searchClientForUpdate() {
            const search = document.getElementById('clientSearch').value;
            const resultsDiv = document.getElementById('clientSearchResults');
            
            if (search.length < 1) {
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
                            div.style.cssText = 'padding: 10px; cursor: pointer; border-bottom: 1px solid #eee;';
                            div.innerHTML = `${client.name} ${client.family_name || ''} - ${client.phone}`;
                            div.onclick = () => {
                                document.getElementById('clientSearch').value = client.name + ' ' + (client.family_name || '') + ' - ' + client.phone;
                                document.getElementById('selectedClientId').value = client.id;
                                resultsDiv.style.display = 'none';
                            };
                            resultsDiv.appendChild(div);
                        });
                    } else {
                        resultsDiv.style.display = 'none';
                    }
                });
        }
        
        function searchClientForRefund() {
            const search = document.getElementById('refundClientSearch').value;
            const resultsDiv = document.getElementById('refundClientResults');
            
            if (search.length < 1) {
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
                            div.style.cssText = 'padding: 10px; cursor: pointer; border-bottom: 1px solid #eee;';
                            const statusBadge = client.status == 'active' ? '✅ Active' : (client.status == 'expired' ? '❌ Expired' : '⚠️ No Package');
                            div.innerHTML = `${client.name} ${client.family_name || ''} - ${client.phone} (${statusBadge})`;
                            div.onclick = () => selectRefundClient(client);
                            resultsDiv.appendChild(div);
                        });
                    } else {
                        resultsDiv.style.display = 'none';
                    }
                });
        }
        
        function selectRefundClient(client) {
            document.getElementById('refundClientSearch').value = client.name + ' ' + (client.family_name || '') + ' - ' + client.phone;
            document.getElementById('refundClientId').value = client.id;
            document.getElementById('refundClientResults').style.display = 'none';
            
            // Get package info
            fetch('api/get_client_package.php?client_id=' + client.id)
                .then(response => response.json())
                .then(data => {
                    const infoDiv = document.getElementById('refundPackageInfo');
                    if (data.success && data.package) {
                        infoDiv.innerHTML = `<strong>Package:</strong> ${data.package.name}<br>
                                            <strong>Amount:</strong> ${data.package.currency == 'USD' ? '$' : 'L.L. '}${data.package.amount}<br>
                                            <strong>Start:</strong> ${data.package.start_date}<br>
                                            <strong>End:</strong> ${data.package.end_date}<br>
                                            <strong>Status:</strong> ${data.package.status}`;
                    } else {
                        infoDiv.innerHTML = '<span style="color: red;">No active package found</span>';
                    }
                });
        }
        
        function updateMembership(event) {
            event.preventDefault();
            
            const clientId = document.getElementById('selectedClientId').value;
            const search = document.getElementById('clientSearch').value;
            const action = document.getElementById('updateAction').value;
            
            let data = {
                client_id: clientId,
                search: search,
                action: action
            };
            
            if (action === 'extend') {
                data.days = document.getElementById('additionalDays').value;
            } else {
                data.start_date = document.getElementById('newStartDate').value;
                data.end_date = document.getElementById('newEndDate').value;
            }
            
            fetch('actions/update_membership.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Membership updated successfully!');
                    document.getElementById('clientSearch').value = '';
                    document.getElementById('selectedClientId').value = '';
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
        
        function refundPackage(event) {
            event.preventDefault();
            
            const clientId = document.getElementById('refundClientId').value;
            if (!clientId) {
                alert('Please select a client');
                return;
            }
            
            if (!confirm('Are you sure you want to refund this package? This will remove the package and deduct the sale amount.')) {
                return;
            }
            
            fetch('actions/refund_package.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({client_id: clientId})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Package refunded successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
        
        // Edit Item
        function editItem(id, name, price, stock) {
            const newName = prompt('Item Name:', name);
            if (newName === null) return;
            
            const newPrice = prompt('Price (LBP):', price);
            if (newPrice === null) return;
            
            const newStock = prompt('Stock:', stock);
            if (newStock === null) return;
            
            fetch('actions/edit_item.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id, name: newName, price: newPrice, stock: newStock})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Item updated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
        
        // Delete Item
        function deleteItem(id, name) {
            if (!confirm('Are you sure you want to delete item "' + name + '"?')) return;
            
            fetch('actions/delete_item.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Item deleted successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
        
        // Edit Package
        function editPackage(id, name, price, currency, duration, active) {
            const newName = prompt('Package Name:', name);
            if (newName === null) return;
            
            const newPrice = prompt('Price:', price);
            if (newPrice === null) return;
            
            const newCurrency = prompt('Currency (USD or LBP):', currency);
            if (newCurrency === null) return;
            
            const newDuration = prompt('Duration (days):', duration);
            if (newDuration === null) return;
            
            const newActive = confirm('Is this package active?');
            
            fetch('actions/edit_package.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id, name: newName, price: newPrice, currency: newCurrency, duration: newDuration, active: newActive ? 1 : 0})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Package updated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
        
        // Delete Package
        function deletePackage(id, name) {
            if (!confirm('Are you sure you want to delete package "' + name + '"? This will not affect existing client packages.')) return;
            
            fetch('actions/delete_package.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Package deleted successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
        
        function searchPackagesItems() {
            const search = document.getElementById('searchInput').value.toLowerCase();
            const itemRows = document.querySelectorAll('.item-row');
            const packageRows = document.querySelectorAll('.package-row');
            
            itemRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(search) ? '' : 'none';
            });
            
            packageRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(search) ? '' : 'none';
            });
        }
        
        function addExpense(event) {
            event.preventDefault();
            
            const data = {
                description: document.getElementById('expenseDescription').value,
                amount: document.getElementById('expenseAmount').value,
                currency: document.getElementById('expenseCurrency').value,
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
                    document.getElementById('expenseDescription').value = '';
                    document.getElementById('expenseAmount').value = '';
                    loadTodayExpenses();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
        
        function loadTodayExpenses() {
            fetch('api/get_today_expenses.php')
                .then(response => response.json())
                .then(data => {
                    const table = document.getElementById('expensesTable');
                    if (data.length === 0) {
                        table.innerHTML = '<p style="color: #999;">No expenses recorded today</p>';
                        return;
                    }
                    
                    let html = '<table style="width: 100%; border-collapse: collapse;">';
                    html += '<tr style="background: #f8f9fa;"><th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">Description</th><th style="padding: 10px; text-align: right; border-bottom: 1px solid #ddd;">Amount</th><th style="padding: 10px; text-align: center; border-bottom: 1px solid #ddd;">Action</th></tr>';
                    
                    data.forEach(expense => {
                        html += '<tr style="border-bottom: 1px solid #eee;"><td style="padding: 10px;">' + expense.description + '</td>';
                        html += '<td style="padding: 10px; text-align: right;">' + (expense.currency === 'USD' ? '$' : 'ل.ل ') + expense.amount + '</td>';
                        html += '<td style="padding: 10px; text-align: center;"><button onclick="deleteExpense(' + expense.id + ')" class="btn-danger" style="padding: 3px 8px; font-size: 11px;">Delete</button></td></tr>';
                    });
                    
                    html += '</table>';
                    table.innerHTML = html;
                });
        }
        
        function deleteExpense(id) {
            if (confirm('Delete this expense?')) {
                fetch('actions/delete_expense.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadTodayExpenses();
                    }
                });
            }
        }
        
        // Load today's expenses on page load
        document.addEventListener('DOMContentLoaded', loadTodayExpenses);
    </script>
</body>
</html>

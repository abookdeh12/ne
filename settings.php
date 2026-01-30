<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if (!hasAccess('settings')) {
    die('Access denied');
}

// Get system settings
$system_name = 'Gym System';
$whatsapp_message = 'Hello {name}, your gym subscription is about to expire. Please renew to continue enjoying our services!';
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
    while ($row = $stmt->fetch()) {
        if ($row['setting_key'] == 'system_name') {
            $system_name = $row['setting_value'];
        } elseif ($row['setting_key'] == 'whatsapp_message') {
            $whatsapp_message = $row['setting_value'];
        }
    }
} catch (Exception $e) {
    // Table might not exist yet
}

// Get discount codes
$discount_codes = [];
try {
    // Create table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS discount_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(50) UNIQUE NOT NULL,
        discount_amount DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $stmt = $pdo->query("SELECT * FROM discount_codes ORDER BY created_at DESC");
    $discount_codes = $stmt->fetchAll();
} catch (Exception $e) {
    // Table might not exist yet
}

// Get current user info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$current_user = $stmt->fetch();

// Get all staff accounts
$stmt = $pdo->query("SELECT u.*, sp.* FROM users u 
                     LEFT JOIN staff_permissions sp ON u.id = sp.user_id 
                     WHERE u.role = 'staff'");
$staff_accounts = $stmt->fetchAll();

// Get all users (for admin view)
$stmt = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY role DESC, username");
$all_users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Gym System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .settings-sections {
            display: grid;
            gap: 20px;
        }
        
        .settings-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .color-picker {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 10px;
        }
        
        .color-option {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            cursor: pointer;
            border: 3px solid transparent;
        }
        
        .color-option.selected {
            border-color: #333;
        }
        
        .permissions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        
        .permission-item {
            display: flex;
            align-items: center;
        }
        
        .permission-item input {
            width: auto;
            margin-right: 8px;
        }
        
        .staff-table {
            margin-top: 20px;
        }
        
        .staff-table td {
            vertical-align: middle;
        }
        
        .status-active {
            color: #28a745;
            font-weight: bold;
        }
        
        .status-inactive {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Settings</h1>
            <div class="user-info">
                Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                <a href="auth/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <div class="settings-sections">
            <!-- System Name -->
            <div class="settings-card">
                <h2>System Settings</h2>
                <p>Change system name and dashboard images</p>
                <form onsubmit="saveSystemSettings(event)" enctype="multipart/form-data" style="margin-top: 15px;">
                    <div class="form-group">
                        <label>System Name</label>
                        <input type="text" id="systemName" value="<?php echo htmlspecialchars($system_name); ?>" required>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
                        <div class="form-group">
                            <label>Dashboard Image (Success - High Sales)</label>
                            <input type="file" id="imageSuccess" accept="image/*">
                            <small>Shown when sales targets are met</small>
                            <div id="previewSuccess" style="margin-top: 10px;">
                                <?php 
                                $img_success = '';
                                try {
                                    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'image_success'");
                                    $img_success = $stmt->fetch()['setting_value'] ?? '';
                                } catch(Exception $e) {}
                                if ($img_success): ?>
                                    <img src="<?php echo $img_success; ?>" style="max-width: 100px; border-radius: 5px;">
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Dashboard Image (Default - Low Sales)</label>
                            <input type="file" id="imageDefault" accept="image/*">
                            <small>Shown when sales targets are not met</small>
                            <div id="previewDefault" style="margin-top: 10px;">
                                <?php 
                                $img_default = '';
                                try {
                                    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'image_default'");
                                    $img_default = $stmt->fetch()['setting_value'] ?? '';
                                } catch(Exception $e) {}
                                if ($img_default): ?>
                                    <img src="<?php echo $img_default; ?>" style="max-width: 100px; border-radius: 5px;">
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 15px;">
                        <div class="form-group">
                            <label>USD Sales Target (Daily)</label>
                            <input type="number" id="targetUsd" value="<?php 
                                try {
                                    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'target_usd'");
                                    echo $stmt->fetch()['setting_value'] ?? '100';
                                } catch(Exception $e) { echo '100'; }
                            ?>" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>LBP Sales Target (Daily)</label>
                            <input type="number" id="targetLbp" value="<?php 
                                try {
                                    $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'target_lbp'");
                                    echo $stmt->fetch()['setting_value'] ?? '5000000';
                                } catch(Exception $e) { echo '5000000'; }
                            ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">Save Settings</button>
                </form>
            </div>
            
            <!-- WhatsApp Message Template -->
            <div class="settings-card">
                <h2>WhatsApp Message Template</h2>
                <p>Customize the message sent via WhatsApp. Use <code>{name}</code> to include client's name.</p>
                <form onsubmit="saveWhatsAppMessage(event)" style="margin-top: 15px;">
                    <div class="form-group">
                        <label>Message Template</label>
                        <textarea id="whatsappMessage" rows="4" style="width: 100%;"><?php echo htmlspecialchars($whatsapp_message); ?></textarea>
                    </div>
                    <button type="submit" class="btn-primary">Save Message</button>
                </form>
            </div>
            
            <!-- Discount Codes -->
            <div class="settings-card">
                <h2>Discount Codes</h2>
                <p>Add discount codes for package purchases. Enter a code and the discount amount in USD.</p>
                <form onsubmit="addDiscountCode(event)" style="margin-top: 15px;">
                    <div style="display: flex; gap: 10px; align-items: flex-end;">
                        <div class="form-group" style="flex: 1; margin-bottom: 0;">
                            <label>Code</label>
                            <input type="text" id="discountCode" placeholder="e.g. SAVE10" required style="text-transform: uppercase;">
                        </div>
                        <div class="form-group" style="width: 120px; margin-bottom: 0;">
                            <label>Discount ($)</label>
                            <input type="number" id="discountAmount" step="0.01" min="0" placeholder="10.00" required>
                        </div>
                        <button type="submit" class="btn-primary" style="height: 38px;">Add Code</button>
                    </div>
                </form>
                
                <div style="margin-top: 20px;">
                    <h4>Active Codes</h4>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                        <thead>
                            <tr style="background: #f0f0f0;">
                                <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Code</th>
                                <th style="padding: 8px; text-align: left; border: 1px solid #ddd;">Discount (USD)</th>
                                <th style="padding: 8px; text-align: center; border: 1px solid #ddd;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="discountCodesTable">
                            <?php if (empty($discount_codes)): ?>
                                <tr><td colspan="3" style="padding: 8px; text-align: center; border: 1px solid #ddd;">No discount codes yet</td></tr>
                            <?php else: ?>
                                <?php foreach ($discount_codes as $dc): ?>
                                <tr id="code_row_<?php echo $dc['id']; ?>">
                                    <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?php echo htmlspecialchars($dc['code']); ?></td>
                                    <td style="padding: 8px; border: 1px solid #ddd;">$<?php echo number_format($dc['discount_amount'], 2); ?></td>
                                    <td style="padding: 8px; border: 1px solid #ddd; text-align: center;">
                                        <button onclick="deleteDiscountCode(<?php echo $dc['id']; ?>)" class="btn-danger" style="padding: 4px 8px; font-size: 12px;">Delete</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- System Colors -->
            <div class="settings-card">
                <h2>System Theme</h2>
                <p>Choose your preferred sidebar color scheme</p>
                <div class="color-picker">
                    <div class="color-option selected" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);" onclick="changeTheme('purple')" title="Purple"></div>
                    <div class="color-option" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);" onclick="changeTheme('pink')" title="Pink"></div>
                    <div class="color-option" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);" onclick="changeTheme('blue')" title="Blue"></div>
                    <div class="color-option" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);" onclick="changeTheme('green')" title="Green"></div>
                    <div class="color-option" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);" onclick="changeTheme('sunset')" title="Sunset"></div>
                    <div class="color-option" style="background: linear-gradient(135deg, #2c3e50 0%, #1a1a2e 100%);" onclick="changeTheme('dark')" title="Dark"></div>
                </div>
                
                <h3 style="margin-top: 20px;">Background Color</h3>
                <p>Choose your preferred background color</p>
                <div class="color-picker">
                    <div class="color-option bg-option" style="background: #f5f6fa;" onclick="changeBgColor('#f5f6fa')" title="Light Gray (Default)"></div>
                    <div class="color-option bg-option" style="background: #ffffff;" onclick="changeBgColor('#ffffff')" title="White"></div>
                    <div class="color-option bg-option" style="background: #e8f4f8;" onclick="changeBgColor('#e8f4f8')" title="Light Blue"></div>
                    <div class="color-option bg-option" style="background: #f0f8e8;" onclick="changeBgColor('#f0f8e8')" title="Light Green"></div>
                    <div class="color-option bg-option" style="background: #fef5e7;" onclick="changeBgColor('#fef5e7')" title="Light Orange"></div>
                    <div class="color-option bg-option" style="background: #f8e8f8;" onclick="changeBgColor('#f8e8f8')" title="Light Pink"></div>
                    <div class="color-option bg-option" style="background: #1a1a2e; border: 2px solid #ccc;" onclick="changeBgColor('#1a1a2e')" title="Dark"></div>
                    <div class="color-option bg-option" style="background: #2d3436;" onclick="changeBgColor('#2d3436')" title="Charcoal"></div>
                </div>
            </div>
            
            <!-- Staff Account Management -->
            <div class="settings-card">
                <h2>Staff Account Management</h2>
                <button class="btn-primary" onclick="showCreateStaffModal()">Create Staff Account</button>
                
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Status</th>
                            <th>Permissions</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff_accounts as $staff): ?>
                        <tr id="staff_row_<?php echo $staff['id']; ?>">
                            <td><?php echo htmlspecialchars($staff['username']); ?></td>
                            <td>
                                <span class="status-active" id="status_<?php echo $staff['id']; ?>">Active</span>
                            </td>
                            <td>
                                <?php
                                $permissions = [];
                                if ($staff['dashboard_access']) $permissions[] = 'Dashboard';
                                if ($staff['clients_access']) $permissions[] = 'Clients';
                                if ($staff['gym_access']) $permissions[] = 'Gym';
                                if ($staff['pos_access']) $permissions[] = 'POS';
                                if ($staff['reports_access']) $permissions[] = 'Reports';
                                if ($staff['packages_items_access']) $permissions[] = 'Packages';
                                if ($staff['social_media_access']) $permissions[] = 'Social';
                                if ($staff['settings_access']) $permissions[] = 'Settings';
                                echo implode(', ', $permissions);
                                ?>
                            </td>
                            <td>
                                <button onclick="editStaff(<?php echo $staff['id']; ?>, '<?php echo htmlspecialchars($staff['username']); ?>', <?php echo $staff['dashboard_access'] ? 1 : 0; ?>, <?php echo $staff['clients_access'] ? 1 : 0; ?>, <?php echo $staff['gym_access'] ? 1 : 0; ?>, <?php echo $staff['pos_access'] ? 1 : 0; ?>, <?php echo $staff['reports_access'] ? 1 : 0; ?>, <?php echo $staff['packages_items_access'] ? 1 : 0; ?>, <?php echo $staff['social_media_access'] ? 1 : 0; ?>, <?php echo $staff['settings_access'] ? 1 : 0; ?>)" class="btn-secondary" style="padding: 5px 10px; font-size: 12px;">Edit</button>
                                <button onclick="toggleStaffStatus(<?php echo $staff['id']; ?>, '<?php echo htmlspecialchars($staff['username']); ?>')" class="btn-warning" style="padding: 5px 10px; font-size: 12px; background: #ffc107; color: #333; border: none; border-radius: 3px; cursor: pointer;">Disable</button>
                                <button onclick="deleteStaff(<?php echo $staff['id']; ?>)" class="btn-danger" style="padding: 5px 10px; font-size: 12px;">Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Change Username & Password -->
            <div class="settings-card">
                <h2>My Account</h2>
                
                <h3>Change Username</h3>
                <form onsubmit="changeUsername(event)" style="margin-bottom: 20px;">
                    <div class="form-group">
                        <label>Current Username</label>
                        <input type="text" value="<?php echo htmlspecialchars($current_user['username']); ?>" disabled style="background: #f0f0f0;">
                    </div>
                    <div class="form-group">
                        <label>New Username</label>
                        <input type="text" id="newUsername" required>
                    </div>
                    <div class="form-group">
                        <label>Password (to confirm)</label>
                        <input type="password" id="usernamePassword" required>
                    </div>
                    <button type="submit" class="btn-primary">Change Username</button>
                </form>
                
                <hr style="margin: 20px 0;">
                
                <h3>Change Password</h3>
                <form onsubmit="changePassword(event)">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" id="currentPassword" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" id="newPassword" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" id="confirmPassword" required>
                    </div>
                    <button type="submit" class="btn-primary">Change Password</button>
                </form>
            </div>
            
            <?php if ($_SESSION['role'] == 'admin'): ?>
            <!-- Admin Access - View All Users -->
            <div class="settings-card">
                <h2>🔐 Admin Access - All Users</h2>
                <p style="color: #666; margin-bottom: 15px;">View and manage all user accounts</p>
                
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Password</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                            <td>
                                <span style="color: #999;">••••••••</span>
                            </td>
                            <td>
                                <span class="badge <?php echo $user['role'] == 'admin' ? 'badge-primary' : 'badge-success'; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                            <td>
                                <?php if ($user['role'] != 'admin'): ?>
                                <button onclick="resetUserPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" class="btn-secondary" style="padding: 3px 8px; font-size: 11px;">
                                    Reset Password
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Create Staff Modal -->
    <div id="createStaffModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeCreateStaffModal()">&times;</span>
            <h2>Create Staff Account</h2>
            <form onsubmit="createStaff(event)">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="staffUsername" required>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="staffPassword" required>
                </div>
                
                <div class="form-group">
                    <label>Page Access</label>
                    <div class="permissions-grid">
                        <div class="permission-item">
                            <input type="checkbox" id="perm_dashboard" name="permissions" value="dashboard">
                            <label for="perm_dashboard">Dashboard</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="perm_clients" name="permissions" value="clients">
                            <label for="perm_clients">Clients</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="perm_gym" name="permissions" value="gym">
                            <label for="perm_gym">Gym</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="perm_pos" name="permissions" value="pos">
                            <label for="perm_pos">POS</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="perm_reports" name="permissions" value="reports">
                            <label for="perm_reports">Reports</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="perm_packages" name="permissions" value="packages_items">
                            <label for="perm_packages">Packages & Items</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="perm_social" name="permissions" value="social_media">
                            <label for="perm_social">Social Media</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="perm_settings" name="permissions" value="settings">
                            <label for="perm_settings">Settings</label>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">Create Account</button>
            </form>
        </div>
    </div>
    
    <!-- Edit Staff Modal -->
    <div id="editStaffModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditStaffModal()">&times;</span>
            <h2>Edit Staff Account</h2>
            <form onsubmit="updateStaff(event)">
                <input type="hidden" id="editStaffId">
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="editStaffUsername" required>
                </div>
                
                <div class="form-group">
                    <label>New Password (leave empty to keep current)</label>
                    <input type="password" id="editStaffPassword" placeholder="Leave empty to keep current password">
                </div>
                
                <div class="form-group">
                    <label>Permissions</label>
                    <div class="permissions-grid">
                        <div class="permission-item">
                            <input type="checkbox" id="edit_perm_dashboard" name="edit_permissions" value="dashboard">
                            <label for="edit_perm_dashboard">Dashboard</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="edit_perm_clients" name="edit_permissions" value="clients">
                            <label for="edit_perm_clients">Clients</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="edit_perm_gym" name="edit_permissions" value="gym">
                            <label for="edit_perm_gym">Gym</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="edit_perm_pos" name="edit_permissions" value="pos">
                            <label for="edit_perm_pos">POS</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="edit_perm_reports" name="edit_permissions" value="reports">
                            <label for="edit_perm_reports">Reports</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="edit_perm_packages" name="edit_permissions" value="packages_items">
                            <label for="edit_perm_packages">Packages & Items</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="edit_perm_social" name="edit_permissions" value="social_media">
                            <label for="edit_perm_social">Social Media</label>
                        </div>
                        <div class="permission-item">
                            <input type="checkbox" id="edit_perm_settings" name="edit_permissions" value="settings">
                            <label for="edit_perm_settings">Settings</label>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">Update Account</button>
            </form>
        </div>
    </div>
    
    <script>
        function showCreateStaffModal() {
            document.getElementById('createStaffModal').style.display = 'block';
        }
        
        function closeCreateStaffModal() {
            document.getElementById('createStaffModal').style.display = 'none';
        }
        
        function editStaff(id, username, dashboard, clients, gym, pos, reports, packages, social, settings) {
            document.getElementById('editStaffId').value = id;
            document.getElementById('editStaffUsername').value = username;
            document.getElementById('editStaffPassword').value = '';
            
            // Set permissions checkboxes
            document.getElementById('edit_perm_dashboard').checked = dashboard == 1;
            document.getElementById('edit_perm_clients').checked = clients == 1;
            document.getElementById('edit_perm_gym').checked = gym == 1;
            document.getElementById('edit_perm_pos').checked = pos == 1;
            document.getElementById('edit_perm_reports').checked = reports == 1;
            document.getElementById('edit_perm_packages').checked = packages == 1;
            document.getElementById('edit_perm_social').checked = social == 1;
            document.getElementById('edit_perm_settings').checked = settings == 1;
            
            document.getElementById('editStaffModal').style.display = 'block';
        }
        
        function closeEditStaffModal() {
            document.getElementById('editStaffModal').style.display = 'none';
        }
        
        function updateStaff(event) {
            event.preventDefault();
            
            const id = document.getElementById('editStaffId').value;
            const username = document.getElementById('editStaffUsername').value;
            const password = document.getElementById('editStaffPassword').value;
            const permissions = {};
            
            document.querySelectorAll('input[name="edit_permissions"]').forEach(checkbox => {
                permissions[checkbox.value + '_access'] = checkbox.checked;
            });
            
            fetch('actions/edit_staff.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    id: id,
                    username: username,
                    password: password,
                    permissions: permissions
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Staff account updated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function createStaff(event) {
            event.preventDefault();
            
            const username = document.getElementById('staffUsername').value;
            const password = document.getElementById('staffPassword').value;
            const permissions = {};
            
            document.querySelectorAll('input[name="permissions"]:checked').forEach(checkbox => {
                permissions[checkbox.value + '_access'] = true;
            });
            
            fetch('actions/create_staff.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    username: username,
                    password: password,
                    permissions: permissions
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Staff account created successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function changePassword(event) {
            event.preventDefault();
            
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (newPassword !== confirmPassword) {
                alert('New passwords do not match!');
                return;
            }
            
            fetch('actions/change_password.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    current_password: currentPassword,
                    new_password: newPassword
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Password changed successfully!');
                    document.getElementById('currentPassword').value = '';
                    document.getElementById('newPassword').value = '';
                    document.getElementById('confirmPassword').value = '';
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function changeUsername(event) {
            event.preventDefault();
            const newUsername = document.getElementById('newUsername').value;
            const password = document.getElementById('usernamePassword').value;
            
            fetch('actions/change_username.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    new_username: newUsername,
                    password: password
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Username changed successfully! Please login again.');
                    window.location.href = 'auth/logout.php';
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function togglePassword(userId) {
            const hidden = document.getElementById('pwd_' + userId);
            const visible = document.getElementById('pwd_show_' + userId);
            
            if (hidden.style.display === 'none') {
                hidden.style.display = 'inline';
                visible.style.display = 'none';
            } else {
                hidden.style.display = 'none';
                visible.style.display = 'inline';
            }
        }
        
        function resetUserPassword(userId, username) {
            const newPassword = prompt('Enter new password for ' + username + ':');
            if (!newPassword) return;
            
            fetch('actions/reset_user_password.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    user_id: userId,
                    new_password: newPassword
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Password reset successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function changeTheme(theme) {
            // Store theme preference
            localStorage.setItem('gymTheme', theme);
            
            // Apply theme visually
            document.querySelectorAll('.color-option').forEach(option => {
                option.classList.remove('selected');
            });
            event.target.classList.add('selected');
            
            // Apply theme to sidebar immediately
            applyTheme(theme);
            
            // Save to server
            fetch('actions/save_theme.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({theme: theme})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Theme saved
                }
            });
        }
        
        function applyTheme(theme) {
            const themes = {
                'purple': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'pink': 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
                'blue': 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
                'green': 'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
                'sunset': 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
                'dark': 'linear-gradient(135deg, #2c3e50 0%, #1a1a2e 100%)'
            };
            
            const sidebar = document.querySelector('.sidebar');
            if (sidebar && themes[theme]) {
                sidebar.style.background = themes[theme];
            }
        }
        
        function changeBgColor(color) {
            // Store background preference
            localStorage.setItem('gymBgColor', color);
            
            // Apply background visually
            document.querySelectorAll('.bg-option').forEach(option => {
                option.classList.remove('selected');
            });
            event.target.classList.add('selected');
            
            // Apply to main content
            applyBgColor(color);
        }
        
        function applyBgColor(color) {
            const mainContent = document.querySelector('.main-content');
            if (mainContent) {
                mainContent.style.background = color;
            }
            document.body.style.background = color;
            
            // Adjust text color for dark backgrounds
            const isDark = color === '#1a1a2e' || color === '#2d3436';
            if (isDark) {
                document.body.style.color = '#ffffff';
                document.querySelectorAll('.settings-card, .report-card, .management-section, .section').forEach(el => {
                    el.style.background = '#2d3436';
                    el.style.color = '#ffffff';
                });
            } else {
                document.body.style.color = '#333';
                document.querySelectorAll('.settings-card, .report-card, .management-section, .section').forEach(el => {
                    el.style.background = 'white';
                    el.style.color = '#333';
                });
            }
        }
        
        // Load saved theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('gymTheme') || 'purple';
            applyTheme(savedTheme);
            
            // Mark the correct color option as selected
            const themeMap = {
                'purple': 0, 'pink': 1, 'blue': 2, 'green': 3, 'sunset': 4, 'dark': 5
            };
            const options = document.querySelectorAll('.color-option:not(.bg-option)');
            options.forEach(opt => opt.classList.remove('selected'));
            if (options[themeMap[savedTheme]]) {
                options[themeMap[savedTheme]].classList.add('selected');
            }
            
            // Load saved background color
            const savedBgColor = localStorage.getItem('gymBgColor') || '#f5f6fa';
            applyBgColor(savedBgColor);
            
            // Mark the correct bg option as selected
            const bgOptions = document.querySelectorAll('.bg-option');
            bgOptions.forEach(opt => {
                if (opt.style.background === savedBgColor || opt.style.backgroundColor === savedBgColor) {
                    opt.classList.add('selected');
                }
            });
        });
        
        function toggleStaffStatus(id, username) {
            if (confirm('Are you sure you want to disable this staff account? They will not be able to login.')) {
                fetch('actions/disable_staff.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Staff account disabled successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        function deleteStaff(id) {
            if (confirm('Are you sure you want to delete this staff account?')) {
                fetch('actions/delete_staff.php', {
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
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            var createModal = document.getElementById('createStaffModal');
            var editModal = document.getElementById('editStaffModal');
            if (event.target == createModal) {
                createModal.style.display = 'none';
            }
            if (event.target == editModal) {
                editModal.style.display = 'none';
            }
        }
        
        function saveSystemSettings(event) {
            event.preventDefault();
            const systemName = document.getElementById('systemName').value;
            const targetUsd = document.getElementById('targetUsd').value;
            const targetLbp = document.getElementById('targetLbp').value;
            const imageSuccess = document.getElementById('imageSuccess').files[0];
            const imageDefault = document.getElementById('imageDefault').files[0];
            
            const formData = new FormData();
            formData.append('system_name', systemName);
            formData.append('target_usd', targetUsd);
            formData.append('target_lbp', targetLbp);
            if (imageSuccess) formData.append('image_success', imageSuccess);
            if (imageDefault) formData.append('image_default', imageDefault);
            
            fetch('actions/save_system_settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Settings saved successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function saveWhatsAppMessage(event) {
            event.preventDefault();
            const message = document.getElementById('whatsappMessage').value;
            
            fetch('actions/save_system_settings.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({whatsapp_message: message})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('WhatsApp message template saved successfully!');
                    localStorage.setItem('gymWhatsAppMessage', message);
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function addDiscountCode(event) {
            event.preventDefault();
            const code = document.getElementById('discountCode').value.toUpperCase();
            const amount = document.getElementById('discountAmount').value;
            
            fetch('actions/manage_discount_codes.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'add', code: code, amount: amount})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Discount code added successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function deleteDiscountCode(id) {
            if (confirm('Are you sure you want to delete this discount code?')) {
                fetch('actions/manage_discount_codes.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({action: 'delete', id: id})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('code_row_' + id).remove();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>

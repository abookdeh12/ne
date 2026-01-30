<div class="sidebar" id="mainSidebar">
<script>
// Apply saved theme and background immediately
(function() {
    const theme = localStorage.getItem('gymTheme') || 'purple';
    const themes = {
        'purple': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
        'pink': 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
        'blue': 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
        'green': 'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)',
        'sunset': 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
        'dark': 'linear-gradient(135deg, #2c3e50 0%, #1a1a2e 100%)'
    };
    
    document.addEventListener('DOMContentLoaded', function() {
        // Apply sidebar theme
        const sidebar = document.getElementById('mainSidebar');
        if (sidebar && themes[theme]) {
            sidebar.style.background = themes[theme];
        }
        
        // Apply background color
        const bgColor = localStorage.getItem('gymBgColor') || '#f5f6fa';
        const mainContent = document.querySelector('.main-content');
        if (mainContent) {
            mainContent.style.background = bgColor;
        }
        document.body.style.background = bgColor;
        
        // Adjust for dark backgrounds
        const isDark = bgColor === '#1a1a2e' || bgColor === '#2d3436';
        if (isDark) {
            document.body.style.color = '#ffffff';
            document.querySelectorAll('.settings-card, .report-card, .management-section, .section, .stats-card, .revenue-table, .messaging-section, .logs-section, .pos-container > div, .debt-section').forEach(el => {
                el.style.background = '#2d3436';
                el.style.color = '#ffffff';
            });
        }
        
        // Mobile menu toggle
        const menuToggle = document.getElementById('menuToggle');
        const navMenu = document.getElementById('navMenu');
        if (menuToggle && navMenu) {
            menuToggle.addEventListener('click', function() {
                navMenu.classList.toggle('active');
                menuToggle.textContent = navMenu.classList.contains('active') ? '✕' : '☰';
            });
        }
    });
})();
</script>
    <div class="logo">
        <h2><?php 
            $sidebar_system_name = 'Gym System';
            try {
                $stmt = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'system_name'");
                $row = $stmt->fetch();
                if ($row) $sidebar_system_name = $row['setting_value'];
            } catch (Exception $e) {}
            echo htmlspecialchars($sidebar_system_name);
        ?></h2>
        <button class="menu-toggle" id="menuToggle">☰</button>
    </div>
    
    <nav class="nav-menu" id="navMenu">
        <ul>
            <?php if (hasAccess('dashboard')): ?>
            <li>
                <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                    <span class="icon">📊</span>
                    <span>Dashboard</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasAccess('clients')): ?>
            <li>
                <a href="clients.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'clients.php' ? 'active' : ''; ?>">
                    <span class="icon">👥</span>
                    <span>Clients</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasAccess('gym')): ?>
            <li>
                <a href="gym.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'gym.php' ? 'active' : ''; ?>">
                    <span class="icon">🏋️</span>
                    <span>Gym</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasAccess('pos')): ?>
            <li>
                <a href="pos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'pos.php' ? 'active' : ''; ?>">
                    <span class="icon">💳</span>
                    <span>POS</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasAccess('reports')): ?>
            <li>
                <a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                    <span class="icon">📈</span>
                    <span>Reports</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasAccess('packages_items')): ?>
            <li>
                <a href="packages_items.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'packages_items.php' ? 'active' : ''; ?>">
                    <span class="icon">📦</span>
                    <span>Packages & Items</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasAccess('social_media')): ?>
            <li>
                <a href="social_media.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'social_media.php' ? 'active' : ''; ?>">
                    <span class="icon">💬</span>
                    <span>Social Media</span>
                </a>
            </li>
            <?php endif; ?>
            
            <?php if (hasAccess('settings')): ?>
            <li>
                <a href="settings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                    <span class="icon">⚙️</span>
                    <span>Settings</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
</div>

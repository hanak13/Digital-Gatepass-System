<?php
// Sidebar - Only shows after login
if (!isset($_SESSION['staff_user'])) {
    return; // Don't show sidebar if not logged in
}

$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'Staff';

// ── Overdue badge: cache in session for 2 minutes to avoid DB hit on every page ──
$_ob_stale = (time() - ($_SESSION['_ob_cached_at'] ?? 0)) > 120; // refresh every 2 min
if ($_ob_stale) {
    $_ob_where = "pass_type='EX' AND status='Out' AND expected_return_date IS NOT NULL AND expected_return_date < CURDATE()";
    if($role != 'Admin') {
        if(!empty($_SESSION['hostel_type'])) $_ob_where .= " AND hostel_type='".mysqli_real_escape_string($conn, $_SESSION['hostel_type'])."'";
        if(!empty($_SESSION['block_name']))  $_ob_where .= " AND block_name='".mysqli_real_escape_string($conn, $_SESSION['block_name'])."'";
    }
    $_ob_res = mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE $_ob_where");
    $_SESSION['_ob_count']     = $_ob_res ? (int)mysqli_fetch_assoc($_ob_res)['c'] : 0;
    $_SESSION['_ob_cached_at'] = time();
}
$_ob_count = $_SESSION['_ob_count'] ?? 0;
?>

<style>
    /* ── Microsoft Fluent Override ── */
    :root {
        --ms-blue: #0078d4;
        --ms-bg: #faf9f7;
        --ms-card: #ffffff;
        --ms-border: #e1dfdd;
        --ms-text: #201f1e;
        --ms-muted: #8a8886;
        --ms-shadow: 0 1.6px 3.6px rgba(0,0,0,.07), 0 0.3px 0.9px rgba(0,0,0,.05);
    }
    body { 
        background: var(--ms-bg) !important; 
        color: var(--ms-text) !important;
        font-family: 'Segoe UI', 'DM Sans', sans-serif !important;
    }
    .card, .action-card, .staff-card, .role-card, .stat-card, .choice-card {
        background: var(--ms-card) !important;
        border: 1px solid var(--ms-border) !important;
        border-radius: 8px !important;
        box-shadow: var(--ms-shadow) !important;
        color: var(--ms-text) !important;
    }
    .card:hover, .action-card:hover, .staff-card:hover {
        box-shadow: 0 3.2px 7.2px rgba(0,0,0,.09) !important;
        transform: translateY(-2px) !important;
    }
    .welcome-banner, .dashboard-header {
        background: linear-gradient(135deg, #0f3460, #16213e) !important;
    }
    thead tr, thead th {
        background: #0078d4 !important;
    }
    .btn-primary, button[type="submit"]:not(.btn-danger):not(.btn-warning) {
        background: #0078d4 !important;
        border-color: #0078d4 !important;
    }
    .btn-primary:hover, button[type="submit"]:not(.btn-danger):not(.btn-warning):hover {
        background: #106ebe !important;
    }
    a { color: #0078d4; }
    a:hover { color: #005a9e; }

    /* Sidebar Styling */
    .sidebar {
        position: fixed;
        left: 0;
        top: 80px;
        width: 250px;
        height: calc(100vh - 80px);
        background: #14532d; /* Solid dark green — always visible */
        border-right: 1px solid rgba(255, 255, 255, 0.15);
        box-shadow: 4px 0 15px rgba(0,0,0,0.3);
        overflow-y: auto;
        z-index: 999;
        padding: 20px 0;
        transition: transform 0.3s ease;
        transform: translateX(0);
    }
    
    /* Hidden state - sidebar slides to the left */
    .sidebar.sidebar-hidden {
        transform: translateX(-100%);
    }
    
    .sidebar-section {
        margin-bottom: 25px;
        padding: 0 15px;
    }
    
    .sidebar-section-title {
        color: #94a3b8;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 10px;
        padding: 0 10px;
    }
    
    .sidebar-menu {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .sidebar-item {
        margin-bottom: 5px;
    }
    
    .sidebar-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        color: #cbd5e1;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s ease;
        font-size: 14px;
        font-weight: 500;
    }
    
    .sidebar-link:hover {
        background: rgba(255, 255, 255, 0.1);
        color: #fff;
        transform: translateX(5px);
    }
    
    .sidebar-link.active {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        color: #fff;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
    }
    
    .sidebar-link i {
        width: 20px;
        text-align: center;
        font-size: 16px;
    }
    
    .sidebar-divider {
        height: 1px;
        background: rgba(255, 255, 255, 0.1);
        margin: 20px 15px;
    }
    
    .sidebar-footer {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 20px 15px;
        background: rgba(0, 0, 0, 0.2);
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .sidebar-logout {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        color: #f87171;
        text-decoration: none;
        border-radius: 8px;
        transition: all 0.3s ease;
        font-size: 14px;
        font-weight: 600;
        background: rgba(239, 68, 68, 0.1);
    }
    
    .sidebar-logout:hover {
        background: #ef4444;
        color: #fff;
        transform: translateX(5px);
    }

    /* ── Overdue badge on Analytics link ── */
    .sidebar-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        background: #dc2626;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        border-radius: 20px;
        margin-left: auto;        /* push to right side */
        line-height: 1;
        animation: badgePulse 2s ease-in-out infinite;
    }
    @keyframes badgePulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50%       { opacity: .8; transform: scale(1.1); }
    }
    
    /* Adjust main content when sidebar is visible */
    body.has-sidebar .main-content {
        margin-left: 250px;
        padding: 20px;
        transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    body.has-sidebar .dashboard-container {
        margin-left: 250px;
        padding: 20px;
        transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    body.has-sidebar .container:not(.choice-container):not(.option-container) {
        margin-left: 250px;
        transition: margin-left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    /* When sidebar is hidden, remove margin */
    body.has-sidebar.sidebar-collapsed .main-content,
    body.has-sidebar.sidebar-collapsed .dashboard-container,
    body.has-sidebar.sidebar-collapsed .container:not(.choice-container):not(.option-container) {
        margin-left: 0;
    }
    
    /* Overlay when sidebar is open on mobile */
    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 80px;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 998;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .sidebar-overlay.show {
        display: block;
        opacity: 1;
    }
    
    /* Mobile Responsive - Tablet (768px - 1024px) */
    @media (max-width: 1024px) and (min-width: 769px) {
        .sidebar {
            width: 220px;
        }
        
        body.has-sidebar .main-content,
        body.has-sidebar .dashboard-container,
        body.has-sidebar .container {
            margin-left: 220px;
        }
        
        body.has-sidebar.sidebar-collapsed .main-content,
        body.has-sidebar.sidebar-collapsed .dashboard-container,
        body.has-sidebar.sidebar-collapsed .container {
            margin-left: 0;
        }
        
        .sidebar-link {
            font-size: 13px;
            padding: 10px 12px;
        }
        
        .sidebar-section-title {
            font-size: 10px;
        }
    }
    
    /* Mobile Responsive - Phone (below 768px) */
    @media (max-width: 768px) {
        .sidebar {
            width: 260px;
            top: 60px;
            height: calc(100vh - 60px);
            z-index: 1001;
            background: #14532d !important;
            backdrop-filter: none !important;
            transform: translateX(-100%); /* Default: off-screen */
            transition: transform 0.3s ease;
        }

        /* sidebar-hidden = off screen, no sidebar-hidden = visible */
        .sidebar.sidebar-hidden {
            transform: translateX(-100%);
        }
        .sidebar:not(.sidebar-hidden) {
            transform: translateX(0);
        }

        /* Mobile pe content shift nahi hoga */
        body.has-sidebar .main-content,
        body.has-sidebar .dashboard-container,
        body.has-sidebar .container {
            margin-left: 0 !important;
            padding: 15px;
        }

        /* Overlay */
        .sidebar-overlay {
            top: 60px;
            z-index: 1000;
        }
    }
</style>

<!-- Sidebar Overlay -->
<div class="sidebar-overlay" onclick="toggleSidebar()"></div>

<div class="sidebar sidebar-hidden">
    <?php if($role == 'Admin'): ?>
        <!-- ADMIN SIDEBAR -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">Admin Dashboard</div>
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="admin-dashboard.php" class="sidebar-link <?php echo ($current_page == 'admin-dashboard.php') ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="sidebar-divider"></div>
        
        <div class="sidebar-section">
            <div class="sidebar-section-title">Management</div>
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="admin-staff.php" class="sidebar-link <?php echo ($current_page == 'admin-staff.php') ? 'active' : ''; ?>">
                        <i class="fas fa-users-cog"></i>
                        <span>Manage Staff</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="admin-masters.php" class="sidebar-link <?php echo ($current_page == 'admin-masters.php') ? 'active' : ''; ?>">
                        <i class="fas fa-database"></i>
                        <span>Master Data</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="admin-settings.php" class="sidebar-link <?php echo ($current_page == 'admin-settings.php') ? 'active' : ''; ?>">
                        <i class="fas fa-paint-brush"></i>
                        <span>Appearance</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="admin-dynamic-tables.php" class="sidebar-link <?php echo ($current_page == 'admin-settings.php') ? 'active' : ''; ?>">
                        <i class="fas fa-columns"></i>
                        <span>Dynamic Tables</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="admin-analytics.php" class="sidebar-link <?php echo ($current_page == 'admin-analytics.php') ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i>
                        <span>Analytics Dashboard</span>
                        <?php if($_ob_count > 0): ?>
                        <span class="sidebar-badge" title="<?= $_ob_count ?> overdue student<?= $_ob_count>1?'s':'' ?>">
                            <?= $_ob_count > 99 ? '99+' : $_ob_count ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="sidebar-divider"></div>
        
        <div class="sidebar-section">
            <div class="sidebar-section-title">Reports & Data</div>
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="view-logs.php" class="sidebar-link <?php echo ($current_page == 'view-logs.php') ? 'active' : ''; ?>">
                        <i class="fas fa-file-contract"></i>
                        <span>View All Logs</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="admin-cleanup.php" class="sidebar-link <?php echo ($current_page == 'admin-cleanup.php') ? 'active' : ''; ?>">
                        <i class="fas fa-trash-alt"></i>
                        <span>Database Cleanup</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="sidebar-divider"></div>
        
        <div class="sidebar-section">
            <div class="sidebar-section-title">Operations</div>
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="staff-options.php" class="sidebar-link <?php echo ($current_page == 'staff-options.php') ? 'active' : ''; ?>">
                        <i class="fas fa-door-open"></i>
                        <span>Entry Panel</span>
                    </a>
                </li>
            </ul>
        </div>
        
    <?php else: ?>
        <!-- STAFF SIDEBAR -->
        <div class="sidebar-section">
            <div class="sidebar-section-title">Staff Dashboard</div>
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="staff-options.php" class="sidebar-link <?php echo ($current_page == 'staff-options.php') ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="sidebar-divider"></div>
        
        <div class="sidebar-section">
            <div class="sidebar-section-title">Entry Management</div>
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="manual-entry-choice.php" class="sidebar-link <?php echo (in_array($current_page, ['manual-entry-choice.php', 'form-manual-extended.php', 'form-manual-daypass.php', 'form-manual-faculty.php'])) ? 'active' : ''; ?>">
                        <i class="fas fa-edit"></i>
                        <span>Manual Entry</span>
                    </a>
                </li>
                <li class="sidebar-item">
                    <a href="scan-choice.php" class="sidebar-link <?php echo (in_array($current_page, ['scan-choice.php', 'qr-scanner-camera.php', 'manual-return-entry.php'])) ? 'active' : ''; ?>">
                        <i class="fas fa-qrcode"></i>
                        <span>Scan Gatepass</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="sidebar-divider"></div>
        
        <div class="sidebar-section">
            <div class="sidebar-section-title">Reports</div>
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="view-logs.php" class="sidebar-link <?php echo ($current_page == 'view-logs.php') ? 'active' : ''; ?>">
                        <i class="fas fa-list-alt"></i>
                        <span>View Logs</span>
                    </a>
                </li>
            </ul>
        </div>
        <div class="sidebar-divider"></div>
        <div class="sidebar-section">
            <div class="sidebar-section-title">Reports</div>
            <ul class="sidebar-menu">
                <li class="sidebar-item">
                    <a href="staff-analytics.php" class="sidebar-link <?php echo ($current_page == 'staff-analytics.php') ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i>
                        <span>Analytics Dashboard</span>
                        <?php if($_ob_count > 0): ?>
                        <span class="sidebar-badge" title="<?= $_ob_count ?> overdue student<?= $_ob_count>1?'s':'' ?>">
                            <?= $_ob_count > 99 ? '99+' : $_ob_count ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="sidebar-footer">
        <a href="logout.php" class="sidebar-logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<script>
    // ── Add body class immediately — CSS needs it for sidebar show/hide ──
    document.body.classList.add('has-sidebar');

    // ── Smart init: desktop=open, mobile=closed ──
    (function() {
        const sb      = document.querySelector('.sidebar');
        const saved   = localStorage.getItem('sidebarState');
        const isMobile = window.innerWidth <= 768;

        if (isMobile || saved === 'closed') {
            // Mobile: hamesha band | Desktop: user ne pehle band kiya tha
            document.body.classList.add('sidebar-collapsed');
            if (sb) sb.classList.add('sidebar-hidden');
        }
        // Desktop default = open (no sidebar-hidden class)
    })();

    // ── toggleSidebar: defined in navbar.php, define fallback here ──
    // (navbar baad mein load hota hai, isliye yahan bhi define rakho)
    if (typeof window.toggleSidebar === 'undefined') {
        window.toggleSidebar = function() {
            const sb        = document.querySelector('.sidebar');
            const overlay   = document.querySelector('.sidebar-overlay');
            const toggleBtn = document.getElementById('sidebarToggle');
            if (!sb) return;

            const isNowHidden = sb.classList.toggle('sidebar-hidden');
            document.body.classList.toggle('sidebar-collapsed', isNowHidden);
            if (overlay)   overlay.classList.toggle('show', !isNowHidden && window.innerWidth <= 768);
            if (toggleBtn) toggleBtn.classList.toggle('active', !isNowHidden);
            localStorage.setItem('sidebarState', isNowHidden ? 'closed' : 'open');
        };
    }

    // Overlay click → close
    document.querySelector('.sidebar-overlay')?.addEventListener('click', function() {
        if (typeof toggleSidebar === 'function') toggleSidebar();
    });

    // Mobile pe link click ke baad auto-close
    if (window.innerWidth <= 768) {
        document.querySelectorAll('.sidebar-link').forEach(function(link) {
            link.addEventListener('click', function() {
                const sb = document.querySelector('.sidebar');
                if (sb && !sb.classList.contains('sidebar-hidden')) toggleSidebar();
            });
        });
    }
</script>

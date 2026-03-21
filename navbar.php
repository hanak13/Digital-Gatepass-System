<?php 
// Session check - only start if not already started
if (session_status() === PHP_SESSION_NONE) {
} 
?>
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="theme.css">
<link rel="stylesheet" href="responsive.css">
<link rel="stylesheet" href="dark-overrides.css">
<!-- Dark mode: apply theme before render to prevent flash of wrong theme -->
<script src="dark-mode.js"></script>
<style>
    /* ── Global design tokens — light mode defaults ── */
    :root {
        --ms-blue:   #0078d4;
        --ms-bg:     #faf9f7;
        --ms-card:   #ffffff;
        --ms-border: #e1dfdd;
        --ms-text:   #201f1e;
        --ms-muted:  #8a8886;
        --ms-shadow: 0 1.6px 3.6px rgba(0,0,0,.07), 0 0.3px 0.9px rgba(0,0,0,.05);
        /* Page-level semantic aliases (used by page-specific inline styles) */
        --page-bg:        #f0fdf4;
        --page-container: #ffffff;
        --page-text:      #1e293b;
        --page-muted:     #64748b;
        --page-border:    #e2e8f0;
        --badge-green-bg: #dcfce7;
        --badge-green-fg: #166534;
        --badge-blue-bg:  #dbeafe;
        --badge-blue-fg:  #1e40af;
        --badge-amber-bg: #fef3c7;
        --badge-amber-fg: #b45309;
    }

    /* ── Dark mode token overrides ── */
    [data-theme="dark"] {
        --ms-bg:     #0f1a13;
        --ms-card:   #1a2b1e;
        --ms-border: #2a3d2e;
        --ms-text:   #e8e6e0;
        --ms-muted:  #6b7d6e;
        --ms-shadow: 0 2px 8px rgba(0,0,0,.4);
        --page-bg:        #0d1f10;
        --page-container: #1a2b1e;
        --page-text:      #e2e8e4;
        --page-muted:     #7a9080;
        --page-border:    #2a3d2e;
        --badge-green-bg: #0d2a1a;
        --badge-green-fg: #6ee7a0;
        --badge-blue-bg:  #0a1a40;
        --badge-blue-fg:  #93c5fd;
        --badge-amber-bg: #2a1e00;
        --badge-amber-fg: #fcd34d;
    }

    body {
        background: var(--ms-bg);
        color: var(--ms-text);
        font-family: 'Segoe UI', 'DM Sans', sans-serif;
    }
    .card, .action-card, .staff-card, .role-card, .stat-card, .choice-card {
        background: var(--ms-card) !important;
        border: 1px solid var(--ms-border) !important;
        border-radius: 8px !important;
        box-shadow: var(--ms-shadow) !important;
        color: var(--ms-text) !important;
    }
    .card:hover, .action-card:hover, .staff-card:hover {
        box-shadow: 0 3.2px 7.2px rgba(0,0,0,.12) !important;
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

    /* Reset for navbar */
    * { margin: 0; padding: 0; box-sizing: border-box; }
    
    /* Main Navbar Styling - Will be overridden by theme-loader in glass mode */
    .main-navbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 40px;
        background: linear-gradient(135deg, #166534 0%, #15803d 100%);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        height: 80px;
        position: sticky;
        top: 0;
        z-index: 1000;
    }
    
    /* Left Section - Logo & University Name */
    .navbar-left {
        display: flex;
        align-items: center;
        /* gap: 20px; */
    }
    
    /* Sidebar Toggle Button */
    .sidebar-toggle-btn {
        display: none; /* Hidden by default, shown only when user is logged in */
        align-items: center;
        justify-content: center;
        width: 45px;
        height: 45px;
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: 8px;
        color: white;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 20px;
    }
    
    .sidebar-toggle-btn:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: scale(1.05);
    }
    
    .sidebar-toggle-btn.active {
        background: rgba(255, 255, 255, 0.4);
    }
    
    /* Show toggle button when user is logged in */
    body.has-sidebar .sidebar-toggle-btn {
        display: flex;
    }
    
    .university-logo {
        height: 55px;
        width: 55px;
        background: rgba(255,255,255,0.15);
        border-radius: 10px;
        padding: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 14px;
    }
    
    .university-logo i {
        font-size: 32px;
        color: var(--badge-green-fg);
    }
    
    .university-info {
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    
    .university-info h1 {
        font-size: 20px;
        font-weight: 800;
        color: white;
        letter-spacing: 0.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 2px;
    }
    
    .university-info p {
        font-size: 12px;
        color: rgba(255, 255, 255, 0.9);
        font-weight: 500;
    }
    
    /* Right Section - User Info & Clock */
    .navbar-right {
        display: flex;
        align-items: center;
        gap: 25px;
    }
    
    /* User Info Box */
    .user-info {
        display: flex;
        align-items: center;
        color: white;
        background: rgba(255, 255, 255, 0.15);
        padding: 8px 16px;
        border-radius: 6px;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }
    
    .user-name {
        font-size: 14px;
        font-weight: 700;
        color: white;
        letter-spacing: 0.5px;
    }
    
    /* Live Clock Styling */
    .live-clock-box {
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        padding: 10px 20px;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        min-width: 280px;
        text-align: center;
    }
    
    .clock-date {
        font-size: 12px;
        color: rgba(255, 255, 255, 0.9);
        margin-bottom: 2px;
        font-weight: 500;
    }
    
    .clock-time {
        font-size: 18px;
        color: white;
        font-weight: 700;
        font-family: 'Courier New', monospace;
        letter-spacing: 1px;
    }
    
    /* Navigation Buttons */
    .nav-buttons {
        display: flex;
        gap: 15px;
    }
    
    .nav-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: rgba(255, 255, 255, 0.2);
        color: white;
        text-decoration: none;
        border-radius: 6px;
        font-weight: 600;
        font-size: 14px;
        transition: all 0.3s ease;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }
    
    .nav-btn:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: translateY(-2px);
    }
    
    .nav-btn i {
        font-size: 16px;
    }
    
    /* Home button highlight */
    .nav-btn.home-btn {
        background: rgba(255, 255, 255, 0.25);
        border: 2px solid rgba(255, 255, 255, 0.5);
    }
    
    .nav-btn.home-btn:hover {
        background: rgba(255, 255, 255, 0.4);
    }

    /* Logout button — red tint to make it obvious */
    .nav-btn.logout-btn {
        background: rgba(220, 38, 38, 0.75);
        border: 2px solid rgba(255, 255, 255, 0.4);
    }
    .nav-btn.logout-btn:hover {
        background: rgba(185, 28, 28, 0.9);
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .main-navbar {
            padding: 10px 14px;
            height: auto;
            flex-wrap: nowrap; /* Don't wrap — stay in one row */
            gap: 8px;
        }

        .university-logo {
            height: 38px;
            width: 38px;
            margin-right: 8px;
            flex-shrink: 0;
        }

        .university-info h1 {
            font-size: 13px;
            letter-spacing: 0.3px;
            white-space: nowrap; /* Force single line */
        }

        .university-info p {
            display: none;
        }

        /* Hide clock on mobile — saves space */
        .live-clock-box {
            display: none;
        }

        .navbar-right {
            gap: 8px;
            flex-shrink: 0;
        }

        .user-info {
            padding: 6px 10px;
        }

        .user-name {
            font-size: 11px;
        }

        .nav-btn {
            padding: 6px 10px;
            font-size: 12px;
            gap: 5px;
        }

        .sidebar-toggle-btn {
            width: 38px;
            height: 38px;
            font-size: 16px;
            flex-shrink: 0;
        }
    }
</style>

<nav class="main-navbar">
    <!-- Left Section: Sidebar Toggle + Logo & University Name -->
    <div class="navbar-left">
        <!-- Sidebar Toggle Button (only shown when logged in) -->
        <button class="sidebar-toggle-btn" onclick="toggleSidebar()" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        
        <?php
        $logo_path = 'uploads/bg/logo.png';
        if (file_exists($logo_path)): ?>
        <div class="university-logo">
            <img src="<?= $logo_path ?>" alt="Institute Logo" style="width:100%; height:100%; object-fit:contain;">
        </div>
        <?php else: ?>
        <div class="university-logo">
            <i class="fas fa-graduation-cap"></i>
        </div>
        <?php endif; ?>
        <div class="university-info">
            <?php
            // College name from DB — never translated, always original
            $nav_settings = [];
            $nav_res = mysqli_query($conn, "SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('college_name','college_tagline')");
            while ($r = mysqli_fetch_assoc($nav_res)) {
                $nav_settings[$r['setting_key']] = $r['setting_value'];
            }
            ?>
            <h1><?= htmlspecialchars($nav_settings['college_name'] ?? 'Your Institute Name') ?></h1>
            <p><?= htmlspecialchars($nav_settings['college_tagline'] ?? 'Hostel Management Services') ?></p>
        </div>
    </div>
    
    <!-- Right Section: User Info & Live Clock -->
    <div class="navbar-right">
        <?php 
        // Get current page
        $current_page = basename($_SERVER['PHP_SELF']);
        
        // Pages where user info should NOT be shown
        $hide_user_pages = ['index.php','login.php'];
        
        // Student pages
        $student_pages = ['student-options.php', 'student-search-pass.php', 'student-view-qr.php','student-request-gatepass.php','student-show-barcode.php'];
        
        // Determine what to show
        $show_user_info = false;
        $user_display = '';
        
        if (!in_array($current_page, $hide_user_pages)) {
            $show_user_info = true;
            
            // Check if it's a student page
            if (in_array($current_page, $student_pages)) {
                $user_display = "USER : STUDENT";
            }
            // Check if logged in as Admin/Staff
            elseif (isset($_SESSION['staff_user'])) {
                $role = strtoupper($_SESSION['role'] ?? 'STAFF');
                $name = strtoupper($_SESSION['staff_user']);
                $user_display = "$role : $name";
            }
        }
        
        // Display user info if applicable
        if ($show_user_info && !empty($user_display)):
        ?>
        <div class="user-info">
            <span class="user-name"><?php echo $user_display; ?></span>
        </div>
        <?php endif; ?>
        
        <!-- Live Clock Display -->
        <div class="live-clock-box">
            <div class="clock-date" id="clock-date"></div>
            <div class="clock-time" id="clock-time"></div>
        </div>
        
        <!-- Navigation Buttons -->
        <div class="nav-buttons">
            <?php if($current_page == 'index.php'): ?>
                <!-- index.php: show Login button -->
                <a href="login.php" class="nav-btn">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>

            <?php elseif($current_page == 'login.php'): ?>
                <!-- login.php: show Home → goes to index -->
                <a href="index.php" class="nav-btn home-btn">
                    <i class="fas fa-home"></i> Home
                </a>

            <?php else: ?>
                <!-- All other pages (dashboard, analytics, etc): show Logout -->
                <a href="logout.php" class="nav-btn logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
    // Live Clock Update Function
    function updateLiveClock() {
        const now = new Date();
        
        // Date formatting
        const dateOptions = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        };
        const dateString = now.toLocaleDateString('en-US', dateOptions);
        
        // Time formatting
        const timeOptions = { 
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit',
            hour12: true 
        };
        const timeString = now.toLocaleTimeString('en-US', timeOptions);
        
        // Update DOM
        document.getElementById('clock-date').textContent = dateString;
        document.getElementById('clock-time').textContent = timeString;
    }
    
    // Update every second
    setInterval(updateLiveClock, 1000);
    
    // Initial call
    updateLiveClock();
    
    // ── Unified Sidebar Toggle (window pe define — globally accessible) ──
    window.toggleSidebar = function() {
        const sidebar   = document.querySelector('.sidebar');
        const overlay   = document.querySelector('.sidebar-overlay');
        const toggleBtn = document.getElementById('sidebarToggle');

        if (!sidebar) return;

        const isNowHidden = sidebar.classList.toggle('sidebar-hidden');

        // Body class update — desktop pe content margin shift ke liye
        document.body.classList.toggle('sidebar-collapsed', isNowHidden);

        // Overlay sirf mobile pe dikhao
        if (overlay) overlay.classList.toggle('show', !isNowHidden && window.innerWidth <= 768);

        // Hamburger button active state
        if (toggleBtn) toggleBtn.classList.toggle('active', !isNowHidden);

        // Save user preference
        localStorage.setItem('sidebarState', isNowHidden ? 'closed' : 'open');
    };
</script>

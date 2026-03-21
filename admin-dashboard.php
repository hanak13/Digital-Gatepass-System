<?php
include 'security-check.php';
include 'db_connect.php';
require_once 'faculty-auto-out-enhanced.php';
include 'lang-switcher.php';


// 1. SECURITY CHECK: Sirf Admin hi allow hai
if (!isset($_SESSION['staff_user']) || $_SESSION['role'] != 'Admin') {
    // Agar koi Staff galti se yahan aaye, to usse wapas Staff Page par bhej do
    header("Location: staff-options.php");
    exit();
}

require_once 'uppercase-sanitizer.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <meta charset="UTF-8">
    <title>Admin Dashboard | Hostel Management</title>
    <?php include 'session-monitor-header.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="uppercase-input-solution.js"></script>
    <style>
    /* ── Single clean CSS block — no MS Fluent conflict ── */
    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

    body {
        font-family: 'DM Sans', 'Segoe UI', sans-serif;
        background: #f1f5f9;
        color: #0f172a;
        font-size: 14px;
    }

    /* sidebar.php injects margin-left:250px on body.has-sidebar .dashboard-container
       DO NOT use margin:0 auto here — it overrides that and breaks the layout */
    .dashboard-container {
        padding: 28px 32px 60px;
        min-height: 100vh;
    }

    /* Welcome banner — admin green theme, no !important fights */
    .welcome-banner {
        background: linear-gradient(135deg, #14532d, #166534);
        color: white;
        padding: 28px 32px;
        border-radius: 12px;
        margin-bottom: 28px;
        box-shadow: 0 4px 15px rgba(0,0,0,.15);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }
    .welcome-banner h1 { font-size: 22px; margin-bottom: 4px; font-weight: 700; }
    .welcome-banner p  { opacity: .85; font-size: 13px; }

    /* Card grid */
    .grid-menu {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
    }

    /* Card base */
    .card {
        background: #fff;
        padding: 28px 20px;
        border-radius: 12px;
        text-align: center;
        text-decoration: none;
        color: #1e293b;
        border: 1px solid #e2e8f0;
        border-top: 4px solid transparent;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 170px;
        box-shadow: 0 1px 3px rgba(0,0,0,.06);
        transition: transform .2s, box-shadow .2s;
    }
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 24px rgba(0,0,0,.1);
        color: #1e293b;
    }
    .icon-box {
        font-size: 36px;
        margin-bottom: 14px;
        width: 60px; height: 60px;
        border-radius: 14px;
        display: flex; align-items: center; justify-content: center;
        background: #f8fafc;
    }
    .card h3 { font-size: 16px; font-weight: 700; margin-bottom: 6px; }
    .card p  { font-size: 12px; color: #64748b; line-height: 1.5; }

    /* Card color themes */
    .c-staff  { border-top-color:#2563eb; } .c-staff  .icon-box { background:#eff6ff; } .c-staff  i { color:#2563eb; }
    .c-theme  { border-top-color:#7c3aed; } .c-theme  .icon-box { background:#f5f3ff; } .c-theme  i { color:#7c3aed; }
    .c-data   { border-top-color:#ea580c; } .c-data   .icon-box { background:#fff7ed; } .c-data   i { color:#ea580c; }
    .c-logs   { border-top-color:#16a34a; } .c-logs   .icon-box { background:#f0fdf4; } .c-logs   i { color:#16a34a; }
    .c-danger { border-top-color:#dc2626; } .c-danger .icon-box { background:#fef2f2; } .c-danger i { color:#dc2626; }
    .c-entry  { border-top-color:#dc2626; background:#fff5f5; } .c-entry .icon-box { background:#fee2e2; } .c-entry i { color:#dc2626; }
    .c-security{ border-top-color:#0f172a; } .c-security .icon-box { background:#f8fafc; } .c-security i { color:#0f172a; }
    .c-purple { border-top-color:#8b5cf6; } .c-purple .icon-box { background:#faf5ff; } .c-purple i { color:#8b5cf6; }

    @media(max-width:1024px){ .grid-menu { grid-template-columns: repeat(2,1fr); } }
    @media(max-width:600px) { .grid-menu { grid-template-columns: 1fr; } .dashboard-container { padding:16px 14px 60px; } }
    </style>
    <link rel="stylesheet" href="responsive.css">
</head>
<body>

<?php include 'navbar.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="dashboard-container">
    
    <div class="welcome-banner">
        <div>
            <h1 style="font-size: 24px; margin-bottom: 5px;">Admin Control Panel</h1>
            <p style="opacity: 0.9;">System Configuration & Management</p>
        </div>
        <div style="text-align: right;">
            <p style="font-size: 12px; opacity: 0.8;">LOGGED IN AS</p>
            <h3 style="margin: 0;"><?php echo strtoupper($_SESSION['staff_user']); ?></h3>
        </div>
    </div>

    <div class="grid-menu">
        
        <a href="admin-staff.php" class="card c-staff">
            <div class="icon-box"><i class="fas fa-users-cog"></i></div>
            <h3>Manage Staff</h3>
            <p>Add new staff, remove users & manage roles.</p>
        </a>

        <a href="admin-security-users.php" class="card c-security">
            <div class="icon-box"><i class="fas fa-shield-alt"></i></div>
            <h3>Security Users</h3>
            <p>Add & manage gate security personnel accounts.</p>
        </a>

        <a href="admin-settings.php" class="card c-theme">
            <div class="icon-box"><i class="fas fa-paint-brush"></i></div>
            <h3>Appearance</h3>
            <p>Change Backgrounds & Transparency.</p>
        </a>

        <a href="admin-masters.php" class="card c-data">
            <div class="icon-box"><i class="fas fa-database"></i></div>
            <h3>Master Data</h3>
            <p>Add/Edit Classes, Districts & Hostel Blocks.</p>
        </a>

        <a href="view-logs.php" class="card c-logs">
            <div class="icon-box"><i class="fas fa-file-contract"></i></div>
            <h3>View Reports</h3>
            <p>Monitor all entry/exit logs & history.</p>
        </a>

        <a href="admin-cleanup.php" class="card c-danger">
            <div class="icon-box"><i class="fas fa-trash-alt"></i></div>
            <h3>Database Cleanup</h3>
            <p>Delete old records, files & backgrounds.</p>
        </a>

        <a href="staff-options.php" class="card c-entry">
            <div class="icon-box"><i class="fas fa-door-open"></i></div>
            <h3>Entry Operations</h3>
            <p><strong>(GOD MODE)</strong><br>Go to Staff Panel to issue Gatepass.</p>
        </a>
        <a href="admin-dynamic-tables.php" class="card c-purple">
            <div class="icon-box"><i class="fas fa-table"></i></div>
            <h3>Dynamic Tables</h3>
            <p>Create custom tables with relationships & constraints.</p>
        </a>
        <a href="admin-analytics.php" class="card c-purple">
            <div class="icon-box"><i class="fas fa-chart-line"></i></div>
            <h3>Analytics Dashboard</h3>
            <p>View traffic stats, floor data & monthly trends.</p>
        </a>

    </div>
</div>


<?php include 'staff-footer.php'; ?>
</body>
</html>
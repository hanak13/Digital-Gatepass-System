<?php
include 'security-check.php';
include 'db_connect.php';
// ✅ Theme transparency enable
require_once 'uppercase-sanitizer.php';

if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}
if (file_exists('validate-session.php')) {
    include 'validate-session.php';
}
?>
<?php
// Pending requests count for badge on card
$pending_count = $conn->query("SELECT COUNT(*) as count FROM gate_pass_requests 
                               WHERE status='Pending'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('staff_page_title') ?></title>
    <?php include 'session-monitor-header.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="uppercase-input-solution.js"></script>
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

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { /* background set by theme-loader */ height: 100vh; display: flex; flex-direction: column; }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 40px;
            /* background & transparency set by theme-loader */
            border-bottom: 3px solid #16a34a; /* Blue/Cyan for Staff theme */
        }

        .container {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .option-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            max-width: 1200px;
            width: 100%;
        }

        /* Staff card - transparency applied by theme-loader */
        .staff-card {
            /* background applied by theme-loader */
            padding: 40px 20px;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: #333;
            /* box-shadow applied by theme-loader */
            transition: 0.3s;
            border-bottom: 4px solid transparent;
        }

        .staff-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            border-bottom: 4px solid #16a34a;
        }

        .staff-card i {
            font-size: 50px;
            color: #16a34a;
            margin-bottom: 15px;
        }

        .staff-card h3 { margin-bottom: 10px; font-size: 20px; }
        .staff-card p { font-size: 14px; color: #777; line-height: 1.4; }
        
        /* Dynamic table cards - distinct purple accent */
        .staff-card.dynamic-table {
            border-bottom-color: transparent;
        }
        
        .staff-card.dynamic-table:hover {
            border-bottom: 4px solid #8b5cf6;
        }
        
        .staff-card.dynamic-table i {
            color: #8b5cf6;
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .option-grid {
                grid-template-columns: 1fr;
            }
        }

        .btn-logout {
            margin-top: 40px;
            color: #d9534f;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
    <?php include 'sidebar.php'; ?>
<div class="container">
    <div class="option-grid">
        <a href="scan-choice.php" class="staff-card">
            <i class="fas fa-camera"></i>
            <h3><?= t('staff_card_scan_title') ?></h3>
            <p><?= t('staff_card_scan_desc') ?></p>
        </a>

        <a href="view-logs.php" class="staff-card">
            <i class="fas fa-list-alt"></i>
            <h3><?= t('staff_card_logs_title') ?></h3>
            <p><?= t('staff_card_logs_desc') ?></p>
        </a>

        <a href="manual-entry-choice.php" class="staff-card">
            <i class="fas fa-edit"></i>
            <h3><?= t('staff_card_manual_title') ?></h3>
            <p><?= t('staff_card_manual_desc') ?></p>
        </a>
        <a href="staff-analytics.php" class="staff-card">
            <i class="fas fa-chart-line"></i>
            <h3><?= t('staff_card_analytics_title') ?></h3>
            <p><?= t('staff_card_analytics_desc') ?></p>
        </a>
        <a href="view-applications.php" class="staff-card">
            <i class="fas fa-images"></i>
            <h3><?= t('staff_card_applications_title') ?></h3>
            <p><?= t('staff_card_applications_desc') ?></p>
        </a>

        <!-- ✅ Pending Student Requests card with live badge -->
        <a href="staff-pending-requests.php" class="staff-card pending-card" style="position:relative;">
            <i class="fas fa-inbox"></i>
            <?php if ($pending_count > 0): ?>
            <!-- Red badge showing count of pending requests -->
            <span style="position:absolute;top:12px;right:12px;background:#e74c3c;color:white;
                         border-radius:50%;width:28px;height:28px;display:flex;align-items:center;
                         justify-content:center;font-size:13px;font-weight:700;line-height:1;">
                <?php echo $pending_count > 99 ? '99+' : $pending_count; ?>
            </span>
            <?php endif; ?>
            <h3><?= t('staff_card_requests_title') ?></h3>
            <p><?= t('staff_card_requests_desc') ?></p>
        </a>


        <?php
        // Fetch all active dynamic tables
        $dynamic_tables_query = "SELECT * FROM dynamic_tables WHERE is_active = 1 ORDER BY display_name ASC";
        $dynamic_tables_result = mysqli_query($conn, $dynamic_tables_query);
        
        if ($dynamic_tables_result && mysqli_num_rows($dynamic_tables_result) > 0):
            while ($dt = mysqli_fetch_assoc($dynamic_tables_result)):
        ?>
            <a href="view-dynamic-table.php?table_id=<?php echo $dt['id']; ?>" class="staff-card dynamic-table">
                <i class="fas fa-table"></i>
                <h3><?php echo htmlspecialchars($dt['display_name']); ?></h3>
                <p><?php echo htmlspecialchars($dt['description'] ?: t('staff_card_custom_table_default')); ?></p>
            </a>
        <?php
            endwhile;
        endif;
        ?>
    </div>
    
    <a href="logout.php" class="btn-logout"><?= t('staff_sign_out') ?></a>
</div>


<?php include 'staff-footer.php'; ?>
</body>
</html>
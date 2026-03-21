<?php
include 'db_connect.php';
include 'security-check.php';
if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php"); exit();
}
?>
<?php include 'navbar.php'; ?>
<?php include 'lang-switcher.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= t('scan_choice_title') ?> | Staff Portal</title>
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

        .choice-container { display: flex; justify-content: center; gap: 30px; margin-top: 100px; }
        .choice-card {
            background: white; padding: 40px; border-radius: 12px; text-align: center;
            width: 280px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); cursor: pointer;
            text-decoration: none; color: #333; transition: 0.3s; border-top: 5px solid #003366;
        }
        .choice-card:hover { transform: translateY(-10px); background: #f0f9ff; }
        .choice-card i { font-size: 50px; color: #003366; margin-bottom: 20px; }
    </style>
</head>
<body style="background: #f8fafc;">

    <div style="text-align: center; margin-top: 50px;">
        <h2><?= t('scan_choice_heading') ?></h2>
        <p><?= t('scan_choice_sub') ?></p>
    </div>

    <div class="choice-container">
        <a href="qr-scanner-camera.php" class="choice-card">
            <i class="fas fa-qrcode"></i>
            <h3><?= t('scan_choice_qr_title') ?></h3>
            <p><?= t('scan_choice_qr_desc') ?></p>
        </a>

        <a href="manual-return-entry.php" class="choice-card">
            <i class="fas fa-keyboard"></i>
            <h3><?= t('scan_choice_manual_title') ?></h3>
            <p><?= t('scan_choice_manual_desc') ?></p>
        </a>
    </div>

    <div style="text-align: center; margin-top: 40px;">
        <a href="staff-options.php" style="color: #666; text-decoration: none;">← <?= t('scan_choice_back') ?></a>
    </div>
<?php include 'staff-footer.php'; ?>
</body>
</html>
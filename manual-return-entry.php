<?php
// ─────────────────────────────────────────────
// manual-return-entry.php
// Staff manually enters Serial No to mark student return
// ─────────────────────────────────────────────
include 'security-check.php';
include 'db_connect.php'; // loads lang-helper.php → t() available
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('manual_return_page_title') ?></title>
    <?php include 'session-monitor-header.php'; ?>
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

        body {
            background: #f0f9ff;
            font-family: 'Segoe UI', sans-serif;
            margin: 0;
        }
        .return-card {
            max-width: 400px;
            margin: 100px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .return-card h3 {
            text-align: center;
            margin-bottom: 20px;
            color: #003366;
        }
        .return-card label {
            font-size: 13px;
            font-weight: bold;
            color: #555;
            display: block;
        }
        .return-card input[type=text] {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .return-card input[type=text]:focus {
            outline: none;
            border-color: #003366;
        }
        .btn-primary {
            width: 100%;
            padding: 12px;
            background: #003366;
            color: white;
            border: none;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
            letter-spacing: 0.04em;
            transition: background 0.2s;
        }
        .btn-primary:hover { background: #004080; }
        .btn-secondary {
            display: block;
            width: 100%;
            padding: 12px;
            background: #003366;
            color: white;
            border: none;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
            margin-top: 8px;
            text-align: center;
            text-decoration: none;
            box-sizing: border-box;
            transition: background 0.2s;
        }
        .btn-secondary:hover { background: #004080; }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>
<?php include 'lang-switcher.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="return-card">
    <h3><?= t('manual_return_heading') ?></h3>

    <form action="process-return.php" method="POST">
        <label><?= t('manual_return_label_serial') ?></label>
        <input type="text" name="serial_no"
               placeholder="<?= t('manual_return_placeholder_serial') ?>"
               required autofocus>

        <button type="submit" class="btn-primary">
            <?= t('manual_return_btn_verify') ?>
        </button>
    </form>

    <a href="qr-scanner-camera.php" class="btn-secondary">
        <?= t('manual_return_btn_scan_qr') ?>
    </a>
</div>

<?php include 'staff-footer.php'; ?>
</body>
</html>

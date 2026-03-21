<?php
// ============================================================
// FILE: manual-entry-choice.php
// PURPOSE: Pass category selection screen for staff
//          (Extended / One Day Pass / Faculty Visit)
// LANG KEYS: manual_choice_*
// ============================================================
include 'security-check.php';
include 'db_connect.php';
require_once 'lang-helper.php';

if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= t('manual_choice_page_title') ?></title>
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
        body { background-color: #f0fdf4; }

        .main-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 80px);
            padding: 20px;
        }

        .heading { text-align: center; margin-bottom: 40px; }
        .heading h2 { color: #1e293b; font-size: 28px; }
        .heading p { color: #64748b; margin-top: 8px; }

        .selection-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            width: 100%;
            max-width: 1000px;
        }

        .choice-card {
            background: white;
            padding: 40px 20px;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: #333;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid #e2e8f0;
        }

        .choice-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            border-color: #38bdf8;
        }

        .choice-card i {
            font-size: 48px;
            color: #16a34a;
            margin-bottom: 20px;
            transition: 0.3s;
        }

        .choice-card:hover i { transform: scale(1.1); }
        .choice-card h3 { font-size: 20px; margin-bottom: 10px; }
        .choice-card p { font-size: 14px; color: #64748b; line-height: 1.5; }

        .back-btn {
            margin-top: 40px;
            color: #ef4444;
            font-weight: bold;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
    <?php include 'sidebar.php'; ?>

    <div class="main-container">
        <div class="heading">
            <h2><?= t('manual_choice_heading') ?></h2>
            <p><?= t('manual_choice_sub') ?></p>
        </div>

        <div class="selection-grid">
            <a href="form-manual-extended.php" class="choice-card">
                <i class="fas fa-calendar-check"></i>
                <h3><?= t('manual_choice_extended_title') ?></h3>
                <p><?= t('manual_choice_extended_desc') ?></p>
            </a>

            <a href="form-manual-daypass.php" class="choice-card">
                <i class="fas fa-clock"></i>
                <h3><?= t('manual_choice_daypass_title') ?></h3>
                <p><?= t('manual_choice_daypass_desc') ?></p>
            </a>

            <a href="form-manual-faculty.php" class="choice-card">
                <i class="fas fa-user-tie"></i>
                <h3><?= t('manual_choice_faculty_title') ?></h3>
                <p><?= t('manual_choice_faculty_desc') ?></p>
            </a>
        </div>

        <a href="staff-options.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> <?= t('manual_choice_back') ?>
        </a>
    </div>
<?php include 'staff-footer.php'; ?>
</body>
</html>
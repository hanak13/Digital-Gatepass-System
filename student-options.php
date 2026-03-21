<?php
// ✅ Student Options - NO LOGIN REQUIRED
// Students can directly access request forms and view their passes

session_start();
include 'db_connect.php';
require_once 'uppercase-sanitizer.php';
require_once 'lang-helper.php'; // Load language helper

// Fetch college name from DB (NOT translated — always original)
$settings = [];
$res = mysqli_query($conn, "SELECT * FROM system_settings");
while ($row = mysqli_fetch_assoc($res)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$college_name = $settings['college_name'] ?? 'Hostel System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- College name from DB, not hardcoded -->
    <title><?= htmlspecialchars($college_name) ?> - <?= t('student_portal_title') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="uppercase-input-solution.js"></script>
    <style>
    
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

        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        }
        
        body { 
            min-height: 100vh; 
            display: flex; 
            flex-direction: column;
            background: linear-gradient(135deg, #0d9488 0%, #0891b2 100%);
        }
        
        .content-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        /* Page Header */
        .page-header {
            text-align: center;
            margin-bottom: 40px;
            color: #201f1e;
        }
        
        .page-header h1 {
            font-size: 36px;
            margin-bottom: 8px;
            font-weight: 700;
            text-shadow: none;
        }
        
        .page-header p {
            font-size: 16px;
            opacity: 0.9;
        }

        /* Options Grid - 3 cards in a row */
        .option-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            width: 100%;
            max-width: 1200px;
            margin-bottom: 40px;
        }

        /* Action Cards */
        .action-card {
            padding: 50px 30px;
            border-radius: 15px;
            text-align: center;
            text-decoration: none;
            color: #333;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
            background: white;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }
        
        .action-card.primary::before { background: linear-gradient(135deg, #0d9488, #0891b2); }
        .action-card.success::before { background: linear-gradient(135deg, #0d9488, #059669); }
        .action-card.info::before    { background: linear-gradient(135deg, #06b6d4, #0284c7); }
        
        .action-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            border-radius: 15px;
            padding: 2px;
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .action-card:hover::before { opacity: 1; }
        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }

        .action-card i {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
            transition: transform 0.3s ease;
        }
        
        .action-card.primary i { color: #0d9488; }
        .action-card.success i { color: #059669; }
        .action-card.info i    { color: #06b6d4; }
        .action-card:hover i   { transform: scale(1.1) rotate(5deg); }

        .action-card h3 { 
            font-size: 24px; 
            margin-bottom: 12px;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .action-card p {
            font-size: 14px;
            color: #7f8c8d;
            line-height: 1.6;
        }
        
        /* Back Button */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            border: 2px solid rgba(255,255,255,0.3);
            border-radius: 8px;
            transition: all 0.3s ease;
            background: rgba(255,255,255,0.1);
            font-weight: 500;
            backdrop-filter: blur(10px);
        }
        
        .btn-back:hover {
            background: rgba(255,255,255,0.2);
            border-color: rgba(255,255,255,0.5);
            transform: translateX(-4px);
        }
        
        /* Responsive Design */
        @media (max-width: 968px) {
            .option-container { grid-template-columns: 1fr; max-width: 400px; }
        }
        
        @media (max-width: 768px) {
            .page-header h1    { font-size: 28px; }
            .action-card       { padding: 40px 25px; }
            .action-card i     { font-size: 52px; }
            .action-card h3    { font-size: 20px; }
            .lang-switcher     { top: auto; bottom: 20px; right: 20px; }
        }
        
        /* Animation on load */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        
        .action-card {
            animation: fadeInUp 0.6s ease forwards;
            opacity: 1 !important;
            visibility: visible !important;
        }
        .action-card:nth-child(1) { animation-delay: 0.1s; }
        .action-card:nth-child(2) { animation-delay: 0.2s; }
        .action-card:nth-child(3) { animation-delay: 0.3s; }

        /* Badge for new feature */
        .new-badge {
            position: absolute;
            top: 15px; right: 15px;
            background: linear-gradient(135deg, #f43f5e, #e11d48);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        /* Process Flow Info */
        .process-info {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
            margin-bottom: 40px;
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            max-width: 900px;
            width: 100%;
        }
        
        .process-step { display: flex; align-items: center; gap: 15px; flex: 1; }
        
        .step-number {
            width: 50px; height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0d9488, #0891b2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: bold;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(102, 126, 234, 0.3);
        }
        
        .step-content h4 { font-size: 16px; color: #2c3e50; margin-bottom: 4px; }
        .step-content p  { font-size: 13px; color: #7f8c8d; margin: 0; }
        .process-arrow   { font-size: 28px; color: #0d9488; font-weight: bold; flex-shrink: 0; }
        
        @media (max-width: 768px) {
            .process-info  { flex-direction: column; gap: 15px; padding: 20px; }
            .process-arrow { transform: rotate(90deg); font-size: 24px; }
            .process-step  { width: 100%; }
        }
        
        /* Info Banner */
        .info-banner {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            border-left: 4px solid #2196F3;
            padding: 18px 20px;
            border-radius: 10px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 35px;
            max-width: 900px;
            width: 100%;
            box-shadow: 0 4px 15px rgba(33, 150, 243, 0.2);
        }
        
        .info-banner i   { font-size: 24px; color: #2196F3; flex-shrink: 0; margin-top: 2px; }
        .info-banner div { flex: 1; color: #1565C0; font-size: 14px; line-height: 1.6; }
        .info-banner strong { color: #0d47a1; }
        
        @media (max-width: 768px) {
            .info-banner     { padding: 15px; }
            .info-banner i   { font-size: 20px; }
            .info-banner div { font-size: 13px; }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <!-- Floating Language Switcher (bottom-right, works on all pages) -->
    <?php include 'lang-switcher.php'; ?>
    
    <div class="content-wrapper">
        <div class="page-header">
            <h1>🎓 <?= t('student_portal_title') ?></h1>
            <p><?= t('student_portal_subtitle') ?></p>
        </div>
        
        <!-- Process Flow Info -->
        <div class="process-info">
            <div class="process-step">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h4><?= t('step1_title') ?></h4>
                    <p><?= t('step1_desc') ?></p>
                </div>
            </div>
            <div class="process-arrow">→</div>
            <div class="process-step">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h4><?= t('step2_title') ?></h4>
                    <p><?= t('step2_desc') ?></p>
                </div>
            </div>
            <div class="process-arrow">→</div>
            <div class="process-step">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h4><?= t('step3_title') ?></h4>
                    <p><?= t('step3_desc') ?></p>
                </div>
            </div>
        </div>
        
        <!-- Info Banner -->
        <div class="info-banner">
            <i class="fas fa-info-circle"></i>
            <div>
                <strong><?= t('quick_tip_label') ?></strong> <?= t('quick_tip_text') ?>
            </div>
        </div>
        
        <div class="option-container">
            <!-- Card 1: Request New Gate Pass -->
            <a href="student-request-gatepass.php" class="action-card primary">
                <span class="new-badge"><?= t('badge_start_here') ?></span>
                <i class="fas fa-file-alt"></i>
                <h3><?= t('card1_title') ?></h3>
                <p><?= t('card1_desc') ?></p>
            </a>

            <!-- Card 2: Download Approved Pass -->
            <a href="student-search-pass.php" class="action-card success">
                <i class="fas fa-file-download"></i>
                <h3><?= t('card2_title') ?></h3>
                <p><?= t('card2_desc') ?></p>
            </a>

            <!-- Card 3: Show QR Code -->
            <a href="student-view-qr.php" class="action-card info">
                <i class="fas fa-qrcode"></i>
                <h3><?= t('card3_title') ?></h3>
                <p><?= t('card3_desc') ?></p>
            </a>

            <!-- Card 4: Show Barcode -->
            <a href="student-show-barcode.php" class="action-card" style="background: linear-gradient(135deg, #8b5cf6, #6d28d9);">
                <i class="fas fa-barcode"></i>
                <h3><?= t('card4_title') ?></h3>
                <p><?= t('card4_desc') ?></p>
            </a>
        </div>
        
        <a href="pre-login.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> <?= t('btn_back') ?>
        </a>
    </div>
</body>
</html>

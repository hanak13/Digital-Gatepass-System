<?php
// ✅ Start session first
session_start();

// Include database connection
include 'db_connect.php';
require_once 'lang-helper.php'; // Language translations
require_once 'uppercase-sanitizer.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= t('search_page_title') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        
        /* ✅ Body layout */
        body { 
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        /* ✅ Container centers content */
        .content-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .qr-card {
            background: white; 
            padding: 40px; 
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15); 
            width: 100%; 
            max-width: 500px;
            border-top: 6px solid #0d9488;
        }
        
        .card-header {
            margin-bottom: 25px;
        }
        
        .card-header h2 {
            color: #0d9488;
            margin-bottom: 8px;
            font-size: 26px;
        }
        
        .card-header p {
            color: #666;
            font-size: 14px;
        }
        
        /* ✅ Search Type Toggle Buttons */
        .search-type-toggle {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            background: linear-gradient(135deg, #f0fdfa, #ecfeff);
            padding: 5px;
            border-radius: 10px;
        }
        
        .toggle-btn {
            flex: 1;
            padding: 12px;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            color: #64748b;
            font-size: 14px;
        }
        
        .toggle-btn:hover {
            background: #e2e8f0;
        }
        
        .toggle-btn.active {
            background: #0d9488;
            color: white;
            box-shadow: 0 2px 8px rgba(0, 51, 102, 0.3);
        }
        
        .toggle-btn i {
            margin-right: 5px;
        }
        
        .input-group { 
            margin-bottom: 20px; 
            text-align: left; 
        }
        
        .input-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600; 
            color: #444;
            font-size: 14px;
        }
        
        .input-group label i {
            margin-right: 5px;
        }
        
        .input-group input { 
            width: 100%; 
            padding: 12px 15px; 
            border: 2px solid #e2e8f0; 
            border-radius: 8px; 
            outline: none;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .input-group input:focus {
            border-color: #0d9488;
            box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
        }
        
        /* ✅ Hidden form sections */
        .form-section {
            display: none;
        }
        
        .form-section.active {
            display: block;
        }
        
        .btn-show {
            width: 100%; 
            padding: 14px; 
            background: linear-gradient(135deg, #0d9488, #0891b2);
            color: white;
            border: none; 
            border-radius: 8px; 
            font-weight: bold; 
            cursor: pointer; 
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 51, 102, 0.2);
        }
        
        .btn-show:hover {
            background: linear-gradient(135deg, #0891b2, #06b6d4);
            box-shadow: 0 6px 16px rgba(0, 51, 102, 0.3);
            transform: translateY(-2px);
        }
        
        .btn-show i {
            margin-right: 8px;
        }
        
        /* Back Link */
        .link-back {
            display: block;
            text-align: center;
            margin-top: 20px;
            text-decoration: none;
            color: #64748b;
            padding: 10px;
            border-radius: 6px;
            transition: all 0.3s ease;
            background: #f8fafc;
            font-size: 14px;
        }
        
        .link-back:hover {
            background: #e2e8f0;
            color: #475569;
        }
        
        .link-back i {
            margin-right: 6px;
        }
        
        /* Input hint text */
        .input-hint {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 4px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .qr-card {
                padding: 30px 20px;
            }
            
            .card-header h2 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>

    <div class="content-wrapper">
        <div class="qr-card">
            <div class="card-header">
                <h2><?= t('search_header_title') ?></h2>
                <p><?= t('search_header_sub') ?></p>
            </div>
            
            <!-- Search Type Toggle -->
            <div class="search-type-toggle">
                <button type="button" class="toggle-btn active" onclick="showForm('serial')" id="btnSerial">
                    <i class="fas fa-barcode"></i> <?= t('search_by_serial') ?>
                </button>
                <button type="button" class="toggle-btn" onclick="showForm('roll')" id="btnRoll">
                    <i class="fas fa-id-card"></i> <?= t('search_by_roll') ?>
                </button>
            </div>
            
            <!-- SERIAL NUMBER FORM -->
            <form method="POST" action="download-gatepass.php" id="formSerial" class="form-section active">
                <input type="hidden" name="search_type" value="serial">
                
                <div class="input-group">
                    <label><i class="fas fa-barcode"></i> <?= t('label_serial_no') ?></label>
                    <input type="text" 
                           name="serial_no" 
                           placeholder="<?= t('placeholder_serial') ?>"
                           pattern="[AB][BG](EX|DP|FV)\d{8}"
                           title="Format: Block(A/B)+Hostel(B/G)+Pass+8digits"
                           required>
                    <div class="input-hint"><?= t('hint_serial') ?></div>
                </div>
                
                <div class="input-group">
                    <label><i class="fas fa-user"></i> <?= t('label_student_name') ?></label>
                    <input type="text" 
                           name="student_name" 
                           placeholder="<?= t('placeholder_student_name') ?>" 
                           style="text-transform: uppercase;"
                           required>
                    <div class="input-hint"><?= t('hint_name') ?></div>
                </div>
            
                <button type="submit" class="btn-show">
                    <i class="fas fa-download"></i> <?= t('btn_download_pdf') ?>
                </button>
            </form>
            
            <!-- ROLL NUMBER FORM -->
            <form method="POST" action="download-gatepass.php" id="formRoll" class="form-section">
                <input type="hidden" name="search_type" value="roll">
                
                <div class="input-group">
                    <label><i class="fas fa-id-card"></i> <?= t('label_roll_no_search') ?></label>
                    <input type="text" 
                           name="roll_no" 
                           placeholder="<?= t('placeholder_roll') ?>"
                           required>
                    <div class="input-hint"><?= t('hint_roll') ?></div>
                </div>
                
                <div class="input-group">
                    <label><i class="fas fa-user"></i> <?= t('label_student_name') ?></label>
                    <input type="text" 
                           name="student_name" 
                           placeholder="<?= t('placeholder_student_name') ?>" 
                           style="text-transform: uppercase;"
                           required>
                    <div class="input-hint"><?= t('hint_name') ?></div>
                </div>
            
                <button type="submit" class="btn-show">
                    <i class="fas fa-download"></i> <?= t('btn_download_pdf') ?>
                </button>
            </form>
            
            <a href="student-options.php" class="link-back">
                <i class="fas fa-arrow-left"></i> <?= t('back_to_dashboard') ?>
            </a>
        </div>
    </div>
    
    <!-- ✅ JavaScript for Form Toggle -->
    <script>
        // Toggle between Serial and Roll Number forms
        function showForm(type) {
            // Hide both forms
            document.getElementById('formSerial').classList.remove('active');
            document.getElementById('formRoll').classList.remove('active');
            
            // Remove active state from buttons
            document.getElementById('btnSerial').classList.remove('active');
            document.getElementById('btnRoll').classList.remove('active');
            
            // Show selected form and activate button
            if (type === 'serial') {
                document.getElementById('formSerial').classList.add('active');
                document.getElementById('btnSerial').classList.add('active');
            } else {
                document.getElementById('formRoll').classList.add('active');
                document.getElementById('btnRoll').classList.add('active');
            }
        }
    </script>

<?php include 'footer.php'; ?>
</body>
</html>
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
    <title><?= t('barcode_page_title') ?></title>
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
            border-top: 6px solid #8b5cf6;
        }
        
        .card-header {
            margin-bottom: 25px;
        }
        
        .card-header h2 {
            color: #8b5cf6;
            margin-bottom: 8px;
            font-size: 26px;
        }
        
        .card-header p {
            color: #666;
            font-size: 14px;
        }
        
        /* ✅ NEW: Search Type Toggle Buttons */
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
            background: #8b5cf6;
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
            border-color: #8b5cf6;
            box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.1);
        }
        
        /* ✅ NEW: Hidden form sections */
        .form-section {
            display: none;
        }
        
        .form-section.active {
            display: block;
        }
        
        .btn-show {
            width: 100%; 
            padding: 14px; 
            background: linear-gradient(135deg, #8b5cf6, #6d28d9);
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
            background: linear-gradient(135deg, #6d28d9, #06b6d4);
            box-shadow: 0 6px 16px rgba(0, 51, 102, 0.3);
            transform: translateY(-2px);
        }
        
        .btn-show i {
            margin-right: 8px;
        }
        
        /* QR Display */
        .student-info {
            text-align: center;
        }
        
        .student-info h3 {
            color: #8b5cf6;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .student-info p {
            color: #666;
            margin: 8px 0;
            font-size: 14px;
        }
        
        .qr-display {
            margin: 25px 0;
            padding: 20px;
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border-radius: 12px;
            border: 2px dashed #0ea5e9;
        }
        
        .qr-display img {
            max-width: 220px;
            border: 4px solid white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }
        
        /* Status Badge */
        .status-badge { 
            display: inline-block; 
            padding: 8px 20px; 
            border-radius: 20px; 
            font-weight: bold; 
            margin: 15px 0;
            color: white; 
            font-size: 13px;
            letter-spacing: 0.5px;
        }
        
        .status-out {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }
        
        .status-returned {
            background: linear-gradient(135deg, #10b981, #059669);
        }
        
        /* Instructions */
        .instructions {
            margin-top: 20px;
            padding: 12px;
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            border-radius: 6px;
            text-align: left;
        }
        
        .instructions p {
            font-size: 12px;
            color: #92400e;
            margin: 0;
        }
        
        .instructions i {
            color: #f59e0b;
            margin-right: 8px;
        }
        
        /* Back Links */
        .link-back {
            display: block;
            margin-top: 20px;
            padding: 12px;
            background: linear-gradient(135deg, #f0fdfa, #ecfeff);
            color: #475569;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .link-back:hover {
            background: #e2e8f0;
        }
        
        .link-back i {
            margin-right: 8px;
        }
        
        /* Error State */
        .error-box {
            padding: 20px;
            background: #fef2f2;
            border: 2px solid #fecaca;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .error-box h3 {
            color: #dc2626;
            margin-bottom: 10px;
        }
        
        .error-box p {
            color: #991b1b;
            font-size: 14px;
        }
        
        /* Responsive */
        @media (max-width: 500px) {
            .qr-card {
                padding: 30px 20px;
            }
            
            .card-header h2 {
                font-size: 22px;
            }
            
            .toggle-btn {
                font-size: 12px;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>

    <div class="content-wrapper">
        <div class="qr-card">
            <?php if (!isset($_POST['search_type'])): ?>
                <div class="card-header">
                    <h2><?= t('barcode_header_title') ?></h2>
                    <p><?= t('qr_header_sub') ?></p>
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
                <form method="POST" action="" id="formSerial" class="form-section active">
                    <input type="hidden" name="search_type" value="serial">
                    <div class="input-group">
                        <label><i class="fas fa-barcode"></i> <?= t('label_serial_no') ?></label>
                        <input type="text" name="serial_no"
                               placeholder="<?= t('placeholder_serial') ?>"
                               pattern="[AB][BG](EX|DP|FV)\d{8}"
                               title="Format: Block(A/B)+Hostel(B/G)+Pass+8digits">
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-user"></i> <?= t('label_student_name') ?></label>
                        <input type="text" name="student_name"
                               placeholder="<?= t('placeholder_student_name') ?>"
                               style="text-transform: uppercase;">
                    </div>
                    <button type="submit" class="btn-show">
                        <i class="fas fa-barcode"></i> <?= t('btn_generate_barcode') ?>
                    </button>
                </form>
                
                <!-- ROLL NUMBER FORM -->
                <form method="POST" action="" id="formRoll" class="form-section">
                    <input type="hidden" name="search_type" value="roll">
                    <div class="input-group">
                        <label><i class="fas fa-id-card"></i> <?= t('label_roll_no_search') ?></label>
                        <input type="text" name="roll_no"
                               placeholder="<?= t('placeholder_roll') ?>">
                    </div>
                    <div class="input-group">
                        <label><i class="fas fa-user"></i> <?= t('label_student_name') ?></label>
                        <input type="text" name="student_name"
                               placeholder="<?= t('placeholder_student_name') ?>"
                               style="text-transform: uppercase;">
                    </div>
                    <button type="submit" class="btn-show">
                        <i class="fas fa-barcode"></i> <?= t('btn_generate_barcode') ?>
                    </button>
                </form>
                
                <a href="student-options.php" class="link-back">
                    <i class="fas fa-arrow-left"></i> <?= t('back_to_dashboard') ?>
                </a>

            <?php else: ?>
                <?php
                    // ✅ Process Form Submission Based on Search Type
                    $search_type = $_POST['search_type'];
                    $name = cleanInput($conn, $_POST['student_name']);
                    
                    if ($search_type == 'serial') {
                        // Search by Serial Number
                        $serial = cleanInput($conn, $_POST['serial_no']);
                        $sql = "SELECT * FROM extended_logs 
                                WHERE serial_no = '$serial' 
                                AND LOWER(student_name) = LOWER('$name')";
                    } else {
                        // Search by Roll Number
                        $roll = cleanInput($conn, $_POST['roll_no']);
                        $sql = "SELECT * FROM extended_logs 
                                WHERE roll_no = '$roll' 
                                AND LOWER(student_name) = LOWER('$name')
                                AND status = 'Out'
                                ORDER BY created_at DESC 
                                LIMIT 1";
                    }
                    
                    $result = mysqli_query($conn, $sql);
                    $data = mysqli_fetch_assoc($result);

                    if ($data):
                        // Generate QR data
                        $qr_data = json_encode([
                            'sl_no' => $data['serial_no'],
                            'name' => $data['student_name'],
                            'roll' => $data['roll_no'],
                            'out_time' => $data['out_time'],
                            'created_at' => $data['created_at']
                        ]);
                        
                        // Verify URL — scan karne pe directly verify page pe jaayega
                        $verify_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify-pass.php?sl=" . urlencode($data['serial_no']);

                        // ✅ QR Code: pura URL store karta hai → scan = direct redirect
                        require_once 'qr-barcode-lib.php';
                        $qr_src = qr_generate_base64($verify_link, 200);

                        // ✅ Barcode: sirf serial number — gate pass PDF jaisa, thick bars, scannable
                        $barcode_url = "generate-barcode.php?scale=3&height=60&text=" . urlencode($data['serial_no']);
                        $status_class = ($data['status'] == 'Out') ? 'status-out' : 'status-returned';
                ?>
                    <!-- DISPLAY: Barcode and Student Info -->
                    <div class="student-info">
                        <h3><?php echo htmlspecialchars($data['student_name']); ?></h3>
                        <p>
                            <strong><?= t('label_class') ?>:</strong> <?php echo htmlspecialchars($data['class_name']); ?> | 
                            <strong><?= t('label_roll') ?>:</strong> <?php echo htmlspecialchars($data['roll_no']); ?>
                        </p>
                        <p><strong><?= t('label_serial') ?>:</strong> <?php echo htmlspecialchars($data['serial_no']); ?></p>
                        <p>
                            <strong><?= t('label_pass_type') ?>:</strong> 
                            <?php 
                                $pass_labels = [
                                    'EX' => t('pass_label_ex'), 
                                    'DP' => t('pass_label_dp'), 
                                    'FV' => t('pass_label_fv')
                                ];
                                echo $pass_labels[$data['pass_type']] ?? $data['pass_type'];
                            ?>
                        </p>
                        <span class="status-badge <?php echo $status_class; ?>">
                            <?php echo $data['status']; ?>
                        </span>
                        <div class="qr-display" style="background:#f9fafb; padding:16px; border-radius:12px; margin:16px 0;">
                            
                            <!-- QR Code: scan to redirect directly to verify-pass.php -->
                            <p style="font-size:11px;color:#888;margin-bottom:8px;text-transform:uppercase;letter-spacing:1px;">Scan to Verify Online</p>
                            <img src="<?= $qr_src ?>" alt="QR Code" style="width:160px; height:160px; border:3px solid white; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.1);">

                            <!-- Barcode: serial number — scanner se scan hoga -->
                            <div style="margin-top:16px; padding-top:12px; border-top:1px dashed #ddd;">
                                <img src="<?php echo $barcode_url; ?>" alt="Barcode" style="max-width:100%; height:auto;">
                                <!-- Serial number text neeche — gate pass PDF jaisa -->
                                <p style="font-family:monospace; font-size:15px; font-weight:700; letter-spacing:3px; color:#1a1a1a; margin-top:4px;">
                                    <?= htmlspecialchars($data['serial_no']) ?>
                                </p>
                            </div>
                        </div>
                        <p><strong><?= t('label_out_time') ?>:</strong> <?php echo date('d M Y, h:i A', strtotime($data['out_date'] . ' ' . $data['out_time'])); ?></p>
                        <?php if ($data['status'] == 'Returned'): ?>
                            <p><strong><?= t('label_in_time') ?>:</strong> <?php echo date('h:i A', strtotime($data['in_time'])); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="instructions">
                        <p><i class="fas fa-info-circle"></i> <?= t('barcode_instruction') ?></p>
                    </div>
                    
                    <a href="student-show-barcode.php" class="link-back">
                        <i class="fas fa-arrow-left"></i> <?= t('barcode_another') ?>
                    </a>
                    
                <?php else: ?>
                    <!-- ERROR: No Record Found -->
                    <div class="error-box">
                        <h3><i class="fas fa-exclamation-triangle"></i> <?= t('error_no_record') ?></h3>
                        <p>
                            <?php if ($search_type == 'serial'): ?>
                                <?= t('error_no_record_serial') ?> <strong><?php echo htmlspecialchars($_POST['serial_no']); ?></strong>
                            <?php else: ?>
                                <?= t('error_no_record_roll') ?> <strong><?php echo htmlspecialchars($_POST['roll_no']); ?></strong>
                            <?php endif; ?>
                            <?= t('error_and_name') ?> <strong><?php echo htmlspecialchars($name); ?></strong>
                        </p>
                        <p style="margin-top: 10px;"><?= t('error_check') ?></p>
                        <ul style="margin: 10px 0; padding-left: 20px; color: #991b1b;">
                            <li><?= t('error_check_name') ?></li>
                            <li><?php echo ($search_type == 'serial') ? t('error_check_serial') : t('error_check_roll'); ?></li>
                            <li><?= t('error_check_active') ?></li>
                        </ul>
                    </div>
                    
                    <a href="student-show-barcode.php" class="link-back">
                        <i class="fas fa-arrow-left"></i> <?= t('btn_try_again') ?>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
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
<?php
session_start();
require_once 'lang-helper.php';

// This page reads from $_SESSION['confirm_data']
// submit-pass-request.php now correctly stores all needed keys under this name
if (empty($_SESSION['confirm_data'])) {
    header('Location: student-options.php');
    exit();
}

$d = $_SESSION['confirm_data'];
// DO NOT clear session here — download-receipt.php still needs it

$is_dp = ($d['pass_type'] === 'DP');
$is_fv = ($d['pass_type'] === 'FV');

if ($is_dp)       $pass_label = t('confirm_pass_daypass');
elseif ($is_fv)   $pass_label = t('confirm_pass_family');
else              $pass_label = t('confirm_pass_extended');

// FIX: out_date and serial_no are now always present in session (set in submit-pass-request.php)
$out_fmt    = !empty($d['out_date']) ? date('d M Y', strtotime($d['out_date'])) : date('d M Y');
$return_fmt = (!$is_dp && !$is_fv && !empty($d['return_date']))
               ? date('d M Y', strtotime($d['return_date'])) : '—';

// serial_no is now stored by submit-pass-request.php
$serial_display = $d['serial_no'] ?? $d['request_serial'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?= t('confirm_page_title') ?> - <?php echo htmlspecialchars($serial_display); ?></title>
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

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            background: linear-gradient(135deg, #0d9488 0%, #0891b2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .success-icon {
            width: 80px;
            height: 80px;
            background: #28a745;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 50px;
            color: white;
        }
        h1 { text-align: center; color: #333; margin-bottom: 10px; }
        .ref-no {
            text-align: center;
            font-size: 20px;
            color: #666;
            margin-bottom: 30px;
            font-family: monospace;
            font-weight: bold;
        }
        .info-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { font-weight: bold; color: #495057; }
        .info-value { color: #212529; }
        .download-btn {
            display: block;
            width: 100%;
            padding: 20px;
            background: #007bff;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .download-btn:hover {
            background: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,123,255,0.3);
        }
        .back-btn {
            display: block;
            width: 100%;
            padding: 15px;
            background: #6c757d;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            font-size: 16px;
        }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 10px;
            margin-top: 20px;
            color: #856404;
            text-align: center;
        }
        .download-status {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 13px;
            text-align: center;
            margin-bottom: 10px;
        }
    </style>
    <script>
        // Auto-redirect to download/print page after 1.5 seconds
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.location.href = 'download-receipt.php';
            }, 1500);
        });
    </script>
</head>
<body>
    <?php include 'lang-switcher.php'; ?>
    <div class="container">
        <div class="success-icon">✓</div>
        <h1><?= t('confirm_heading') ?></h1>
        <!-- FIX: was $d['serial_no'] which was never set — now always set in submit-pass-request.php -->
        <div class="ref-no"><?= t('confirm_ref_no') ?> <?php echo htmlspecialchars($serial_display); ?></div>
        
        <div class="info-box">
            <div class="info-row">
                <span class="info-label"><?= t('confirm_label_name') ?></span>
                <span class="info-value"><?php echo htmlspecialchars($d['student_name']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label"><?= t('confirm_label_roll') ?></span>
                <span class="info-value"><?php echo htmlspecialchars($d['roll_no']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label"><?= t('confirm_label_pass_type') ?></span>
                <span class="info-value"><?php echo $pass_label; ?></span>
            </div>
            <div class="info-row">
                <!-- FIX: out_date now always set from submit-pass-request.php -->
                <span class="info-label"><?= t('confirm_label_submit_date') ?></span>
                <span class="info-value"><?php echo $out_fmt; ?></span>
            </div>
            <?php if (!$is_dp && !$is_fv): ?>
            <div class="info-row">
                <span class="info-label"><?= t('confirm_label_return_date') ?></span>
                <span class="info-value"><?php echo $return_fmt; ?></span>
            </div>
            <?php endif; ?>
        </div>
        
        <a href="download-receipt.php" class="download-btn">
            <?= t('confirm_btn_print') ?>
        </a>
        
        <div class="download-status" id="downloadStatus" style="background:#fff3cd; border:1px solid #ffc107; color:#856404;">
            <?= t('confirm_auto_redirect') ?>
        </div>
        
        <a href="student-options.php" class="back-btn">
            <?= t('confirm_btn_back') ?>
        </a>
        
        <div class="warning">
            <?= t('confirm_warning') ?>
        </div>
    </div>

<?php include 'footer.php'; ?>
</body>
</html>

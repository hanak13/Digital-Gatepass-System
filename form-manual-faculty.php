<?php
// ============================================================
// FILE: form-manual-faculty.php
// PURPOSE: Manual entry form for Faculty Visit (FV) pass
//          Official visitor / faculty arrival registration
// LANG KEYS: form_fv_*
// ============================================================
include 'security-check.php';
include 'db_connect.php'; 
require_once 'uppercase-sanitizer.php';
require_once 'lang-helper.php';
if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}

// Get staff's assigned hostel and block from session
$staff_hostel = isset($_SESSION['hostel_type']) ? $_SESSION['hostel_type'] : NULL;
$staff_block = isset($_SESSION['block_name']) ? $_SESSION['block_name'] : NULL;

// Generate next Serial No with FV prefix (Faculty Visit)
$auto_serial = getNextSerial($conn, 'FV'); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= t('form_fv_page_title') ?></title>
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
        body { background-color: #f0fdf4; padding: 20px; }

        .form-container {
            max-width: 600px;
            margin: 40px auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            border-top: 6px solid #166534;
        }

        .header-box { text-align: center; margin-bottom: 25px; }
        .header-box h2 { color: #166534; }

        .input-group { margin-bottom: 20px; }
        .input-group label { 
            display: block; 
            font-weight: 600; 
            margin-bottom: 8px; 
            color: #475569; 
            font-size: 13px; 
            text-transform: uppercase; 
        }
        .input-group input, .input-group select { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #cbd5e1; 
            border-radius: 6px; 
            font-size: 15px; 
            outline: none; 
        }

        /* Locked fields style */
        .locked { 
            background-color: #f0fdf4; 
            color: #64748b; 
            cursor: not-allowed; 
            font-weight: bold; 
        }

        .btn-group { display: flex; gap: 15px; margin-top: 30px; }
        .btn {
            flex: 1; 
            padding: 15px; 
            border: none; 
            border-radius: 6px; 
            font-weight: bold; 
            cursor: pointer; 
            transition: 0.3s;
            display: flex; 
            align-items: center; 
            justify-content: center; 
            gap: 10px;
        }
        .btn-save { background-color: #10b981; color: white; }
        .btn-print { background-color: #166534; color: white; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
    <?php include 'sidebar.php'; ?>

    <div class="form-container">
        <div class="header-box">
            <h2><?= t('form_fv_heading') ?></h2>
            <p><?= t('form_fv_sub') ?></p>
        </div>

        <form action="process-entry.php" method="POST">
            <!-- Hidden field to identify this as Faculty Visit -->
            <input type="hidden" name="pass_type" value="FV">
            
            <!-- Auto-generated serial number -->
            <input type="hidden" name="serial_no" value="<?php echo $auto_serial; ?>">

            <div class="input-group">
                <label><?= t('form_fv_lbl_date') ?></label>
                <input type="text" name="visit_date" value="<?php echo date('Y-m-d'); ?>" class="locked" readonly>
            </div>

            <div class="input-group">
                <label><?= t('form_fv_lbl_name') ?></label>
                <input type="text" 
                       name="student_name" 
                       placeholder="<?= t('form_fv_name_placeholder') ?>" 
                       style="text-transform: uppercase;" 
                       required>
            </div>

            <div class="input-group">
                <label><i class="fas fa-building"></i> <?= t('form_fv_lbl_hostel') ?></label>
                <input type="text" 
                       name="hostel_type" 
                       value="<?php echo htmlspecialchars($staff_hostel); ?>" 
                       class="locked" 
                       readonly 
                       required>
            </div>

            <div class="input-group">
                <label><i class="fas fa-door-open"></i> <?= t('form_fv_lbl_block') ?></label>
                <input type="text" 
                       name="block_name" 
                       value="<?php echo htmlspecialchars($staff_block); ?>" 
                       class="locked" 
                       readonly 
                       required>
            </div>

            <div class="input-group">
                <label><i class="fas fa-phone"></i> <?= t('form_fv_lbl_phone') ?></label>
                <input type="tel" 
                       name="phone_no" 
                       placeholder="<?= t('form_fv_phone_placeholder') ?>" 
                       pattern="[0-9]{10}" 
                       maxlength="10"
                       required>
                <small style="color: #64748b; font-size: 11px;"><?= t('form_fv_phone_hint') ?></small>
            </div>

            <div class="input-group">
                <label><?= t('form_fv_lbl_purpose') ?></label>
                <select name="reason" required>
                    <option value=""><?= t('form_fv_select_purpose') ?></option>
                    <option value="Tutor"><?= t('form_fv_purpose_tutor') ?></option>
                    <option value="Mentor"><?= t('form_fv_purpose_mentor') ?></option>
                    <option value="Guest Lecture"><?= t('form_fv_purpose_lecture') ?></option>
                    <option value="Official Visit"><?= t('form_fv_purpose_official') ?></option>
                    <option value="Other"><?= t('form_fv_purpose_other') ?></option>
                </select>
            </div>

            <div class="input-group">
                <label><?= t('form_fv_lbl_in_time') ?></label>
                <input type="text" name="in_time" value="<?php echo date('H:i:s'); ?>" class="locked" readonly>
            </div>

            <div class="input-group">
                <label><?= t('form_fv_lbl_out_time') ?></label>
                <input type="time" name="out_time" required>
            </div>

            <div class="btn-group">
                <button type="submit" name="action" value="save" class="btn btn-save">
                    <i class="fas fa-save"></i> <?= t('form_fv_btn_save') ?>
                </button>
                <button type="submit" name="action" value="print" class="btn btn-print">
                    <i class="fas fa-print"></i> <?= t('form_fv_btn_print') ?>
                </button>
            </div>
        </form>
    </div>
<?php include 'staff-footer.php'; ?>
</body>
</html>
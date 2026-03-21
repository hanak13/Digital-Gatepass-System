<?php
include 'security-check.php';
include 'db_connect.php';
include 'lang-switcher.php';


// Security Check - Only Admin
if (!isset($_SESSION['staff_user']) || $_SESSION['role'] != 'Admin') {
    header("Location: staff-options.php");
    exit();
}

// Success/Error Messages
$message = "";
$error = "";

// ── Helper: recursively delete all files in a folder ──
function deleteFilesRecursive($dir, &$count) {
    if (!is_dir($dir)) return;
    $items = array_diff(scandir($dir), ['.','..']);
    foreach ($items as $item) {
        $path = $dir . '/' . $item;
        if (is_file($path)) { unlink($path); $count++; }
        elseif (is_dir($path)) { deleteFilesRecursive($path, $count); rmdir($path); }
    }
}

// 0. EXPIRE OLD PENDING REQUESTS (24 hours se purani)
if (isset($_POST['expire_pending'])) {
    // 24 ghante pehle ka cutoff time
    $cutoff = date('Y-m-d H:i:s', strtotime('-24 hours'));

    // Prepared statement se safely update karo
    $stmt = mysqli_prepare($conn,
        "UPDATE gate_pass_requests SET status = 'Expired' WHERE status = 'Pending' AND created_at < ?"
    );
    mysqli_stmt_bind_param($stmt, 's', $cutoff);
    mysqli_stmt_execute($stmt);
    $expired_count = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    // Activity log mein record karo
    if ($expired_count > 0) {
        $log_action = "Admin manually expired $expired_count pending request(s) older than 24h";
        $log_stmt = mysqli_prepare($conn, "INSERT INTO activity_logs (user, action, ip_address) VALUES (?, ?, ?)");
        $admin_name = $_SESSION['staff_user'] ?? 'Admin';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        mysqli_stmt_bind_param($log_stmt, 'sss', $admin_name, $log_action, $ip);
        mysqli_stmt_execute($log_stmt);
        mysqli_stmt_close($log_stmt);
    }

    $message = "✅ $expired_count pending request(s) expired (older than 24 hours).";
}

// 1. DELETE APPLICATIONS
if (isset($_POST['delete_applications'])) {
    $deleted_count = 0;

    // Recursively delete uploads/application/ (approved subfolders + pending files)
    deleteFilesRecursive('uploads/application', $deleted_count);
    // Also delete uploads/requests/ folder
    deleteFilesRecursive('uploads/requests', $deleted_count);

    // Clear application_file in both tables
    mysqli_query($conn, "UPDATE extended_logs SET application_file = NULL");
    mysqli_query($conn, "UPDATE gate_pass_requests SET application_file = NULL");

    $message = "✅ Deleted $deleted_count application files successfully!";
}

// 2. DELETE BACKGROUNDS
if (isset($_POST['delete_backgrounds'])) {
    $bg_dir = "uploads/bg/";
    $deleted_count = 0;
    
    if (is_dir($bg_dir)) {
        $files = glob($bg_dir . "*");
        foreach ($files as $file) {
            if (is_file($file) && basename($file) != 'default.jpg') {
                unlink($file);
                $deleted_count++;
            }
        }
    }
    
    // Reset to default backgrounds
    mysqli_query($conn, "UPDATE system_settings SET setting_value = 'default.jpg' WHERE setting_key IN ('bg_login', 'bg_dashboard')");
    
    $message = "✅ Deleted $deleted_count background images! Reset to default.";
}

// 3. DELETE OLD TABLE DATA (By Weeks)
if (isset($_POST['delete_by_weeks'])) {
    $week_range = $_POST['week_range'];
    $deleted = 0;
    
    switch($week_range) {
        case '1-7':
            $start = date('Y-m-d', strtotime('-7 days'));
            $end = date('Y-m-d', strtotime('-1 day'));
            break;
        case '8-14':
            $start = date('Y-m-d', strtotime('-14 days'));
            $end = date('Y-m-d', strtotime('-8 days'));
            break;
        case '15-21':
            $start = date('Y-m-d', strtotime('-21 days'));
            $end = date('Y-m-d', strtotime('-15 days'));
            break;
        case '22-28':
            $start = date('Y-m-d', strtotime('-28 days'));
            $end = date('Y-m-d', strtotime('-22 days'));
            break;
        case '29+':
            $start = '2000-01-01';
            $end = date('Y-m-d', strtotime('-29 days'));
            break;
    }
    
    $result = mysqli_query($conn, "DELETE FROM extended_logs WHERE out_date BETWEEN '$start' AND '$end'");
    $deleted = mysqli_affected_rows($conn);

    // gate_pass_requests bhi cleanup karo same range se
    mysqli_query($conn, "DELETE FROM gate_pass_requests WHERE DATE(created_at) BETWEEN '$start' AND '$end'");
    $deleted += mysqli_affected_rows($conn);
    
    $message = "✅ Deleted $deleted records from $week_range days ago!";
}

// 4. DELETE OLD TABLE DATA (By Months)
if (isset($_POST['delete_by_months'])) {
    $month_range = $_POST['month_range'];
    $deleted = 0;
    
    // Calculate date ranges based on months
    if ($month_range == 'current') {
        $start = date('Y-m-01');
        $end = date('Y-m-t');
    } elseif ($month_range == 'last') {
        $start = date('Y-m-01', strtotime('first day of last month'));
        $end = date('Y-m-t', strtotime('last day of last month'));
    } elseif ($month_range == '2-3') {
        $start = date('Y-m-01', strtotime('-3 months'));
        $end = date('Y-m-t', strtotime('-2 months'));
    } elseif ($month_range == '4-6') {
        $start = date('Y-m-01', strtotime('-6 months'));
        $end = date('Y-m-t', strtotime('-4 months'));
    } elseif ($month_range == '6+') {
        $start = '2000-01-01';
        $end = date('Y-m-t', strtotime('-6 months'));
    }
    
    $result = mysqli_query($conn, "DELETE FROM extended_logs WHERE out_date BETWEEN '$start' AND '$end'");
    $deleted = mysqli_affected_rows($conn);

    // gate_pass_requests bhi cleanup karo same range se
    mysqli_query($conn, "DELETE FROM gate_pass_requests WHERE DATE(created_at) BETWEEN '$start' AND '$end'");
    $deleted += mysqli_affected_rows($conn);
    
    $message = "✅ Deleted $deleted records from selected month range!";
}

// Get current statistics
$total_logs     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM extended_logs"))['total'];
$total_requests = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM gate_pass_requests"))['total'];
$total_records  = $total_logs + $total_requests;

// Count files recursively
$total_files = 0;
function countFilesRecursive($dir) {
    $count = 0;
    if (!is_dir($dir)) return 0;
    $items = array_diff(scandir($dir), ['.','..']);
    foreach ($items as $item) {
        $path = $dir . '/' . $item;
        if (is_file($path)) $count++;
        elseif (is_dir($path)) $count += countFilesRecursive($path);
    }
    return $count;
}
$total_files = countFilesRecursive('uploads/application') + countFilesRecursive('uploads/requests');

$total_bg = 0;
if (is_dir("uploads/bg/")) {
    $total_bg = count(glob("uploads/bg/*"));
}

require_once 'uppercase-sanitizer.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Database Cleanup | Admin</title>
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

        body { padding: 20px; font-family: 'Segoe UI', sans-serif; background: #f8fafc; }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
        }
        
        .page-header {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
        }
        
        .page-header h2 {
            margin: 0;
            font-size: 28px;
        }
        
        .page-header p {
            margin: 5px 0 0 0;
            opacity: 0.9;
        }
        
        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }
        
        /* Grid Layout */
        .cleanup-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
        }
        
        /* Card Styling */
        .cleanup-card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-top: 4px solid transparent;
        }
        
        .cleanup-card.danger {
            border-top-color: #dc2626;
        }
        
        .cleanup-card.warning {
            border-top-color: #f59e0b;
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }
        
        .card-icon {
            font-size: 36px;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
        }
        
        .danger .card-icon {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .warning .card-icon {
            background: #fef3c7;
            color: #f59e0b;
        }
        
        .card-title {
            flex: 1;
        }
        
        .card-title h3 {
            margin: 0 0 5px 0;
            font-size: 20px;
            color: #1e293b;
        }
        
        .card-title p {
            margin: 0;
            font-size: 13px;
            color: #64748b;
        }
        
        /* Stats Box */
        .stats-box {
            background: #f8fafc;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .stats-box strong {
            color: #475569;
        }
        
        .stats-number {
            font-size: 24px;
            font-weight: bold;
            color: #dc2626;
        }
        
        /* Form Elements */
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #334155;
            font-size: 14px;
        }
        
        select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            background: white;
            cursor: pointer;
        }
        
        select:focus {
            outline: none;
            border-color: #dc2626;
        }
        
        /* Buttons */
        .btn-delete {
            width: 100%;
            padding: 14px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            font-size: 15px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s ease;
        }
        
        .btn-delete:hover {
            background: #b91c1c;
            transform: translateY(-2px);
            box-shadow: 0 8px 12px rgba(220, 38, 38, 0.3);
        }
        
        .btn-delete:active {
            transform: translateY(0);
        }
        
        .warning-text {
            background: #fef3c7;
            color: #92400e;
            padding: 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-top: 15px;
            border-left: 4px solid #f59e0b;
        }
        
        .warning-text i {
            margin-right: 8px;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="container">
    <div class="page-header">
        <h2><i class="fas fa-database"></i> Database Cleanup Center</h2>
        <p>⚠️ Danger Zone - Permanently delete files and records from the system</p>
    </div>
    
    <?php if($message): ?>
    <div class="alert alert-success">
        <?php echo $message; ?>
    </div>
    <?php endif; ?>
    
    <?php if($error): ?>
    <div class="alert alert-danger">
        <?php echo $error; ?>
    </div>
    <?php endif; ?>
    
    <div class="cleanup-grid">
        
        <!-- 0. EXPIRE OLD PENDING REQUESTS -->
        <div class="cleanup-card" style="border-top: 4px solid #f59e0b;">
            <div class="card-header">
                <div class="card-icon" style="background:#fef3c7;color:#d97706;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="card-title">
                    <h3>Expire Old Requests</h3>
                    <p>24h se purani Pending requests ko Expired mark karo</p>
                </div>
            </div>

            <?php
            // Count kitne expire honge abhi
            $exp_check = mysqli_query($conn,
                "SELECT COUNT(*) as c FROM gate_pass_requests 
                 WHERE status = 'Pending' AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
            );
            $exp_count = mysqli_fetch_assoc($exp_check)['c'] ?? 0;
            ?>
            <div class="stats-box">
                <strong>Expire Eligible:</strong>
                <span class="stats-number" style="color:#d97706;"><?= $exp_count ?></span>
            </div>

            <form method="POST" onsubmit="return confirm('Mark <?= $exp_count ?> pending request(s) as Expired?');">
                <button type="submit" name="expire_pending" class="btn-delete" style="background:#d97706;">
                    <i class="fas fa-hourglass-end"></i> Expire Now (24h+)
                </button>
            </form>

            <div class="warning-text">
                <i class="fas fa-info-circle"></i>
                Records delete nahi honge — sirf status Expired ho jaayega. Cron job automatically bhi karta hai yeh.
            </div>
        </div>
        
        <!-- 1. DELETE APPLICATIONS -->
        <div class="cleanup-card danger">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <div class="card-title">
                    <h3>Application Files</h3>
                    <p>Uploaded documents & images</p>
                </div>
            </div>
            
            <div class="stats-box">
                <strong>Total Files:</strong>
                <span class="stats-number"><?php echo $total_files; ?></span>
            </div>
            
            <form method="POST" onsubmit="return confirm('⚠️ Are you sure? This will DELETE ALL uploaded application files!');">
                <button type="submit" name="delete_applications" class="btn-delete">
                    <i class="fas fa-trash-alt"></i> Delete All Applications
                </button>
            </form>
            
            <div class="warning-text">
                <i class="fas fa-exclamation-triangle"></i>
                This will permanently delete all student application files from the /uploads folder.
            </div>
        </div>
        
        <!-- 2. DELETE BACKGROUNDS -->
        <div class="cleanup-card warning">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-image"></i>
                </div>
                <div class="card-title">
                    <h3>Background Images</h3>
                    <p>Login & dashboard backgrounds</p>
                </div>
            </div>
            
            <div class="stats-box">
                <strong>Total Backgrounds:</strong>
                <span class="stats-number" style="color: #f59e0b;"><?php echo $total_bg; ?></span>
            </div>
            
            <form method="POST" onsubmit="return confirm('⚠️ Delete all background images and reset to default?');">
                <button type="submit" name="delete_backgrounds" class="btn-delete" style="background: #f59e0b;">
                    <i class="fas fa-trash-alt"></i> Delete All Backgrounds
                </button>
            </form>
            
            <div class="warning-text">
                <i class="fas fa-exclamation-triangle"></i>
                System will reset to default backgrounds. Custom images will be deleted.
            </div>
        </div>
        
        <!-- 3. DELETE BY WEEKS -->
        <div class="cleanup-card danger">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="card-title">
                    <h3>Delete by Weeks</h3>
                    <p>Remove old movement records</p>
                </div>
            </div>
            
            <div class="stats-box">
                <strong>Total Records:</strong>
                <div style="text-align:right;">
                    <span class="stats-number"><?php echo $total_records; ?></span>
                    <div style="font-size:11px; color:#94a3b8; margin-top:2px;">Logs: <?php echo $total_logs; ?> &bull; Requests: <?php echo $total_requests; ?></div>
                </div>
            </div>
            
            <form method="POST" onsubmit="return confirm('⚠️ Delete selected week records permanently?');">
                <div class="form-group">
                    <label>Select Week Range (Days Ago)</label>
                    <select name="week_range" required>
                        <option value="">-- Choose Week --</option>
                        <option value="1-7">1-7 Days Old</option>
                        <option value="8-14">8-14 Days Old</option>
                        <option value="15-21">15-21 Days Old</option>
                        <option value="22-28">22-28 Days Old</option>
                        <option value="29+">29+ Days Old</option>
                    </select>
                </div>
                
                <button type="submit" name="delete_by_weeks" class="btn-delete">
                    <i class="fas fa-trash-alt"></i> Delete Selected Week
                </button>
            </form>
            
            <div class="warning-text">
                <i class="fas fa-exclamation-triangle"></i>
                Records in the selected time range will be permanently deleted.
            </div>
        </div>
        
        <!-- 4. DELETE BY MONTHS -->
        <div class="cleanup-card danger">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="card-title">
                    <h3>Delete by Months</h3>
                    <p>Remove old movement records</p>
                </div>
            </div>
            
            <div class="stats-box">
                <strong>Total Records:</strong>
                <div style="text-align:right;">
                    <span class="stats-number"><?php echo $total_records; ?></span>
                    <div style="font-size:11px; color:#94a3b8; margin-top:2px;">Logs: <?php echo $total_logs; ?> &bull; Requests: <?php echo $total_requests; ?></div>
                </div>
            </div>
            <form method="POST" onsubmit="return confirm('⚠️ Delete selected month records permanently?');">
                <div class="form-group">
                    <label>Select Month Range</label>
                    <select name="month_range" required>
                        <option value="">-- Choose Month --</option>
                        <option value="current">Current Month</option>
                        <option value="last">Last Month</option>
                        <option value="2-3">2-3 Months Ago</option>
                        <option value="4-6">4-6 Months Ago</option>
                        <option value="6+">6+ Months Ago</option>
                    </select>
                </div>
                
                <button type="submit" name="delete_by_months" class="btn-delete">
                    <i class="fas fa-trash-alt"></i> Delete Selected Month
                </button>
            </form>
            
            <div class="warning-text">
                <i class="fas fa-exclamation-triangle"></i>
                All records from the selected month range will be permanently deleted.
            </div>
        </div>
        
    </div>
</div>
<?php include 'staff-footer.php'; ?>
</body>
</html>
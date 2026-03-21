<?php
include 'security-check.php';
include 'db_connect.php';
require_once 'uppercase-sanitizer.php';

// Security check - Admin only
if (!isset($_SESSION['staff_user']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php"); 
    exit();
}

// Get current admin username
$admin_user = $_SESSION['staff_user'];

// FIX: Removed runtime CREATE TABLE blocks — all tables are defined in the schema.
// DDL must never run on every page request; it belongs in a one-time install/migration script.

// ============================================================
// INSERT DEFAULT DATA IF TABLES ARE EMPTY
// ============================================================

// Check and insert default pass types
$check_pass = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM pass_types");
$pass_count = mysqli_fetch_assoc($check_pass)['cnt'];
if ($pass_count == 0) {
    mysqli_query($conn, "INSERT INTO pass_types (pass_code, pass_name, description, display_order, created_by) VALUES
        ('EX', 'Extended Leave', 'Extended leave for multiple days', 1, 'System'),
        ('DP', 'Day Pass', 'Single day pass for local visits', 2, 'System'),
        ('FV', 'Faculty Visit', 'Visit with faculty member', 3, 'System')
    ");
}

// Check and insert default hostel blocks
$check_blocks = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM hostel_blocks");
$block_count = mysqli_fetch_assoc($check_blocks)['cnt'];
if ($block_count == 0) {
    mysqli_query($conn, "INSERT INTO hostel_blocks (hostel_type, block_code, block_name, display_order, created_by) VALUES
        ('Boys Hostel', 'A', 'Block A', 1, 'System'),
        ('Boys Hostel', 'B', 'Block B', 2, 'System'),
        ('Girls Hostel', 'A', 'Block A', 1, 'System'),
        ('Girls Hostel', 'B', 'Block B', 2, 'System')
    ");
}

// ============================================================
// HANDLE FORM SUBMISSIONS
// ============================================================

$success_msg = '';
$error_msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ADD CLASS
    if (!empty($_POST['class_name'])) {
        // FIX: Prepared statement
        $class_name = trim($_POST['class_name']);
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO classes (class_name) VALUES (?)");
        mysqli_stmt_bind_param($stmt, 's', $class_name);
        $result = mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        if ($result && $affected > 0) {
            $success_msg = "Class '$class_name' added successfully!";
        } elseif ($affected == 0) {
            $error_msg = "Class '$class_name' already exists!";
        }
    }
    
    // ADD DISTRICT
    if (!empty($_POST['dist_name'])) {
        // FIX: Prepared statement
        $dist_name = trim($_POST['dist_name']);
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO districts (dist_name) VALUES (?)");
        mysqli_stmt_bind_param($stmt, 's', $dist_name);
        $result = mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        if ($result && $affected > 0) {
            $success_msg = "District '$dist_name' added successfully!";
        } elseif ($affected == 0) {
            $error_msg = "District '$dist_name' already exists!";
        }
    }
    
    // ADD PASS TYPE
    if (!empty($_POST['pass_code']) && !empty($_POST['pass_name'])) {
        // FIX: Prepared statements throughout
        $pass_code         = strtoupper(trim($_POST['pass_code']));
        $pass_name         = trim($_POST['pass_name']);
        $pass_desc         = trim($_POST['pass_description'] ?? '');
        $max_days          = !empty($_POST['max_duration_days']) ? intval($_POST['max_duration_days']) : null;
        $requires_approval = isset($_POST['requires_approval']) ? 1 : 0;

        $order_res  = mysqli_query($conn, "SELECT COALESCE(MAX(display_order), 0) + 1 as next_order FROM pass_types");
        $next_order = (int)mysqli_fetch_assoc($order_res)['next_order'];

        $stmt = mysqli_prepare($conn, "INSERT INTO pass_types (pass_code, pass_name, description, requires_approval, max_duration_days, display_order, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sssiiis', $pass_code, $pass_name, $pass_desc, $requires_approval, $max_days, $next_order, $admin_user);
        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "Pass type '$pass_name' ($pass_code) added successfully!";
        } else {
            $error_msg = "Error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
    
    // ADD HOSTEL BLOCK
    if (!empty($_POST['hostel_type']) && !empty($_POST['block_code']) && !empty($_POST['block_name'])) {
        // FIX: Prepared statements throughout
        $hostel_type  = trim($_POST['hostel_type']);
        $block_code   = strtoupper(trim($_POST['block_code']));
        $block_name   = trim($_POST['block_name']);
        $capacity     = !empty($_POST['capacity']) ? intval($_POST['capacity']) : null;
        $warden_name  = trim($_POST['warden_name']  ?? '');
        $warden_phone = trim($_POST['warden_phone'] ?? '');

        $order_stmt = mysqli_prepare($conn, "SELECT COALESCE(MAX(display_order), 0) + 1 as next_order FROM hostel_blocks WHERE hostel_type = ?");
        mysqli_stmt_bind_param($order_stmt, 's', $hostel_type);
        mysqli_stmt_execute($order_stmt);
        $next_order = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($order_stmt))['next_order'];
        mysqli_stmt_close($order_stmt);

        $stmt = mysqli_prepare($conn, "INSERT INTO hostel_blocks (hostel_type, block_code, block_name, capacity, warden_name, warden_phone, display_order, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sssissis', $hostel_type, $block_code, $block_name, $capacity, $warden_name, $warden_phone, $next_order, $admin_user);
        if (mysqli_stmt_execute($stmt)) {
            $success_msg = "Block '$block_name' for $hostel_type added successfully!";
        } else {
            $error_msg = "Error: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    }
}

// ============================================================
// HANDLE DELETIONS
// ============================================================

if (isset($_GET['del']) && isset($_GET['type']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $type = $_GET['type'];
    
    // Delete based on type — FIX: All use prepared statements
    if ($type == 'class') {
        $stmt = mysqli_prepare($conn, "DELETE FROM classes WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success_msg = "Class deleted successfully!";
    }
    elseif ($type == 'dist') {
        $check = executeQuery($conn, "SELECT COUNT(*) as cnt FROM extended_logs WHERE district = (SELECT dist_name FROM districts WHERE id = ?) AND status = 'Out'", 'i', [$id]);
        $in_use = (int)mysqli_fetch_assoc($check)['cnt'];
        if ($in_use > 0) {
            $error_msg = "Cannot delete! $in_use student(s) currently out to this district.";
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM districts WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $success_msg = "District deleted successfully!";
        }
    }
    elseif ($type == 'pass') {
        $check = executeQuery($conn, "SELECT COUNT(*) as cnt FROM extended_logs WHERE pass_type = (SELECT pass_code FROM pass_types WHERE id = ?)", 'i', [$id]);
        $in_use = (int)mysqli_fetch_assoc($check)['cnt'];
        if ($in_use > 0) {
            $error_msg = "Cannot delete! $in_use record(s) exist with this pass type.";
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM pass_types WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $success_msg = "Pass type deleted successfully!";
        }
    }
    elseif ($type == 'block') {
        $block_res  = executeQuery($conn, "SELECT hostel_type, block_name FROM hostel_blocks WHERE id = ?", 'i', [$id]);
        $block_info = mysqli_fetch_assoc($block_res);
        $usage = executeQuery($conn, "SELECT COUNT(*) as cnt FROM extended_logs WHERE hostel_type = ? AND block_name = ? AND status = 'Out'", 'ss', [$block_info['hostel_type'], $block_info['block_name']]);
        $in_use = (int)mysqli_fetch_assoc($usage)['cnt'];
        if ($in_use > 0) {
            $error_msg = "Cannot delete! $in_use student(s) currently out from this block.";
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM hostel_blocks WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $success_msg = "Hostel block deleted successfully!";
        }
    }
    
    // Redirect to clear URL
    header("Location: admin-masters.php" . ($success_msg ? "?success=1" : "?error=1"));
    exit();
}

// Show messages from redirect
if (isset($_GET['success'])) $success_msg = "Operation completed successfully!";
if (isset($_GET['error'])) $error_msg = "Operation failed!";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Data Management | Admin</title>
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
        body { background: #f0fdf4; padding: 20px; }
        
        .main-content { margin-left: 250px; padding: 20px; }
        
        /* Page header */
        .page-header {
            background: linear-gradient(135deg, #14532d 0%, #166534 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .page-header h2 {
            font-size: 28px;
            margin-bottom: 8px;
        }
        
        .page-header p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        /* Alert messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }
        
        /* Grid layout */
        .wrapper { 
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        
        /* Card styling */
        .card-box { 
            background: white; 
            padding: 25px; 
            border-radius: 12px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .card-box:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
        }
        
        .card-box h3 { 
            color: #166534;
            font-size: 20px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #dcfce7;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card-box h3 i {
            color: #16a34a;
            font-size: 22px;
        }
        
        /* Form styling */
        .add-form { 
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #475569;
            font-size: 13px;
            font-weight: 600;
        }
        
        input, select, textarea { 
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #16a34a;
            box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
        }
        
        textarea {
            resize: vertical;
            min-height: 60px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        
        button { 
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #16a34a 0%, #166534 100%);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3);
        }
        
        /* List styling */
        .data-list { 
            list-style: none;
            padding: 0;
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        
        .data-list li { 
            background: #f0fdf4;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            transition: background 0.2s;
        }
        
        .data-list li:last-child {
            border-bottom: none;
        }
        
        .data-list li:hover {
            background: #dcfce7;
        }
        
        .item-info {
            flex: 1;
        }
        
        .item-info strong {
            color: #1e293b;
            display: block;
            margin-bottom: 3px;
        }
        
        .item-info small {
            color: #64748b;
            font-size: 12px;
        }
        
        .usage-badge {
            background: #fef3c7;
            color: #92400e;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-right: 10px;
        }
        
        .del-btn { 
            color: #ef4444;
            cursor: pointer;
            padding: 6px 10px;
            border-radius: 4px;
            transition: all 0.2s;
        }
        
        .del-btn:hover {
            background: #fee2e2;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #94a3b8;
        }
        
        .empty-state i {
            font-size: 40px;
            margin-bottom: 10px;
            opacity: 0.5;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-content { margin-left: 0; }
            .wrapper { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
    <?php include 'sidebar.php'; ?>
    
    <div class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <h2><i class="fas fa-database"></i> Master Data Management</h2>
            <p>Manage classes, districts, pass types, and hostel blocks</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success_msg): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $success_msg; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error_msg): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $error_msg; ?>
        </div>
        <?php endif; ?>
        
        <!-- Cards Grid -->
        <div class="wrapper">
            
            <!-- CLASSES CARD -->
            <div class="card-box">
                <h3><i class="fas fa-graduation-cap"></i> Classes / Programs</h3>
                <form method="POST" class="add-form">
                    <div class="form-group">
                        <label>Class Name</label>
                        <input type="text" name="class_name" placeholder="e.g., BCA, M.Sc Physics" required>
                    </div>
                    <button type="submit">
                        <i class="fas fa-plus-circle"></i> Add Class
                    </button>
                </form>
                <ul class="data-list">
                    <?php 
                    $classes = mysqli_query($conn, "SELECT * FROM classes ORDER BY class_name");
                    if (mysqli_num_rows($classes) == 0): 
                    ?>
                        <li class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No classes added yet</p>
                        </li>
                    <?php else: ?>
                        <?php while($class = mysqli_fetch_assoc($classes)): ?>
                        <li>
                            <div class="item-info">
                                <strong><?php echo htmlspecialchars($class['class_name']); ?></strong>
                            </div>
                            <a href="?del=1&type=class&id=<?php echo $class['id']; ?>" 
                               class="del-btn" 
                               onclick="return confirm('Delete this class?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </li>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- DISTRICTS CARD -->
            <div class="card-box">
                <h3><i class="fas fa-map-marker-alt"></i> Districts</h3>
                <form method="POST" class="add-form">
                    <div class="form-group">
                        <label>District Name</label>
                        <input type="text" name="dist_name" placeholder="e.g., Khordha, Cuttack" required>
                    </div>
                    <button type="submit">
                        <i class="fas fa-plus-circle"></i> Add District
                    </button>
                </form>
                <ul class="data-list">
                    <?php 
                    $districts = mysqli_query($conn, "SELECT d.*, 
                                                      (SELECT COUNT(*) FROM extended_logs WHERE district = d.dist_name AND status='Out') as in_use
                                                      FROM districts d ORDER BY dist_name");
                    if (mysqli_num_rows($districts) == 0): 
                    ?>
                        <li class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No districts added yet</p>
                        </li>
                    <?php else: ?>
                        <?php while($dist = mysqli_fetch_assoc($districts)): ?>
                        <li>
                            <div class="item-info">
                                <strong><?php echo htmlspecialchars($dist['dist_name']); ?></strong>
                                <?php if ($dist['in_use'] > 0): ?>
                                <small><?php echo $dist['in_use']; ?> student(s) currently out</small>
                                <?php endif; ?>
                            </div>
                            <a href="?del=1&type=dist&id=<?php echo $dist['id']; ?>" 
                               class="del-btn" 
                               onclick="return confirm('Delete this district?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </li>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- PASS TYPES CARD -->
            <div class="card-box">
                <h3><i class="fas fa-id-card"></i> Pass Types</h3>
                <form method="POST" class="add-form">
                    <div class="form-group">
                        <label>Pass Code (2-10 chars)</label>
                        <input type="text" name="pass_code" placeholder="e.g., ML, OD" maxlength="10" required>
                    </div>
                    <div class="form-group">
                        <label>Pass Name</label>
                        <input type="text" name="pass_name" placeholder="e.g., Medical Leave" required>
                    </div>
                    <div class="form-group">
                        <label>Description (Optional)</label>
                        <textarea name="pass_description" placeholder="Brief description..."></textarea>
                    </div>
                    <div class="form-group">
                        <label>Max Duration (Days, Optional)</label>
                        <input type="number" name="max_duration_days" placeholder="Leave blank for unlimited" min="1">
                    </div>
                    <div class="checkbox-group">
                        <input type="checkbox" name="requires_approval" id="requires_approval" checked>
                        <label for="requires_approval" style="margin: 0;">Requires Approval</label>
                    </div>
                    <button type="submit">
                        <i class="fas fa-plus-circle"></i> Add Pass Type
                    </button>
                </form>
                <ul class="data-list">
                    <?php 
                    // Added 'COLLATE' to force them to match during this specific query
                   $pass_types = mysqli_query($conn, "SELECT pt.*, 
                  (SELECT COUNT(*) FROM extended_logs WHERE pass_type COLLATE utf8mb4_unicode_ci = pt.pass_code) as usage_count
                   FROM pass_types pt 
                    ORDER BY display_order, pass_name");
                    if (mysqli_num_rows($pass_types) == 0): 
                    ?>
                        <li class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No pass types added yet</p>
                        </li>
                    <?php else: ?>
                        <?php while($pass = mysqli_fetch_assoc($pass_types)): ?>
                        <li>
                            <div class="item-info">
                                <strong><?php echo htmlspecialchars($pass['pass_name']); ?> (<?php echo $pass['pass_code']; ?>)</strong>
                                <small>
                                    <?php 
                                    $details = [];
                                    if ($pass['max_duration_days']) $details[] = "Max: {$pass['max_duration_days']} days";
                                    if (!$pass['requires_approval']) $details[] = "Auto-approved";
                                    if ($pass['usage_count'] > 0) $details[] = "{$pass['usage_count']} records";
                                    echo implode(' | ', $details);
                                    ?>
                                </small>
                            </div>
                            <a href="?del=1&type=pass&id=<?php echo $pass['id']; ?>" 
                               class="del-btn" 
                               onclick="return confirm('Delete this pass type?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </li>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- HOSTEL BLOCKS CARD -->
            <div class="card-box">
                <h3><i class="fas fa-building"></i> Hostel Blocks</h3>
                <form method="POST" class="add-form">
                    <div class="form-group">
                        <label>Hostel Type</label>
                        <select name="hostel_type" required>
                            <option value="">Select Hostel</option>
                            <option value="Boys Hostel">Boys Hostel</option>
                            <option value="Girls Hostel">Girls Hostel</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Block Code (1-2 chars)</label>
                        <input type="text" name="block_code" placeholder="e.g., A, B, C" maxlength="10" required>
                    </div>
                    <div class="form-group">
                        <label>Block Name</label>
                        <input type="text" name="block_name" placeholder="e.g., Block A" required>
                    </div>
                    <div class="form-group">
                        <label>Capacity (Optional)</label>
                        <input type="number" name="capacity" placeholder="Total beds" min="1">
                    </div>
                    <div class="form-group">
                        <label>Warden Name (Optional)</label>
                        <input type="text" name="warden_name" placeholder="Warden name">
                    </div>
                    <div class="form-group">
                        <label>Warden Phone (Optional)</label>
                        <input type="text" name="warden_phone" placeholder="Phone number" maxlength="15">
                    </div>
                    <button type="submit">
                        <i class="fas fa-plus-circle"></i> Add Block
                    </button>
                </form>
                <ul class="data-list">
                    <?php 
                    $blocks = mysqli_query($conn, "SELECT hb.*, 
                                                   (SELECT COUNT(*) FROM extended_logs el
                                                    WHERE el.block_name COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', hb.block_name, '%') 
                                                    AND el.status='Out') as students_out
                                                   FROM hostel_blocks hb 
                                                   ORDER BY hb.hostel_type, hb.display_order, hb.block_name");
                    if (mysqli_num_rows($blocks) == 0): 
                    ?>
                        <li class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>No blocks added yet</p>
                        </li>
                    <?php else: ?>
                        <?php while($block = mysqli_fetch_assoc($blocks)): ?>
                        <li>
                            <div class="item-info">
                                <strong><?php echo htmlspecialchars($block['hostel_type']); ?> - <?php echo htmlspecialchars($block['block_name']); ?></strong>
                                <small>
                                    <?php 
                                    $info = [];
                                    if ($block['capacity']) $info[] = "Capacity: {$block['capacity']}";
                                    if ($block['warden_name']) $info[] = "Warden: {$block['warden_name']}";
                                    if ($block['students_out'] > 0) $info[] = "{$block['students_out']} out now";
                                    echo implode(' | ', $info);
                                    ?>
                                </small>
                            </div>
                            <a href="?del=1&type=block&id=<?php echo $block['id']; ?>" 
                               class="del-btn" 
                               onclick="return confirm('Delete this block?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </li>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </ul>
            </div>

        </div>
    </div>
<?php include 'staff-footer.php'; ?>
</body>
</html>
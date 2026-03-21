<?php
/**
 * ADMIN PAGE: Manual Trigger for Auto-Delete
 * 
 * Purpose: Test and manually run the auto-delete script from browser
 * Access: Admin only
 */

session_start();
require_once 'db_connect.php';
include 'lang-switcher.php';

// Security Check - Only Admin can access
if (!isset($_SESSION['staff_user']) || $_SESSION['role'] != 'Admin') {
    header("Location: staff-options.php");
    exit();
}

$message = "";
$error = "";
$deleted_requests = [];

// Manual trigger
if (isset($_POST['trigger_cleanup'])) {
    $cutoff_hours = intval($_POST['cutoff_hours'] ?? 24);
    $cutoff_time = date('Y-m-d H:i:s', strtotime("-$cutoff_hours hours"));
    
    // Find old pending requests
    $find_query = "SELECT id, request_serial, student_name, roll_no, created_at 
                   FROM gate_pass_requests 
                   WHERE status = 'Pending' 
                   AND created_at < '$cutoff_time'";
    
    $result = mysqli_query($conn, $find_query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $age_seconds = strtotime('now') - strtotime($row['created_at']);
            $age_hours = round($age_seconds / 3600, 1);
            
            $deleted_requests[] = [
                'serial' => $row['request_serial'],
                'name' => $row['student_name'],
                'roll' => $row['roll_no'],
                'age' => $age_hours
            ];
            
            // Delete request
            mysqli_query($conn, "DELETE FROM gate_pass_requests WHERE id = " . $row['id']);
            
            // Log activity
            mysqli_query($conn, "INSERT INTO activity_logs (user, action, ip_address) 
                                VALUES ('{$_SESSION['staff_user']}', 'Manually deleted expired request: {$row['request_serial']}', '{$_SERVER['REMOTE_ADDR']}')");
        }
        
        $count = count($deleted_requests);
        $message = "✅ Successfully deleted $count old pending request(s)!";
    } else {
        $message = "ℹ️ No old pending requests found. System is clean.";
    }
}

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total_pending,
    COUNT(CASE WHEN created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 END) as old_24h,
    COUNT(CASE WHEN created_at < DATE_SUB(NOW(), INTERVAL 48 HOUR) THEN 1 END) as old_48h,
    COUNT(CASE WHEN created_at < DATE_SUB(NOW(), INTERVAL 72 HOUR) THEN 1 END) as old_72h
    FROM gate_pass_requests 
    WHERE status = 'Pending'";
$stats = mysqli_fetch_assoc(mysqli_query($conn, $stats_query));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto-Delete Old Requests - Admin Panel</title>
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .content {
            padding: 30px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-card .number {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-card .label {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .section h3 {
            margin-bottom: 15px;
            color: #2c3e50;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        select, input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .deleted-list {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .deleted-item {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .deleted-item:last-child {
            border-bottom: none;
        }
        
        .deleted-item .info {
            flex: 1;
        }
        
        .deleted-item .age {
            background: #ffc107;
            color: #000;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196f3;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-trash-alt"></i> Auto-Delete Old Requests</h1>
            <p>Manually trigger cleanup for pending requests older than specified hours</p>
        </div>
        
        <div class="content">
            <?php if ($message): ?>
                <div class="alert <?php echo strpos($message, '✅') !== false ? 'alert-success' : 'alert-info'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- Statistics -->
            <h2 style="margin-bottom: 20px;">Current Statistics</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="number"><?php echo $stats['total_pending']; ?></div>
                    <div class="label">Total Pending</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $stats['old_24h']; ?></div>
                    <div class="label">Older than 24h</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $stats['old_48h']; ?></div>
                    <div class="label">Older than 48h</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $stats['old_72h']; ?></div>
                    <div class="label">Older than 72h</div>
                </div>
            </div>
            
            <!-- Info Box -->
            <div class="info-box">
                <strong><i class="fas fa-info-circle"></i> How Auto-Delete Works:</strong><br>
                • Pending requests older than specified hours will be permanently deleted<br>
                • Approved/Rejected requests are NOT affected<br>
                • Deletion is logged in activity_logs table<br>
                • This can be automated via cron job (see setup guide)
            </div>
            
            <!-- Manual Trigger Form -->
            <div class="section">
                <h3><i class="fas fa-hand-pointer"></i> Manual Cleanup Trigger</h3>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Delete Pending Requests Older Than:</label>
                        <select name="cutoff_hours">
                            <option value="24">24 Hours (1 day)</option>
                            <option value="48">48 Hours (2 days)</option>
                            <option value="72">72 Hours (3 days)</option>
                            <option value="168">168 Hours (1 week)</option>
                        </select>
                    </div>
                    
                    <div class="warning-box">
                        <strong><i class="fas fa-exclamation-triangle"></i> Warning:</strong> 
                        This action cannot be undone. Make sure you want to delete old pending requests.
                    </div>
                    
                    <button type="submit" name="trigger_cleanup" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Delete Old Requests Now
                    </button>
                    
                    <a href="admin-options.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Admin Panel
                    </a>
                </form>
            </div>
            
            <!-- Deleted Requests List -->
            <?php if (!empty($deleted_requests)): ?>
                <div class="section">
                    <h3><i class="fas fa-list"></i> Deleted Requests (<?php echo count($deleted_requests); ?>)</h3>
                    <div class="deleted-list">
                        <?php foreach ($deleted_requests as $req): ?>
                            <div class="deleted-item">
                                <div class="info">
                                    <strong>#<?php echo $req['serial']; ?></strong> - 
                                    <?php echo $req['name']; ?> (<?php echo $req['roll']; ?>)
                                </div>
                                <div class="age"><?php echo $req['age']; ?>h old</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Cron Setup Guide -->
            <div class="section">
                <h3><i class="fas fa-cog"></i> Automated Cron Setup (For Server)</h3>
                <p style="margin-bottom: 15px;">To run auto-delete automatically every hour, add this to your crontab:</p>
                <pre style="background: #2c3e50; color: #fff; padding: 15px; border-radius: 5px; overflow-x: auto;">0 * * * * /usr/bin/php <?php echo __DIR__; ?>/auto-delete-old-requests.php</pre>
                <p style="margin-top: 10px; color: #666; font-size: 14px;">
                    <strong>Note:</strong> Edit crontab using: <code style="background: #f8f9fa; padding: 2px 6px; border-radius: 3px;">crontab -e</code>
                </p>
            </div>
        </div>
    </div>
    <?php include 'staff-footer.php'; ?>
</body>
</html>
<?php closeConnection($conn); ?>

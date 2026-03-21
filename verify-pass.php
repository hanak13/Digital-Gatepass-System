<?php
include 'db_connect.php';

// Get serial from URL
$serial = isset($_GET['sl']) ? mysqli_real_escape_string($conn, $_GET['sl']) : '';

if (!$serial) {
    die("Invalid scan! No serial number provided.");
}

// Fetch gatepass details
$query = "SELECT * FROM extended_logs WHERE serial_no = '$serial' LIMIT 1";
$result = mysqli_query($conn, $query);
$pass = mysqli_fetch_assoc($result);

if (!$pass) {
    $error_msg = "Gatepass not found! Serial: " . htmlspecialchars($serial);
}

// Pass type labels
$pass_labels = ['DP' => 'Day Pass', 'EX' => 'Extended Pass', 'FV' => 'Faculty Visit'];
$pass_label = $pass_labels[$pass['pass_type']] ?? $pass['pass_type'];

// Expected return
$expected = '';
if ($pass && $pass['pass_type'] === 'DP') {
    $expected = date('d-M-Y', strtotime($pass['out_date'])) . ' — 08:59 PM';
} elseif ($pass && $pass['pass_type'] === 'EX' && !empty($pass['expected_return_date'])) {
    $expected = date('d-M-Y', strtotime($pass['expected_return_date'])) . ' — 09:59 PM';
} elseif ($pass && $pass['pass_type'] === 'FV') {
    $expected = date('d-M-Y', strtotime($pass['out_date'])) . ' (Same Day)';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gate Pass Verification</title>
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

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #0d9488, #0891b2);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .verify-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #166534, #15803d);
            color: white;
            padding: 20px;
            text-align: center;
        }
        .header h2 {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        .header p {
            font-size: 12px;
            opacity: 0.9;
        }

        .status-banner {
            padding: 14px 20px;
            text-align: center;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .status-out      { background: #fef2f2; color: #dc2626; border-bottom: 2px solid #dc2626; }
        .status-returned { background: #f0fdf4; color: #15803d; border-bottom: 2px solid #15803d; }
        .status-error    { background: #fef2f2; color: #dc2626; }

        .content {
            padding: 24px;
        }

        .pass-type {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .info-grid {
            display: grid;
            gap: 12px;
        }
        .info-row {
            display: flex;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 10px;
        }
        .info-label {
            font-weight: 700;
            color: #64748b;
            width: 140px;
            font-size: 13px;
        }
        .info-value {
            color: #1e293b;
            font-size: 13px;
            font-weight: 600;
            flex: 1;
        }
        .info-value.highlight {
            color: #dc2626;
            font-weight: 700;
        }

        .footer {
            background: #f9fafb;
            padding: 16px 24px;
            text-align: center;
            font-size: 11px;
            color: #6b7280;
        }
        .footer-actions {
            margin-top: 12px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: #166534; color: white; }
        .btn-secondary { background: #e5e7eb; color: #374151; }

        .error-box {
            padding: 40px 20px;
            text-align: center;
        }
        .error-box i {
            font-size: 50px;
            color: #dc2626;
            margin-bottom: 16px;
        }
        .error-box h3 {
            color: #1e293b;
            margin-bottom: 8px;
        }
        .error-box p {
            color: #64748b;
            font-size: 13px;
        }
    </style>
</head>
<body>

<div class="verify-card">
    <div class="header">
        <h2>🎓 YOUR UNIVERSITY</h2>
        <p>Gate Pass Verification System</p>
    </div>

    <?php if (isset($error_msg)): ?>
        <!-- Error -->
        <div class="status-banner status-error">
            ⚠️ VERIFICATION FAILED
        </div>
        <div class="error-box">
            <i class="fas fa-exclamation-triangle"></i>
            <h3>Gate Pass Not Found</h3>
            <p><?= htmlspecialchars($error_msg) ?></p>
        </div>
    <?php else: ?>
        <!-- Valid Pass -->
        <div class="status-banner <?= $pass['status'] === 'Returned' ? 'status-returned' : 'status-out' ?>">
            <?= $pass['status'] === 'Returned' ? '✅ RETURNED' : '🔴 CURRENTLY OUT' ?>
        </div>

        <div class="content">
            <div class="pass-type"><?= htmlspecialchars($pass_label) ?></div>
            
            <div class="info-grid">
                <div class="info-row">
                    <div class="info-label">Serial No</div>
                    <div class="info-value" style="font-family:monospace;"><?= htmlspecialchars($pass['serial_no']) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Name</div>
                    <div class="info-value"><?= htmlspecialchars($pass['student_name']) ?></div>
                </div>

                <?php if ($pass['pass_type'] !== 'FV'): ?>
                <div class="info-row">
                    <div class="info-label">Roll No</div>
                    <div class="info-value"><?= htmlspecialchars($pass['roll_no'] ?: '-') ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Class</div>
                    <div class="info-value"><?= htmlspecialchars($pass['class_name'] ?: '-') ?></div>
                </div>
                <?php endif; ?>

                <div class="info-row">
                    <div class="info-label">Hostel</div>
                    <div class="info-value"><?= htmlspecialchars($pass['hostel_type']) ?> — <?= htmlspecialchars($pass['block_name']) ?></div>
                </div>

                <div class="info-row">
                    <div class="info-label">Out Date</div>
                    <div class="info-value"><?= date('d-M-Y', strtotime($pass['out_date'])) ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Exit Time</div>
                    <div class="info-value"><?= date('h:i A', strtotime($pass['out_time'])) ?></div>
                </div>

                <?php if (!empty($expected)): ?>
                <div class="info-row">
                    <div class="info-label">Expected Return</div>
                    <div class="info-value highlight"><?= htmlspecialchars($expected) ?></div>
                </div>
                <?php endif; ?>

                <div class="info-row">
                    <div class="info-label">Return Time</div>
                    <div class="info-value <?= $pass['in_time'] ? '' : 'highlight' ?>">
                        <?= $pass['in_time'] ? date('h:i A', strtotime($pass['in_time'])) : '— Pending' ?>
                    </div>
                </div>

                <?php if ($pass['pass_type'] !== 'FV'): ?>
                <div class="info-row">
                    <div class="info-label">Parent Phone</div>
                    <div class="info-value"><?= htmlspecialchars($pass['parent_phone'] ?: '-') ?></div>
                </div>
                <?php endif; ?>

                <div class="info-row">
                    <div class="info-label">Supervisor</div>
                    <div class="info-value"><?= htmlspecialchars($pass['supervisor_name'] ?: '-') ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="footer">
        Verified on <?= date('d-M-Y h:i A') ?><br>
        Hostel Management System
        
        <div class="footer-actions">
            <button class="btn btn-secondary" onclick="window.history.back()">
                <i class="fas fa-arrow-left"></i> Back
            </button>
            <button class="btn btn-primary" onclick="window.location.reload()">
                <i class="fas fa-sync"></i> Refresh
            </button>
        </div>
    </div>
</div>
</body>
</html>
<?php mysqli_close($conn); ?>

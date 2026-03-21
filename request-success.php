<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Agar success session nahi hai toh wapas form pe
if (!isset($_SESSION['success_request'])) {
    header('Location: student-request-gatepass.php');
    exit();
}

$data = $_SESSION['success_request'];

// Clear session — show only once
unset($_SESSION['success_request']);

$pass_labels = [
    'DP' => 'Day Pass',
    'EX' => 'Extended Pass',
    'FV' => 'Family Visit',
];
$pass_label = $pass_labels[$data['pass_type']] ?? $data['pass_type'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Submitted | Hostel Management System</title>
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
        body { background: #f0fdf4; min-height: 100vh; display: flex; flex-direction: column; }

        .success-container {
            max-width: 600px; margin: 50px auto; padding: 20px;
        }

        .success-card {
            background: white; border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 40px; text-align: center;
            border-top: 6px solid #16a34a;
        }

        .success-icon {
            width: 80px; height: 80px;
            background: #dcfce7; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
        }
        .success-icon i { font-size: 40px; color: #16a34a; }

        h1 { color: #166534; font-size: 26px; margin-bottom: 8px; }
        .subtitle { color: #64748b; margin-bottom: 30px; font-size: 15px; }

        .serial-box {
            background: #f0fdf4; border: 2px dashed #16a34a;
            border-radius: 10px; padding: 20px; margin-bottom: 25px;
        }
        .serial-label { font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; }
        .serial-number {
            font-size: 28px; font-weight: 800;
            color: #16a34a; font-family: 'Courier New', monospace;
            margin: 5px 0;
        }
        .serial-hint { font-size: 11px; color: #94a3b8; }

        .details-table {
            width: 100%; border-collapse: collapse;
            text-align: left; margin-bottom: 25px;
        }
        .details-table tr td {
            padding: 10px 12px; font-size: 14px;
            border-bottom: 1px solid #f1f5f9;
        }
        .details-table tr td:first-child {
            color: #64748b; font-weight: 600; width: 45%;
        }
        .details-table tr td:last-child { color: #1e293b; }

        .status-badge {
            display: inline-block;
            background: #fef3c7; color: #92400e;
            padding: 4px 12px; border-radius: 20px;
            font-size: 13px; font-weight: 600;
        }

        .info-box {
            background: #eff6ff; border: 1px solid #93c5fd;
            border-radius: 8px; padding: 15px;
            font-size: 13px; color: #1e40af;
            margin-bottom: 25px; text-align: left;
        }
        .info-box i { margin-right: 5px; }

        .btn-new {
            display: inline-block;
            background: #1d4ed8; color: white;
            padding: 13px 30px; border-radius: 8px;
            text-decoration: none; font-weight: 600;
            transition: background 0.2s;
        }
        .btn-new:hover { background: #1e40af; }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>

<div class="success-container">
    <div class="success-card">
        
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>

        <h1>Request Successfully Submitted!</h1>
        <p class="subtitle">Aapki gate pass request staff ke paas pending hai. Wait karein.</p>

        <!-- Serial Number Box -->
        <div class="serial-box">
            <div class="serial-label">Aapka Request Number</div>
            <div class="serial-number"><?php echo htmlspecialchars($data['request_serial']); ?></div>
            <div class="serial-hint">Yeh number yaad rakhein — status check karne ke kaam aayega</div>
        </div>

        <!-- Details Table -->
        <table class="details-table">
            <tr>
                <td>Student Name</td>
                <td><?php echo htmlspecialchars($data['student_name']); ?></td>
            </tr>
            <tr>
                <td>Pass Type</td>
                <td><?php echo htmlspecialchars($pass_label); ?></td>
            </tr>
            <tr>
                <td>Hostel / Block</td>
                <td><?php echo htmlspecialchars($data['hostel_type'] . ' — ' . $data['block_name']); ?></td>
            </tr>
            <tr>
                <td>District / Going To</td>
                <td><?php echo htmlspecialchars($data['district']); ?></td>
            </tr>
            <tr>
                <td>Reason</td>
                <td><?php echo htmlspecialchars($data['reason']); ?></td>
            </tr>
            <?php if (!empty($data['return_date'])): ?>
            <tr>
                <td>Expected Return</td>
                <td><?php echo date('d M Y', strtotime($data['return_date'])); ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td>Submitted At</td>
                <td><?php echo htmlspecialchars($data['submitted_at']); ?></td>
            </tr>
            <tr>
                <td>Status</td>
                <td><span class="status-badge">⏳ Pending</span></td>
            </tr>
        </table>

        <!-- Info Box -->
        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <strong>Next Steps:</strong><br>
            Staff aapki request review karenge aur approve/reject karenge.
            Approval ke baad aapko gate pass issue hoga. Request Serial Number
            <strong><?php echo htmlspecialchars($data['request_serial']); ?></strong> apne paas rakhein.
        </div>

        <a href="student-request-gatepass.php" class="btn-new">
            <i class="fas fa-plus"></i> Naya Request Submit Karein
        </a>
    </div>
</div>

</body>
</html>

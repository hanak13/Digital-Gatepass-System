<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['return_success'])) {
    header('Location: manual-return-entry.php');
    exit();
}

$d = $_SESSION['return_success'];
unset($_SESSION['return_success']);

$pass_labels = ['DP' => 'Day Pass', 'EX' => 'Extended Pass', 'FV' => 'Faculty Visit'];
$pass_label  = $pass_labels[$d['pass_type']] ?? $d['pass_type'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Confirmed</title>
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
        body { background: #f0fdf4; min-height: 100vh; }
        .container { max-width: 500px; margin: 60px auto; padding: 20px; }
        .card {
            background: white; border-radius: 14px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            padding: 35px; text-align: center;
            border-top: 6px solid #16a34a;
        }
        .icon { font-size: 55px; color: #16a34a; margin-bottom: 15px; }
        h2 { color: #166534; margin-bottom: 6px; }
        .sub { color: #64748b; font-size: 14px; margin-bottom: 25px; }
        table { width: 100%; border-collapse: collapse; text-align: left; margin-bottom: 25px; }
        td { padding: 10px 12px; font-size: 14px; border-bottom: 1px solid #f1f5f9; }
        td:first-child { color: #64748b; font-weight: 600; width: 45%; }
        .returned-badge {
            background: #dcfce7; color: #166534;
            padding: 5px 15px; border-radius: 20px;
            font-weight: 700; font-size: 14px;
        }
        .btn {
            display: inline-block; padding: 12px 25px;
            background: #003366; color: white;
            border-radius: 7px; text-decoration: none;
            font-weight: 600; margin: 5px;
        }
        .btn-green { background: #16a34a; }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>

<div class="container">
    <div class="card">
        <div class="icon"><i class="fas fa-check-circle"></i></div>
        <h2>Return Recorded!</h2>
        <p class="sub"><?php echo htmlspecialchars($d['student_name']); ?> successfully marked as returned.</p>

        <table>
            <tr><td>Serial No</td><td><strong><?php echo htmlspecialchars($d['serial_no']); ?></strong></td></tr>
            <tr><td>Student Name</td><td><?php echo htmlspecialchars($d['student_name']); ?></td></tr>
            <tr><td>Roll No</td><td><?php echo htmlspecialchars($d['roll_no']); ?></td></tr>
            <tr><td>Pass Type</td><td><?php echo htmlspecialchars($pass_label); ?></td></tr>
            <tr><td>Out Date/Time</td><td><?php echo date('d M Y', strtotime($d['out_date'])) . ' at ' . substr($d['out_time'], 0, 5); ?></td></tr>
            <tr><td>Return Date/Time</td><td><?php echo date('d M Y', strtotime($d['in_date'])) . ' at ' . substr($d['in_time'], 0, 5); ?></td></tr>
            <tr><td>Status</td><td><span class="returned-badge">✅ Returned</span></td></tr>
        </table>

        <a href="manual-return-entry.php" class="btn btn-green">
            <i class="fas fa-undo"></i> Mark Another Return
        </a>
        <a href="manual-entry-choice.php" class="btn">
            <i class="fas fa-home"></i> Back to Dashboard
        </a>
    </div>
</div>
</body>
</html>

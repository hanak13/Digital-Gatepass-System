<?php
include 'db_connect.php';

// Fetch the specific record using the serial number from the URL
if (isset($_GET['serial'])) {
    $serial = cleanInput($conn, $_GET['serial']);
    $sql = "SELECT * FROM extended_logs WHERE serial_no = '$serial' LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($result);

    if (!$data) {
        die("Record not found.");
    }
} else {
    die("No serial number provided.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Gate Pass - <?php echo $data['serial_no']; ?></title>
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

        /* A6 Size is roughly 1/4 of A4 */
        @page {
            size: A6;
            margin: 0;
        }

        body {
            font-family: "Times New Roman", serif;
            background-color: #fff;
            margin: 0;
            padding: 20px;
        }

        .ticket-container {
            width: 100%;
            border: 2px solid #000;
            padding: 15px;
            box-sizing: border-box;
            position: relative;
            min-height: 138mm; /* Standard A6 height */
        }

        /* Watermark */
        .ticket-container::before {
            content: "INSTITUTE";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 80px;
            color: rgba(0,0,0,0.05);
            z-index: 0;
            pointer-events: none;
        }

        .header {
            text-align: center;
            border-bottom: 1px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .header img { height: 50px; }
        .header h2 { margin: 5px 0; font-size: 18px; text-transform: uppercase; }
        .header p { margin: 0; font-size: 12px; font-weight: bold; }

        .pass-type {
            background: #000;
            color: #fff;
            display: inline-block;
            padding: 3px 10px;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .details { position: relative; z-index: 1; }
        .row { margin-bottom: 10px; font-size: 14px; display: flex; }
        .label { font-weight: bold; width: 110px; }
        .value { border-bottom: 1px dotted #444; flex-grow: 1; }

        .footer {
            margin-top: 30px;
            display: flex;
            justify-content: space-between;
        }

        .sign-box {
            text-align: center;
            width: 45%;
            font-size: 12px;
        }

        /* Hide buttons during printing */
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="no-print" style="background:#f8d7da; padding:10px; text-align:center; margin-bottom:10px;">
        <button onclick="window.print()">Print Again</button>
        <button onclick="window.location.href='manual-entry-choice.php'">Back to Menu</button>
    </div>

    <div class="ticket-container">
        <div style="text-align: right; font-weight: bold; font-size: 14px;">
            No: <?php echo $data['serial_no']; ?>
        </div>

        <div class="header">
            <img src="logo.png" alt="University Logo">
            <h2>Your University</h2>
            <p>BOYS HOSTEL GATE PASS</p>
        </div>

        <div style="text-align:center;">
            <span class="pass-type">
                <?php 
                    if($data['pass_type'] == 'EX') echo "EXTENDED LEAVE";
                    elseif($data['pass_type'] == 'DP') echo "ONE DAY PASS";
                    else echo "FACULTY VISIT";
                ?>
            </span>
        </div>

        <div class="details">
            <div class="row">
                <span class="label">Name:</span>
                <span class="value"><?php echo $data['student_name']; ?></span>
            </div>
            <div class="row">
                <span class="label">Class:</span>
                <span class="value"><?php echo $data['class_name']; ?></span>
            </div>
            <div class="row">
                <span class="label">Year:</span>
                <span class="value"><?php echo $data['academic_year'] ?: '-'; ?></span>
            </div>
            <div class="row">
                <span class="label">Phone:</span>
                <span class="value"><?php echo $data['phone_no']; ?></span>
            </div>
            <div class="row">
                <span class="label">Date:</span>
                <span class="value"><?php echo date('d-m-Y', strtotime($data['out_date'])); ?></span>
            </div>
            <div class="row">
                <span class="label">Out-Time:</span>
                <span class="value"><?php echo date('h:i A', strtotime($data['out_time'])); ?></span>
            </div>
            <?php if($data['pass_type'] == 'FV'): ?>
            <div class="row">
                <span class="label">Exp. Return:</span>
                <span class="value"><?php echo date('h:i A', strtotime($data['in_time'])); ?></span>
            </div>
            <?php endif; ?>
            <div class="row">
                <span class="label">Reason:</span>
                <span class="value"><?php echo $data['reason']; ?></span>
            </div>
        </div>

        <div class="footer">
            <div class="sign-box">
                <br>___________________<br>Student/Visitor
            </div>
            <div class="sign-box">
                <br>___________________<br>Duty Officer
            </div>
        </div>
        
        <p style="font-size: 10px; text-align: center; margin-top: 20px; font-style: italic;">
            Note: Please keep this slip until you return to the hostel.
        </p>
    </div>
<?php include 'staff-footer.php'; ?>
</body>
</html>
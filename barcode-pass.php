<?php
// Public barcode scan page - no login required
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';

// ── Fetch student record by serial ────────────────────────────
$serial = mysqli_real_escape_string($conn, $_GET['serial'] ?? '');
if (!$serial) { die("Invalid request!"); }

$result = mysqli_query($conn, "SELECT * FROM extended_logs WHERE serial_no = '$serial' LIMIT 1");
$d = mysqli_fetch_assoc($result);

if (!$d) { die("Record not found!"); }

// ── Pass type full name ────────────────────────────────────────
$pass_names = ['DP' => 'Day Pass', 'EX' => 'Extended Pass', 'FV' => 'Faculty Visit'];
$pass_full  = $pass_names[$d['pass_type']] ?? $d['pass_type'];

// ── Expected return display ────────────────────────────────────
$expected = '';
if ($d['pass_type'] === 'DP') {
    $expected = date('d-M-Y', strtotime($d['out_date'])) . ' — 08:59 PM';
} elseif ($d['pass_type'] === 'EX' && !empty($d['expected_return_date'])) {
    $expected = date('d-M-Y', strtotime($d['expected_return_date'])) . ' — 09:59 PM';
} elseif ($d['pass_type'] === 'FV') {
    $expected = date('d-M-Y', strtotime($d['out_date'])) . ' (Same Day)';
}

// ── Barcode API — encode serial_no ────────────────────────────
// Using bwipjs API via barcode.online (free, no install needed)
// Code128 is most compatible with standard scanners
$barcode_url = "generate-barcode.php?scale=3&height=60&text=" . urlencode($d['serial_no']);

// ── Teacher / Approval ─────────────────────────────────────────
$teacher_display = !empty(trim($d['teacher_name'])) ? $d['teacher_name'] : 'OWN RESPONSIBILITY';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barcode Pass — <?= htmlspecialchars($d['serial_no']) ?></title>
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

        * { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* Print/Close buttons */
        .no-print {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }
        .btn {
            padding: 10px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-print { background: #0369a1; color: white; }
        .btn-print:hover { background: #0284c7; }
        .btn-close  { background: #dc2626; color: white; }
        .btn-close:hover  { background: #b91c1c; }

        /* Main card */
        .card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            width: 100%;
            max-width: 520px;
            padding: 28px 28px 22px;
        }

        /* Header */
        .header {
            text-align: center;
            border-bottom: 3px solid #003366;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .header h2 {
            color: #003366;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 1px;
        }
        .header p {
            color: #64748b;
            font-size: 12px;
            margin-top: 3px;
        }
        .pass-badge {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 16px;
            background: #003366;
            color: white;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* Barcode section */
        .barcode-section {
            text-align: center;
            padding: 16px;
            background: #f8fafc;
            border-radius: 10px;
            border: 2px dashed #cbd5e1;
            margin-bottom: 18px;
        }
        .barcode-img {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }
        .barcode-label {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin-top: 8px;
            letter-spacing: 3px;
            font-family: 'Courier New', monospace;
        }
        .barcode-sub {
            font-size: 10px;
            color: #94a3b8;
            margin-top: 3px;
        }

        /* Info table */
        .info-title {
            font-size: 12px;
            font-weight: 700;
            color: #003366;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
        }

        table.info {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        table.info tr:nth-child(even) td {
            background: #f8fafc;
        }
        table.info td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        table.info td.lbl {
            font-weight: 700;
            color: #475569;
            width: 38%;
            white-space: nowrap;
        }
        table.info td.val {
            color: #1e293b;
        }
        .val.red   { color: #dc2626; font-weight: 700; }
        .val.green { color: #059669; font-weight: 700; }

        /* Status */
        .status-bar {
            margin-top: 16px;
            padding: 10px;
            border-radius: 8px;
            text-align: center;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .status-out      { background:#fef2f2; color:#dc2626; border:2px dashed #dc2626; }
        .status-returned { background:#f0fdf4; color:#15803d; border:2px dashed #15803d; }

        /* Footer */
        .footer-note {
            margin-top: 14px;
            font-size: 9px;
            color: #94a3b8;
            text-align: center;
            line-height: 1.6;
        }

        /* Print styles */
        @media print {
            body { background: white; padding: 0; }
            .no-print { display: none; }
            .card { box-shadow: none; border-radius: 0; max-width: 100%; }
        }
    </style>
</head>
<body>

    <!-- Buttons -->
    <div class="no-print">
        <button class="btn btn-print" onclick="window.print()">
            🖨️ Print Barcode
        </button>
        <button class="btn btn-close" onclick="if(window.history.length>1){window.history.back();}else{window.close();}">
            ✖ Close
        </button>
    </div>

    <!-- Card -->
    <div class="card">

        <!-- Header -->
        <div class="header">
            <h2>YOUR UNIVERSITY</h2>
            <p>Hostel Management Services</p>
            <span class="pass-badge"><?= htmlspecialchars($pass_full) ?></span>
        </div>

        <!-- Barcode -->
        <div class="barcode-section">
            <img src="<?= $barcode_url ?>" 
                 class="barcode-img" 
                 alt="Barcode"
                 onerror="this.style.display='none'; document.getElementById('barcode-fallback').style.display='block'">
            <div id="barcode-fallback" style="display:none; color:#dc2626; font-size:12px; padding:10px;">
                ⚠️ Barcode load nahi hua — internet check karo!
            </div>
            <div class="barcode-label"><?= htmlspecialchars($d['serial_no']) ?></div>
            <div class="barcode-sub">Scan to verify • Code 128</div>
        </div>

        <!-- Student Info -->
        <div class="info-title">📋 Student Details</div>
        <table class="info">
            <tr>
                <td class="lbl">Name</td>
                <td class="val"><strong><?= htmlspecialchars($d['student_name']) ?></strong></td>
            </tr>
            <?php if($d['pass_type'] !== 'FV'): ?>
            <tr>
                <td class="lbl">Roll No</td>
                <td class="val"><?= htmlspecialchars($d['roll_no'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="lbl">Class</td>
                <td class="val"><?= htmlspecialchars($d['class_name'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="lbl">Year</td>
                <td class="val"><?= htmlspecialchars($d['academic_year'] ?: '-') ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td class="lbl">Hostel</td>
                <td class="val"><?= htmlspecialchars($d['hostel_type']) ?> — <?= htmlspecialchars($d['block_name']) ?></td>
            </tr>
            <tr>
                <td class="lbl">Phone</td>
                <td class="val"><?= htmlspecialchars($d['phone_no'] ?: '-') ?></td>
            </tr>
            <?php if($d['pass_type'] !== 'FV'): ?>
            <tr>
                <td class="lbl">Parent Name</td>
                <td class="val"><?= htmlspecialchars($d['parent_name'] ?? '-') ?></td>
            </tr>
            <tr>
                <td class="lbl">Parent Phone</td>
                <td class="val"><?= htmlspecialchars($d['parent_phone'] ?? '-') ?></td>
            </tr>
            <tr>
                <td class="lbl">Going To</td>
                <td class="val"><?= htmlspecialchars($d['district'] ?: '-') ?></td>
            </tr>
            <?php endif; ?>
        </table>

        <!-- Movement Info -->
        <div class="info-title" style="margin-top:16px;">🕐 Movement Details</div>
        <table class="info">
            <tr>
                <td class="lbl">Out Date</td>
                <td class="val"><strong><?= date('d-M-Y', strtotime($d['out_date'])) ?></strong></td>
            </tr>
            <tr>
                <td class="lbl">Exit Time</td>
                <td class="val"><strong><?= date('h:i A', strtotime($d['out_time'])) ?></strong></td>
            </tr>
            <?php if(!empty($expected)): ?>
            <tr>
                <td class="lbl">Expected Return</td>
                <td class="val red"><?= htmlspecialchars($expected) ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td class="lbl">Return Time</td>
                <td class="val <?= $d['in_time'] ? 'green' : '' ?>">
                    <?= $d['in_time'] ? date('h:i A', strtotime($d['in_time'])) : '— Pending' ?>
                </td>
            </tr>
            <tr>
                <td class="lbl">Return Date</td>
                <td class="val"><?= $d['in_date'] ? date('d-M-Y', strtotime($d['in_date'])) : '—' ?></td>
            </tr>
            <tr>
                <td class="lbl">Reason</td>
                <td class="val"><?= htmlspecialchars($d['reason'] ?: '-') ?></td>
            </tr>
            <tr>
                <td class="lbl">Approved By</td>
                <td class="val <?= empty(trim($d['teacher_name'])) ? 'red' : 'green' ?>">
                    <?= htmlspecialchars($teacher_display) ?>
                </td>
            </tr>
            <tr>
                <td class="lbl">Supervisor</td>
                <td class="val"><?= htmlspecialchars($d['supervisor_name'] ?: '-') ?></td>
            </tr>
        </table>

        <!-- Status -->
        <div class="status-bar <?= ($d['status'] === 'Returned') ? 'status-returned' : 'status-out' ?>">
            STATUS : <?= strtoupper(htmlspecialchars($d['status'])) ?>
        </div>

        <!-- Footer -->
        <div class="footer-note">
            Barcode: <?= htmlspecialchars($d['serial_no']) ?> &nbsp;|&nbsp;
            Generated: <?= date('d-M-Y h:i A') ?> &nbsp;|&nbsp;
            By: <?= htmlspecialchars($_SESSION['staff_user'] ?? 'System') ?><br>
            * Scan barcode to verify authenticity of this pass.
        </div>

    </div><!-- /card -->
</body>
</html>
<?php mysqli_close($conn); ?>

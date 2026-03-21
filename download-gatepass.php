<?php
// Student public page - no staff login required
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db_connect.php';
require_once __DIR__ . '/qr-barcode-lib.php';

// --- 1. DATA FETCHING - Handle both Serial No and Roll No search ---
$search_type = $_POST['search_type'] ?? 'serial';

if (isset($_GET['serial'])) {
    // Direct access via URL (backward compatibility)
    $serial = mysqli_real_escape_string($conn, $_GET['serial']);
    $sql = "SELECT * FROM extended_logs WHERE serial_no = '$serial' LIMIT 1";
} elseif ($search_type === 'roll') {
    // Search by Roll Number
    $roll_no = mysqli_real_escape_string($conn, $_POST['roll_no'] ?? '');
    $name = mysqli_real_escape_string($conn, $_POST['student_name'] ?? '');
    
    // Find the most recent pass for this student
    $sql = "SELECT * FROM extended_logs 
            WHERE roll_no = '$roll_no' 
            AND LOWER(student_name) = LOWER('$name') 
            ORDER BY created_at DESC 
            LIMIT 1";
} else {
    // Search by Serial Number (default)
    $serial = mysqli_real_escape_string($conn, $_POST['serial_no'] ?? '');
    $name = mysqli_real_escape_string($conn, $_POST['student_name'] ?? '');
    $sql = "SELECT * FROM extended_logs WHERE serial_no = '$serial' AND LOWER(student_name) = LOWER('$name') LIMIT 1";
}

$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    $error_message = ($search_type === 'roll') 
        ? 'Error: No gatepass found for this Roll Number and Name combination!' 
        : 'Error: Record not found! Please check your Serial Number and Name.';
    echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <link rel='stylesheet' href='toast.css'>
    <script src='toast.js'></script>
</head>
<body>
    <div id='toast-container'></div>
    <script>
        showToast('$error_message', 'error', 4000);
        setTimeout(() => window.history.back(), 4000);
    </script>
</body>
</html>";
    exit();
}

// --- 2. QR CODE - sirf Serial No (entry ke liye) ---
$qr_data = $data['serial_no']; 
$qr_base64 = qr_generate_base64($qr_data, 150);

// --- 2.1 Expected return - calculate first ---
$expected_return_display = '';
if ($data['pass_type'] == 'DP') {
    $expected_return_display = date('d-M-Y', strtotime($data['out_date'])) . ' 08:59 PM';
} elseif ($data['pass_type'] == 'EX' && !empty($data['expected_return_date'])) {
    $expected_return_display = date('d-M-Y', strtotime($data['expected_return_date'])) . ' 09:59 PM';
} elseif ($data['pass_type'] == 'FV') {
    $expected_return_display = date('d-M-Y', strtotime($data['out_date']));
}

// --- 2.2 BARCODE - Saari info (PDF417 - verify ke liye) ---
$pass_label = ['DP'=>'Day Pass','EX'=>'Extended Pass','FV'=>'Faculty Visit'];
$barcode_info = implode("\n", [
    "SL:"  . $data['serial_no'],
    "NM:"  . strtoupper($data['student_name']),
    "RN:"  . ($data['roll_no']       ?: 'NA'),
    "CL:"  . (strtoupper($data['class_name'])    ?: 'NA'),
    "YR:"  . ($data['academic_year'] ?: 'NA'),
    "HS:"  . strtoupper($data['hostel_type']) . "-" . $data['block_name'],
    "PH:"  . ($data['phone_no']      ?: 'NA'),
    "PR:"  . ($data['parent_name']   ?: 'NA'),
    "PP:"  . ($data['parent_phone']  ?: 'NA'),
    "DT:"  . ($data['district']      ?: 'NA'),
    "OD:"  . date('d-M-Y', strtotime($data['out_date'])),
    "OT:"  . date('h:i A', strtotime($data['out_time'])),
    "RT:"  . ($data['in_time'] ? date('h:i A', strtotime($data['in_time'])) : 'Pending'),
    "RD:"  . ($data['in_date'] ? date('d-M-Y', strtotime($data['in_date'])) : 'NA'),
    "TC:"  . (!empty(trim($data['teacher_name'])) ? $data['teacher_name'] : 'SELF'),
    "SV:"  . ($data['supervisor_name'] ?: 'NA'),
    "RS:"  . ($data['reason'] ?: 'NA'),
    "PT:"  . ($pass_label[$data['pass_type']] ?? $data['pass_type']),
    "ST:"  . strtoupper($data['status']),
    "ER:"  . ($expected_return_display ?: 'NA'),
]);
// PDF417 barcode - holds 1000+ chars, all scanners support it
// Scan → verification page khule with full details
$barcode_base64 = barcode_generate_base64($data['serial_no'], 3, 60);

// --- 2.5 LOGO & WATERMARK ---
$logo_path = realpath('uploads/bg/logo.png');
$logo_exists = file_exists($logo_path);

$logo_base64 = '';
if ($logo_exists) {
    $logo_data = file_get_contents($logo_path);
    $logo_base64 = 'data:image/png;base64,' . base64_encode($logo_data);
}

// ✅ FIX 2: Different watermark text to distinguish from logo
$watermark_text = "OFFICIAL · GATEPASS";

// expected_return_display already defined above (section 2.1)

// --- 3. DOMPDF SETUP ---
require_once __DIR__ . '/dompdf-3.1.4/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);

// --- 4. HTML CONTENT WITH FIXED WATERMARK & EXPECTED RETURN ---
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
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
        font-family: "Segoe UI", "DM Sans", sans-serif !important;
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

        @page {
            margin: 3mm 6mm;
        }
        
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 0;
            font-size: 10px;
            position: relative;
        }
        
        /* ✅ FIX 1: WATERMARK sized for A6 landscape (148mm x 105mm) */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 32px;  /* ✅ Perfect size for A6 */
            font-weight: bold;
            color: rgba(0, 51, 102, 0.10);  /* ✅ More visible */
            z-index: 0;
            white-space: nowrap;
            letter-spacing: 6px;
            font-family: Impact, Arial Black, sans-serif;
        }
        
        .pass-box { 
            width: 100%; 
            border: 2px solid #000; 
            padding: 6px; 
            box-sizing: border-box;
            position: relative;
            z-index: 1;
            background: white;
        }
        
        /* Logo Header */
        .logo-header {
            text-align: center;
            margin-bottom: 4px;
            padding-bottom: 4px;
            border-bottom: 2px solid #000;
        }
        
        .logo-title-row {
            display: table;
            width: 100%;
            margin: 0 auto;
        }
        
        .logo-cell {
            display: table-cell;
            vertical-align: middle;
            width: 35px;
            padding-right: 8px;
        }
        
        .title-cell {
            display: table-cell;
            vertical-align: middle;
            text-align: left;
        }
        
        .logo-img {
            height: 30px;
            width: auto;
            display: block;
        }
        
        .institute-name {
            font-size: 16px;
            font-weight: bold;
            color: #003366;
            margin: 0;
            padding: 0;
        }
        
        .institute-subtitle {
            font-size: 9px;
            color: #666;
            margin: 2px 0 0 0;
        }
        
        .header-section {
            padding-bottom: 4px;
            margin-bottom: 4px;
        }
        
        .header-table {
            width: 100%;
        }
        
        .pass-type { 
            text-align: center; 
            font-weight: bold; 
            font-size: 11px; 
            background: #000; 
            color: #fff; 
            padding: 3px; 
            margin-top: 4px;
        }
        
        .serial-no {
            font-size: 9px;
            margin-top: 4px;
        }
        
        .qr-box {
            text-align: right;
            vertical-align: top;
        }
        
        .qr-img {
            border: 1px solid #333;
            width: 60px;
            height: 60px;
        }
        
        .info-table { 
            width: 100%; 
            font-size: 9px;
            margin-top: 4px;
        }
        
        .info-table td { 
            padding: 1px 0;
            vertical-align: top;
        }
        
        .label { 
            font-weight: bold; 
            width: 75px;
        }
        
        .val { 
            border-bottom: 1px dotted #333;
            padding-left: 5px;
        }
        
        /* ✅ Expected return highlighting */
        .expected-return {
            color: #dc2626;
            font-weight: bold;
        }
        
        .status-box {
            text-align: center;
            margin-top: 6px;
            font-size: 12px;
            font-weight: bold;
            color: red;
            border: 2px dashed red;
            padding: 3px;
            background: #ffe0e0;
        }
        
        .footer {
            margin-top: 6px;
            padding-top: 4px;
            border-top: 1px solid #ccc;
        }
        
        .sign-table {
            width: 100%;
            font-size: 9px;
        }
        
        .sign-line {
            border-bottom: 1px solid #000;
            width: 80px;
            display: inline-block;
            margin-bottom: 2px;
        }
        
        .footer-note {
            font-size: 7px;
            text-align: center;
            margin-top: 3px;
            color: #666;
        }
    </style>
</head>
<body>
    <!-- ✅ FIX 1 & 2: Watermark with different text -->
    <div class="watermark">' . htmlspecialchars($watermark_text) . '</div>
    
    <div class="pass-box">
        <!-- Logo Header -->
        <div class="logo-header">
            ' . ($logo_exists ? '
            <div class="logo-title-row">
                <div class="logo-cell">
                    <img src="' . $logo_base64 . '" class="logo-img" alt="Logo" />
                </div>
                <div class="title-cell">
                    <div class="institute-name">YOUR UNIVERSITY</div>
                    <div class="institute-subtitle">Hostel Management Services</div>
                </div>
            </div>
            ' : '
            <div class="institute-name">YOUR UNIVERSITY</div>
            <div class="institute-subtitle">Hostel Management Services</div>
            ') . '
        </div>
        
        <!-- Header with QR Code -->
        <div class="header-section">
            <table class="header-table">
                <tr>
                    <td style="width: 70%;">
                        <div class="pass-type">
                            ' . (($data['pass_type'] == 'DP') ? 'ONE DAY PASS' : (($data['pass_type'] == 'FV') ? 'FACULTY VISIT PASS' : 'EXTENDED PASS')) . '
                        </div>
                        <div class="serial-no">
                            <strong>Serial No:</strong> ' . htmlspecialchars($data['serial_no']) . '
                        </div>
                    </td>
                    <td style="width: 30%;" class="qr-box">
                        <img src="' . $qr_base64 . '" class="qr-img" />
                    </td>
                </tr>
            </table>
        </div>

        <!-- Student Details -->
        <table class="info-table">
            <tr>
                <td class="label">Name:</td>
                <td class="val">' . htmlspecialchars(strtoupper($data['student_name'])) . '</td>
            </tr>
            <tr>
                <td class="label">Roll No:</td>
                <td class="val">' . htmlspecialchars($data['roll_no']) . '</td>
            </tr>
            <tr>
                <td class="label">Class:</td>
                <td class="val">' . htmlspecialchars(strtoupper($data['class_name'])) . '</td>
            </tr>
            <tr>
                <td class="label">Year:</td>
                <td class="val">' . (htmlspecialchars($data['academic_year']) ?: '-') . '</td>
            </tr>
            <tr>
                <td class="label">Hostel:</td>
                <td class="val">' . htmlspecialchars(strtoupper($data['hostel_type'])) . ' (' . htmlspecialchars(strtoupper($data['block_name'])) . ')</td>
            </tr>
            <tr>
                <td class="label">Going To:</td>
                <td class="val">' . htmlspecialchars(strtoupper($data['district'])) . '</td>
            </tr>
            <tr><td colspan="2" style="height:3px;"></td></tr>
            <tr>
                <td class="label">Out Date:</td>
                <td class="val"><strong>' . date('d-M-Y', strtotime($data['out_date'])) . '</strong></td>
            </tr>
            <tr>
                <td class="label">Out Time:</td>
                <td class="val"><strong>' . date('h:i A', strtotime($data['out_time'])) . '</strong></td>
            </tr>
            ' . (!empty($expected_return_display) ? '
            <tr>
                <td class="label">Expected Return:</td>
                <td class="val expected-return">' . htmlspecialchars($expected_return_display) . '</td>
            </tr>
            ' : '') . '
            <tr>
                <td class="label">Reason:</td>
                <td class="val">' . htmlspecialchars(strtoupper($data['reason'])) . '</td>
            </tr>
            <tr>
                <td class="label">Approved By:</td>
                <td class="val" style="' . (empty(trim($data['teacher_name'])) ? 'color:#dc2626; font-weight:bold;' : 'color:#059669; font-weight:bold;') . '">' 
                . (empty(trim($data['teacher_name'])) ? 'OWN RESPONSIBILITY' : htmlspecialchars(strtoupper($data['teacher_name']))) . '</td>
            </tr>
        </table>

        <!-- Status Display -->
        <div class="status-box">
            STATUS: ' . strtoupper(htmlspecialchars($data['status'])) . '
        </div>

        <!-- Footer with Signatures -->
        <div class="footer">
            <table class="sign-table">
                <tr>
                    <td style="width: 33%; text-align: left; vertical-align: bottom;">
                        <div style="font-weight: bold; font-size: 9px; margin-bottom: 12px;"></div>
                        <div style="border-bottom: 1px solid #000; width: 80px; margin-bottom: 2px;"></div>
                        <div style="font-size: 8px;">Student Signature</div>
                    </td>
                    <td style="width: 34%; text-align: center; vertical-align: bottom;">
                        <div style="font-weight: bold; font-size: 9px; margin-bottom: 12px;">' . htmlspecialchars(strtoupper($data['supervisor_name'])) . '</div>
                        <div style="border-bottom: 1px solid #000; width: 80px; margin: 0 auto 2px auto;"></div>
                        <div style="font-size: 8px;">Supervisor Signature</div>
                    </td>
                    <td style="width: 33%; text-align: right; vertical-align: bottom;">
                        <div style="font-weight: bold; font-size: 9px; margin-bottom: 12px;"></div>
                        <div style="border-bottom: 1px solid #000; width: 80px; margin-left: auto; margin-bottom: 2px;"></div>
                        <div style="font-size: 8px;">Warden Signature</div>
                    </td>
                </tr>
            </table>
            <!-- ✅ BARCODE SECTION - bottom of gatepass -->
            <div style="margin-top:6px; padding-top:5px; border-top:1px dashed #ccc; text-align:center;">
                <div style="font-size:7px; color:#666; margin-bottom:3px; font-weight:bold; letter-spacing:1px;">SCAN TO VERIFY ONLINE</div>
                <img src="' . $barcode_base64 . '" style="max-width:100%; height:50px; display:block; margin:0 auto;" alt="Barcode" />
                <div style="font-size:7px; color:#888; margin-top:2px; font-family:monospace; letter-spacing:2px;">' . htmlspecialchars($data['serial_no']) . ' · Code128</div>
            </div>
            
            <div class="footer-note">
                * System generated. Valid with Student ID card.<br>
                * Institute Will not take any Accountibility of the student after this Gate-Pass
            </div>
        </div>
    </div>
</body>
</html>';

// --- 5. GENERATE PDF ---
$dompdf->loadHtml($html);
$dompdf->setPaper(array(0, 0, 419.53, 297.64), 'landscape');
$dompdf->render();

// --- 6. DOWNLOAD PDF ---
$filename = "Gatepass_" . $data['serial_no'] . ".pdf";
$dompdf->stream($filename, array("Attachment" => true));

mysqli_close($conn);
exit();
?>
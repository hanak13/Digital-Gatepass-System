<?php
// Staff only page - session check
if (session_status() === PHP_SESSION_NONE) { session_start(); }
/**
 * ================================================
 * BULK GATEPASS DOWNLOAD - SEPARATE PDFs IN ZIP
 * ================================================
 * Downloads multiple gatepasses as individual PDFs
 * packed in a single ZIP file
 */

include 'db_connect.php';
require_once __DIR__ . '/qr-barcode-lib.php';

// ==================== 1. GET SERIAL NUMBERS ====================
if (!isset($_GET['serials']) || empty($_GET['serials'])) {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><link rel='stylesheet' href='toast.css'><script src='toast.js'></script></head><body><div id='toast-container'></div><script>showToast('No students selected!', 'warning', 3000); setTimeout(() => window.close(), 3000);</script></body></html>";
    exit();
}

$serials_str = $_GET['serials'];
$serials = explode(',', $serials_str);

// Limit check - maximum 20 students (optimized for performance)
if (count($serials) > 20) {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><link rel='stylesheet' href='toast.css'><script src='toast.js'></script></head><body><div id='toast-container'></div><script>showToast('Maximum 20 gatepasses allowed at once for better performance!', 'warning', 3000); setTimeout(() => window.close(), 3000);</script></body></html>";
    exit();
}

// ==================== 2. FETCH DATA ====================
$serial_list = "'" . implode("','", array_map(function($s) use ($conn) {
    return mysqli_real_escape_string($conn, trim($s));
}, $serials)) . "'";

$sql = "SELECT * FROM extended_logs WHERE serial_no IN ($serial_list) ORDER BY FIELD(serial_no, $serial_list)";
$result = mysqli_query($conn, $sql);

$students = [];
while ($row = mysqli_fetch_assoc($result)) {
    $students[] = $row;
}

if (empty($students)) {
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><link rel='stylesheet' href='toast.css'><script src='toast.js'></script></head><body><div id='toast-container'></div><script>showToast('No records found!', 'error', 3000); setTimeout(() => window.close(), 3000);</script></body></html>";
    exit();
}

$total_students = count($students);

// ==================== 3. SETUP DOMPDF ====================
require_once 'dompdf-3.1.4/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

// Logo setup
$logo_path = realpath('uploads/bg/logo.png');
$logo_exists = file_exists($logo_path);
$logo_base64 = '';

if ($logo_exists) {
    $logo_data = file_get_contents($logo_path);
    $logo_base64 = 'data:image/png;base64,' . base64_encode($logo_data);
}

$watermark_text = "YOUR UNIVERSITY";

// ==================== 4. CREATE TEMP DIRECTORY ====================
$temp_dir = sys_get_temp_dir() . '/gatepasses_' . time();
if (!file_exists($temp_dir)) {
    mkdir($temp_dir, 0777, true);
}

// ==================== 5. GENERATE PDF FOR EACH STUDENT ====================
$pdf_files = [];

foreach ($students as $index => $student) {
    // Generate HTML for single gatepass
    $html = generateGatepassHTML($student, $logo_exists, $logo_base64, $watermark_text);
    
    // Create DOMPDF instance
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    
    // Save PDF to temp directory
    $pdf_filename = $temp_dir . '/Gatepass_' . $student['serial_no'] . '.pdf';
    file_put_contents($pdf_filename, $dompdf->output());
    
    $pdf_files[] = [
        'path' => $pdf_filename,
        'name' => 'Gatepass_' . $student['serial_no'] . '.pdf'
    ];
}

// ==================== 6. CREATE ZIP FILE ====================
$zip_filename = 'Gatepasses_' . $total_students . '_students_' . date('Ymd_His') . '.zip';
$zip_path = $temp_dir . '/' . $zip_filename;

$zip = new ZipArchive();
if ($zip->open($zip_path, ZipArchive::CREATE) !== TRUE) {
    die("Cannot create ZIP file");
}

// Add all PDFs to ZIP
foreach ($pdf_files as $pdf) {
    $zip->addFile($pdf['path'], $pdf['name']);
}

$zip->close();

// ==================== 7. DOWNLOAD ZIP ====================
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
header('Content-Length: ' . filesize($zip_path));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($zip_path);

// ==================== 8. CLEANUP ====================
// Delete temp files
foreach ($pdf_files as $pdf) {
    if (file_exists($pdf['path'])) {
        unlink($pdf['path']);
    }
}

// Delete ZIP
if (file_exists($zip_path)) {
    unlink($zip_path);
}

// Delete temp directory
if (is_dir($temp_dir)) {
    rmdir($temp_dir);
}

mysqli_close($conn);
exit();

// ==================== 9. HTML GENERATION FUNCTION ====================
function generateGatepassHTML($data, $logo_exists, $logo_base64, $watermark_text) {
    // QR - sirf serial no (entry ke liye)
    \$qr_base64 = qr_generate_base64(\$data['serial_no'], 100);

    // Calculate expected return first
    $expected_return_display = '';
    if ($data['pass_type'] == 'DP') {
        $expected_return_display = date('d-M-Y', strtotime($data['out_date'])) . ' 08:59 PM';
    } elseif ($data['pass_type'] == 'EX' && !empty($data['expected_return_date'])) {
        $expected_return_display = date('d-M-Y', strtotime($data['expected_return_date'])) . ' 09:59 PM';
    } elseif ($data['pass_type'] == 'FV') {
        $expected_return_display = date('d-M-Y', strtotime($data['out_date']));
    }

    // Barcode - saari info (PDF417 - verify ke liye), ek ke niche ek
    $pass_label  = ['DP'=>'Day Pass','EX'=>'Extended Pass','FV'=>'Faculty Visit'];
    $barcode_info = implode("\n", [
        "SL: " . $data['serial_no'],
        "NM: " . $data['student_name'],
        "RN: " . ($data['roll_no']       ?: 'NA'),
        "CL: " . ($data['class_name']    ?: 'NA'),
        "YR: " . ($data['academic_year'] ?: 'NA'),
        "HS: " . $data['hostel_type'] . " - " . $data['block_name'],
        "PH: " . ($data['phone_no']      ?: 'NA'),
        "PR: " . ($data['parent_name']   ?: 'NA'),
        "PP: " . ($data['parent_phone']  ?: 'NA'),
        "DT: " . ($data['district']      ?: 'NA'),
        "OD: " . date('d-M-Y', strtotime($data['out_date'])),
        "OT: " . date('h:i A', strtotime($data['out_time'])),
        "RT: " . ($data['in_time'] ? date('h:i A', strtotime($data['in_time'])) : 'Pending'),
        "RD: " . ($data['in_date'] ? date('d-M-Y', strtotime($data['in_date'])) : 'NA'),
        "ER: " . ($expected_return_display ?: 'NA'),
        "TC: " . (!empty(trim($data['teacher_name'])) ? $data['teacher_name'] : 'SELF'),
        "SV: " . ($data['supervisor_name'] ?: 'NA'),
        "RS: " . ($data['reason'] ?: 'NA'),
        "PT: " . ($pass_label[$data['pass_type']] ?? $data['pass_type']),
        "ST: " . strtoupper($data['status']),
    ]);
    // Scan → verification page
    \$barcode_base64 = barcode_generate_base64(\$data['serial_no'], 3, 60);
    
    $html = '<!DOCTYPE html>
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

        @page {
            margin: 7mm;
            size: A4 portrait;
        }
        
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 0;
        }
        
        .gatepass-container {
            width: 196mm;
            height: 277mm;
            position: relative;
            padding: 10mm;
        }
        
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 48px;
            font-weight: bold;
            color: rgba(0, 51, 102, 0.06);
            z-index: 0;
            white-space: nowrap;
            letter-spacing: 8px;
            font-family: Impact, Arial Black, sans-serif;
        }
        
        .content-box {
            position: relative;
            z-index: 1;
            border: 2px solid #000;
            padding: 8mm;
            background: white;
            height: 100%;
        }
        
        .logo-header {
            text-align: center;
            padding: 5mm;
            border-bottom: 2px solid #000;
            margin-bottom: 5mm;
        }
        
        .logo-title-row {
            display: table;
            width: 100%;
            margin: 0 auto;
        }
        
        .logo-cell {
            display: table-cell;
            vertical-align: middle;
            width: 60px;
            padding-right: 10px;
        }
        
        .title-cell {
            display: table-cell;
            vertical-align: middle;
            text-align: left;
        }
        
        .logo-img {
            height: 50px;
            width: auto;
        }
        
        .institute-name {
            font-size: 20pt;
            font-weight: bold;
            color: #003366;
            margin: 0;
        }
        
        .institute-subtitle {
            font-size: 11pt;
            color: #666;
            margin: 2mm 0 0 0;
        }
        
        .header-section {
            display: table;
            width: 100%;
            margin-bottom: 8mm;
        }
        
        .pass-type-cell {
            display: table-cell;
            width: 60%;
            vertical-align: middle;
        }
        
        .qr-cell {
            display: table-cell;
            width: 40%;
            text-align: right;
            vertical-align: middle;
        }
        
        .pass-type {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            padding: 8mm;
            border-radius: 8px;
            font-weight: bold;
            font-size: 16pt;
            text-align: center;
            letter-spacing: 2px;
        }
        
        .serial-no {
            font-size: 12pt;
            color: #666;
            margin-top: 4mm;
            font-weight: bold;
        }
        
        .qr-img {
            height: 50mm;
            width: 50mm;
            border: 2px solid #ddd;
            border-radius: 8px;
        }
        
        .info-table {
            width: 100%;
            margin-bottom: 8mm;
            border-collapse: collapse;
        }
        
        .info-table td {
            padding: 4mm 0;
            font-size: 13pt;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .info-table .label {
            width: 35%;
            font-weight: 600;
            color: #444;
        }
        
        .info-table .value {
            width: 65%;
            color: #222;
        }
        
        .info-highlight {
            font-weight: bold;
            color: #000;
        }
        
        .status-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 6mm;
            text-align: center;
            font-weight: bold;
            color: #856404;
            margin: 5mm 0;
            border-radius: 8px;
            font-size: 14pt;
        }
        
        .footer {
            margin-top: 10mm;
            padding-top: 5mm;
            border-top: 1px solid #ccc;
        }
        
        .sign-table {
            width: 100%;
            font-size: 11pt;
        }
        
        .sign-line {
            border-bottom: 1px solid #000;
            width: 80px;
            display: inline-block;
            margin-bottom: 2mm;
        }
        
        .footer-note {
            font-size: 9pt;
            text-align: center;
            margin-top: 5mm;
            color: #666;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="gatepass-container">
        <div class="watermark">' . htmlspecialchars($watermark_text) . '</div>
        
        <div class="content-box">
            <div class="logo-header">';
    
    if ($logo_exists) {
        $html .= '<div class="logo-title-row">
                <div class="logo-cell">
                    <img src="' . $logo_base64 . '" class="logo-img" alt="Logo" />
                </div>
                <div class="title-cell">
                    <div class="institute-name">YOUR UNIVERSITY</div>
                    <div class="institute-subtitle">Hostel Management Services</div>
                </div>
            </div>';
    } else {
        $html .= '<div class="institute-name">YOUR UNIVERSITY</div>
            <div class="institute-subtitle">Hostel Management Services</div>';
    }
    
    $html .= '</div>
            
            <div class="header-section">
                <div class="pass-type-cell">
                    <div class="pass-type">';
    
    if ($data['pass_type'] == 'DP') {
        $html .= 'ONE DAY PASS';
    } elseif ($data['pass_type'] == 'FV') {
        $html .= 'FACULTY VISIT PASS';
    } else {
        $html .= 'EXTENDED PASS';
    }
    
    $html .= '</div>
                    <div class="serial-no">
                        Serial No: ' . htmlspecialchars($data['serial_no']) . '
                    </div>
                </div>
                <div class="qr-cell">
                    <img src="' . $qr_base64 . '" class="qr-img" />
                </div>
            </div>

            <table class="info-table">
                <tr>
                    <td class="label">Name:</td>
                    <td class="value">' . htmlspecialchars($data['student_name']) . '</td>
                </tr>
                <tr>
                    <td class="label">Roll No:</td>
                    <td class="value">' . htmlspecialchars($data['roll_no']) . '</td>
                </tr>
                <tr>
                    <td class="label">Class:</td>
                    <td class="value">' . htmlspecialchars($data['class_name']) . '</td>
                </tr>
                <tr>
                    <td class="label">Hostel:</td>
                    <td class="value">' . htmlspecialchars($data['hostel_type']) . ' (' . htmlspecialchars($data['block_name']) . ')</td>
                </tr>
                <tr>
                    <td class="label">Going To:</td>
                    <td class="value">' . htmlspecialchars($data['district']) . '</td>
                </tr>
                <tr>
                    <td class="label">Out Date:</td>
                    <td class="value info-highlight">' . date('d-M-Y', strtotime($data['out_date'])) . '</td>
                </tr>
                <tr>
                    <td class="label">Out Time:</td>
                    <td class="value info-highlight">' . date('h:i A', strtotime($data['out_time'])) . '</td>
                </tr>';
    
    // Add Expected Return Date for Extended passes
    if ($data['pass_type'] == 'EX' && !empty($data['expected_return_date'])) {
        $html .= '<tr>
                    <td class="label">Expected Return:</td>
                    <td class="value" style="color:#dc2626; font-weight:bold;">' . date('d-M-Y', strtotime($data['expected_return_date'])) . '</td>
                </tr>';
    }
    
    $html .= '<tr>
                    <td class="label">Reason:</td>
                    <td class="value">' . htmlspecialchars($data['reason']) . '</td>
                </tr>
                <tr>
                    <td class="label">Approved By:</td>
                    <td class="value" style="' . (empty(trim($data['teacher_name'])) ? 'color:#dc2626; font-weight:bold;' : 'color:#059669; font-weight:bold;') . '">' 
                    . (empty(trim($data['teacher_name'])) ? 'OWN RESPONSIBILITY' : htmlspecialchars($data['teacher_name'])) . '</td>
                </tr>
            </table>

            <div class="status-box">
                STATUS: ' . strtoupper(htmlspecialchars($data['status'])) . '
            </div>

            <div class="footer">
                <table class="sign-table">
                    <tr>
                        <td style="width: 33%; text-align: left; vertical-align: bottom;">
                            <div style="font-weight: bold; font-size: 11pt; margin-bottom: 8mm;">' . htmlspecialchars($data['student_name']) . '</div>
                            <div style="border-bottom: 1px solid #000; width: 35mm; margin-bottom: 2mm;"></div>
                            <div style="font-size: 9pt;">Student Signature</div>
                        </td>
                        <td style="width: 34%; text-align: center; vertical-align: bottom;">
                            <div style="font-weight: bold; font-size: 11pt; margin-bottom: 8mm;">' . htmlspecialchars($data['supervisor_name']) . '</div>
                            <div style="border-bottom: 1px solid #000; width: 35mm; margin: 0 auto 2mm auto;"></div>
                            <div style="font-size: 9pt;">Supervisor Signature</div>
                        </td>
                        <td style="width: 33%; text-align: right; vertical-align: bottom;">
                            <div style="font-weight: bold; font-size: 11pt; margin-bottom: 8mm;">Warden</div>
                            <div style="border-bottom: 1px solid #000; width: 35mm; margin-left: auto; margin-bottom: 2mm;"></div>
                            <div style="font-size: 9pt;">Warden Signature</div>
                        </td>
                    </tr>
                </table>
                <!-- BARCODE - saari info, verify ke liye -->
                <div style="margin-top:4mm; padding-top:3mm; border-top:1px dashed #ccc; text-align:center;">
                    <div style="font-size:7pt; color:#555; font-weight:bold; letter-spacing:1px; margin-bottom:2mm;">
                        SCAN TO VERIFY ONLINE
                    </div>
                    <img src="' . $barcode_base64 . '" 
                         style="max-width:100%; height:14mm; display:block; margin:0 auto;" 
                         alt="Barcode PDF417" />
                    <div style="font-size:6pt; color:#888; margin-top:1mm; font-family:monospace; letter-spacing:2px;">
                        ' . htmlspecialchars($data['serial_no']) . ' · Code128
                    </div>
                </div>

                <div class="footer-note">
                    * This is a system-generated document. Valid only with Student ID card.<br>
                    * The Institute will not take any accountability of the student after issuing this gate-pass.
                </div>
            </div>
        </div>
    </div>
</body>
</html>';
    
    return $html;
}
?>
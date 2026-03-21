<?php
// ─────────────────────────────────────────────
// download-receipt.php
// Generate exact A6 PDF using dompdf
// ─────────────────────────────────────────────
session_start();

// Session nahi hai toh wapas form pe bhejo
if (empty($_SESSION['submitted_request'])) {
    header("Location: student-request-gatepass.php");
    exit();
}

$r = $_SESSION['submitted_request'];

// Pass type readable label
$pass_labels = ['DP' => 'Day Pass', 'EX' => 'Extended Pass'];
$pass_label  = strtoupper($pass_labels[$r['pass_type']] ?? $r['pass_type']);

// Expected return date format
$return_display      = !empty($r['return_date'])  ? date('d M Y', strtotime($r['return_date']))  : '';
$return_time_display = !empty($r['return_time'])  ? date('h:i A', strtotime($r['return_time']))  : '';

// Room no row — optional
$room_row = !empty($r['room_no'])
    ? '<tr><td>Room No</td><td>' . htmlspecialchars($r['room_no']) . '</td></tr>'
    : '';

// Return date row — optional
$return_row = !empty($return_display)
    ? '<tr><td>Expected Return</td><td>' . $return_display . ($return_time_display ? ' by ' . $return_time_display : '') . '</td></tr>'
    : '';

// ── dompdf setup ──
require_once __DIR__ . '/dompdf-3.1.4/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);

// ── HTML for PDF ──
$html = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: Arial, sans-serif;
        font-size: 9px;
        color: #222;
        background: #fff;
    }

    /* Institution header */
    .inst-header {
        text-align: center;
        border-bottom: 2px double #1a3a2a;
        padding-bottom: 5px;
        margin-bottom: 6px;
    }
    .inst-name { font-size: 11px; font-weight: bold; color: #1a3a2a; letter-spacing: .05em; }
    .inst-sub  { font-size: 8px; color: #555; margin-top: 2px; }

    /* Title banner */
    .title-banner {
        background: #1a3a2a;
        color: #fff;
        text-align: center;
        padding: 4px;
        font-size: 8px;
        font-weight: bold;
        letter-spacing: .1em;
        border-radius: 3px;
        margin: 5px 0;
    }

    /* Request number */
    .request-no-wrap { text-align: center; margin: 5px 0 4px; }
    .request-no {
        font-size: 20px;
        font-weight: bold;
        color: #1a3a2a;
        letter-spacing: .1em;
    }
    .request-date { font-size: 7px; color: #888; margin-top: 2px; }

    /* Pending badge */
    .status-badge {
        display: inline-block;
        border: 1.5px solid #c8a96e;
        color: #8b6000;
        background: #fff8ec;
        font-size: 7.5px;
        font-weight: bold;
        letter-spacing: .1em;
        padding: 2px 10px;
        border-radius: 12px;
        margin: 3px 0 6px;
    }

    /* Details table */
    .details-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8px;
        margin-bottom: 7px;
    }
    .details-table tr:nth-child(even) td { background: #f9f9f7; }
    .details-table td {
        padding: 3.5px 5px;
        border: 1px solid #ddd;
        vertical-align: top;
    }
    .details-table td:first-child {
        font-weight: bold;
        color: #444;
        width: 34%;
        white-space: nowrap;
    }

    /* Important note box */
    .note-box {
        background: #fff8e6;
        border: 1px solid #e0c060;
        border-radius: 4px;
        padding: 5px 7px;
        font-size: 7.5px;
        color: #6b4c00;
        margin-bottom: 8px;
    }
    .note-title { font-weight: bold; margin-bottom: 2px; }

    /* Signature area */
    .sig-table { width: 100%; margin-top: 10px; border-collapse: collapse; }
    .sig-table td {
        width: 50%;
        text-align: center;
        padding-top: 22px;
        border-top: 1px solid #aaa;
        font-size: 7.5px;
        color: #555;
    }

    /* Footer */
    .footer {
        text-align: center;
        font-size: 6.5px;
        color: #aaa;
        border-top: 1px solid #eee;
        padding-top: 4px;
        margin-top: 8px;
    }
</style>
</head>
<body>

    <!-- Institution Header -->
    <div class="inst-header">
        <div class="inst-name">HOSTEL MANAGEMENT SYSTEM</div>
        <div class="inst-sub">Gate Pass Application Receipt</div>
    </div>

    <!-- Title -->
    <div class="title-banner">HOSTEL GATE PASS REQUEST</div>

    <!-- Request Number + Status -->
    <div class="request-no-wrap">
        <div class="request-no">' . htmlspecialchars($r['request_serial']) . '</div>
        <div class="request-date">Submitted: ' . htmlspecialchars($r['created_at']) . '</div>
        <div style="text-align:center; margin-top:4px;">
            <span class="status-badge">&#x231B; PENDING APPROVAL</span>
        </div>
    </div>

    <!-- Student Details -->
    <table class="details-table">
        <tr><td>Student Name</td><td>' . htmlspecialchars(strtoupper($r['student_name'])) . '</td></tr>
        <tr><td>Roll No</td><td>'      . htmlspecialchars($r['roll_no'])                   . '</td></tr>
        <tr><td>Class</td><td>'        . htmlspecialchars(strtoupper($r['class_name']))    . '</td></tr>
        <tr><td>Hostel / Block</td><td>' . htmlspecialchars(strtoupper($r['hostel_type'])) . ' &mdash; ' . htmlspecialchars(strtoupper($r['block_name'])) . '</td></tr>
        ' . $room_row . '
        <tr><td>Mobile</td><td>'       . htmlspecialchars($r['phone'])                     . '</td></tr>
        <tr><td>Pass Type</td><td><strong>' . $pass_label . '</strong></td></tr>
        <tr><td>Going To</td><td>'     . htmlspecialchars(strtoupper($r['district']))      . '</td></tr>
        <tr><td>Reason</td><td>'       . htmlspecialchars(strtoupper($r['reason']))        . '</td></tr>
        ' . $return_row . '
        <tr><td>Parent Name</td><td>'  . htmlspecialchars(strtoupper($r['parent_name']  ?? '')) . '</td></tr>
        <tr><td>Parent Mobile</td><td>'. htmlspecialchars($r['parent_phone'] ?? '')            . '</td></tr>
    </table>

    <!-- Important Note -->
    <div class="note-box">
        <div class="note-title">&#x26A0; IMPORTANT NOTE:</div>
        This receipt shows your request is <strong>PENDING</strong>
        &mdash; not yet approved. You must get this approved by the Hostel Staff
        before leaving the campus. Show this receipt to the staff at the gate for verification.
    </div>

    <!-- Signatures -->
    <table class="sig-table">
        <tr>
            <td>Student\'s Signature</td>
            <td>Staff Signature &amp; Stamp</td>
        </tr>
    </table>

    <!-- Footer -->
    <div class="footer">
        Printed: ' . date('d M Y') . ' &nbsp;|&nbsp; Request No: ' . htmlspecialchars($r['request_serial']) . ' &nbsp;|&nbsp; This is a computer-generated receipt.
    </div>

</body>
</html>';

// ── Generate PDF ──
$dompdf->loadHtml($html);

// A6 size points: 105mm x 148mm = 297.64pt x 419.53pt
$dompdf->setPaper([0, 0, 297.64, 419.53], 'portrait');
$dompdf->render();

// ── Stream as download ──
$filename = 'Receipt_' . preg_replace('/[^A-Za-z0-9\-]/', '_', $r['request_serial']) . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit();
?>

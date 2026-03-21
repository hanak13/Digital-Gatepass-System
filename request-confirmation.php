<?php
// request-confirmation.php - Generate PDF receipt for student
session_start();
require_once 'db_connect.php';
require_once 'dompdf-3.1.4/dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$serial = $_GET['serial'] ?? '';
if (empty($serial)) exit("Invalid request");

$stmt = $conn->prepare("SELECT * FROM gate_pass_requests WHERE request_serial = ?");
$stmt->bind_param("s", $serial);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
if (!$request) exit("Request not found");

// Generate HTML
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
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

        body { font-family: Arial, sans-serif; padding: 20px; }
        .header { text-align: center; border-bottom: 3px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; color: #333; }
        .status-badge { background: #ffc107; color: #000; padding: 5px 15px; border-radius: 5px; display: inline-block; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        td { padding: 8px; border: 1px solid #ddd; }
        td:first-child { background: #f5f5f5; font-weight: bold; width: 35%; }
        .footer { position: absolute; bottom: 20px; left: 20px; right: 20px; text-align: center; 
                  border-top: 2px solid #dc3545; padding-top: 10px; font-size: 12px; }
        .important { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Gate Pass Request Confirmation</h1>
        <p><strong>Request ID:</strong> '.$request['request_serial'].'</p>
        <span class="status-badge">⏳ PENDING APPROVAL</span>
    </div>
    
    <table>
        <tr><td>Student Name</td><td>'.$request['student_name'].'</td></tr>
        <tr><td>Roll Number</td><td>'.$request['roll_no'].'</td></tr>
        <tr><td>Class</td><td>'.$request['class_name'].'</td></tr>
        <tr><td>Room / Block</td><td>'.$request['room_no'].' / '.$request['block_name'].'</td></tr>
        <tr><td>Pass Type</td><td>'.($request['pass_type']=='DP'?'Day Pass':'Extended Pass').'</td></tr>
        <tr><td>Departure Date</td><td>'.date('d-M-Y', strtotime($request['out_date'])).'</td></tr>
        '.(($request['expected_return_date']) ? '<tr><td>Expected Return</td><td>'.date('d-M-Y', strtotime($request['expected_return_date'])).'</td></tr>' : '').'
        <tr><td>Destination</td><td>'.$request['destination'].' ('.$request['district'].')</td></tr>
        <tr><td>Reason</td><td>'.$request['reason'].'</td></tr>
        <tr><td>Contact</td><td>'.$request['phone_no'].'</td></tr>
        <tr><td>Parent Contact</td><td>'.$request['parent_contact'].'</td></tr>
        <tr><td>Requested On</td><td>'.date('d-M-Y h:i A', strtotime($request['created_at'])).'</td></tr>
    </table>
    
    <div class="footer">
        <p class="important">⚠ IMPORTANT NOTICE ⚠</p>
        <p><strong>Student MUST be present at the security gate at the approved time.</strong></p>
        <p>This is a request confirmation only. Wait for staff approval before leaving the hostel.</p>
        <p><em>Generated on: '.date('d-M-Y h:i A').'</em></p>
    </div>
</body>
</html>';

// Generate PDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("GatePass_Request_".$serial.".pdf", ["Attachment" => false]);
?>
<?php
include 'security-check.php';
include 'db_connect.php';

if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}

$table_id = intval($_GET['table_id'] ?? 0);

// Get table metadata
$table_query = "SELECT * FROM dynamic_tables WHERE id = $table_id";
$table_result = mysqli_query($conn, $table_query);

if (!$table_result || mysqli_num_rows($table_result) == 0) {
    die("Table not found!");
}

$table_meta = mysqli_fetch_assoc($table_result);
$table_name = 'dt_' . $table_meta['table_name'];
$display_name = $table_meta['display_name'];

// Get columns
$columns_query = "SELECT * FROM dynamic_table_columns WHERE table_id = $table_id ORDER BY column_order ASC";
$columns_result = mysqli_query($conn, $columns_query);
$columns = [];
while($col = mysqli_fetch_assoc($columns_result)) {
    $columns[] = $col;
}

// Build filters
$where_conditions = [];
foreach ($columns as $col) {
    if ($col['is_filterable'] && isset($_GET['filter_' . $col['column_name']]) && $_GET['filter_' . $col['column_name']] !== '') {
        $filter_value = mysqli_real_escape_string($conn, $_GET['filter_' . $col['column_name']]);
        $where_conditions[] = "`{$col['column_name']}` LIKE '%{$filter_value}%'";
    }
}

$start_date = mysqli_real_escape_string($conn, $_GET['start_date'] ?? date('Y-m-01'));
$end_date = mysqli_real_escape_string($conn, $_GET['end_date'] ?? date('Y-m-t'));
$where_conditions[] = "created_at BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'";

$where_clause = count($where_conditions) > 0 ? "WHERE " . implode(" AND ", $where_conditions) : "";
$data_query = "SELECT * FROM `{$table_name}` {$where_clause} ORDER BY created_at DESC";
$data_result = mysqli_query($conn, $data_query);
$total_records = mysqli_num_rows($data_result);

// Load dompdf
require_once 'dompdf-3.1.4/dompdf/autoload.inc.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);

// Build HTML content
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

        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 3px solid #003366;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            color: #003366;
            font-size: 20px;
        }
        .header p {
            margin: 5px 0;
            color: #666;
            font-size: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 9px;
        }
        th {
            background-color: #003366;
            color: white;
            padding: 8px 5px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #000;
        }
        td {
            padding: 6px 5px;
            border: 1px solid #ddd;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 8px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .summary {
            background: #f0f0f0;
            padding: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #003366;
        }
        .summary strong {
            color: #003366;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>' . htmlspecialchars($display_name) . '</h1>
        <p>Hostel Management System</p>
        <p>Generated on: ' . date('d-M-Y h:i A') . ' | Generated by: ' . htmlspecialchars($_SESSION['staff_user']) . '</p>
    </div>
    
    <div class="summary">
        <strong>Report Summary</strong><br>
        Date Range: ' . date('d-M-Y', strtotime($start_date)) . ' to ' . date('d-M-Y', strtotime($end_date)) . '<br>
        Total Records: ' . $total_records . '
    </div>
    
    <table>
        <thead>
            <tr>
                <th style="width: 30px;">#</th>';

foreach ($columns as $col) {
    $html .= '<th>' . htmlspecialchars($col['display_name']) . '</th>';
}

$html .= '
                <th>Created At</th>
                <th>By</th>
            </tr>
        </thead>
        <tbody>';

$row_num = 1;
while ($row = mysqli_fetch_assoc($data_result)) {
    $html .= '<tr>';
    $html .= '<td>' . $row_num++ . '</td>';
    
    foreach ($columns as $col) {
        $value = $row[$col['column_name']] ?? '-';
        
        // Format based on data type
        if ($col['data_type'] == 'DATE' && $value && $value != '-') {
            $value = date('d-M-Y', strtotime($value));
        } elseif ($col['data_type'] == 'DATETIME' && $value && $value != '-') {
            $value = date('d-M-Y h:i A', strtotime($value));
        } elseif ($col['data_type'] == 'DECIMAL' && $value && $value != '-') {
            $value = number_format($value, 2);
        } elseif ($col['data_type'] == 'BOOLEAN' && $value !== '-') {
            $value = $value ? 'Yes' : 'No';
        }
        
        $html .= '<td>' . htmlspecialchars($value) . '</td>';
    }
    
    $html .= '<td style="font-size: 8px;">' . date('d-M-Y h:i A', strtotime($row['created_at'])) . '</td>';
    $html .= '<td>' . htmlspecialchars($row['created_by'] ?? 'System') . '</td>';
    $html .= '</tr>';
}

$html .= '
        </tbody>
    </table>
    
    <div class="footer">
        <p>This is a system-generated report from Hostel Management System</p>
        <p>Printed on: ' . date('d-M-Y h:i:s A') . '</p>
    </div>
</body>
</html>';

// Load HTML
$dompdf->loadHtml($html);

// Set paper size
$dompdf->setPaper('A4', 'landscape');

// Render PDF
$dompdf->render();

// Output PDF
$filename = $table_meta['table_name'] . '_' . date('Y-m-d_His') . '.pdf';
$dompdf->stream($filename, array("Attachment" => true));
exit();
?>
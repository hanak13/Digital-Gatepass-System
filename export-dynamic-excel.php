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

// ── Filter columns if ?cols= param passed from export modal ──
$selected_cols = [];
if (!empty($_GET['cols'])) {
    $selected_cols = array_map('trim', explode(',', $_GET['cols']));
    // Keep only valid column names (security check)
    $valid_names = array_column($columns, 'column_name');
    $valid_names[] = 'created_at';
    $valid_names[] = 'created_by';
    $selected_cols = array_filter($selected_cols, fn($c) => in_array($c, $valid_names));
    // Filter $columns array to only selected ones
    $columns = array_filter($columns, fn($c) => in_array($c['column_name'], $selected_cols));
    $columns = array_values($columns);
}
// Show created_at and created_by only if selected (or all selected)
$show_created_at = empty($selected_cols) || in_array('created_at', $selected_cols);
$show_created_by = empty($selected_cols) || in_array('created_by', $selected_cols);

// Build filters (same as view page)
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

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="' . $table_meta['table_name'] . '_' . date('Y-m-d_His') . '.xls"');
header('Cache-Control: max-age=0');

// Output Excel content
echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
echo '<head>';
echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />';
echo '<style>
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
';
echo 'table { border-collapse: collapse; width: 100%; }';
echo 'th { background-color: #003366; color: white; font-weight: bold; padding: 10px; border: 1px solid #000; text-align: left; }';
echo 'td { padding: 8px; border: 1px solid #ccc; }';
echo 'tr:nth-child(even) { background-color: #f2f2f2; }';
echo '</style>';
echo '</head>';
echo '<body>';

echo '<h2>' . htmlspecialchars($display_name) . '</h2>';
echo '<p>Generated on: ' . date('d-M-Y h:i A') . '</p>';
echo '<p>Generated by: ' . htmlspecialchars($_SESSION['staff_user']) . '</p>';
echo '<br>';

echo '<table border="1">';
echo '<thead><tr>';
echo '<th>#</th>';
foreach ($columns as $col) {
    echo '<th>' . htmlspecialchars($col['display_name']) . '</th>';
}
if ($show_created_at) echo '<th>Created At</th>';
if ($show_created_by) echo '<th>Created By</th>';
echo '</tr></thead>';

echo '<tbody>';
$row_num = 1;
while ($row = mysqli_fetch_assoc($data_result)) {
    echo '<tr>';
    echo '<td>' . $row_num++ . '</td>';
    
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
        
        echo '<td>' . htmlspecialchars($value) . '</td>';
    }
    
    if ($show_created_at) echo '<td>' . date('d-M-Y h:i A', strtotime($row['created_at'])) . '</td>';
    if ($show_created_by) echo '<td>' . htmlspecialchars($row['created_by'] ?? 'System') . '</td>';
    echo '</tr>';
}
echo '</tbody>';
echo '</table>';

echo '</body>';
echo '</html>';
exit();
?>
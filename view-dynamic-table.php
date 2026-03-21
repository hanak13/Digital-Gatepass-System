<?php
include 'security-check.php';
include 'db_connect.php';
require_once 'uppercase-sanitizer.php';

if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}

// Get table ID
$table_id = intval($_GET['table_id'] ?? 0);

// Get table metadata
$table_query = "SELECT * FROM dynamic_tables WHERE id = $table_id AND is_active = 1";
$table_result = mysqli_query($conn, $table_query);

if (!$table_result || mysqli_num_rows($table_result) == 0) {
    die("Table not found or inactive!");
}

$table_meta = mysqli_fetch_assoc($table_result);
$table_name = 'dt_' . $table_meta['table_name'];
$display_name = $table_meta['display_name'];

// Get column metadata
$columns_query = "SELECT * FROM dynamic_table_columns WHERE table_id = $table_id ORDER BY column_order ASC";
$columns_result = mysqli_query($conn, $columns_query);
$columns = [];
while($col = mysqli_fetch_assoc($columns_result)) {
    $columns[] = $col;
}

// SAFETY CHECK: Cross-check metadata against actual DB table columns.
// This prevents crashes when a column was saved to metadata but ALTER TABLE failed
// (e.g. DATE column with NOT NULL crash). Orphan metadata columns are silently skipped.
$actual_cols_result = mysqli_query($conn, "SHOW COLUMNS FROM `{$table_name}`");
$actual_col_names = [];
if ($actual_cols_result) {
    while ($ac = mysqli_fetch_assoc($actual_cols_result)) {
        $actual_col_names[] = $ac['Field'];
    }
}
$columns = array_values(array_filter($columns, function($col) use ($actual_col_names) {
    return in_array($col['column_name'], $actual_col_names);
}));

// Build filters
$where_conditions = [];
$filter_params = [];

foreach ($columns as $col) {
    if ($col['is_filterable'] && isset($_GET['filter_' . $col['column_name']]) && $_GET['filter_' . $col['column_name']] !== '') {
        $filter_value = mysqli_real_escape_string($conn, $_GET['filter_' . $col['column_name']]);
        $where_conditions[] = "`{$col['column_name']}` LIKE '%{$filter_value}%'";
        $filter_params[$col['column_name']] = $filter_value;
    }
}

// Date range filter
$start_date = mysqli_real_escape_string($conn, $_GET['start_date'] ?? date('Y-m-01'));
$end_date = mysqli_real_escape_string($conn, $_GET['end_date'] ?? date('Y-m-t'));
$where_conditions[] = "created_at BETWEEN '$start_date 00:00:00' AND '$end_date 23:59:59'";

// Build query
$where_clause = count($where_conditions) > 0 ? "WHERE " . implode(" AND ", $where_conditions) : "";
$data_query = "SELECT * FROM `{$table_name}` {$where_clause} ORDER BY created_at DESC";
$data_result = mysqli_query($conn, $data_query);
$total_records = mysqli_num_rows($data_result);

// Get distinct values for filterable columns
$filter_options = [];
foreach ($columns as $col) {
    if ($col['is_filterable']) {
        $distinct_query = "SELECT DISTINCT `{$col['column_name']}` FROM `{$table_name}` WHERE `{$col['column_name']}` IS NOT NULL AND `{$col['column_name']}` != '' ORDER BY `{$col['column_name']}`";
        $distinct_result = mysqli_query($conn, $distinct_query);
        $filter_options[$col['column_name']] = [];
        if ($distinct_result) {
            while($row = mysqli_fetch_assoc($distinct_result)) {
                $filter_options[$col['column_name']][] = $row[$col['column_name']];
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($display_name); ?> | Data View</title>
    <?php include 'session-monitor-header.php'; ?>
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
        body { background: #f1f5f9; }
        .main-content { margin-left: 250px; padding: 20px; }
        .container { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
        }
        
        .page-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-title h2 {
            font-size: 28px;
            margin: 0;
        }
        
        .page-title p {
            opacity: 0.9;
            font-size: 13px;
            margin-top: 5px;
        }
        
        .count-badge {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            margin-bottom: 25px;
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .filter-group label {
            font-size: 11px;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            min-width: 150px;
            font-size: 14px;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-download {
            padding: 10px 15px;
            border-radius: 4px;
            color: white;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .btn-add-record {
            background: #10b981;
            padding: 10px 20px;
            border-radius: 6px;
            color: white;
            text-decoration: none;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }
        
        .btn-add-record:hover {
            background: #059669;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        }
        
        .table-wrapper {
            overflow-x: auto;
            margin-top: 10px;
            max-height: 600px;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 800px;
        }
        
        th {
            background: #1e293b;
            color: white;
            padding: 12px 10px;
            text-align: left;
            position: sticky;
            top: 0;
            white-space: nowrap;
            z-index: 10;
            font-weight: 600;
        }
        
        td {
            padding: 12px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        
        tbody tr:hover {
            background: #f8fafc;
        }
        
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #94a3b8;
        }
        
        .no-data i {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
            opacity: 0.5;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .btn-action {
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .btn-edit {
            background: #f59e0b;
            color: white;
        }
        
        .btn-edit:hover {
            background: #d97706;
        }
        
        .btn-delete {
            background: #ef4444;
            color: white;
        }
        
        .btn-delete:hover {
            background: #dc2626;
        }

        .export-buttons {
            margin-left: auto;
            display: flex;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
            
            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            .export-buttons {
                margin-left: 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="page-header">
        <div class="page-title">
            <div>
                <h2><i class="fas fa-table"></i> <?php echo htmlspecialchars($display_name); ?></h2>
                <p>Database: <code style="background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 4px;"><?php echo htmlspecialchars($table_meta['table_name']); ?></code></p>
            </div>
        </div>
        
        <div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
            <span class="count-badge"><i class="fas fa-database"></i> <?php echo $total_records; ?> Records</span>
            <a href="add-dynamic-record.php?table_id=<?php echo $table_id; ?>" class="btn-add-record">
                <i class="fas fa-plus-circle"></i> Add New Record
            </a>
        </div>
    </div>

    <div class="container">
        <form method="GET" class="filter-form" id="filterForm">
            <input type="hidden" name="table_id" value="<?php echo $table_id; ?>">
            
            <?php foreach ($columns as $col): ?>
                <?php if ($col['is_filterable'] && count($filter_options[$col['column_name']]) > 0): ?>
                    <div class="filter-group">
                        <label><i class="fas fa-filter"></i> <?php echo htmlspecialchars($col['display_name']); ?></label>
                        <select name="filter_<?php echo $col['column_name']; ?>" onchange="document.getElementById('filterForm').submit()">
                            <option value="">All <?php echo htmlspecialchars($col['display_name']); ?></option>
                            <?php foreach ($filter_options[$col['column_name']] as $option): ?>
                                <option value="<?php echo htmlspecialchars($option); ?>" 
                                    <?php if (isset($filter_params[$col['column_name']]) && $filter_params[$col['column_name']] == $option) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($option); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            
            <div class="filter-group">
                <label><i class="far fa-calendar"></i> Start Date</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>" onchange="document.getElementById('filterForm').submit()">
            </div>
            
            <div class="filter-group">
                <label><i class="far fa-calendar"></i> End Date</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>" onchange="document.getElementById('filterForm').submit()">
            </div>
            
            <div class="export-buttons">
                <!-- Excel/PDF buttons now open column selector modal -->
                <button type="button" onclick="openExportModal('excel')" class="btn-download" style="background:#16a34a;">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
                <button type="button" onclick="openExportModal('pdf')" class="btn-download" style="background:#dc2626;">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
            </div>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <?php foreach ($columns as $col): ?>
                            <th><?php echo htmlspecialchars($col['display_name']); ?></th>
                        <?php endforeach; ?>
                        <th>Created At</th>
                        <th>Created By</th>
                        <th style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total_records == 0): ?>
                        <tr>
                            <td colspan="<?php echo count($columns) + 4; ?>" class="no-data">
                                <i class="fas fa-inbox"></i>
                                <p style="font-size: 16px; font-weight: 600; margin-bottom: 8px;">No Records Found</p>
                                <p>No records match your filter criteria. Try adjusting the filters or add a new record.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $row_num = 1;
                        while($row = mysqli_fetch_assoc($data_result)): 
                        ?>
                        <tr>
                            <td style="font-weight: 600; color: #64748b;"><?php echo $row_num++; ?></td>
                            <?php foreach ($columns as $col): ?>
                                <td>
                                    <?php 
                                    $value = $row[$col['column_name']] ?? '-';
                                    // Format based on data type
                                    if ($col['data_type'] == 'DATE' && $value && $value != '-') {
                                        echo '<i class="far fa-calendar"></i> ' . date('d-M-Y', strtotime($value));
                                    } elseif ($col['data_type'] == 'DATETIME' && $value && $value != '-') {
                                        echo '<i class="far fa-clock"></i> ' . date('d-M-Y h:i A', strtotime($value));
                                    } elseif ($col['data_type'] == 'DECIMAL' && $value && $value != '-') {
                                        echo '<i class="fas fa-rupee-sign"></i> ' . number_format($value, 2);
                                    } elseif ($col['data_type'] == 'BOOLEAN' && $value !== '-') {
                                        echo $value ? '<span style="color: #10b981;"><i class="fas fa-check-circle"></i> Yes</span>' : '<span style="color: #ef4444;"><i class="fas fa-times-circle"></i> No</span>';
                                    } else {
                                        echo htmlspecialchars($value);
                                    }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                            <td style="white-space: nowrap;">
                                <i class="far fa-clock"></i> <?php echo date('d-M-Y h:i A', strtotime($row['created_at'])); ?>
                            </td>
                            <td>
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($row['created_by'] ?? 'System'); ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="add-dynamic-record.php?table_id=<?php echo $table_id; ?>&edit_id=<?php echo $row['id']; ?>" class="btn-action btn-edit">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="delete-dynamic-record.php?table_id=<?php echo $table_id; ?>&record_id=<?php echo $row['id']; ?>" 
                                       class="btn-action btn-delete"
                                       onclick="return confirm('Are you sure you want to delete this record? This action cannot be undone.')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'staff-footer.php'; ?>

<!-- ═══════════════════════════════════════
     COLUMN SELECTOR — EXPORT MODAL
     ═══════════════════════════════════════ -->
<div id="exportModalOverlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:14px; width:100%; max-width:480px; margin:16px; box-shadow:0 20px 50px rgba(0,0,0,0.2); font-family:'Segoe UI',sans-serif; overflow:hidden;">

        <!-- Header -->
        <div style="background:#166534; color:white; padding:18px 24px; display:flex; justify-content:space-between; align-items:center;">
            <div>
                <div style="font-size:16px; font-weight:700;"><i class="fas fa-columns"></i> Select Columns to Export</div>
                <div style="font-size:12px; opacity:.8; margin-top:3px;">Choose which columns to include in the download</div>
            </div>
            <button onclick="closeExportModal()" style="background:rgba(255,255,255,0.2); border:none; color:white; width:32px; height:32px; border-radius:50%; cursor:pointer; font-size:18px; line-height:1;">&times;</button>
        </div>

        <!-- Select All / None -->
        <div style="padding:12px 24px; background:#f8fafc; border-bottom:1px solid #e2e8f0; display:flex; gap:10px;">
            <button onclick="selectAllCols(true)"  style="background:#166534; color:white; border:none; padding:6px 14px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                <i class="fas fa-check-double"></i> Select All
            </button>
            <button onclick="selectAllCols(false)" style="background:#6b7280; color:white; border:none; padding:6px 14px; border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                <i class="fas fa-times"></i> Clear All
            </button>
            <span id="colSelectedCount" style="margin-left:auto; font-size:12px; color:#6b7280; align-self:center;">0 selected</span>
        </div>

        <!-- Column checkboxes -->
        <div style="padding:16px 24px; max-height:320px; overflow-y:auto;" id="exportColList">
            <!-- Populated by JS -->
        </div>

        <!-- Footer buttons -->
        <div style="padding:16px 24px; border-top:1px solid #e2e8f0; display:flex; gap:10px; justify-content:flex-end;">
            <button onclick="closeExportModal()" style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; padding:10px 20px; border-radius:8px; font-weight:600; cursor:pointer;">
                Cancel
            </button>
            <button onclick="doExport()" id="exportBtn" style="background:#166534; color:white; border:none; padding:10px 24px; border-radius:8px; font-weight:700; cursor:pointer; font-size:14px;">
                <i class="fas fa-download"></i> Download
            </button>
        </div>
    </div>
</div>

<style>
.export-col-item {
    display:flex; align-items:center; gap:10px;
    padding:10px 12px; border-radius:8px; margin-bottom:6px;
    border:1.5px solid #e2e8f0; cursor:pointer;
    transition:all .15s; user-select:none;
}
.export-col-item:hover   { border-color:#166534; background:#f0fdf4; }
.export-col-item.checked { border-color:#166534; background:#dcfce7; }
.export-col-item input   { accent-color:#166534; width:16px; height:16px; cursor:pointer; }
.export-col-item label   { font-size:14px; font-weight:500; color:#374151; cursor:pointer; flex:1; }
.export-col-item .col-type { font-size:10px; background:#e0e7ff; color:#4338ca; padding:2px 6px; border-radius:4px; font-weight:700; }
</style>

<script>
var exportType   = 'excel';
var exportParams = '<?php echo addslashes(http_build_query($_GET)); ?>';

// Column data from PHP
var exportCols = [
    <?php
    // Re-fetch columns for JS
    $cols_js = mysqli_query($conn, "SELECT column_name, display_name, data_type FROM dynamic_table_columns WHERE table_id = $table_id ORDER BY column_order ASC");
    $js_items = [];
    while ($cj = mysqli_fetch_assoc($cols_js)) {
        $js_items[] = '{name:"' . addslashes($cj['column_name']) . '",label:"' . addslashes($cj['display_name']) . '",type:"' . $cj['data_type'] . '"}';
    }
    echo implode(',', $js_items);
    ?>
];

function openExportModal(type) {
    exportType = type;
    // Update download button color
    var btn = document.getElementById('exportBtn');
    btn.style.background = (type === 'excel') ? '#16a34a' : '#dc2626';
    btn.innerHTML = '<i class="fas fa-file-' + (type === 'excel' ? 'excel' : 'pdf') + '"></i> Download ' + type.toUpperCase();

    // Build column checkboxes
    var html = '';
    exportCols.forEach(function(col) {
        html += '<div class="export-col-item checked" onclick="toggleColCheck(this)">' +
                '<input type="checkbox" checked id="ec_' + col.name + '" value="' + col.name + '">' +
                '<label for="ec_' + col.name + '">' + col.label + '</label>' +
                '<span class="col-type">' + col.type.toLowerCase() + '</span>' +
                '</div>';
    });
    // Always include created_at and created_by as optional
    html += '<div class="export-col-item checked" onclick="toggleColCheck(this)">' +
            '<input type="checkbox" checked id="ec_created_at" value="created_at">' +
            '<label for="ec_created_at">Entry Date &amp; Time</label>' +
            '<span class="col-type">datetime</span>' +
            '</div>';
    html += '<div class="export-col-item checked" onclick="toggleColCheck(this)">' +
            '<input type="checkbox" checked id="ec_created_by" value="created_by">' +
            '<label for="ec_created_by">Added By (Staff)</label>' +
            '<span class="col-type">text</span>' +
            '</div>';

    document.getElementById('exportColList').innerHTML = html;
    updateColCount();
    document.getElementById('exportModalOverlay').style.display = 'flex';
}

function closeExportModal() {
    document.getElementById('exportModalOverlay').style.display = 'none';
}

function toggleColCheck(el) {
    var cb = el.querySelector('input[type=checkbox]');
    cb.checked = !cb.checked;
    el.classList.toggle('checked', cb.checked);
    updateColCount();
}

function selectAllCols(val) {
    document.querySelectorAll('#exportColList input[type=checkbox]').forEach(function(cb) {
        cb.checked = val;
        cb.closest('.export-col-item').classList.toggle('checked', val);
    });
    updateColCount();
}

function updateColCount() {
    var checked = document.querySelectorAll('#exportColList input[type=checkbox]:checked').length;
    document.getElementById('colSelectedCount').textContent = checked + ' selected';
}

function doExport() {
    // Collect selected columns
    var selected = [];
    document.querySelectorAll('#exportColList input[type=checkbox]:checked').forEach(function(cb) {
        selected.push(cb.value);
    });

    if (selected.length === 0) { alert('Please select at least one column!'); return; }

    // Build URL
    var base = (exportType === 'excel') ? 'export-dynamic-excel.php' : 'export-dynamic-pdf.php';
    var url  = base + '?table_id=<?php echo $table_id; ?>&' + exportParams + '&cols=' + encodeURIComponent(selected.join(','));
    window.location.href = url;
    closeExportModal();
}

// Close on overlay click
document.getElementById('exportModalOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeExportModal();
});
</script>

</body>
</html>
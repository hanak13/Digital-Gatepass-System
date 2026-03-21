<?php
include 'security-check.php';
include 'db_connect.php';

// Only Admin allowed
if (!isset($_SESSION['staff_user']) || $_SESSION['role'] != 'Admin') {
    header("Location: staff-options.php");
    exit();
}

$message = '';
$message_type = '';
$admin_user = $_SESSION['staff_user'];

// ─────────────────────────────────────────────
// 1. CREATE NEW TABLE
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_table'])) {
    $table_name   = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($_POST['table_name'])));
    $display_name = cleanInput($conn, $_POST['display_name']);
    $description  = cleanInput($conn, $_POST['description']);

    if (empty($table_name) || empty($display_name)) {
        $message = 'Table name and display name are required!';
        $message_type = 'error';
    } else {
        $check = mysqli_query($conn, "SELECT id FROM dynamic_tables WHERE table_name = '$table_name'");
        if (mysqli_num_rows($check) > 0) {
            $message = 'A table with this name already exists!';
            $message_type = 'error';
        } else {
            $sql = "INSERT INTO dynamic_tables (table_name, display_name, description, created_by)
                    VALUES ('$table_name', '$display_name', '$description', '$admin_user')";
            if (mysqli_query($conn, $sql)) {
                $actual = 'dt_' . $table_name;
                $create_sql = "CREATE TABLE IF NOT EXISTS `$actual` (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    created_by VARCHAR(100),
                    updated_by VARCHAR(100)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

                if (mysqli_query($conn, $create_sql)) {
                    // FIX: Prepared statement for audit log; new_data = table definition summary
                    $log_new = json_encode(['display_name' => $display_name, 'created_by' => $admin_user]);
                    $log_ip_c = $_SERVER['REMOTE_ADDR'];
                    $log_op_c = 'CREATE';
                    $log_stmt_c = mysqli_prepare($conn, "INSERT INTO dynamic_table_audit_log (table_name, operation, new_data, performed_by, ip_address) VALUES (?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($log_stmt_c, 'sssss', $table_name, $log_op_c, $log_new, $admin_user, $log_ip_c);
                    mysqli_stmt_execute($log_stmt_c);
                    mysqli_stmt_close($log_stmt_c);
                    $message = "Table \"$display_name\" created! Now add columns to it below.";
                    $message_type = 'success';
                } else {
                    $message = 'Error creating DB table: ' . mysqli_error($conn);
                    $message_type = 'error';
                }
            } else {
                $message = 'Error: ' . mysqli_error($conn);
                $message_type = 'error';
            }
        }
    }
}

// ─────────────────────────────────────────────
// 2. ADD COLUMN TO TABLE
// ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_column'])) {
    $table_id      = (int)$_POST['table_id'];
    $column_name   = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($_POST['column_name'])));
    $display_name  = cleanInput($conn, $_POST['column_display_name']);
    $data_type     = $_POST['data_type'];
    $max_length    = (int)$_POST['max_length'];
    $is_required   = isset($_POST['is_required'])   ? 1 : 0;
    $is_unique     = isset($_POST['is_unique'])      ? 1 : 0;
    $is_searchable = isset($_POST['is_searchable'])  ? 1 : 0;
    $is_filterable = isset($_POST['is_filterable'])  ? 1 : 0;
    $default_value = cleanInput($conn, $_POST['default_value']);
    $section_group = cleanInput($conn, $_POST['section_group'] ?? '');
    $allow_other   = isset($_POST['allow_other'])  ? 1 : 0;
    $help_text     = cleanInput($conn, $_POST['help_text'] ?? '');

    $table_info   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT table_name FROM dynamic_tables WHERE id = $table_id"));
    $actual_table = 'dt_' . $table_info['table_name'];

    $order_row    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(column_order) as mo FROM dynamic_table_columns WHERE table_id = $table_id"));
    $column_order = ($order_row['mo'] ?? 0) + 1;

    $meta_sql = "INSERT INTO dynamic_table_columns
                 (table_id, column_name, display_name, data_type, max_length, is_required, is_unique,
                  default_value, column_order, is_searchable, is_filterable, section_group, allow_other, help_text)
                 VALUES ($table_id, '$column_name', '$display_name', '$data_type', $max_length,
                         $is_required, $is_unique, '$default_value', $column_order, $is_searchable, $is_filterable,
                         " . ($section_group ? "'$section_group'" : "NULL") . ", $allow_other,
                         " . ($help_text ? "'$help_text'" : "NULL") . ")";

    if (mysqli_query($conn, $meta_sql)) {
        // Map data type to SQL
        $sql_type_map = [
            'VARCHAR'  => "VARCHAR($max_length)",
            'EMAIL'    => "VARCHAR($max_length)",
            'PHONE'    => "VARCHAR($max_length)",
            'TEXT'     => "TEXT",
            'INT'      => "INT",
            'DECIMAL'  => "DECIMAL(10,2)",
            'DATE'     => "DATE",
            'DATETIME' => "DATETIME",
            'BOOLEAN'  => "TINYINT(1)",
        ];
        $sql_type = $sql_type_map[$data_type] ?? "VARCHAR(255)";

        // FIX: DATE/DATETIME with NOT NULL + no default crashes MySQL strict mode
        // So we always keep date columns nullable
        if (in_array($data_type, ['DATE', 'DATETIME'])) {
            $null_clause    = "NULL";
            $default_clause = !empty($default_value) ? "DEFAULT '$default_value'" : "DEFAULT NULL";
        } else {
            $null_clause    = $is_required ? "NOT NULL" : "NULL";
            $default_clause = !empty($default_value) ? "DEFAULT '$default_value'" : "";
        }

        $unique_clause = $is_unique ? "UNIQUE" : "";
        $alter_sql = "ALTER TABLE `$actual_table` ADD COLUMN `$column_name` $sql_type $null_clause $unique_clause $default_clause";

        if (mysqli_query($conn, $alter_sql)) {
            $message = "Column \"$display_name\" added successfully!";
            $message_type = 'success';
        } else {
            $message = 'Error adding column: ' . mysqli_error($conn);
            $message_type = 'error';
        }
    } else {
        $message = 'Error saving column info: ' . mysqli_error($conn);
        $message_type = 'error';
    }
}

// ─────────────────────────────────────────────
// 3. DELETE TABLE
// ─────────────────────────────────────────────
if (isset($_GET['delete_table'])) {
    $table_id   = (int)$_GET['delete_table'];
    $table_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT table_name FROM dynamic_tables WHERE id = $table_id"));
    $table_name = $table_info['table_name'];

    if (mysqli_query($conn, "DELETE FROM dynamic_tables WHERE id = $table_id")) {
        mysqli_query($conn, "DROP TABLE IF EXISTS `dt_$table_name`");
        // FIX: Prepared statement; old_data = table name being dropped
        $log_old_d = json_encode(['table_name' => $table_name, 'dropped_by' => $admin_user]);
        $log_ip_d  = $_SERVER['REMOTE_ADDR'];
        $log_op_d  = 'DELETE';
        $log_stmt_d = mysqli_prepare($conn, "INSERT INTO dynamic_table_audit_log (table_name, operation, old_data, performed_by, ip_address) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($log_stmt_d, 'sssss', $table_name, $log_op_d, $log_old_d, $admin_user, $log_ip_d);
        mysqli_stmt_execute($log_stmt_d);
        mysqli_stmt_close($log_stmt_d);
        $message = 'Table deleted successfully.';
        $message_type = 'success';
    }
}

// Fetch all active tables
$tables_result = mysqli_query($conn, "SELECT * FROM dynamic_tables WHERE is_active = 1 ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Custom Tables | Admin</title>
    <?php include 'session-monitor-header.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="uppercase-input-solution.js"></script>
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
        .main-content { margin-left: 250px; padding: 24px; }

        /* ── Header ── */
        .page-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 22px 28px;
            border-radius: 12px;
            margin-bottom: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .page-header h1 { font-size: 24px; margin-bottom: 4px; }
        .page-header p  { font-size: 13px; opacity: .85; }

        /* ── Alert ── */
        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        .alert-error   { background: #fee2e2; color: #991b1b; border-left: 4px solid #ef4444; }

        /* ── Create Table Panel ── */
        .create-panel {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            margin-bottom: 24px;
            overflow: hidden;
        }
        .create-panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 24px;
            cursor: pointer;
            user-select: none;
            border-bottom: 1px solid transparent;
            transition: border-color .2s;
        }
        .create-panel-header.open { border-color: #e5e7eb; }
        .create-panel-header h2 { font-size: 17px; color: #1f2937; display: flex; align-items: center; gap: 8px; }
        .toggle-icon { font-size: 18px; color: #6b7280; transition: transform .25s; }
        .toggle-icon.rotated { transform: rotate(180deg); }
        .create-panel-body { display: none; padding: 24px; }
        .create-panel-body.open { display: block; }

        /* ── Forms ── */
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 14px;
            margin-bottom: 14px;
        }
        .form-group { display: flex; flex-direction: column; gap: 5px; }
        .form-group label { font-size: 13px; font-weight: 600; color: #374151; }
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 9px 12px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            font-size: 14px;
            transition: border-color .2s, box-shadow .2s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,.12);
        }
        .form-group small { font-size: 11px; color: #9ca3af; }
        .check-row { display: flex; flex-wrap: wrap; gap: 18px; margin-bottom: 16px; }
        .check-item { display: flex; align-items: center; gap: 7px; font-size: 13px; color: #374151; cursor: pointer; }
        .check-item input { width: 15px; height: 15px; cursor: pointer; }
        .form-actions { display: flex; justify-content: flex-end; gap: 10px; }

        /* ── Buttons ── */
        .btn {
            padding: 9px 18px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all .2s;
        }
        .btn-purple { background: linear-gradient(135deg,#667eea,#764ba2); color: white; }
        .btn-purple:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(102,126,234,.4); }
        .btn-green  { background: #10b981; color: white; }
        .btn-green:hover { background: #059669; }
        .btn-red    { background: #ef4444; color: white; }
        .btn-red:hover { background: #dc2626; }
        .btn-gray   { background: #6b7280; color: white; }
        .btn-sm { padding: 6px 13px; font-size: 12px; }

        /* ── Tables Grid ── */
        .tables-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
            gap: 20px;
        }

        /* ── Table Card ── */
        .table-card {
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
            transition: border-color .25s, box-shadow .25s;
        }
        .table-card:hover {
            border-color: #667eea;
            box-shadow: 0 4px 16px rgba(102,126,234,.18);
        }
        .card-top { padding: 18px 20px 14px; }
        .card-top-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 6px;
        }
        .card-title { font-size: 17px; font-weight: 700; color: #1f2937; }
        .card-badge {
            background: #ede9fe;
            color: #7c3aed;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 9px;
            border-radius: 10px;
            white-space: nowrap;
            margin-left: 8px;
        }
        .card-desc { font-size: 13px; color: #6b7280; margin-bottom: 10px; }
        .card-meta { display: flex; gap: 14px; font-size: 12px; color: #9ca3af; }
        .card-meta span { display: flex; align-items: center; gap: 5px; }

        /* ── Column List ── */
        .col-section { border-top: 1px solid #f3f4f6; }
        .col-list-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            cursor: pointer;
            user-select: none;
        }
        .col-list-header:hover { background: #f9fafb; }
        .col-list-body { display: none; padding: 0 20px 4px; }
        .col-list-body.open { display: block; }
        .col-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 10px;
            background: #f9fafb;
            border-radius: 6px;
            margin-bottom: 5px;
            font-size: 13px;
        }
        .col-item-name { font-weight: 600; color: #1f2937; }
        .col-item-meta { font-size: 11px; color: #9ca3af; margin-top: 2px; }
        .col-tags { display: flex; gap: 4px; flex-shrink: 0; }
        .tag {
            font-size: 10px;
            padding: 2px 7px;
            border-radius: 8px;
            font-weight: 600;
        }
        .tag-req  { background: #fee2e2; color: #991b1b; }
        .tag-uni  { background: #dbeafe; color: #1d4ed8; }
        .tag-date { background: #d1fae5; color: #065f46; }

        /* ── Add Column Inline ── */
        .add-col-toggle {
            width: 100%;
            background: #f9fafb;
            border: 1.5px dashed #d1d5db;
            border-radius: 8px;
            padding: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #667eea;
            cursor: pointer;
            text-align: center;
            margin: 6px 0 12px;
            transition: background .2s, border-color .2s;
        }
        .add-col-toggle:hover { background: #ede9fe; border-color: #667eea; }
        .add-col-form { display: none; }
        .add-col-form.open { display: block; }
        .add-col-inner {
            background: #f9fafb;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 12px;
        }

        /* ── Card Actions ── */
        .card-actions {
            padding: 12px 20px;
            background: #f9fafb;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            border-top: 1px solid #f3f4f6;
        }

        /* ── Empty State ── */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
            grid-column: 1/-1;
        }
        .empty-state i { font-size: 52px; margin-bottom: 14px; display: block; }

        @media (max-width: 768px) {
            .main-content { margin-left: 0; }
            .tables-grid  { grid-template-columns: 1fr; }
            .form-row     { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="main-content">

    <!-- ── Page Header ── -->
    <div class="page-header">
        <div>
            <h1><i class="fas fa-table"></i> Custom Tables</h1>
            <p>Create custom data tables and manage their columns — all in one place</p>
        </div>
    </div>

    <!-- ── Alert Message ── -->
    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'error'; ?>">
            <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- ── Create New Table (collapsible panel) ── -->
    <div class="create-panel">
        <div class="create-panel-header" onclick="toggleCreatePanel()" id="createHeader">
            <h2><i class="fas fa-plus-circle" style="color:#667eea;"></i> Create New Custom Table</h2>
            <i class="fas fa-chevron-down toggle-icon" id="createIcon"></i>
        </div>
        <div class="create-panel-body" id="createBody">
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Table Name (Internal) *</label>
                        <input type="text" name="table_name" required placeholder="e.g., library_records">
                        <small>Lowercase, letters, numbers, underscore only</small>
                    </div>
                    <div class="form-group">
                        <label>Display Name *</label>
                        <input type="text" name="display_name" required placeholder="e.g., Library Records">
                    </div>
                    <div class="form-group">
                        <label>Description (Optional)</label>
                        <input type="text" name="description" placeholder="What does this table store?">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="create_table" class="btn btn-purple">
                        <i class="fas fa-check"></i> Create Table
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── All Tables ── -->
    <div class="tables-grid">
        <?php if (mysqli_num_rows($tables_result) == 0): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p style="font-size:16px; margin-bottom:8px;">No custom tables yet</p>
                <p style="font-size:13px;">Use "Create New Custom Table" above to get started.</p>
            </div>
        <?php else: ?>
            <?php while ($table = mysqli_fetch_assoc($tables_result)):
                $tid = $table['id'];
                $actual = 'dt_' . $table['table_name'];

                // Get columns for this table
                $cols_res = mysqli_query($conn, "SELECT * FROM dynamic_table_columns WHERE table_id = $tid ORDER BY column_order");
                $cols = [];
                while ($c = mysqli_fetch_assoc($cols_res)) $cols[] = $c;

                // Get record count
                $rec_res   = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `$actual`");
                $rec_count = $rec_res ? mysqli_fetch_assoc($rec_res)['cnt'] : 0;
            ?>
            <div class="table-card" id="card-<?php echo $tid; ?>">

                <!-- Card Info -->
                <div class="card-top">
                    <div class="card-top-row">
                        <div class="card-title"><?php echo htmlspecialchars($table['display_name']); ?></div>
                        <span class="card-badge"><?php echo htmlspecialchars($table['table_name']); ?></span>
                    </div>
                    <p class="card-desc"><?php echo htmlspecialchars($table['description'] ?: 'No description provided'); ?></p>
                    <div class="card-meta">
                        <span><i class="fas fa-columns"></i> <?php echo count($cols); ?> Column<?php echo count($cols) != 1 ? 's' : ''; ?></span>
                        <span><i class="fas fa-database"></i> <?php echo $rec_count; ?> Record<?php echo $rec_count != 1 ? 's' : ''; ?></span>
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($table['created_by']); ?></span>
                    </div>
                </div>

                <!-- Column List (click to expand) -->
                <div class="col-section">
                    <div class="col-list-header" onclick="toggleColList(<?php echo $tid; ?>)">
                        <span><i class="fas fa-list" style="margin-right:6px;color:#667eea;"></i>
                            Columns <?php if(!empty($cols)): ?>(<?php echo count($cols); ?>)<?php endif; ?>
                        </span>
                        <i class="fas fa-chevron-down" id="col-icon-<?php echo $tid; ?>" style="font-size:12px;color:#9ca3af;transition:transform .25s;"></i>
                    </div>

                    <div class="col-list-body" id="col-list-<?php echo $tid; ?>">
                        <?php if (empty($cols)): ?>
                            <p style="font-size:13px;color:#9ca3af;padding:6px 0 10px;">No columns yet — add one below!</p>
                        <?php else: ?>
                            <?php foreach ($cols as $col): ?>
                                <div class="col-item">
                                    <div>
                                        <div class="col-item-name"><?php echo htmlspecialchars($col['display_name']); ?></div>
                                        <div class="col-item-meta"><?php echo $col['column_name']; ?> &bull; <?php echo $col['data_type']; ?></div>
                                    </div>
                                    <div class="col-tags">
                                        <?php if ($col['is_required']): ?><span class="tag tag-req">Required</span><?php endif; ?>
                                        <?php if ($col['is_unique']):   ?><span class="tag tag-uni">Unique</span><?php endif; ?>
                                        <?php if (in_array($col['data_type'], ['DATE','DATETIME'])): ?><span class="tag tag-date">Date</span><?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Add Column inline -->
                        <button class="add-col-toggle" onclick="toggleAddCol(<?php echo $tid; ?>)">
                            <i class="fas fa-plus"></i> Add Column to this Table
                        </button>

                        <div class="add-col-form" id="add-col-<?php echo $tid; ?>">
                            <div class="add-col-inner">
                                <form method="POST">
                                    <input type="hidden" name="table_id" value="<?php echo $tid; ?>">
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label>Column Name *</label>
                                            <input type="text" name="column_name" required placeholder="e.g., roll_no">
                                            <small>Lowercase, no spaces</small>
                                        </div>
                                        <div class="form-group">
                                            <label>Display Name *</label>
                                            <input type="text" name="column_display_name" required placeholder="e.g., Roll Number">
                                        </div>
                                        <div class="form-group">
                                            <label>Data Type *</label>
                                            <select name="data_type" required onchange="updateMaxLen(this, <?php echo $tid; ?>)">
                                                <option value="VARCHAR">Text (Short)</option>
                                                <option value="TEXT">Text (Long)</option>
                                                <option value="INT">Number (Integer)</option>
                                                <option value="DECIMAL">Number (Decimal)</option>
                                                <option value="DATE">Date</option>
                                                <option value="DATETIME">Date &amp; Time</option>
                                                <option value="BOOLEAN">Yes / No</option>
                                                <option value="EMAIL">Email</option>
                                                <option value="PHONE">Phone</option>
                                            </select>
                                        </div>
                                        <div class="form-group" id="maxlen-group-<?php echo $tid; ?>">
                                            <label>Max Length</label>
                                            <input type="number" name="max_length" id="maxlen-<?php echo $tid; ?>" value="255">
                                        </div>
                                        <div class="form-group">
                                            <label>Default Value / Options <small style="font-weight:400;">(optional)</small></label>
                                            <input type="text" name="default_value" placeholder="Leave blank if none. For dropdowns: option1, option2, option3">
                                            <small style="color:#9ca3af;">For 'Allow Other' dropdowns: enter comma-separated options here</small>
                                        </div>
                                        <div class="form-group">
                                            <label>Section Group <small style="font-weight:400;">(optional)</small></label>
                                            <input type="text" name="section_group" placeholder="e.g., Student Info, Contact Details">
                                            <small style="color:#9ca3af;">Groups fields under a section header in the form</small>
                                        </div>
                                        <div class="form-group">
                                            <label>Help Text <small style="font-weight:400;">(optional)</small></label>
                                            <input type="text" name="help_text" placeholder="e.g., Enter 10-digit number only">
                                        </div>
                                    </div>
                                    <div class="check-row">
                                        <label class="check-item"><input type="checkbox" name="is_required"> Required</label>
                                        <label class="check-item"><input type="checkbox" name="is_unique"> Unique</label>
                                        <label class="check-item"><input type="checkbox" name="is_searchable" checked> Searchable</label>
                                        <label class="check-item"><input type="checkbox" name="is_filterable" checked> Filterable</label>
                                        <label class="check-item"><input type="checkbox" name="allow_other"> Allow "Other - Type Manually"</label>
                                    </div>
                                    <div class="form-actions">
                                        <button type="button" class="btn btn-gray btn-sm" onclick="toggleAddCol(<?php echo $tid; ?>)">Cancel</button>
                                        <button type="submit" name="add_column" class="btn btn-green btn-sm">
                                            <i class="fas fa-plus"></i> Add Column
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div><!-- /add-col-form -->
                    </div><!-- /col-list-body -->
                </div><!-- /col-section -->

                <!-- Card Actions -->
                <div class="card-actions">
                    <a href="view-dynamic-table.php?table_id=<?php echo $tid; ?>" class="btn btn-purple btn-sm">
                        <i class="fas fa-eye"></i> View &amp; Manage Records
                    </a>
                    <a href="?delete_table=<?php echo $tid; ?>"
                       onclick="return confirm('Delete table &quot;<?php echo htmlspecialchars($table['display_name'], ENT_QUOTES); ?>&quot;?\n\nAll data in this table will be permanently lost!')"
                       class="btn btn-red btn-sm">
                        <i class="fas fa-trash"></i> Delete Table
                    </a>
                </div>

            </div><!-- /table-card -->
            <?php endwhile; ?>
        <?php endif; ?>
    </div><!-- /tables-grid -->

</div><!-- /main-content -->

<script>
// ── Create Panel Toggle ──
function toggleCreatePanel() {
    var body   = document.getElementById('createBody');
    var icon   = document.getElementById('createIcon');
    var header = document.getElementById('createHeader');
    var isOpen = body.classList.toggle('open');
    icon.classList.toggle('rotated', isOpen);
    header.classList.toggle('open', isOpen);
}

// ── Column List Toggle ──
function toggleColList(tid) {
    var list   = document.getElementById('col-list-' + tid);
    var icon   = document.getElementById('col-icon-' + tid);
    var isOpen = list.classList.toggle('open');
    icon.style.transform = isOpen ? 'rotate(180deg)' : '';
}

// ── Add Column Form Toggle ──
function toggleAddCol(tid) {
    // Auto-open column list first so form is visible
    var list = document.getElementById('col-list-' + tid);
    var icon = document.getElementById('col-icon-' + tid);
    if (!list.classList.contains('open')) {
        list.classList.add('open');
        icon.style.transform = 'rotate(180deg)';
    }
    var form = document.getElementById('add-col-' + tid);
    form.classList.toggle('open');
}

// ── Max Length field — show/hide based on data type ──
function updateMaxLen(selectEl, tid) {
    var type      = selectEl.value;
    var group     = document.getElementById('maxlen-group-' + tid);
    var lenInput  = document.getElementById('maxlen-' + tid);
    var hideTypes = ['TEXT', 'DATE', 'DATETIME', 'BOOLEAN', 'INT', 'DECIMAL'];

    if (hideTypes.indexOf(type) !== -1) {
        group.style.display = 'none';
        lenInput.value = 0;
    } else {
        group.style.display = 'flex';
        lenInput.value = (type === 'PHONE') ? 15 : 255;
    }
}

// Auto-open create panel on error so user can re-enter
<?php if ($message && $message_type === 'error' && isset($_POST['create_table'])): ?>
    toggleCreatePanel();
<?php endif; ?>
</script>

<?php include 'staff-footer.php'; ?>
</body>
</html>

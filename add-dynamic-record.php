<?php
require_once 'security-check.php';
include 'db_connect.php';
require_once 'uppercase-sanitizer.php';
include 'lang-switcher.php';

if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}

// Auto-migrate: add new columns only if they don't exist yet
$existing_cols = [];
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM dynamic_table_columns");
if ($col_check) while ($r = mysqli_fetch_assoc($col_check)) $existing_cols[] = $r['Field'];

if (!in_array('section_group', $existing_cols))
    mysqli_query($conn, "ALTER TABLE dynamic_table_columns ADD COLUMN section_group VARCHAR(100) DEFAULT NULL AFTER is_filterable");
if (!in_array('allow_other', $existing_cols))
    mysqli_query($conn, "ALTER TABLE dynamic_table_columns ADD COLUMN allow_other TINYINT(1) DEFAULT 0 AFTER section_group");
if (!in_array('help_text', $existing_cols))
    mysqli_query($conn, "ALTER TABLE dynamic_table_columns ADD COLUMN help_text VARCHAR(255) DEFAULT NULL AFTER allow_other");

$table_id = intval($_GET['table_id'] ?? 0);
$edit_id  = intval($_GET['edit_id']  ?? 0);
$is_edit  = ($edit_id > 0);

// Get table metadata
$table_result = mysqli_query($conn, "SELECT * FROM dynamic_tables WHERE id = $table_id AND is_active = 1");
if (!$table_result || mysqli_num_rows($table_result) == 0) die("Table not found!");
$table_meta   = mysqli_fetch_assoc($table_result);
$table_name   = 'dt_' . $table_meta['table_name'];
$display_name = $table_meta['display_name'];

// Get columns
$cols_res = mysqli_query($conn, "SELECT * FROM dynamic_table_columns WHERE table_id = $table_id ORDER BY column_order ASC");
$columns  = [];
while ($c = mysqli_fetch_assoc($cols_res)) $columns[] = $c;

// Safety: only keep columns that exist in real DB table
$actual_res = mysqli_query($conn, "SHOW COLUMNS FROM `{$table_name}`");
$actual_col_names = [];
if ($actual_res) while ($ac = mysqli_fetch_assoc($actual_res)) $actual_col_names[] = $ac['Field'];
$columns = array_values(array_filter($columns, fn($c) => in_array($c['column_name'], $actual_col_names)));

// Existing data if editing
$existing_data = [];
if ($is_edit) {
    $rec = mysqli_query($conn, "SELECT * FROM `{$table_name}` WHERE id = $edit_id");
    if ($rec && mysqli_num_rows($rec) > 0) $existing_data = mysqli_fetch_assoc($rec);
    else die("Record not found!");
}

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fields  = [];
    $values  = [];
    $updates = [];

    foreach ($columns as $col) {
        $col_name = $col['column_name'];

        // "Other - type manually" handling
        if (!empty($col['allow_other']) && ($_POST[$col_name] ?? '') === 'other') {
            $value = $_POST['manual_' . $col_name] ?? '';
        } else {
            $value = $_POST[$col_name] ?? '';
        }

        if ($col['is_required'] && $value === '') {
            $message = "'{$col['display_name']}' is required!";
            $message_type = 'error';
            break;
        }

        $value = mysqli_real_escape_string($conn, $value);
        if (!$is_edit) { $fields[] = "`$col_name`"; $values[] = "'$value'"; }
        else            { $updates[] = "`$col_name` = '$value'"; }
    }

    if (empty($message)) {
        if (!$is_edit) {
            $fields[] = "created_by";
            $values[] = "'{$_SESSION['staff_user']}'";
            $sql = "INSERT INTO `{$table_name}` (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
            if (mysqli_query($conn, $sql)) {
                $message = 'Record added successfully!';
                $message_type = 'success';
                $_POST = [];
            } else {
                $message = 'Error: ' . mysqli_error($conn);
                $message_type = 'error';
            }
        } else {
            $updates[] = "updated_by = '{$_SESSION['staff_user']}'";
            $sql = "UPDATE `{$table_name}` SET " . implode(', ', $updates) . " WHERE id = $edit_id";
            if (mysqli_query($conn, $sql)) {
                $message = 'Record updated successfully!';
                $message_type = 'success';
                $existing_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM `{$table_name}` WHERE id = $edit_id"));
            } else {
                $message = 'Error: ' . mysqli_error($conn);
                $message_type = 'error';
            }
        }
    }
}

// Group columns by section_group
$sections = [];
foreach ($columns as $col) {
    $grp = !empty($col['section_group']) ? $col['section_group'] : 'General';
    $sections[$grp][] = $col;
}

$accent  = $is_edit ? '#f59e0b' : '#166534';
$accent2 = $is_edit ? '#d97706' : '#15803d';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Record | <?php echo htmlspecialchars($display_name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="toast.css">
    <script src="toast.js"></script>
    <script src="uppercase-input-solution.js"></script>
    <?php include 'session-monitor-header.php'; ?>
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
        body { background: #f0fdf4; padding: 20px; }

        .form-container {
            max-width: 950px;
            margin: auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
            border-top: 6px solid <?php echo $accent; ?>;
            box-shadow: 0 5px 15px rgba(0,0,0,.1);
        }

        /* Header */
        .header-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 28px;
        }
        .header-box h2 { font-size: 22px; color: <?php echo $accent; ?>; }
        .header-box p  { font-size: 13px; color: #64748b; margin-top: 4px; }
        .btn-back {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            padding: 8px 16px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-back:hover { background: #e2e8f0; }

        /* Alert */
        .alert {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 500;
        }
        .alert-success { background: #d1fae5; color: #065f46; border-left: 4px solid #10b981; }
        .alert-error   { background: #fee2e2; color: #991b1b; border-left: 4px solid #ef4444; }

        /* Section Header — same style as manual forms */
        .section-header {
            background: #f0fdf4;
            padding: 10px 16px;
            border-radius: 6px;
            margin: 22px 0 14px;
            font-weight: 700;
            font-size: 14px;
            color: #1e293b;
            border-left: 4px solid <?php echo $accent; ?>;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .section-header:first-child { margin-top: 0; }

        /* 2-column grid — same as manual forms */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }
        .full-width { grid-column: span 2; }

        /* Input Group */
        .input-group { display: flex; flex-direction: column; gap: 6px; }
        .input-group label {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .input-group label .req { color: #ef4444; }
        .input-group label .type-badge {
            font-size: 9px;
            font-weight: 700;
            padding: 1px 5px;
            border-radius: 4px;
            background: #e0e7ff;
            color: #4338ca;
            text-transform: uppercase;
        }
        .input-group input,
        .input-group select,
        .input-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
            font-family: 'Segoe UI', sans-serif;
        }
        .input-group input:focus,
        .input-group select:focus,
        .input-group textarea:focus {
            border-color: <?php echo $accent; ?>;
            box-shadow: 0 0 0 3px <?php echo $accent; ?>22;
        }
        .input-group textarea { resize: vertical; min-height: 80px; }
        .help-text { font-size: 11px; color: #94a3b8; font-style: italic; }

        /* "Other - type manually" hidden input */
        .manual-input { display: none; margin-top: 6px; }

        /* Action buttons */
        .btn-group {
            display: flex;
            gap: 14px;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 2px solid #e2e8f0;
        }
        .btn {
            flex: 1;
            padding: 13px;
            border: none;
            border-radius: 7px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all .2s;
            text-decoration: none;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,.15); }
        .btn-cancel { background: #6b7280; }
        .btn-save   { background: <?php echo $accent; ?>; }

        @media (max-width: 768px) {
            body { padding: 10px; }
            .form-container { padding: 20px; }
            .form-grid { grid-template-columns: 1fr; }
            .full-width { grid-column: span 1; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="form-container">

    <div class="header-box">
        <div>
            <h2><i class="fas fa-<?php echo $is_edit ? 'edit' : 'plus-circle'; ?>"></i>
                <?php echo $is_edit ? 'Edit' : 'Add New'; ?> Record
            </h2>
            <p><?php echo htmlspecialchars($display_name); ?></p>
        </div>
        <a href="view-dynamic-table.php?table_id=<?php echo $table_id; ?>" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Table
        </a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'error'; ?>">
            <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($columns)): ?>
        <div style="text-align:center; padding: 60px 20px; color: #94a3b8;">
            <i class="fas fa-columns" style="font-size: 48px; display:block; margin-bottom: 14px;"></i>
            <p style="font-size:16px; font-weight:600; margin-bottom:8px;">No columns defined yet</p>
            <p style="font-size:13px;">Go to <a href="admin-dynamic-tables.php" style="color:<?php echo $accent; ?>;">Admin → Custom Tables</a> and add columns to this table first.</p>
        </div>
    <?php else: ?>

    <form method="POST">
        <?php foreach ($sections as $section_name => $section_cols): ?>

            <div class="section-header">
                <i class="fas fa-layer-group"></i>
                <?php echo htmlspecialchars($section_name); ?>
            </div>

            <div class="form-grid">
                <?php foreach ($section_cols as $col):
                    $field_name  = $col['column_name'];
                    $field_value = $is_edit
                        ? ($existing_data[$field_name] ?? '')
                        : ($_POST[$field_name] ?? ($col['default_value'] ?? ''));
                    $field_req   = $col['is_required'] ? 'required' : '';
                    $allow_other = !empty($col['allow_other']);
                    $full        = ($col['data_type'] === 'TEXT') ? 'full-width' : '';
                ?>
                <div class="input-group <?php echo $full; ?>">
                    <label>
                        <?php echo htmlspecialchars($col['display_name']); ?>
                        <?php if ($col['is_required']): ?><span class="req">*</span><?php endif; ?>
                        <span class="type-badge"><?php echo strtolower($col['data_type']); ?></span>
                    </label>

                    <?php switch ($col['data_type']):
                        case 'TEXT': ?>
                            <textarea name="<?php echo $field_name; ?>" <?php echo $field_req; ?>
                                      placeholder="Enter <?php echo htmlspecialchars($col['display_name']); ?>"><?php echo htmlspecialchars($field_value); ?></textarea>

                        <?php break; case 'DATE': ?>
                            <input type="date" name="<?php echo $field_name; ?>"
                                   value="<?php echo htmlspecialchars($field_value); ?>" <?php echo $field_req; ?>>

                        <?php break; case 'DATETIME': ?>
                            <input type="datetime-local" name="<?php echo $field_name; ?>"
                                   value="<?php echo htmlspecialchars($field_value); ?>" <?php echo $field_req; ?>>

                        <?php break; case 'INT': ?>
                            <input type="number" name="<?php echo $field_name; ?>"
                                   value="<?php echo htmlspecialchars($field_value); ?>"
                                   <?php echo $field_req; ?> placeholder="Enter number">

                        <?php break; case 'DECIMAL': ?>
                            <input type="number" step="0.01" name="<?php echo $field_name; ?>"
                                   value="<?php echo htmlspecialchars($field_value); ?>"
                                   <?php echo $field_req; ?> placeholder="0.00">

                        <?php break; case 'BOOLEAN': ?>
                            <select name="<?php echo $field_name; ?>" <?php echo $field_req; ?>>
                                <option value="">-- Select --</option>
                                <option value="1" <?php echo $field_value == '1' ? 'selected' : ''; ?>>Yes</option>
                                <option value="0" <?php echo $field_value == '0' ? 'selected' : ''; ?>>No</option>
                            </select>

                        <?php break; case 'EMAIL': ?>
                            <input type="email" name="<?php echo $field_name; ?>"
                                   value="<?php echo htmlspecialchars($field_value); ?>"
                                   <?php echo $field_req; ?> placeholder="email@example.com">

                        <?php break; case 'PHONE': ?>
                            <input type="tel" name="<?php echo $field_name; ?>"
                                   value="<?php echo htmlspecialchars($field_value); ?>"
                                   <?php echo $field_req; ?> placeholder="10-digit number" maxlength="15">

                        <?php break; default: // VARCHAR
                            if ($allow_other):
                                // Comma-separated options stored in default_value
                                $opts = array_filter(array_map('trim', explode(',', $col['default_value'] ?? '')));
                                $is_manual = ($field_value && !in_array($field_value, $opts));
                            ?>
                                <select name="<?php echo $field_name; ?>"
                                        id="sel_<?php echo $field_name; ?>"
                                        onchange="toggleManual('sel_<?php echo $field_name; ?>', 'man_<?php echo $field_name; ?>')"
                                        <?php echo $field_req; ?>>
                                    <option value="">-- Select --</option>
                                    <?php foreach ($opts as $opt): ?>
                                        <option value="<?php echo htmlspecialchars($opt); ?>"
                                            <?php echo ($field_value == $opt && !$is_manual) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($opt); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="other" <?php echo $is_manual ? 'selected' : ''; ?>>
                                        📝 Other (Type Manually)
                                    </option>
                                </select>
                                <input type="text"
                                       name="man_<?php echo $field_name; ?>"
                                       id="man_<?php echo $field_name; ?>"
                                       class="manual-input"
                                       placeholder="Type <?php echo htmlspecialchars($col['display_name']); ?>"
                                       value="<?php echo $is_manual ? htmlspecialchars($field_value) : ''; ?>"
                                       style="<?php echo $is_manual ? 'display:block;' : ''; ?>">
                            <?php else: ?>
                                <input type="text" name="<?php echo $field_name; ?>"
                                       value="<?php echo htmlspecialchars($field_value); ?>"
                                       <?php echo $field_req; ?>
                                       placeholder="Enter <?php echo htmlspecialchars($col['display_name']); ?>"
                                       maxlength="<?php echo $col['max_length']; ?>">
                            <?php endif;
                        endswitch; ?>

                    <?php if (!empty($col['help_text'] ?? '')): ?>
                        <span class="help-text">
                            <i class="fas fa-info-circle"></i>
                            <?php echo htmlspecialchars($col['help_text']); ?>
                        </span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

        <?php endforeach; ?>

        <div class="btn-group">
            <a href="view-dynamic-table.php?table_id=<?php echo $table_id; ?>" class="btn btn-cancel">
                <i class="fas fa-times"></i> Cancel
            </a>
            <button type="submit" class="btn btn-save">
                <i class="fas fa-<?php echo $is_edit ? 'save' : 'plus-circle'; ?>"></i>
                <?php echo $is_edit ? 'Update' : 'Save'; ?> Record
            </button>
        </div>
    </form>

    <?php endif; ?>
</div>

<div id="toast-container"></div>

<script>
function toggleManual(selectId, inputId) {
    var sel = document.getElementById(selectId);
    var inp = document.getElementById(inputId);
    if (!sel || !inp) return;
    var show = (sel.value === 'other');
    inp.style.display = show ? 'block' : 'none';
    inp.required = show;
}
</script>

<?php include 'staff-footer.php'; ?>
</body>
</html>

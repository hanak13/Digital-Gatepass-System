<?php
include 'security-check.php';
include 'db_connect.php';
require_once 'faculty-auto-out-enhanced.php';
require_once 'uppercase-sanitizer.php';

// ✅ AUTO-CHECK: Mark faculty as "Returned" if their expected out-time has passed
// Using enhanced version with logging support
$auto_check_result = autoCheckFacultyExpired($conn, true);

// Redirect if not logged in
if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}

// Get filter values with proper escaping
$pass_type = isset($_GET['pass_type']) ? mysqli_real_escape_string($conn, $_GET['pass_type']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$hostel_filter = isset($_GET['hostel']) ? mysqli_real_escape_string($conn, $_GET['hostel']) : '';
$block_filter = isset($_GET['block']) ? mysqli_real_escape_string($conn, $_GET['block']) : '';
$start_date = isset($_GET['start_date']) ? mysqli_real_escape_string($conn, $_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? mysqli_real_escape_string($conn, $_GET['end_date']) : date('Y-m-t');
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// ✅ NEW: Multi-select filters - CLASS and ACADEMIC_YEAR
$class_filter = isset($_GET['class']) ? $_GET['class'] : []; // Array for multi-select
$academic_year_filter = isset($_GET['academic_year']) ? $_GET['academic_year'] : []; // Array for multi-select

// Rows per page — user can change via the selector in the pagination bar
$allowed_rpp = [25, 50, 100, 200];
$records_per_page = isset($_GET['rpp']) && in_array((int)$_GET['rpp'], $allowed_rpp)
    ? (int)$_GET['rpp']
    : 50;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $records_per_page;

// Check if user is Admin or Staff
$is_admin = ($_SESSION['role'] == 'Admin');
$user_hostel = isset($_SESSION['hostel_type']) ? $_SESSION['hostel_type'] : NULL;
$user_block = isset($_SESSION['block_name']) ? $_SESSION['block_name'] : NULL;

// ============================================
// ✅ FIXED: Build Query with Faculty Visit Support
// ============================================
// FIX: Build WHERE clause separately so we can reuse it for COUNT(*) and SELECT.
// Previously the count used SELECT * + mysqli_num_rows() which loaded every matching
// row into memory just to get a number — extremely slow on large tables.
$where = "out_date BETWEEN '$start_date' AND '$end_date'";

// STAFF: Show entries from their hostel/block + Faculty Visits of same hostel type
if (!$is_admin && $user_hostel && $user_block) {
    $where .= " AND (
        (hostel_type = '$user_hostel' AND block_name = '$user_block')
        OR (pass_type = 'FV' AND hostel_type = '$user_hostel')
    )";
}
// ADMIN: Apply selected filters only
elseif ($is_admin) {
    if ($hostel_filter != '') {
        $where .= " AND hostel_type = '$hostel_filter'";
    }
    if ($block_filter != '') {
        $where .= " AND block_name = '$block_filter'";
    }
}

// Pass type filter
if ($pass_type != '') {
    $where .= " AND pass_type = '$pass_type'";
}

// Status filter
if ($status_filter != '') {
    $where .= " AND status = '$status_filter'";
}

// Search filter (Student Name + Roll No)
if ($search != '') {
    $where .= " AND (student_name LIKE '%$search%' OR roll_no LIKE '%$search%')";
}

$query = "SELECT * FROM extended_logs WHERE $where";

// ✅ FIXED: CLASS multi-select filter with case-insensitive flexible matching
// Handles variations like: "B.Sc CS", "B.Sc (Hons) Computer Science", "B.SC. (HONS) COMPUTER SCIENCE"
if (!empty($class_filter) && is_array($class_filter)) {
    $class_conditions = [];
    
    foreach ($class_filter as $cls) {
        $escaped_cls = mysqli_real_escape_string($conn, $cls);
        
        // Build flexible matching conditions for each selected class
        // This handles common variations in naming
        
        // Extract key parts for flexible matching
        $cls_lower = strtolower($cls);
        
        // Build LIKE patterns based on the class type
        if (stripos($cls, 'Computer Science') !== false || stripos($cls, 'CS') !== false) {
            // Match: B.Sc CS, B.Sc (Hons) Computer Science, etc.
            // ✅ FIXED: More precise matching - only match if CS is at the END or followed by space/end
            $class_conditions[] = "(
                class_name LIKE '%Computer Science%' OR 
                class_name LIKE '% CS' OR 
                class_name = 'B.Sc CS' OR
                class_name = 'B.SC CS' OR
                class_name LIKE 'B.Sc%Computer%Science%'
            )";
        } elseif (stripos($cls, 'Physics') !== false) {
            $class_conditions[] = "class_name LIKE '%Physics%'";
        } elseif (stripos($cls, 'Chemistry') !== false) {
            $class_conditions[] = "class_name LIKE '%Chemistry%'";
        } elseif (stripos($cls, 'Mathematics') !== false || stripos($cls, 'Maths') !== false) {
            $class_conditions[] = "(class_name LIKE '%Mathematics%' OR class_name LIKE '%Maths%')";
        } elseif (stripos($cls, 'Botany') !== false) {
            $class_conditions[] = "class_name LIKE '%Botany%'";
        } elseif (stripos($cls, 'Zoology') !== false) {
            $class_conditions[] = "class_name LIKE '%Zoology%'";
        } elseif (stripos($cls, 'BCA') !== false) {
            $class_conditions[] = "(class_name = 'BCA' OR class_name = 'B.C.A' OR class_name LIKE '%BCA%')";
        } elseif (stripos($cls, 'BBA') !== false) {
            $class_conditions[] = "(class_name = 'BBA' OR class_name = 'B.B.A' OR class_name LIKE '%BBA%')";
        } elseif (stripos($cls, 'B.Com') !== false || stripos($cls, 'BCom') !== false) {
            $class_conditions[] = "class_name LIKE '%Com%'";
        } elseif (stripos($cls, 'English') !== false) {
            $class_conditions[] = "class_name LIKE '%English%'";
        } elseif (stripos($cls, 'History') !== false) {
            $class_conditions[] = "class_name LIKE '%History%'";
        } elseif (stripos($cls, 'Political Science') !== false) {
            $class_conditions[] = "class_name LIKE '%Political%Science%'";
        } elseif (stripos($cls, 'Economics') !== false) {
            $class_conditions[] = "class_name LIKE '%Economics%'";
        } elseif (stripos($cls, 'Psychology') !== false) {
            $class_conditions[] = "class_name LIKE '%Psychology%'";
        } elseif (stripos($cls, 'Sociology') !== false) {
            $class_conditions[] = "class_name LIKE '%Sociology%'";
        } elseif (stripos($cls, 'Anthropology') !== false) {
            $class_conditions[] = "class_name LIKE '%Anthropology%'";
        } elseif (stripos($cls, 'Education') !== false) {
            $class_conditions[] = "class_name LIKE '%Education%'";
        } elseif (stripos($cls, 'Odia') !== false) {
            $class_conditions[] = "class_name LIKE '%Odia%'";
        } elseif (stripos($cls, 'Hindi') !== false) {
            $class_conditions[] = "class_name LIKE '%Hindi%'";
        } elseif (stripos($cls, 'Sanskrit') !== false) {
            $class_conditions[] = "class_name LIKE '%Sanskrit%'";
        } elseif (stripos($cls, 'Philosophy') !== false) {
            $class_conditions[] = "class_name LIKE '%Philosophy%'";
        } elseif (stripos($cls, 'Social Work') !== false) {
            $class_conditions[] = "class_name LIKE '%Social%Work%'";
        } elseif (stripos($cls, 'Tribal') !== false) {
            $class_conditions[] = "class_name LIKE '%Tribal%'";
        } elseif (stripos($cls, 'Home Science') !== false) {
            $class_conditions[] = "class_name LIKE '%Home%Science%'";
        } elseif (stripos($cls, 'M.Sc') !== false || stripos($cls, 'MSc') !== false) {
            // Generic M.Sc matching
            $class_conditions[] = "class_name LIKE 'M.Sc%'";
        } elseif (stripos($cls, 'M.A') !== false || stripos($cls, 'MA ') !== false) {
            // Generic M.A matching
            $class_conditions[] = "class_name LIKE 'M.A%'";
        } elseif (stripos($cls, 'M.Com') !== false || stripos($cls, 'MCom') !== false) {
            $class_conditions[] = "class_name LIKE 'M.Com%'";
        } else {
            // Fallback: exact match (case-insensitive) or LIKE match
            $class_conditions[] = "(
                LOWER(class_name) = LOWER('$escaped_cls') OR 
                class_name LIKE '%$escaped_cls%'
            )";
        }
    }
    
    if (!empty($class_conditions)) {
        $query .= " AND (" . implode(' OR ', $class_conditions) . ")";
    }
}


// ✅ NEW: ACADEMIC YEAR multi-select filter (1st Year, 2nd Year, etc.)
if (!empty($academic_year_filter) && is_array($academic_year_filter)) {
    $escaped_years = array_map(function($year) use ($conn) {
        return "'" . mysqli_real_escape_string($conn, $year) . "'";
    }, $academic_year_filter);
    $query .= " AND academic_year IN (" . implode(',', $escaped_years) . ")";
}

// FIX: Use SELECT COUNT(*) — single integer returned, no rows fetched
$count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM extended_logs WHERE $where");
$total_records = (int) mysqli_fetch_assoc($count_result)['total'];

// Now fetch only the current page's rows
$query .= " ORDER BY out_date DESC, out_time DESC LIMIT $records_per_page OFFSET $offset";
$result = mysqli_query($conn, $query);
$page_records = mysqli_num_rows($result);

$total_pages = (int) ceil($total_records / $records_per_page);
// Clamp page to valid range (e.g. after filter change reduces total pages)
if ($page > $total_pages && $total_pages > 0) { $page = $total_pages; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Movement Logs | <?php echo $is_admin ? 'Admin' : 'Staff'; ?> Portal</title>
    <?php include 'session-monitor-header.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- ✅ Select2 for Better Multi-Select Filters -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <link rel="stylesheet" href="toast.css">
    <script src="toast.js"></script>
    <script src="faculty-auto-out-monitor.js"></script>
    <style>
    /* Design tokens (--ms-*, --page-*) and dark mode overrides are
       defined globally in navbar.php + dark-overrides.css.
       No need to redefine them per page. */

        /* Base styles */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: var(--page-bg); }
        .main-content { margin-left: 250px; padding: 20px; }
        .container { background: var(--page-container); padding: 25px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); overflow: visible; }
        
        /* ✅ Header with user info badges */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-header h2 {
            color: var(--page-text);
            font-size: 24px;
        }
        
        /* ✅ User assignment badges (Staff only) */
        .user-info-badges {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filter-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--badge-green-bg);
            color: var(--badge-green-fg);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .filter-badge.hostel {
            background: var(--badge-blue-bg);
            color: var(--badge-blue-fg);
        }
        
        .filter-badge.block {
            background: var(--badge-amber-bg);
            color: var(--badge-amber-fg);
        }
        
        .filter-badge i { font-size: 14px; }
        
        /* Active filter pills */
        .active-filters {
            display: flex;
            gap: 8px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .filter-pill {
            background: var(--badge-blue-bg);
            color: var(--badge-blue-fg);
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .filter-pill i {
            font-size: 10px;
        }
        
        /* Status Indicators */
        .status-dot { height: 12px; width: 12px; border-radius: 50%; display: inline-block; margin-right: 5px; }
        .red { background: #ef4444; box-shadow: 0 0 5px #ef4444; }
        .green { background: #10b981; box-shadow: 0 0 5px #10b981; }

        /* Search Box Styling */
        .search-container {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--page-bg);
            padding: 15px;
            border-radius: 8px;
            border: 1px solid var(--page-border);
        }
        
        .search-box {
            flex: 1;
            padding: 10px 15px;
            border: 2px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .search-box:focus {
            outline: none;
            border-color: var(--badge-blue-fg);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .search-btn {
            padding: 10px 25px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .search-btn:hover {
            background: #166534;
            transform: translateY(-2px);
        }
        
        .clear-search {
            padding: 10px 20px;
            background: #64748b;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .clear-search:hover {
            background: #475569;
        }

        /* Bulk Download Section */
        .bulk-actions {
            margin-bottom: 20px;
            padding: 15px;
            background: var(--badge-amber-bg);
            border-radius: 8px;
            border: 2px solid #fbbf24;
            display: none;
        }
        
        .bulk-actions.show {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .bulk-info {
            font-weight: 600;
            color: var(--badge-amber-fg);
        }
        
        .bulk-download-btn {
            padding: 10px 25px;
            background: #f59e0b;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .bulk-download-btn:hover {
            background: #d97706;
            transform: translateY(-2px);
        }

        /* Filter Section */
        .filter-form { 
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            align-items: flex-end;
            margin-bottom: 25px; 
            background: var(--page-bg);
            padding: 20px;
            border-radius: 8px; 
            border: 1px solid var(--page-border);
            overflow: visible;
            position: relative;
            z-index: 1000;
        }
        
        .filter-group { 
            display: flex;
            flex-direction: column;
            gap: 5px;
            overflow: visible;
            position: relative;
            z-index: 1;
        }
        
        .filter-group label { 
            font-size: 11px;
            font-weight: bold;
            color: var(--page-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .filter-group select,
        .filter-group input[type="date"] {
            padding: 10px;
            border: 2px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
            transition: border 0.3s, height 0.2s ease;
            background: var(--page-container);
        }
        
        /* ✅ Multi-select styling */
        .filter-group select[multiple] {
            cursor: pointer;
        }
        
        .filter-group select[multiple] option {
            padding: 8px;
            cursor: pointer;
        }
        
        .filter-group select[multiple] option:hover {
            background: var(--badge-green-bg);
        }
        
        /* ✅ Checked options styling */
        .filter-group select[multiple] option:checked {
            background: #3b82f6;
            color: white;
            font-weight: 600;
        }
        
        .filter-group select:focus,
        .filter-group input[type="date"]:focus {
            outline: none;
            border-color: var(--badge-blue-fg);
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            grid-column: 1 / -1;
        }
        
        .btn-reset {
            padding: 10px 18px;
            background: #64748b;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }
        
        .btn-reset:hover {
            background: #475569;
            transform: translateY(-2px);
        }
        
        /* ✅ NEW: Apply Filter Button */
        .btn-apply-filter {
            padding: 10px 18px;
            background: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }
        
        .btn-apply-filter:hover {
            background: #166534;
            transform: translateY(-2px);
        }
        
        .btn-download {
            padding: 10px 18px;
            background: #10b981;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-download:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        /* Table Container - Header sticks below navbar, not inside wrapper */
        .table-wrapper {
            overflow-x: auto; /* Horizontal scroll only */
            border-radius: 8px;
            border: 1px solid var(--page-border);
            /* ✅ NO max-height - table grows naturally */
            /* ✅ NO overflow-y - scrolls with page, not in container */
        }

        /* Scroll hint bar */
        .scroll-hint {
            display: none; /* shown by JS if table overflows */
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 7px 14px;
            margin-bottom: 8px;
            background: linear-gradient(90deg, #f0fdf4, #dbeafe, #f0fdf4);
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: var(--badge-green-fg);
            cursor: pointer;
            user-select: none;
            animation: pulse-hint 2s infinite;
        }
        @keyframes pulse-hint {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.7; }
        }
        .scroll-hint .arrow { font-size: 15px; }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        
        /* ✅ STICKY HEADER - Sticks when scrolling PAGE, stays below navbar */
        thead {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
            position: sticky; /* ✅ Sticky to PAGE scroll */
            top: 0; /* ✅ Stick at top of viewport (below navbar automatically) */
            z-index: 10; /* ✅ REDUCED - Below dropdowns */
            box-shadow: 0 4px 6px rgba(0,0,0,0.15); /* ✅ Shadow for depth */
        }
        
        /* ✅ Header cells */
        thead th {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        }
        
        th {
            padding: 14px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            border-bottom: 3px solid #16a34a;
            white-space: nowrap;
        }
        
        th i {
            margin-right: 5px;
            opacity: 0.8;
        }
        
        tbody tr {
            transition: all 0.2s;
            border-bottom: 1px solid #f1f5f9;
        }
        
        tbody tr:hover {
            background: var(--page-bg);
            transform: scale(1.01);
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        td {
            padding: 12px;
            color: var(--page-text);
            vertical-align: middle;
        }
        
        .serial-code {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: var(--badge-green-fg);
            font-size: 11px;
            background: var(--badge-green-bg);
            padding: 4px 8px;
            border-radius: 4px;
            display: inline-block;
        }
        
        .status-col {
            text-align: center;
            white-space: nowrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--ms-muted);
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #cbd5e1;
        }
        
        /* Download Button in Table */
        .download-pass-btn {
            padding: 6px 12px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }
        
        .download-pass-btn:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        
        /* Checkbox Styling */
        .select-checkbox {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--badge-blue-fg);
        }
        /* ═══════════════════════════════════════════════════════════════
           ✅ CHECKBOX DROPDOWN STYLES
           ═══════════════════════════════════════════════════════════════ */
        .checkbox-dropdown {
            position: relative;
            width: 100%;
            z-index: 1001;
        }

        .checkbox-dropdown-button {
            width: 100%;
            padding: 10px 12px;
            background: var(--page-container);
            border: 2px solid #cbd5e1;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            transition: all 0.3s;
            text-align: left;
        }

        .checkbox-dropdown-button:hover {
            border-color: var(--ms-muted);
        }

        .checkbox-dropdown-button.active {
            border-color: var(--badge-blue-fg);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .dropdown-button-text {
            flex: 1;
            color: var(--page-text);
            font-weight: 500;
        }

        .dropdown-button-text .placeholder {
            color: var(--ms-muted);
            font-weight: 400;
        }

        .dropdown-arrow {
            color: var(--page-muted);
            transition: transform 0.3s;
            font-size: 12px;
        }

        .checkbox-dropdown-button.active .dropdown-arrow {
            transform: rotate(180deg);
        }

        .checkbox-dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--page-container);
            border: 2px solid #cbd5e1;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            margin-top: 5px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 9999;
            display: none;
            animation: slideDownMenu 0.2s ease-out;
        }

        .checkbox-dropdown-menu.show {
            display: block;
        }

        @keyframes slideDownMenu {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .dropdown-search {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            background: var(--page-container);
            z-index: 10;
        }

        .dropdown-search input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 13px;
        }

        .dropdown-search input:focus {
            outline: none;
            border-color: var(--badge-blue-fg);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
        }

        .dropdown-actions {
            padding: 8px 10px;
            display: flex;
            gap: 8px;
            border-bottom: 1px solid #e2e8f0;
            background: var(--page-bg);
            position: sticky;
            top: 52px;
            z-index: 9;
        }

        .dropdown-action-btn {
            flex: 1;
            padding: 6px 10px;
            background: var(--page-container);
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .dropdown-action-btn:hover {
            background: #3b82f6;
            color: white;
            border-color: var(--badge-blue-fg);
        }

        .dropdown-count {
            padding: 8px 12px;
            background: var(--badge-green-bg);
            border-bottom: 1px solid #bae6fd;
            font-size: 12px;
            font-weight: 600;
            color: var(--badge-green-fg);
            display: flex;
            align-items: center;
            gap: 6px;
            position: sticky;
            top: 96px;
            z-index: 8;
        }

        .dropdown-group {
            padding: 8px 0;
        }

        .dropdown-group-title {
            padding: 8px 12px;
            background: var(--page-bg);
            font-size: 11px;
            font-weight: 700;
            color: var(--page-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 128px;
            z-index: 7;
        }

        .checkbox-option {
            padding: 10px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: all 0.15s;
            user-select: none;
        }

        .checkbox-option:hover {
            background: var(--page-bg);
        }

        .checkbox-option.checked {
            background: var(--badge-blue-bg);
        }

        .checkbox-option input[type="checkbox"] {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: var(--badge-blue-fg);
            flex-shrink: 0;
            pointer-events: none;
        }

        .checkbox-option label {
            flex: 1;
            cursor: pointer;
            font-size: 13px;
            color: var(--page-text);
            margin: 0;
            pointer-events: none;
        }

        .checkbox-option.checked label {
            font-weight: 600;
            color: var(--badge-blue-fg);
        }

        .no-results {
            padding: 30px;
            text-align: center;
            color: var(--ms-muted);
            font-size: 13px;
        }

        .no-results i {
            font-size: 36px;
            margin-bottom: 10px;
            color: #cbd5e1;
            display: block;
        }

        .checkbox-dropdown-menu::-webkit-scrollbar {
            width: 8px;
        }

        .checkbox-dropdown-menu::-webkit-scrollbar-track {
            background: var(--page-bg);
            border-radius: 4px;
        }

        .checkbox-dropdown-menu::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        .checkbox-dropdown-menu::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        /* ═══════════════════════════════════════════════════════════════
           ✅ Select2 Custom Styling for Multi-Select Filters
           ═══════════════════════════════════════════════════════════════ */
        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--multiple {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 4px;
            min-height: 42px;
            background: var(--page-container);
            transition: all 0.3s;
        }

        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: var(--badge-blue-fg);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background: linear-gradient(135deg, #3b82f6 0%, #166534 100%);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 4px 10px;
            margin: 2px;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: white;
            margin-right: 3px;
            font-weight: bold;
            transition: all 0.2s;
            border-radius: 2px;
            padding: 0 3px;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: #fee2e2;
            background: rgba(255, 255, 255, 0.2);
        }

        .select2-dropdown {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideDown 0.2s ease-out;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .select2-search--dropdown .select2-search__field {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 13px;
        }
        
        .select2-search--dropdown .select2-search__field:focus {
            border-color: var(--badge-blue-fg);
            outline: none;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
        }

        .select2-results__option {
            padding: 8px 12px;
            font-size: 13px;
            transition: all 0.15s;
        }

        .select2-results__option--highlighted {
            background: #3b82f6 !important;
            color: white;
        }
        
        .select2-results__option--selected {
            background: var(--badge-green-bg);
            color: #0c4a6e;
            font-weight: 500;
        }

        /* Placeholder text */
        .select2-container--default .select2-selection--multiple .select2-selection__placeholder {
            color: var(--ms-muted);
            font-size: 13px;
        }
        
        /* Result count */
        .select2-results__message {
            color: var(--page-muted);
            font-size: 12px;
            font-style: italic;
        }
        
        /* ═══════════════════════════════════════════════════════════════
           ✅ TAB NAVIGATION STYLING (NEW - for DP/EX/FV filtering)
           ═══════════════════════════════════════════════════════════════ */
        .tabs-container {
            background: var(--page-container);
            border-radius: 12px;
            padding: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .tabs {
            display: flex;
            gap: 10px;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 0;
            flex-wrap: wrap;
        }

        .tab-button {
            padding: 12px 24px;
            background: transparent;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            color: var(--page-muted);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            border-radius: 8px 8px 0 0;
        }

        .tab-button:hover {
            color: var(--badge-blue-fg);
            background: var(--page-bg);
        }

        .tab-button.active {
            color: var(--badge-green-fg);
            border-bottom-color: var(--badge-green-fg);
            background: var(--page-bg);
        }

        .tab-button .badge {
            background: #e5e7eb;
            color: var(--page-muted);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            min-width: 22px;
            text-align: center;
        }

        .tab-button.active .badge {
            background: #166534;
            color: white;
        }

        @media (max-width: 768px) {
            .tabs {
                flex-direction: column;
                gap: 5px;
            }
            
            .tab-button {
                width: 100%;
                justify-content: space-between;
                padding: 10px 16px;
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
    <?php include 'sidebar.php'; ?>

<div class="main-content">
    <div class="container">
        <!-- Header -->
        <div class="page-header">
            <h2><i class="fas fa-clipboard-list"></i> Movement Logs</h2>
            
            <!-- Show staff's assigned hostel & block (if staff user) -->
            <?php if (!$is_admin && $user_hostel && $user_block): ?>
            <div class="user-info-badges">
                <span class="filter-badge hostel">
                    <i class="fas fa-building"></i> <?php echo htmlspecialchars($user_hostel); ?>
                </span>
                <span class="filter-badge block">
                    <i class="fas fa-door-open"></i> <?php echo htmlspecialchars($user_block); ?>
                </span>
            </div>
            <?php endif; ?>
        </div>

        <!-- ✅ TAB NAVIGATION (NEW - Filter by Pass Type) -->
        <div class="tabs-container">
            <div class="tabs">
                <button type="button" class="tab-button active" onclick="switchTab('all')" id="tab-all">
                    <i class="fas fa-th-list"></i> All Logs
                    <span class="badge"><?php echo $total_records; ?></span>
                </button>
                <button type="button" class="tab-button" onclick="switchTab('dp')" id="tab-dp">
                    <i class="fas fa-calendar-day"></i> Day Pass (DP)
                    <span class="badge" id="dp-count">0</span>
                </button>
                <button type="button" class="tab-button" onclick="switchTab('ex')" id="tab-ex">
                    <i class="fas fa-calendar-week"></i> Extended Pass (EX)
                    <span class="badge" id="ex-count">0</span>
                </button>
                <button type="button" class="tab-button" onclick="switchTab('fv')" id="tab-fv">
                    <i class="fas fa-users"></i> Faculty/Function Visit (FV)
                    <span class="badge" id="fv-count">0</span>
                </button>
            </div>
        </div>

        <!-- Search Box -->
        <form method="GET" action="" class="search-container">
            <input type="text" 
                   name="search" 
                   class="search-box" 
                   placeholder="🔍 Search by Student Name or Roll Number..." 
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="search-btn">
                <i class="fas fa-search"></i> Search
            </button>
            <?php if($search != ''): ?>
            <a href="view-logs.php" class="clear-search">
                <i class="fas fa-times"></i> Clear
            </a>
            <?php endif; ?>
            <!-- Hidden fields to preserve filters -->
            <input type="hidden" name="pass_type" value="<?php echo $pass_type; ?>">
            <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
            <input type="hidden" name="hostel" value="<?php echo $hostel_filter; ?>">
            <input type="hidden" name="block" value="<?php echo $block_filter; ?>">
            <input type="hidden" name="start_date" value="<?php echo $start_date; ?>">
            <input type="hidden" name="end_date" value="<?php echo $end_date; ?>">
        </form>

        <!-- Bulk Download Section -->
        <div class="bulk-actions" id="bulkActions">
            <div class="bulk-info">
                <i class="fas fa-check-square"></i> 
                <span id="selectedCount">0</span> student(s) selected
            </div>
            <button class="bulk-download-btn" onclick="downloadBulkGatepasses()">
                <i class="fas fa-download"></i> Download Selected Gatepasses
            </button>
        </div>

        <!-- Active Filters Display -->
        <?php
        $active_filters = [];
        if ($pass_type) $active_filters[] = "<span class='filter-pill'><i class='fas fa-tag'></i> " . htmlspecialchars($pass_type) . "</span>";
        if ($status_filter) $active_filters[] = "<span class='filter-pill'><i class='fas fa-check'></i> " . htmlspecialchars($status_filter) . "</span>";
        if ($hostel_filter) $active_filters[] = "<span class='filter-pill'><i class='fas fa-building'></i> " . htmlspecialchars($hostel_filter) . "</span>";
        if ($block_filter) $active_filters[] = "<span class='filter-pill'><i class='fas fa-door-open'></i> " . htmlspecialchars($block_filter) . "</span>";
        if ($search) $active_filters[] = "<span class='filter-pill'><i class='fas fa-search'></i> " . htmlspecialchars($search) . "</span>";
        
        // ✅ NEW: Show selected classes
        if (!empty($class_filter)) {
            foreach($class_filter as $cls) {
                $active_filters[] = "<span class='filter-pill'><i class='fas fa-graduation-cap'></i> " . htmlspecialchars($cls) . "</span>";
            }
        }
        
        // ✅ NEW: Show selected academic years
        if (!empty($academic_year_filter)) {
            foreach($academic_year_filter as $year) {
                $active_filters[] = "<span class='filter-pill'><i class='fas fa-calendar-alt'></i> " . htmlspecialchars($year) . "</span>";
            }
        }
        
        if (!empty($active_filters)):
        ?>
        <div class="active-filters">
            <strong>Active Filters:</strong> 
            <?php echo implode(" ", $active_filters); ?>
        </div>
        <?php endif; ?>

        <!-- Filters -->
        <form method="GET" action="view-logs.php" id="filterForm" class="filter-form">
            <!-- Preserve search -->
            <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
            
            <!-- Admin: Hostel & Block Filters -->
            <?php if ($is_admin): ?>
            <div class="filter-group">
                <label><i class="fas fa-building"></i> Hostel Type</label>
                <select name="hostel">
                    <option value="">All Hostels</option>
                    <option value="Boys Hostel" <?php if($hostel_filter == 'Boys Hostel') echo 'selected'; ?>>Boys Hostel</option>
                    <option value="Girls Hostel" <?php if($hostel_filter == 'Girls Hostel') echo 'selected'; ?>>Girls Hostel</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label><i class="fas fa-door-open"></i> Block</label>
                <select name="block">
                    <option value="">All Blocks</option>
                    <option value="Block A" <?php if($block_filter == 'Block A') echo 'selected'; ?>>Block A</option>
                    <option value="Block B" <?php if($block_filter == 'Block B') echo 'selected'; ?>>Block B</option>
                </select>
            </div>
            <?php endif; ?>
            
            <!-- Pass Type Filter -->
            <div class="filter-group">
                <label><i class="fas fa-tag"></i> Pass Category</label>
                <select name="pass_type">
                    <option value="">All Movements</option>
                    <option value="EX" <?php if($pass_type == 'EX') echo 'selected'; ?>>📄 Extended</option>
                    <option value="DP" <?php if($pass_type == 'DP') echo 'selected'; ?>>🎫 Day Pass</option>
                    <option value="FV" <?php if($pass_type == 'FV') echo 'selected'; ?>>👨‍🏫 Faculty Visit</option>
                </select>
            </div>
            
            <!-- Status Filter -->
            <div class="filter-group">
                <label><i class="fas fa-check-circle"></i> Return Status</label>
                <select name="status">
                    <option value="">All Status</option>
                    <option value="Out" <?php if($status_filter == 'Out') echo 'selected'; ?>>❌ Not Returned</option>
                    <option value="Returned" <?php if($status_filter == 'Returned') echo 'selected'; ?>>✅ Returned</option>
                </select>
            </div>
            
            <!-- ✅ NEW: CLASS Multi-Select Filter -->
            <!-- ✅ IMPROVED: CLASS Filter with Checkboxes (NO Ctrl+Click!) -->
<div class="filter-group">
    <label><i class="fas fa-graduation-cap"></i> Class Filter</label>
    <div class="checkbox-dropdown">
        <!-- Dropdown Button -->
        <button type="button" class="checkbox-dropdown-button" onclick="toggleClassDropdown()">
            <span class="dropdown-button-text" id="classButtonText">
                <?php 
                if (!empty($class_filter)) {
                    echo count($class_filter) . ' Selected';
                } else {
                    echo '<span class="placeholder">Select Classes...</span>';
                }
                ?>
            </span>
            <i class="fas fa-chevron-down dropdown-arrow"></i>
        </button>
        
        <!-- Dropdown Menu -->
        <div class="checkbox-dropdown-menu" id="classDropdown">
            <!-- Search Box -->
            <div class="dropdown-search">
                <input type="text" 
                       placeholder="🔍 Type to search classes..." 
                       onkeyup="searchClasses(this.value)"
                       onclick="event.stopPropagation()">
            </div>
            
            <!-- Action Buttons -->
            <div class="dropdown-actions">
                <button type="button" class="dropdown-action-btn" onclick="selectAllClasses()">
                    <i class="fas fa-check-double"></i> Select All
                </button>
                <button type="button" class="dropdown-action-btn" onclick="clearAllClasses()">
                    <i class="fas fa-times"></i> Clear All
                </button>
            </div>
            
            <!-- Selected Count -->
            <div class="dropdown-count" id="classCount">
                <i class="fas fa-info-circle"></i> <span id="classCountText">0 classes selected</span>
            </div>
            
            <!-- UNDERGRADUATE (UG) - B.Sc. Science -->
            <div class="dropdown-group">
                <div class="dropdown-group-title">🔬 B.Sc. (Honours) - Science</div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.Sc (Hons) Physics" 
                           <?php if(in_array('B.Sc (Hons) Physics', $class_filter)) echo 'checked'; ?>>
                    <label>B.Sc (Hons) Physics</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.Sc (Hons) Chemistry" 
                           <?php if(in_array('B.Sc (Hons) Chemistry', $class_filter)) echo 'checked'; ?>>
                    <label>B.Sc (Hons) Chemistry</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.Sc (Hons) Mathematics" 
                           <?php if(in_array('B.Sc (Hons) Mathematics', $class_filter)) echo 'checked'; ?>>
                    <label>B.Sc (Hons) Mathematics</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.Sc (Hons) Botany" 
                           <?php if(in_array('B.Sc (Hons) Botany', $class_filter)) echo 'checked'; ?>>
                    <label>B.Sc (Hons) Botany</label>
                </div>
                
                <!-- ✅ FIXED: Added ALL Zoology variations -->
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.Sc (Hons) Zoology" 
                           <?php if(in_array('B.Sc (Hons) Zoology', $class_filter)) echo 'checked'; ?>>
                    <label>B.Sc (Hons) Zoology</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.Sc Zoology" 
                           <?php if(in_array('B.Sc Zoology', $class_filter)) echo 'checked'; ?>>
                    <label>B.Sc Zoology <span style="font-size:10px;color:#94a3b8;">(without Hons)</span></label>
                </div>
                
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.Sc (Hons) Computer Science" 
                           <?php if(in_array('B.Sc (Hons) Computer Science', $class_filter)) echo 'checked'; ?>>
                    <label>B.Sc (Hons) Computer Science</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.Sc CS" 
                           <?php if(in_array('B.Sc CS', $class_filter)) echo 'checked'; ?>>
                    <label>B.Sc CS <span style="font-size:10px;color:#94a3b8;">(short form)</span></label>
                </div>
            </div>
            
            <!-- UNDERGRADUATE - B.A. Arts -->
            <div class="dropdown-group">
                <div class="dropdown-group-title">📚 B.A. (Honours) - Arts & Humanities</div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Political Science" 
                           <?php if(in_array('B.A (Hons) Political Science', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Political Science</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Economics" 
                           <?php if(in_array('B.A (Hons) Economics', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Economics</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Psychology" 
                           <?php if(in_array('B.A (Hons) Psychology', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Psychology</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) History" 
                           <?php if(in_array('B.A (Hons) History', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) History</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Sociology" 
                           <?php if(in_array('B.A (Hons) Sociology', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Sociology</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Anthropology" 
                           <?php if(in_array('B.A (Hons) Anthropology', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Anthropology</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Education" 
                           <?php if(in_array('B.A (Hons) Education', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Education</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) English" 
                           <?php if(in_array('B.A (Hons) English', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) English</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Odia" 
                           <?php if(in_array('B.A (Hons) Odia', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Odia</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Hindi" 
                           <?php if(in_array('B.A (Hons) Hindi', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Hindi</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Sanskrit" 
                           <?php if(in_array('B.A (Hons) Sanskrit', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Sanskrit</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.A (Hons) Philosophy" 
                           <?php if(in_array('B.A (Hons) Philosophy', $class_filter)) echo 'checked'; ?>>
                    <label>B.A (Hons) Philosophy</label>
                </div>
            </div>
            
            <!-- UNDERGRADUATE - Commerce & Professional -->
            <div class="dropdown-group">
                <div class="dropdown-group-title">💼 Commerce & Professional (UG)</div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="B.Com (Hons)" 
                           <?php if(in_array('B.Com (Hons)', $class_filter)) echo 'checked'; ?>>
                    <label>B.Com (Hons)</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="BBA" 
                           <?php if(in_array('BBA', $class_filter)) echo 'checked'; ?>>
                    <label>BBA</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="BCA" 
                           <?php if(in_array('BCA', $class_filter)) echo 'checked'; ?>>
                    <label>BCA</label>
                </div>
            </div>
            
            <!-- POSTGRADUATE - M.Sc Science -->
            <div class="dropdown-group">
                <div class="dropdown-group-title">🎓 M.Sc - Science (PG)</div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.Sc Physics" 
                           <?php if(in_array('M.Sc Physics', $class_filter)) echo 'checked'; ?>>
                    <label>M.Sc Physics</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.Sc Chemistry" 
                           <?php if(in_array('M.Sc Chemistry', $class_filter)) echo 'checked'; ?>>
                    <label>M.Sc Chemistry</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.Sc Mathematics" 
                           <?php if(in_array('M.Sc Mathematics', $class_filter)) echo 'checked'; ?>>
                    <label>M.Sc Mathematics</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.Sc Computer Science" 
                           <?php if(in_array('M.Sc Computer Science', $class_filter)) echo 'checked'; ?>>
                    <label>M.Sc Computer Science</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.Sc Botany" 
                           <?php if(in_array('M.Sc Botany', $class_filter)) echo 'checked'; ?>>
                    <label>M.Sc Botany</label>
                </div>
                
                <!-- ✅ FIXED: Added M.Sc Zoology variations -->
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.Sc Zoology" 
                           <?php if(in_array('M.Sc Zoology', $class_filter)) echo 'checked'; ?>>
                    <label>M.Sc Zoology</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.Sc Zoology" 
                           <?php if(in_array('M.Sc Zoology', $class_filter)) echo 'checked'; ?>>
                    <label>M.Sc Zoology <span style="font-size:10px;color:#94a3b8;">(without dot)</span></label>
                </div>
                
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.Sc Comparative Indic Studies & Tribal Science" 
                           <?php if(in_array('M.Sc Comparative Indic Studies & Tribal Science', $class_filter)) echo 'checked'; ?>>
                    <label>M.Sc Comparative Indic Studies & Tribal Science</label>
                </div>
            </div>
            
            <!-- POSTGRADUATE - M.A Arts -->
            <div class="dropdown-group">
                <div class="dropdown-group-title">📖 M.A - Arts & Humanities (PG)</div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A Political Science" 
                           <?php if(in_array('M.A Political Science', $class_filter)) echo 'checked'; ?>>
                    <label>M.A Political Science</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A Philosophy" 
                           <?php if(in_array('M.A Philosophy', $class_filter)) echo 'checked'; ?>>
                    <label>M.A Philosophy</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A History" 
                           <?php if(in_array('M.A History', $class_filter)) echo 'checked'; ?>>
                    <label>M.A History</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A Education" 
                           <?php if(in_array('M.A Education', $class_filter)) echo 'checked'; ?>>
                    <label>M.A Education</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A Social Work" 
                           <?php if(in_array('M.A Social Work', $class_filter)) echo 'checked'; ?>>
                    <label>M.A Social Work</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A Anthropology" 
                           <?php if(in_array('M.A Anthropology', $class_filter)) echo 'checked'; ?>>
                    <label>M.A Anthropology</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A Tribal Legal Studies & Tribal Rights" 
                           <?php if(in_array('M.A Tribal Legal Studies & Tribal Rights', $class_filter)) echo 'checked'; ?>>
                    <label>M.A Tribal Legal Studies & Tribal Rights</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A English" 
                           <?php if(in_array('M.A English', $class_filter)) echo 'checked'; ?>>
                    <label>M.A English</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A Odia" 
                           <?php if(in_array('M.A Odia', $class_filter)) echo 'checked'; ?>>
                    <label>M.A Odia</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A Psychology" 
                           <?php if(in_array('M.A Psychology', $class_filter)) echo 'checked'; ?>>
                    <label>M.A Psychology</label>
                </div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.A Home Science" 
                           <?php if(in_array('M.A Home Science', $class_filter)) echo 'checked'; ?>>
                    <label>M.A Home Science</label>
                </div>
            </div>
            
            <!-- POSTGRADUATE - M.Com Commerce -->
            <div class="dropdown-group">
                <div class="dropdown-group-title">💰 M.Com - Commerce (PG)</div>
                <div class="checkbox-option" onclick="toggleCheckbox(this)">
                    <input type="checkbox" name="class[]" value="M.Com (Commerce / Tribal Resource Management)" 
                           <?php if(in_array('M.Com (Commerce / Tribal Resource Management)', $class_filter)) echo 'checked'; ?>>
                    <label>M.Com (Commerce / Tribal Resource Management)</label>
                </div>
            </div>
            
            <!-- No Results Message -->
            <div class="no-results" id="classNoResults" style="display: none;">
                <i class="fas fa-search"></i>
                <div>No classes found</div>
            </div>
        </div>
    </div>
</div>

            
            <!-- ✅ NEW: ACADEMIC YEAR Multi-Select Filter -->
            <!-- ✅ IMPROVED: ACADEMIC YEAR Filter with Checkboxes -->
<div class="filter-group">
    <label><i class="fas fa-calendar-alt"></i> Academic Year</label>
    <div class="checkbox-dropdown">
        <!-- Dropdown Button -->
        <button type="button" class="checkbox-dropdown-button" onclick="toggleYearDropdown()">
            <span class="dropdown-button-text" id="yearButtonText">
                <?php 
                if (!empty($academic_year_filter)) {
                    echo count($academic_year_filter) . ' Selected';
                } else {
                    echo '<span class="placeholder">Select Years...</span>';
                }
                ?>
            </span>
            <i class="fas fa-chevron-down dropdown-arrow"></i>
        </button>
        
        <!-- Dropdown Menu -->
        <div class="checkbox-dropdown-menu" id="yearDropdown">
            <!-- Action Buttons -->
            <div class="dropdown-actions">
                <button type="button" class="dropdown-action-btn" onclick="selectAllYears()">
                    <i class="fas fa-check-double"></i> Select All
                </button>
                <button type="button" class="dropdown-action-btn" onclick="clearAllYears()">
                    <i class="fas fa-times"></i> Clear All
                </button>
            </div>
            
            <!-- Selected Count -->
            <div class="dropdown-count" id="yearCount">
                <i class="fas fa-info-circle"></i> <span id="yearCountText">0 years selected</span>
            </div>
            
            <!-- Year Options -->
            <div class="dropdown-group">
                <div class="checkbox-option" onclick="toggleYearCheckbox(this)">
                    <input type="checkbox" name="academic_year[]" value="1st Year" 
                           <?php if(in_array('1st Year', $academic_year_filter)) echo 'checked'; ?>>
                    <label>1st Year</label>
                </div>
                <div class="checkbox-option" onclick="toggleYearCheckbox(this)">
                    <input type="checkbox" name="academic_year[]" value="2nd Year" 
                           <?php if(in_array('2nd Year', $academic_year_filter)) echo 'checked'; ?>>
                    <label>2nd Year</label>
                </div>
                <div class="checkbox-option" onclick="toggleYearCheckbox(this)">
                    <input type="checkbox" name="academic_year[]" value="3rd Year" 
                           <?php if(in_array('3rd Year', $academic_year_filter)) echo 'checked'; ?>>
                    <label>3rd Year</label>
                </div>
                <div class="checkbox-option" onclick="toggleYearCheckbox(this)">
                    <input type="checkbox" name="academic_year[]" value="4th Year" 
                           <?php if(in_array('4th Year', $academic_year_filter)) echo 'checked'; ?>>
                    <label>4th Year</label>
                </div>
            </div>
        </div>
    </div>
</div>

            
            <!-- Date Filters -->
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Start Date</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            
            <div class="filter-group">
                <label><i class="fas fa-calendar-check"></i> End Date</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            
            <!-- Action Buttons -->
            <div class="filter-actions">
                <!-- ✅ NEW: Manual Apply Filter Button -->
                <button type="submit" class="btn-apply-filter">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                
                <a href="view-logs.php" class="btn-reset">
                    <i class="fas fa-redo"></i> Reset Filters
                </a>
                
                <!-- Export Dropdown -->
                <div class="export-dropdown" style="position:relative; display:inline-block;">
                    <button type="button" onclick="toggleExportMenu()" 
                            style="background:linear-gradient(135deg,#7c3aed,#5b21b6); color:white; 
                                   padding:10px 18px; border:none; border-radius:8px; font-weight:600;
                                   cursor:pointer; font-size:13px; display:flex; align-items:center; gap:8px;">
                        <i class="fas fa-download"></i> Export <i class="fas fa-chevron-down" id="export-chevron"></i>
                    </button>
                    <div id="exportMenu" style="display:none; position:absolute; top:calc(100% + 6px); left:0;
                                               background:white; border-radius:10px; min-width:180px;
                                               box-shadow:0 8px 24px rgba(0,0,0,0.15); z-index:999;
                                               overflow:hidden; border:1px solid #e5e7eb;">
                        <a href="export-excel.php?<?php echo $_SERVER['QUERY_STRING']; ?>"
                           style="display:flex; align-items:center; gap:10px; padding:12px 16px;
                                  color:#16a34a; text-decoration:none; font-weight:600; font-size:13px;
                                  border-bottom:1px solid #f3f4f6; transition:background 0.2s;"
                           onmouseover="this.style.background='#f0fdf4'" onmouseout="this.style.background=''"  >
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                        <a href="export-word.php?<?php echo $_SERVER['QUERY_STRING']; ?>"
                           style="display:flex; align-items:center; gap:10px; padding:12px 16px;
                                  color:#166534; text-decoration:none; font-weight:600; font-size:13px;
                                  border-bottom:1px solid #f3f4f6; transition:background 0.2s;"
                           onmouseover="this.style.background='#f0fdf4'" onmouseout="this.style.background=''">
                            <i class="fas fa-file-word"></i> Export Word
                        </a>
                        <a href="export-pdf.php?<?php echo $_SERVER['QUERY_STRING']; ?>"
                           style="display:flex; align-items:center; gap:10px; padding:12px 16px;
                                  color:#dc2626; text-decoration:none; font-weight:600; font-size:13px;
                                  transition:background 0.2s;"
                           onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background=''">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </a>
                    </div>
                </div>
            </div>
        </form>

        <!-- Info bar - TOP -->
        <div style="margin-bottom: 12px; padding: 12px 15px; background: #f0fdf4; border-radius: 8px; font-size: 12px; color: #64748b; border-left: 4px solid #16a34a; display:flex; align-items:center; gap:8px;">
            <i class="fas fa-info-circle" style="color:#16a34a;"></i>
            Showing <strong><?php echo $total_records; ?></strong> records from <strong><?php echo date('d M Y', strtotime($start_date)); ?></strong>
            to <strong><?php echo date('d M Y', strtotime($end_date)); ?></strong>
            <?php if (!$is_admin): ?>
            &nbsp;|&nbsp; Your Assignment: <strong><?php echo $user_hostel; ?></strong> - <strong><?php echo $user_block; ?></strong>
            + Faculty Visits (<?php echo $user_hostel; ?> only)
            <?php elseif ($is_admin && !$hostel_filter): ?>
            &nbsp;|&nbsp; Viewing <strong>All Hostels & Blocks</strong>
            <?php elseif ($is_admin): ?>
            &nbsp;|&nbsp; Viewing <strong><?php echo $hostel_filter ?: 'All'; ?></strong>
            <?php if ($block_filter): ?>- <?php echo $block_filter; ?><?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Scroll hint - shown only if table overflows -->
        <div class="scroll-hint" id="scrollHint" onclick="scrollTableRight()">
            <span class="arrow">◄</span>
            Scroll right to see more columns
            <span class="arrow">►</span>
        </div>

        <!-- Table -->
        <div class="table-wrapper" id="tableWrapper">
            <table>
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll" class="select-checkbox" onclick="toggleSelectAll()"></th>
                        <th><i class="fas fa-list-ol"></i> SL</th>
                        <th><i class="fas fa-hashtag"></i> Serial No</th>
                        <th><i class="fas fa-user"></i> Name</th>
                        <?php if($pass_type !== 'FV'): // Student-only columns ?>
                        <th class="col-rollno"><i class="fas fa-id-card"></i> Roll No</th>
                        <th class="col-class"><i class="fas fa-graduation-cap"></i> Class</th>
                        <th class="col-year"><i class="fas fa-calendar-alt"></i> Year</th>
                        <?php endif; ?>
                        <th><i class="fas fa-building"></i> Hostel</th>
                        <th><i class="fas fa-door-open"></i> Block</th>
                        <th><i class="fas fa-phone"></i> Phone</th>
                        <?php if($pass_type !== 'FV'): // Student-only columns ?>
                        <th class="col-parent-name"><i class="fas fa-user-friends"></i> Parent Name</th>
                        <th class="col-parent-phone"><i class="fas fa-phone-alt"></i> Parent Phone</th>
                        <th class="col-district"><i class="fas fa-map-marker-alt"></i> District</th>
                        <?php endif; ?>
                        <th><i class="fas fa-calendar-day"></i> <?php echo ($pass_type === 'FV') ? 'Visit Date' : 'Out Date'; ?></th>
                        <th id="col-exit-time"><i class="fas fa-clock"></i> Exit Time</th>
                        <th id="col-return-time"><i class="fas fa-clock"></i> Return Time</th>
                        <th><i class="fas fa-calendar-check"></i> Return Date</th>
                        <th><i class="fas fa-calendar-alt"></i> Expected Return</th>
                        <th><i class="fas fa-comment"></i> Reason</th>
                        <th><i class="fas fa-chalkboard-teacher"></i> Teacher</th>
                        <th><i class="fas fa-user-tie"></i> Supervisor</th>
                        <th class="status-col"><i class="fas fa-info-circle"></i> Status</th>
                        <th><i class="fas fa-download"></i> Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    mysqli_data_seek($result, 0);
                    
                    if($total_records == 0): ?>
                        <tr>
                            <td colspan="<?php echo ($pass_type === 'FV') ? '20' : '23'; ?>" class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h3 style="margin-bottom: 8px; color: #475569;">No Records Found</h3>
                                <p>No movement logs match your selected filters.</p>
                                <p style="margin-top: 10px;">
                                    <a href="view-logs.php" style="color: #16a34a; text-decoration: none; font-weight: bold;">
                                        <i class="fas fa-redo"></i> Clear all filters
                                    </a>
                                </p>
                            </td>
                        </tr>
                    <?php else: 
                        $sl_no = 1;
                        while($row = mysqli_fetch_assoc($result)): ?>
                        <tr data-pass-type="<?php echo htmlspecialchars($row['pass_type']); ?>">
                            <td>
                                <input type="checkbox" 
                                       class="select-checkbox student-checkbox" 
                                       value="<?php echo htmlspecialchars($row['serial_no']); ?>"
                                       onchange="updateBulkActions()">
                            </td>
                            <td><strong><?php echo $sl_no++; ?></strong></td>
                            <td><span class="serial-code"><?php echo htmlspecialchars($row['serial_no']); ?></span></td>
                            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                            <?php if($row['pass_type'] !== 'FV'): // Student-only: Roll, Class, Year ?>
                            <td class="col-rollno"><?php echo htmlspecialchars($row['roll_no']) ?: '-'; ?></td>
                            <td class="col-class"><?php echo htmlspecialchars($row['class_name']) ?: '-'; ?></td>
                            <td class="col-year"><?php echo htmlspecialchars($row['academic_year']) ?: '-'; ?></td>
                            <?php else: // FV in All Logs: show dash cells for alignment (hidden by JS on FV tab) ?>
                            <td class="col-rollno">-</td><td class="col-class">-</td><td class="col-year">-</td>
                            <?php endif; ?>
                            <td><?php echo htmlspecialchars($row['hostel_type']) ?: '<span style="color:#94a3b8;">N/A</span>'; ?></td>
                            <td><?php echo htmlspecialchars($row['block_name']) ?: '<span style="color:#94a3b8;">N/A</span>'; ?></td>
                            <td><?php echo htmlspecialchars($row['phone_no']) ?: '-'; ?></td>
                            <?php if($row['pass_type'] !== 'FV'): // Student-only: Parent, Phone, District ?>
                            <td class="col-parent-name"><?php echo htmlspecialchars($row['parent_name'] ?? '-'); ?></td>
                            <td class="col-parent-phone"><?php echo htmlspecialchars($row['parent_phone'] ?? '-'); ?></td>
                            <td class="col-district"><?php echo htmlspecialchars($row['district']) ?: '-'; ?></td>
                            <?php else: // FV in All Logs: dash cells for alignment (hidden by JS on FV tab) ?>
                            <td class="col-parent-name">-</td><td class="col-parent-phone">-</td><td class="col-district">-</td>
                            <?php endif; ?>
                            <td><?php echo date('d-M-y', strtotime($row['out_date'])); ?></td>
                            <td><?php echo date('h:i A', strtotime($row['out_time'])); ?></td>
                            <td>
                                <?php 
                                if ($row['in_time']) {
                                    echo date('h:i A', strtotime($row['in_time']));
                                } else {
                                    echo '<span style="color:#94a3b8; font-style: italic;">Pending</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php 
                                if ($row['in_date']) {
                                    echo date('d-M-y', strtotime($row['in_date']));
                                } else {
                                    echo '<span style="color:#94a3b8; font-style: italic;">-</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php 
                                if ($row['pass_type'] == 'EX' && $row['expected_return_date']) {
                                    $expected = strtotime($row['expected_return_date']);
                                    $current = strtotime(date('Y-m-d'));
                                    $is_overdue = ($row['status'] == 'Out' && $current > $expected);
                                    
                                    if ($is_overdue) {
                                        echo '<span style="color:#ef4444; font-weight:bold;" title="Overdue!">';
                                        echo date('d-M-y', $expected);
                                        echo ' ⚠️</span>';
                                    } else {
                                        echo date('d-M-y', $expected);
                                    }
                                } else {
                                    echo '<span style="color:#94a3b8; font-style: italic;">-</span>';
                                }
                                ?>
                            </td>
                            <td style="max-width: 160px; overflow: hidden; text-overflow: ellipsis;" 
                                title="<?php echo htmlspecialchars($row['reason']); ?>">
                                <?php echo htmlspecialchars($row['reason']) ?: '-'; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['teacher_name']) ?: '-'; ?></td>
                            <td><?php echo htmlspecialchars($row['supervisor_name']); ?></td>
                            
                            <td class="status-col">
                                <span class="status-dot <?php echo ($row['status'] == 'Returned') ? 'green' : 'red'; ?>"></span>
                                <br>
                                <small style="font-size: 10px; font-weight: 600; color: <?php echo ($row['status'] == 'Returned') ? '#10b981' : '#ef4444'; ?>;">
                                    <?php 
                                    // Context-aware status display
                                    if ($row['pass_type'] == 'FV') {
                                        echo ($row['status'] == 'Returned') ? 'Left' : 'Inside';
                                    } else {
                                        echo $row['status'];
                                    }
                                    ?>
                                </small>
                            </td>
                            <td>
                                <div style="display:flex; gap:5px; flex-wrap:wrap;">
                                    <a href="download-gatepass.php?serial=<?php echo urlencode($row['serial_no']); ?>" 
                                       class="download-pass-btn">
                                        <i class="fas fa-file-pdf"></i> Download
                                    </a>
                                    <a href="barcode-pass.php?serial=<?php echo urlencode($row['serial_no']); ?>" 
                                       target="_blank"
                                       style="display:inline-flex; align-items:center; gap:4px;
                                              background:#166534; color:white; padding:6px 10px;
                                              border-radius:6px; font-size:11px; font-weight:600;
                                              text-decoration:none; transition:0.2s;"
                                       onmouseover="this.style.background='#1e40af'"
                                       onmouseout="this.style.background='#166534'">
                                        <i class="fas fa-barcode"></i> Barcode
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        

                <!-- Pagination Controls -->
        <?php
        // Build base URL preserving all current filters except page
        $base_qs = http_build_query(array_diff_key($_GET, ['page' => '']));
        $base_url = '?' . ($base_qs ? $base_qs . '&' : '');
        ?>
        <?php if ($total_records > 0): ?>
        <div class="pagination-bar">

            <!-- Left: record count + per-page selector -->
            <div class="pagination-info">
                <?php if ($total_records > 0): ?>
                    Showing
                    <strong><?php echo number_format((($page - 1) * $records_per_page) + 1); ?></strong>
                    –
                    <strong><?php echo number_format(min($page * $records_per_page, $total_records)); ?></strong>
                    of <strong><?php echo number_format($total_records); ?></strong> records
                <?php endif; ?>
                &nbsp;|&nbsp;
                <label for="rppSelect" style="font-weight:600;">Rows per page:</label>
                <select id="rppSelect" onchange="changeRpp(this.value)" class="rpp-select">
                    <?php foreach ([25, 50, 100, 200] as $rpp): ?>
                        <option value="<?php echo $rpp; ?>" <?php echo ($rpp == $records_per_page) ? 'selected' : ''; ?>>
                            <?php echo $rpp; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($total_pages > 1): ?>
            <!-- Centre: page buttons -->
            <div class="pagination-pages">
                <?php if ($page > 1): ?>
                    <a href="<?php echo $base_url; ?>page=1" class="pg-btn pg-edge" title="First page">«</a>
                    <a href="<?php echo $base_url; ?>page=<?php echo $page - 1; ?>" class="pg-btn" title="Previous">‹</a>
                <?php endif; ?>

                <?php
                $win_start = max(1, $page - 2);
                $win_end   = min($total_pages, $page + 2);
                // Always show first page
                if ($win_start > 1): ?>
                    <a href="<?php echo $base_url; ?>page=1" class="pg-btn">1</a>
                    <?php if ($win_start > 2): ?><span class="pg-ellipsis">…</span><?php endif; ?>
                <?php endif;
                for ($i = $win_start; $i <= $win_end; $i++): ?>
                    <a href="<?php echo $base_url; ?>page=<?php echo $i; ?>"
                       class="pg-btn <?php echo ($i === $page) ? 'pg-active' : ''; ?>"
                       <?php echo ($i === $page) ? 'aria-current="page"' : ''; ?>>
                        <?php echo $i; ?>
                    </a>
                <?php endfor;
                // Always show last page
                if ($win_end < $total_pages): ?>
                    <?php if ($win_end < $total_pages - 1): ?><span class="pg-ellipsis">…</span><?php endif; ?>
                    <a href="<?php echo $base_url; ?>page=<?php echo $total_pages; ?>" class="pg-btn"><?php echo $total_pages; ?></a>
                <?php endif; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="<?php echo $base_url; ?>page=<?php echo $page + 1; ?>" class="pg-btn" title="Next">›</a>
                    <a href="<?php echo $base_url; ?>page=<?php echo $total_pages; ?>" class="pg-btn pg-edge" title="Last page">»</a>
                <?php endif; ?>
            </div>

            <!-- Right: jump to page -->
            <div class="pagination-jump">
                <span>Go to:</span>
                <input type="number" id="pageJump" min="1" max="<?php echo $total_pages; ?>"
                       value="<?php echo $page; ?>" class="pg-jump-input"
                       onkeydown="if(event.key==='Enter') jumpToPage()">
                <button onclick="jumpToPage()" class="pg-jump-btn">Go</button>
            </div>
            <?php endif; ?>

        </div>
        <?php endif; ?>

        <style>
        .pagination-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 24px;
            padding: 14px 18px;
            background: var(--page-container);
            border: 1px solid var(--page-border);
            border-radius: 8px;
        }
        .pagination-info {
            color: var(--page-muted);
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .rpp-select {
            padding: 4px 8px;
            border: 1px solid var(--page-border);
            border-radius: 4px;
            background: var(--page-container);
            color: var(--page-text);
            font-size: 13px;
        }
        .pagination-pages {
            display: flex;
            align-items: center;
            gap: 4px;
            flex-wrap: wrap;
        }
        .pg-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 8px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            color: var(--page-text);
            background: var(--page-bg);
            border: 1px solid var(--page-border);
            transition: background 0.15s, color 0.15s;
        }
        .pg-btn:hover { background: #0078d4; color: #fff; border-color: #0078d4; }
        .pg-btn.pg-active { background: #0078d4; color: #fff; border-color: #0078d4; cursor: default; }
        .pg-btn.pg-edge { background: var(--page-bg); font-size: 16px; }
        .pg-ellipsis { color: var(--page-muted); padding: 0 4px; font-size: 13px; }
        .pagination-jump {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: var(--page-muted);
        }
        .pg-jump-input {
            width: 60px;
            padding: 5px 8px;
            border: 1px solid var(--page-border);
            border-radius: 4px;
            background: var(--page-container);
            color: var(--page-text);
            font-size: 13px;
            text-align: center;
        }
        .pg-jump-btn {
            padding: 5px 14px;
            background: #0078d4;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }
        .pg-jump-btn:hover { background: #005a9e; }
        @media (max-width: 767px) {
            .pagination-bar { flex-direction: column; align-items: flex-start; }
            .pagination-pages { justify-content: center; width: 100%; }
            .pagination-jump { display: none; }
        }
        </style>
        <script>
        function changeRpp(val) {
            const url = new URL(window.location.href);
            url.searchParams.set('rpp', val);
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        }
        function jumpToPage() {
            const val = parseInt(document.getElementById('pageJump').value);
            const max = <?php echo $total_pages; ?>;
            if (val >= 1 && val <= max) {
                const url = new URL(window.location.href);
                url.searchParams.set('page', val);
                window.location.href = url.toString();
            }
        }
        </script>
        
        </div>
    </div>
</div>

<script>
// Select/Deselect All
function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.student-checkbox');
    checkboxes.forEach(cb => cb.checked = selectAllCheckbox.checked);
    updateBulkActions();
}

// Update bulk actions visibility
function updateBulkActions() {
    const checkboxes = document.querySelectorAll('.student-checkbox:checked');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCount = document.getElementById('selectedCount');
    
    selectedCount.textContent = checkboxes.length;
    
    if (checkboxes.length > 0) {
        bulkActions.classList.add('show');
    } else {
        bulkActions.classList.remove('show');
    }
}

// Download bulk gatepasses
function downloadBulkGatepasses() {
    const checkboxes = document.querySelectorAll('.student-checkbox:checked');
    
    if (checkboxes.length === 0) {
        showToast('Please select at least one student', 'warning', 3000);
        return;
    }
    
    if (checkboxes.length > 20) {
        showToast('Maximum 20 gatepasses can be downloaded at once', 'warning', 3000);
        return;
    }
    
    // Collect serial numbers
    const serials = [];
    checkboxes.forEach(cb => serials.push(cb.value));
    
    // Open download in new tab
    const url = 'download-bulk-gatepass.php?serials=' + encodeURIComponent(serials.join(','));
    window.open(url, '_blank');
}

// ✅ NEW: Multi-select dropdown behavior - expand on click
document.addEventListener('DOMContentLoaded', function() {
    const multiSelects = document.querySelectorAll('select[multiple]');
    
    multiSelects.forEach(select => {
        // Initially set to size 1 (compact)
        select.setAttribute('size', '1');
        
        // Expand on click
        select.addEventListener('click', function() {
            if (this.getAttribute('size') === '1') {
                this.setAttribute('size', '6');
            }
        });
        
        // Collapse when focus lost
        select.addEventListener('blur', function() {
            this.setAttribute('size', '1');
        });
        
        // Keep expanded while selecting
        select.addEventListener('change', function(e) {
            // Don't collapse immediately, user might want to select more
            e.stopPropagation();
        });
    });
})
;
</script>

<!-- ═══════════════════════════════════════════════════════════════
     ✅ Select2 Initialization for Multi-Select Filters
     ═══════════════════════════════════════════════════════════════ -->
<script>
$(document).ready(function() {
    // Initialize Select2 on Class filter with search and custom options
    $('#classFilter').select2({
        placeholder: "🎓 Select Classes (Type to search)",
        allowClear: true,
        closeOnSelect: false,
        width: '100%',
        language: {
            noResults: function() {
                return "No classes found";
            },
            searching: function() {
                return "Searching...";
            }
        }
    });
    
    // Initialize Select2 on Academic Year filter
    $('#yearFilter').select2({
        placeholder: "📅 Select Academic Years",
        allowClear: true,
        closeOnSelect: false,
        width: '100%'
    });
    
    // Update placeholder text when selections are made
    $('#classFilter').on('change', function() {
        var selected = $(this).val();
        if (selected && selected.length > 0) {
            console.log('Classes selected:', selected.length);
        }
    });
    
    $('#yearFilter').on('change', function() {
        var selected = $(this).val();
        if (selected && selected.length > 0) {
            console.log('Years selected:', selected.length);
        }
    });
});
/* ═══════════════════════════════════════════════════════════════
   ✅ CHECKBOX DROPDOWN JAVASCRIPT FUNCTIONS
   ═══════════════════════════════════════════════════════════════ */

// Toggle Class Dropdown
function toggleClassDropdown() {
    const dropdown = document.getElementById('classDropdown');
    const button = document.querySelector('.checkbox-dropdown-button');
    
    dropdown.classList.toggle('show');
    button.classList.toggle('active');
    
    // Update count when opening
    if (dropdown.classList.contains('show')) {
        updateClassCount();
    }
}

// Toggle individual checkbox
function toggleCheckbox(element) {
    const checkbox = element.querySelector('input[type="checkbox"]');
    checkbox.checked = !checkbox.checked;
    
    // Update visual state
    if (checkbox.checked) {
        element.classList.add('checked');
    } else {
        element.classList.remove('checked');
    }
    
    updateClassCount();
    updateButtonText();
}

// Search classes
function searchClasses(searchText) {
    searchText = searchText.toLowerCase();
    const options = document.querySelectorAll('#classDropdown .checkbox-option');
    const groups = document.querySelectorAll('#classDropdown .dropdown-group');
    let visibleCount = 0;
    
    // Hide/show options based on search
    options.forEach(option => {
        const label = option.querySelector('label').textContent.toLowerCase();
        if (label.includes(searchText)) {
            option.style.display = 'flex';
            visibleCount++;
        } else {
            option.style.display = 'none';
        }
    });
    
    // Hide empty groups
    groups.forEach(group => {
        const visibleOptions = Array.from(group.querySelectorAll('.checkbox-option'))
            .filter(opt => opt.style.display !== 'none');
        
        if (visibleOptions.length === 0) {
            group.style.display = 'none';
        } else {
            group.style.display = 'block';
        }
    });
    
    // Show "no results" message
    const noResults = document.getElementById('classNoResults');
    if (visibleCount === 0 && searchText !== '') {
        noResults.style.display = 'block';
    } else {
        noResults.style.display = 'none';
    }
}

// Select All Classes
function selectAllClasses() {
    const checkboxes = document.querySelectorAll('#classDropdown input[type="checkbox"]');
    const options = document.querySelectorAll('#classDropdown .checkbox-option');
    
    // Only select visible checkboxes (after search filter)
    checkboxes.forEach((checkbox, index) => {
        const option = options[index];
        if (option.style.display !== 'none') {
            checkbox.checked = true;
            option.classList.add('checked');
        }
    });
    
    updateClassCount();
    updateButtonText();
}

// Clear All Classes
function clearAllClasses() {
    const checkboxes = document.querySelectorAll('#classDropdown input[type="checkbox"]');
    const options = document.querySelectorAll('#classDropdown .checkbox-option');
    
    checkboxes.forEach((checkbox, index) => {
        checkbox.checked = false;
        options[index].classList.remove('checked');
    });
    
    updateClassCount();
    updateButtonText();
}

// Update selected count
function updateClassCount() {
    const checkedCount = document.querySelectorAll('#classDropdown input[type="checkbox"]:checked').length;
    const countText = document.getElementById('classCountText');
    
    if (checkedCount === 0) {
        countText.innerHTML = '<i class="fas fa-info-circle"></i> No classes selected';
    } else if (checkedCount === 1) {
        countText.innerHTML = '<i class="fas fa-check"></i> 1 class selected';
    } else {
        countText.innerHTML = '<i class="fas fa-check-double"></i> ' + checkedCount + ' classes selected';
    }
}

// Update button text
function updateButtonText() {
    const checkedCount = document.querySelectorAll('#classDropdown input[type="checkbox"]:checked').length;
    const buttonText = document.getElementById('classButtonText');
    
    if (checkedCount === 0) {
        buttonText.innerHTML = '<span class="placeholder">Select Classes...</span>';
    } else if (checkedCount === 1) {
        const checkedLabel = document.querySelector('#classDropdown input[type="checkbox"]:checked')
            .nextElementSibling.textContent;
        buttonText.textContent = checkedLabel;
    } else {
        buttonText.textContent = checkedCount + ' Classes Selected';
    }
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('classDropdown');
    const button = document.querySelector('.checkbox-dropdown-button');
    
    if (dropdown && dropdown.classList.contains('show')) {
        if (!event.target.closest('.checkbox-dropdown')) {
            dropdown.classList.remove('show');
            button.classList.remove('active');
        }
    }
});

// Initialize checked states on page load for YEAR filter
document.addEventListener('DOMContentLoaded', function() {
    // Class filter initialization
    const classCheckboxes = document.querySelectorAll('#classDropdown input[type="checkbox"]');
    const classOptions = document.querySelectorAll('#classDropdown .checkbox-option');
    
    classCheckboxes.forEach((checkbox, index) => {
        if (checkbox.checked) {
            classOptions[index].classList.add('checked');
        }
    });
    
    updateClassCount();
    updateButtonText();
    
    // Year filter initialization
    const yearCheckboxes = document.querySelectorAll('#yearDropdown input[type="checkbox"]');
    const yearOptions = document.querySelectorAll('#yearDropdown .checkbox-option');
    
    yearCheckboxes.forEach((checkbox, index) => {
        if (checkbox.checked) {
            yearOptions[index].classList.add('checked');
        }
    });
    
    updateYearCount();
    updateYearButtonText();
});

// Close year dropdown when clicking outside
document.addEventListener('click', function(event) {
    const classDropdown = document.getElementById('classDropdown');
    const yearDropdown = document.getElementById('yearDropdown');
    const classButton = document.querySelectorAll('.checkbox-dropdown-button')[0];
    const yearButton = document.querySelectorAll('.checkbox-dropdown-button')[1];
    
    // Close class dropdown
    if (classDropdown && classDropdown.classList.contains('show')) {
        if (!event.target.closest('.checkbox-dropdown:nth-of-type(1)')) {
            classDropdown.classList.remove('show');
            if (classButton) classButton.classList.remove('active');
        }
    }
    
    // Close year dropdown
    if (yearDropdown && yearDropdown.classList.contains('show')) {
        if (!event.target.closest('.checkbox-dropdown:nth-of-type(2)')) {
            yearDropdown.classList.remove('show');
            if (yearButton) yearButton.classList.remove('active');
        }
    }
});


/* ═══════════════════════════════════════════════════════════════
   ✅ YEAR FILTER (Same logic for Academic Year)
   ═══════════════════════════════════════════════════════════════ */

// Toggle Year Dropdown
function toggleYearDropdown() {
    const dropdown = document.getElementById('yearDropdown');
    const button = document.querySelectorAll('.checkbox-dropdown-button')[1]; // Second button
    
    dropdown.classList.toggle('show');
    button.classList.toggle('active');
    
    if (dropdown.classList.contains('show')) {
        updateYearCount();
    }
}

// Toggle year checkbox
function toggleYearCheckbox(element) {
    const checkbox = element.querySelector('input[type="checkbox"]');
    checkbox.checked = !checkbox.checked;
    
    if (checkbox.checked) {
        element.classList.add('checked');
    } else {
        element.classList.remove('checked');
    }
    
    updateYearCount();
    updateYearButtonText();
}

// Select/Clear All Years
function selectAllYears() {
    const checkboxes = document.querySelectorAll('#yearDropdown input[type="checkbox"]');
    const options = document.querySelectorAll('#yearDropdown .checkbox-option');
    
    checkboxes.forEach((checkbox, index) => {
        checkbox.checked = true;
        options[index].classList.add('checked');
    });
    
    updateYearCount();
    updateYearButtonText();
}

function clearAllYears() {
    const checkboxes = document.querySelectorAll('#yearDropdown input[type="checkbox"]');
    const options = document.querySelectorAll('#yearDropdown .checkbox-option');
    
    checkboxes.forEach((checkbox, index) => {
        checkbox.checked = false;
        options[index].classList.remove('checked');
    });
    
    updateYearCount();
    updateYearButtonText();
}

// Update year count
function updateYearCount() {
    const checkedCount = document.querySelectorAll('#yearDropdown input[type="checkbox"]:checked').length;
    const countText = document.getElementById('yearCountText');
    
    if (checkedCount === 0) {
        countText.innerHTML = '<i class="fas fa-info-circle"></i> No years selected';
    } else if (checkedCount === 1) {
        countText.innerHTML = '<i class="fas fa-check"></i> 1 year selected';
    } else {
        countText.innerHTML = '<i class="fas fa-check-double"></i> ' + checkedCount + ' years selected';
    }
}

// Update year button text
function updateYearButtonText() {
    const checkedCount = document.querySelectorAll('#yearDropdown input[type="checkbox"]:checked').length;
    const buttonText = document.getElementById('yearButtonText');
    
    if (checkedCount === 0) {
        buttonText.innerHTML = '<span class="placeholder">Select Years...</span>';
    } else if (checkedCount === 1) {
        const checkedLabel = document.querySelector('#yearDropdown input[type="checkbox"]:checked')
            .nextElementSibling.textContent;
        buttonText.textContent = checkedLabel;
    } else {
        buttonText.textContent = checkedCount + ' Years Selected';
    }
}

/* ═══════════════════════════════════════════════════════════════
   ✅ TAB SWITCHING FUNCTIONALITY (NEW - Filter by Pass Type)
   ═══════════════════════════════════════════════════════════════ */
function switchTab(tabName) {
    // Remove active class from all tabs
    document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));

    // Add active class to clicked tab
    document.getElementById('tab-' + tabName).classList.add('active');

    // ── Update export links with current tab's pass_type ────
    // So download reflects the active filter
    const passVal = (tabName === 'all') ? '' : tabName.toUpperCase();
    const exportLinks = document.querySelectorAll('.export-dropdown a[href]');
    exportLinks.forEach(link => {
        const url    = new URL(link.href, window.location.origin);
        if (passVal) {
            url.searchParams.set('pass_type', passVal);
        } else {
            url.searchParams.delete('pass_type');
        }
        link.href = url.toString();
    });

    // ── Update browser URL (no page reload) ─────────────────
    const url = new URL(window.location.href);
    if (passVal) {
        url.searchParams.set('pass_type', passVal);
    } else {
        url.searchParams.delete('pass_type');
    }
    window.history.replaceState({}, '', url.toString());

    // ── Show/hide student-only columns based on tab ──────────
    // These columns don't apply to Faculty (FV)
    const studentOnlyCols = document.querySelectorAll(
        '.col-rollno, .col-class, .col-year, .col-parent-name, .col-parent-phone, .col-district'
    );
    studentOnlyCols.forEach(el => {
        el.style.display = (tabName === 'fv') ? 'none' : '';
    });

    // Rename Exit Time → Entry Time for FV tab
    const exitTimeHeader = document.getElementById('col-exit-time');
    const returnTimeHeader = document.getElementById('col-return-time');
    if (exitTimeHeader) exitTimeHeader.textContent = (tabName === 'fv') ? '🕐 Entry Time' : '🕐 Exit Time';
    if (returnTimeHeader) returnTimeHeader.textContent = (tabName === 'fv') ? '🕐 Expected Out' : '🕐 Return Time';

    // Filter table rows based on pass type
    const rows = document.querySelectorAll('tbody tr[data-pass-type]');
    let visibleCount = 0;

    rows.forEach(row => {
        const passType = row.getAttribute('data-pass-type');
        if (!passType) return;

        const passTypeLower = passType.toLowerCase();

        if (tabName === 'all') {
            row.style.display = '';
            visibleCount++;
        } else if (passTypeLower === tabName) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    // Update visible row numbers
    updateRowNumbers();
}

// Update serial numbers after filtering
function updateRowNumbers() {
    const visibleRows = document.querySelectorAll('tbody tr[data-pass-type][style=""], tbody tr[data-pass-type]:not([style])');
    visibleRows.forEach((row, index) => {
        const slCell = row.querySelector('td:nth-child(2) strong');
        if (slCell) {
            slCell.textContent = index + 1;
        }
    });
}

// Count records by pass type and update badges
function updateTabCounts() {
    const rows = document.querySelectorAll('tbody tr[data-pass-type]');
    let dpCount = 0, exCount = 0, fvCount = 0;
    
    rows.forEach(row => {
        const passType = row.getAttribute('data-pass-type');
        if (!passType) return;
        
        const passTypeLower = passType.toLowerCase();
        if (passTypeLower === 'dp') dpCount++;
        else if (passTypeLower === 'ex') exCount++;
        else if (passTypeLower === 'fv') fvCount++;
    });
    
    document.getElementById('dp-count').textContent = dpCount;
    document.getElementById('ex-count').textContent = exCount;
    document.getElementById('fv-count').textContent = fvCount;
}

// Initialize counts on page load
document.addEventListener('DOMContentLoaded', function() {
    updateTabCounts();
});

</script>


<div id="toast-container"></div>
    <script>
    // Show scroll hint only if table is wider than container
    function checkTableScroll() {
        const wrapper = document.getElementById('tableWrapper');
        const hint    = document.getElementById('scrollHint');
        if (!wrapper || !hint) return;
        if (wrapper.scrollWidth > wrapper.clientWidth) {
            hint.style.display = 'flex'; // show hint
        } else {
            hint.style.display = 'none'; // hide if no overflow
        }
    }

    // Clicking hint scrolls table right by 300px
    function scrollTableRight() {
        const wrapper = document.getElementById('tableWrapper');
        if (!wrapper) return;
        const maxScroll = wrapper.scrollWidth - wrapper.clientWidth;
        // If near end, scroll back to start
        if (wrapper.scrollLeft >= maxScroll - 10) {
            wrapper.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
            wrapper.scrollBy({ left: 300, behavior: 'smooth' });
        }
    }

    // Update hint arrow direction based on scroll position
    document.getElementById('tableWrapper')?.addEventListener('scroll', function() {
        const hint = document.getElementById('scrollHint');
        if (!hint) return;
        const atEnd = this.scrollLeft >= this.scrollWidth - this.clientWidth - 10;
        hint.innerHTML = atEnd
            ? '<span class="arrow">◄</span> Scroll back to start <span class="arrow">◄</span>'
            : '<span class="arrow">◄</span> Scroll right to see more columns <span class="arrow">►</span>';
    });

    // Run on load and resize
    window.addEventListener('load',   checkTableScroll);
    window.addEventListener('resize', checkTableScroll);

    function toggleExportMenu() {
        const menu    = document.getElementById('exportMenu');
        const chevron = document.getElementById('export-chevron');
        const isOpen  = menu.style.display === 'block';
        menu.style.display = isOpen ? 'none' : 'block';
        chevron.style.transform = isOpen ? '' : 'rotate(180deg)';
    }
    document.addEventListener('click', function(e) {
        const dropdown = document.querySelector('.export-dropdown');
        if (dropdown && !dropdown.contains(e.target)) {
            document.getElementById('exportMenu').style.display = 'none';
            document.getElementById('export-chevron').style.transform = '';
        }
    });
    </script>

<?php include 'staff-footer.php'; ?>
</body>
</html>
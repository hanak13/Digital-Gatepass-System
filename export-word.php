<?php
include 'security-check.php';
include 'db_connect.php';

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

// Check if user is Admin or Staff
$is_admin = ($_SESSION['role'] == 'Admin');
$user_hostel = isset($_SESSION['hostel_type']) ? $_SESSION['hostel_type'] : NULL;
$user_block = isset($_SESSION['block_name']) ? $_SESSION['block_name'] : NULL;

// Build Query (same as view-logs.php)
$query = "SELECT * FROM extended_logs WHERE out_date BETWEEN '$start_date' AND '$end_date'";

// Staff: Show entries from their hostel/block + Faculty Visits
if (!$is_admin && $user_hostel && $user_block) {
    $query .= " AND (
        (hostel_type = '$user_hostel' AND block_name = '$user_block')
        OR (pass_type = 'FV' AND hostel_type = '$user_hostel')
    )";
} 
// Admin: Apply selected filters
else if ($is_admin) {
    if ($hostel_filter != '') {
        $query .= " AND hostel_type = '$hostel_filter'";
    }
    if ($block_filter != '') {
        $query .= " AND block_name = '$block_filter'";
    }
}

// Pass type filter
if ($pass_type != '') {
    $query .= " AND pass_type = '$pass_type'";
}

// Status filter
if ($status_filter != '') {
    $query .= " AND status = '$status_filter'";
}

$query .= " ORDER BY out_date DESC, out_time DESC";
$result = mysqli_query($conn, $query);

// Set headers for Word document download
header("Content-Type: application/vnd.ms-word");
header("Content-Disposition: attachment; filename=Hostel_Logs_" . date('Y-m-d_His') . ".doc");
header("Pragma: no-cache");
header("Expires: 0");

// Prepare filter info
$filter_info = [];
if ($start_date) $filter_info[] = "From: " . date('d-M-Y', strtotime($start_date));
if ($end_date) $filter_info[] = "To: " . date('d-M-Y', strtotime($end_date));
if ($pass_type) {
    $pass_types = ['DP' => 'Day Pass', 'EP' => 'Extended Pass', 'FV' => 'Faculty Visit'];
    $filter_info[] = "Pass Type: " . ($pass_types[$pass_type] ?? $pass_type);
}
if ($status_filter) $filter_info[] = "Status: " . $status_filter;
if ($hostel_filter) $filter_info[] = "Hostel: " . $hostel_filter;
if ($block_filter) $filter_info[] = "Block: " . $block_filter;

$filter_text = !empty($filter_info) ? implode(" | ", $filter_info) : "All Records";
$total_records = mysqli_num_rows($result);

?>
<html xmlns:o='urn:schemas-microsoft-com:office:office' 
      xmlns:w='urn:schemas-microsoft-com:office:word' 
      xmlns='http://www.w3.org/TR/REC-html40'>
<head>
<meta charset="UTF-8">
<xml>
<w:WordDocument>
<w:View>Print</w:View>
<w:Zoom>75</w:Zoom>
<w:DoNotOptimizeForBrowser/>
<w:DisplayHorizontalDrawingGridEvery>0</w:DisplayHorizontalDrawingGridEvery>
<w:DisplayVerticalDrawingGridEvery>2</w:DisplayVerticalDrawingGridEvery>
</w:WordDocument>
</xml>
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

/* Page Setup - LANDSCAPE */
@page Section1 {
    size: 1190pt 841.95pt;  /* A3 Landscape for more columns */
    margin: 0.3in 0.3in 0.3in 0.3in;
    mso-page-orientation: landscape;
}

div.Section1 { page: Section1; }

/* Body */
body {
    font-family: Calibri, Arial, sans-serif;
    font-size: 10pt;
}

/* Header */
.doc-header {
    text-align: center;
    border-bottom: 3px solid #003366;
    padding-bottom: 10pt;
    margin-bottom: 15pt;
}

.doc-header h1 {
    color: #003366;
    font-size: 16pt;
    font-weight: bold;
    margin: 0 0 3pt 0;
}

.doc-header h2 {
    color: #555;
    font-size: 12pt;
    font-weight: normal;
    margin: 0;
}

/* Meta Information */
.meta-info {
    text-align: right;
    font-size: 8pt;
    color: #666;
    margin-bottom: 8pt;
}

/* Filter Info */
.filter-section {
    background-color: #f5f5f5;
    border-left: 4pt solid #003366;
    padding: 8pt;
    margin-bottom: 12pt;
    font-size: 9pt;
}

/* Summary */
.summary-box {
    background-color: #e8f4f8;
    border-left: 4pt solid #0288d1;
    padding: 10pt;
    margin-bottom: 12pt;
    font-size: 9pt;
}

/* Table */
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 7pt;
    table-layout: fixed;        /* Fixed layout - respects widths */
    word-wrap: break-word;      /* Wrap long text */
    mso-table-lspace: 0pt;
    mso-table-rspace: 0pt;
}

th {
    background-color: #003366;
    color: white;
    padding: 4pt 3pt;
    text-align: left;
    font-weight: bold;
    border: 1pt solid #002244;
    font-size: 6.5pt;
    word-wrap: break-word;
    overflow: hidden;
}

td {
    padding: 3pt 3pt;
    border: 1pt solid #ddd;
    vertical-align: top;
    font-size: 7pt;
    word-wrap: break-word;
    overflow: hidden;
}

tr:nth-child(even) {
    background-color: #f9f9f9;
}

/* Status Badges */
.badge {
    padding: 2pt 6pt;
    border-radius: 3pt;
    font-weight: bold;
    font-size: 8pt;
    display: inline-block;
}

.status-returned {
    background-color: #d4edda;
    color: #155724;
}

.status-out {
    background-color: #fff3cd;
    color: #856404;
}

.pass-DP {
    background-color: #e3f2fd;
    color: #1565c0;
}

.pass-EP {
    background-color: #fff3e0;
    color: #e65100;
}

.pass-FV {
    background-color: #f3e5f5;
    color: #6a1b9a;
}

/* Signature Section */
.signature-section {
    margin-top: 30pt;
    padding-top: 15pt;
    border-top: 2pt solid #003366;
}

.signature-table {
    width: 100%;
}

.signature-box {
    text-align: center;
    padding: 10pt;
}

.signature-line {
    border-top: 1pt solid #000;
    width: 150pt;
    margin: 40pt auto 5pt auto;
}

.signature-label {
    font-weight: bold;
    font-size: 10pt;
    color: #003366;
}

/* Footer */
.doc-footer {
    margin-top: 15pt;
    padding-top: 8pt;
    border-top: 2pt solid #003366;
    text-align: center;
    font-size: 8pt;
    color: #666;
}

/* No-wrap for serial numbers */
.nowrap {
    white-space: nowrap;
}
</style>
</head>
<body>
<div class="Section1">

<!-- Header -->
<div class="doc-header">
    <h1>YOUR UNIVERSITY</h1>
    <h2>Hostel In-Out Movement Logs Report</h2>
</div>

<!-- Meta Info -->
<div class="meta-info">
    <b>Generated:</b> <?php echo date('d-M-Y h:i A'); ?> &nbsp;|&nbsp; 
    <b>By:</b> <?php echo htmlspecialchars($_SESSION['staff_user']); ?> 
    (<?php echo htmlspecialchars($_SESSION['role']); ?>)
</div>

<!-- Filter Information -->
<div class="filter-section">
    <b>Applied Filters:</b> <?php echo htmlspecialchars($filter_text); ?>
</div>

<!-- Summary -->
<div class="summary-box">
    <b>Total Records:</b> <?php echo $total_records; ?> entries
    <?php if (!$is_admin && $user_hostel && $user_block): ?>
    &nbsp;|&nbsp; <b>Your Assignment:</b> <?php echo htmlspecialchars($user_hostel . " - " . $user_block); ?>
    <?php endif; ?>
</div>

<!-- Data Table -->
<table>
    <thead>
        <tr>
            <th style="width:25pt">SL</th>
            <th style="width:70pt">Serial No</th>
            <th style="width:80pt">Name</th>
            <?php if($pass_type !== 'FV'): ?>
            <th style="width:50pt">Roll No</th>
            <th style="width:65pt">Class</th>
            <th style="width:35pt">Year</th>
            <?php endif; ?>
            <th style="width:45pt">Hostel</th>
            <th style="width:35pt">Block</th>
            <th style="width:60pt">Phone</th>
            <?php if($pass_type !== 'FV'): ?>
            <th style="width:70pt">Parent Name</th>
            <th style="width:60pt">Parent Ph.</th>
            <th style="width:50pt">District</th>
            <?php endif; ?>
            <th style="width:55pt"><?php echo ($pass_type === 'FV') ? 'Visit Date' : 'Out Date'; ?></th>
            <th style="width:45pt"><?php echo ($pass_type === 'FV') ? 'Entry Time' : 'Exit Time'; ?></th>
            <th style="width:45pt"><?php echo ($pass_type === 'FV') ? 'Exp.Out' : 'Ret.Time'; ?></th>
            <?php if($pass_type !== 'FV'): ?>
            <th style="width:55pt">Ret. Date</th>
            <th style="width:55pt">Exp. Return</th>
            <?php endif; ?>
            <th style="width:70pt">Reason</th>
            <th style="width:65pt">Teacher</th>
            <th style="width:50pt">Supervisor</th>
            <th style="width:40pt">Type</th>
            <th style="width:40pt">Status</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $sl = 1; // Serial number counter
        if ($total_records > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                // Pass type display
                $pass_types = [
                    'DP' => 'Day Pass',
                    'EP' => 'Extended',
                    'FV' => 'Faculty'
                ];
                $pass_display = $pass_types[$row['pass_type']] ?? $row['pass_type'];
                
                // Status class
                $status_class = ($row['status'] == 'Returned') ? 'status-returned' : 'status-out';
                
                $is_fv = ($row['pass_type'] === 'FV');
                $pass_types = ['DP'=>'Day Pass','EP'=>'Extended','FV'=>'Faculty Visit','EX'=>'Extended'];
                $pass_display = $pass_types[$row['pass_type']] ?? $row['pass_type'];
                $status_class = ($row['status'] == 'Returned') ? 'status-returned' : 'status-out';
                // FV filter hides cols in header; All Logs needs dash cells for alignment
                $show_student_cols = ($pass_type !== 'FV');
                echo "<tr>";
                echo "<td class='nowrap'>" . $sl++ . "</td>";
                echo "<td class='nowrap'>" . htmlspecialchars($row['serial_no']) . "</td>";
                echo "<td>" . htmlspecialchars($row['student_name']) . "</td>";
                if ($show_student_cols) {
                    // Show data for students, dash for FV rows (alignment)
                    echo "<td class='nowrap'>" . ($is_fv ? '-' : htmlspecialchars($row['roll_no'] ?: '-')) . "</td>";
                    echo "<td>" . ($is_fv ? '-' : htmlspecialchars($row['class_name'] ?: '-')) . "</td>";
                    echo "<td>" . ($is_fv ? '-' : htmlspecialchars($row['academic_year'] ?: '-')) . "</td>";
                }
                echo "<td>" . htmlspecialchars($row['hostel_type'] ?: '-') . "</td>";
                echo "<td>" . htmlspecialchars($row['block_name'] ?: '-') . "</td>";
                echo "<td class='nowrap'>" . htmlspecialchars($row['phone_no'] ?: '-') . "</td>";
                if ($show_student_cols) {
                    echo "<td>" . ($is_fv ? '-' : htmlspecialchars($row['parent_name'] ?: '-')) . "</td>";
                    echo "<td class='nowrap'>" . ($is_fv ? '-' : htmlspecialchars($row['parent_phone'] ?: '-')) . "</td>";
                    echo "<td>" . ($is_fv ? '-' : htmlspecialchars($row['district'] ?: '-')) . "</td>";
                }
                echo "<td class='nowrap'>" . date('d-M-Y', strtotime($row['out_date'])) . "</td>";
                echo "<td class='nowrap'>" . date('h:i A', strtotime($row['out_time'])) . "</td>";
                echo "<td class='nowrap'>" . ($row['in_time'] ? date('h:i A', strtotime($row['in_time'])) : '-') . "</td>";
                if ($show_student_cols) {
                    echo "<td class='nowrap'>" . ($row['in_date'] ? date('d-M-Y', strtotime($row['in_date'])) : '-') . "</td>";
                    if (!$is_fv && $row['pass_type'] == 'EX' && $row['expected_return_date']) {
                        $exp = strtotime($row['expected_return_date']);
                        $overdue = ($row['status'] == 'Out' && strtotime(date('Y-m-d')) > $exp);
                        echo "<td class='nowrap'" . ($overdue ? " style='color:#dc2626;font-weight:bold;'" : '') . ">" . date('d-M-Y', $exp) . ($overdue ? ' ⚠️' : '') . "</td>";
                    } else {
                        echo "<td>-</td>";
                    }
                }
                echo "<td>" . htmlspecialchars($row['reason'] ?: '-') . "</td>";
                echo "<td>" . htmlspecialchars($row['teacher_name'] ?: '-') . "</td>";
                echo "<td>" . htmlspecialchars($row['supervisor_name'] ?: '-') . "</td>";
                echo "<td><span class='badge pass-" . htmlspecialchars($row['pass_type']) . "'>" . htmlspecialchars($pass_display) . "</span></td>";
                echo "<td><span class='badge " . $status_class . "'>" . htmlspecialchars($row['status']) . "</span></td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='13' style='text-align: center; padding: 15pt; color: #999;'>";
            echo "No records found for the selected filters.";
            echo "</td></tr>";
        }
        ?>
    </tbody>
</table>

<!-- Signature Section -->
<div class="signature-section">
    <table class="signature-table">
        <tr>
            <td class="signature-box" style="width: 50%; text-align: left; padding-left: 50pt;">
                <div class="signature-line"></div>
                <div class="signature-label">Signature of Supervisor</div>
            </td>
            <td class="signature-box" style="width: 50%; text-align: right; padding-right: 50pt;">
                <div class="signature-line"></div>
                <div class="signature-label">Signature of Warden</div>
            </td>
        </tr>
    </table>
</div>

<!-- Footer -->
<div class="doc-footer">
    <p><b>Your University - Hostel Management System</b></p>
    <p>This is a computer-generated document.</p>
    <p style="margin-top: 5pt;">
        Document ID: DOC-<?php echo date('YmdHis'); ?> &nbsp;|&nbsp; 
        Total Pages: 1 &nbsp;|&nbsp; 
        Export Date: <?php echo date('d-M-Y'); ?>
    </p>
</div>

</div>
</body>
</html>
<?php
mysqli_close($conn);
?>
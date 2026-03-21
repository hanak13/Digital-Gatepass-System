<?php
include 'security-check.php';
include 'db_connect.php';

// ✅ Check if user is logged in
if (!isset($_SESSION['staff_user'])) {
    die("Error: Unauthorized access!");
}

// ✅ Get user role & hostel info
$is_admin = ($_SESSION['role'] == 'Admin');
$user_hostel = isset($_SESSION['hostel_type']) ? $_SESSION['hostel_type'] : NULL;
$user_block = isset($_SESSION['block_name']) ? $_SESSION['block_name'] : NULL;

// ✅ Get all filter parameters
$pass_type = isset($_GET['pass_type']) ? mysqli_real_escape_string($conn, $_GET['pass_type']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$hostel_filter = isset($_GET['hostel']) ? mysqli_real_escape_string($conn, $_GET['hostel']) : '';
$block_filter = isset($_GET['block']) ? mysqli_real_escape_string($conn, $_GET['block']) : '';

// ✅ NEW: Handle both old (start_date/end_date) and new (month/year) systems
if (isset($_GET['month']) && isset($_GET['year'])) {
    // New system: Month & Year dropdowns
    $selected_month = mysqli_real_escape_string($conn, $_GET['month']);
    $selected_year = mysqli_real_escape_string($conn, $_GET['year']);
    $start_date = $selected_year . '-' . $selected_month . '-01';
    $end_date = date('Y-m-t', strtotime($start_date));
    
    // For display
    $months = [
        '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
        '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
        '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
    ];
    $period_display = $months[$selected_month] . ' ' . $selected_year;
} else {
    // Old system: Direct dates (backward compatibility)
    $start_date = isset($_GET['start_date']) ? mysqli_real_escape_string($conn, $_GET['start_date']) : date('Y-m-01');
    $end_date = isset($_GET['end_date']) ? mysqli_real_escape_string($conn, $_GET['end_date']) : date('Y-m-t');
    $period_display = date('d M Y', strtotime($start_date)) . ' to ' . date('d M Y', strtotime($end_date));
}

// ✅ Build query with ALL filters
$query = "SELECT * FROM extended_logs WHERE out_date BETWEEN '$start_date' AND '$end_date'";

// ✅ STAFF: Auto-filter by their assigned hostel/block
if (!$is_admin && $user_hostel && $user_block) {
    $query .= " AND hostel_type = '$user_hostel' AND block_name = '$user_block'";
} 
// ✅ ADMIN: Apply selected filters
else if ($is_admin) {
    if ($hostel_filter != '') {
        $query .= " AND hostel_type = '$hostel_filter'";
    }
    if ($block_filter != '') {
        $query .= " AND block_name = '$block_filter'";
    }
}

// ✅ Pass type filter
if ($pass_type != '') {
    $query .= " AND pass_type = '$pass_type'";
}

// ✅ Status filter
if ($status_filter != '') {
    $query .= " AND status = '$status_filter'";
}

// ✅ Sort: Newest to Oldest (better for PDF viewing)
$query .= " ORDER BY out_date DESC, out_time DESC";

// Execute query
$result = mysqli_query($conn, $query);
$total_records = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Movement Report PDF</title>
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

        /* Base styles */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: Arial, sans-serif; 
            font-size: 9pt; 
            margin: 15px;
            line-height: 1.4;
        }
        
        /* Header section */
        .header { 
            text-align: center; 
            margin-bottom: 25px; 
            border-bottom: 3px solid #003366; 
            padding-bottom: 15px; 
        }
        .header h2 { 
            margin: 0; 
            color: #003366; 
            font-size: 20pt; 
            font-weight: bold;
        }
        .header h3 { 
            margin: 8px 0 5px 0; 
            color: #0369a1; 
            font-size: 14pt; 
        }
        .header p { 
            margin: 3px 0; 
            color: #475569; 
            font-size: 10pt;
        }
        
        /* Filter info section */
        .filter-info {
            background: #f1f5f9;
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #0ea5e9;
        }
        
        .filter-info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            font-size: 9pt;
        }
        
        .filter-item {
            display: flex;
            gap: 5px;
        }
        
        .filter-item strong {
            color: #1e40af;
            min-width: 80px;
        }
        
        .filter-item span {
            color: #334155;
        }
        
        /* Stats summary */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);
            color: white;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
        }
        
        .stat-card .label {
            font-size: 8pt;
            opacity: 0.9;
            margin-bottom: 5px;
        }
        
        .stat-card .value {
            font-size: 16pt;
            font-weight: bold;
        }
        
        /* Table styles */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px;
            font-size: 8pt;
        }
        
        th, td { 
            border: 1px solid #cbd5e1; 
            padding: 8px 6px; 
            text-align: left; 
        }
        
        th { 
            background: linear-gradient(135deg, #003366 0%, #004080 100%);
            color: white; 
            font-weight: bold;
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        tr:nth-child(even) { 
            background-color: #f8fafc; 
        }
        
        tr:hover {
            background-color: #e0f2fe;
        }
        
        /* Status badges */
        .status-out { 
            color: white;
            background: #ef4444;
            padding: 3px 8px;
            border-radius: 10px;
            font-weight: bold;
            font-size: 7pt;
            display: inline-block;
        }
        
        .status-returned { 
            color: white;
            background: #10b981;
            padding: 3px 8px;
            border-radius: 10px;
            font-weight: bold;
            font-size: 7pt;
            display: inline-block;
        }
        
        /* Serial code styling */
        .serial-code {
            font-family: 'Courier New', monospace;
            font-weight: bold;
            color: #0369a1;
            background: #f0f9ff;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 7pt;
        }
        
        /* Footer */
        .footer { 
            margin-top: 40px; 
            padding-top: 20px;
            border-top: 2px solid #e2e8f0;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .signature-box {
            border: 1px dashed #94a3b8;
            padding: 15px;
            border-radius: 4px;
            text-align: center;
        }
        
        .signature-box strong {
            display: block;
            margin-bottom: 30px;
            color: #475569;
        }
        
        .signature-line {
            border-top: 1px solid #334155;
            width: 200px;
            margin: 0 auto;
        }
        
        .footer-note {
            text-align: center;
            color: #64748b;
            font-size: 8pt;
            margin-top: 20px;
            font-style: italic;
        }
        
        /* Print button */
        .no-print { 
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            cursor: pointer;
            border-radius: 6px;
            font-weight: bold;
            font-size: 11pt;
            margin-left: 10px;
            transition: all 0.3s;
        }
        
        .btn-print {
            background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);
            color: white;
        }
        
        .btn-close {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        /* Print-specific styles */
        @media print { 
            .no-print { display: none; }
            body { margin: 5px; }
            .stat-card { 
                background: #e0f2fe !important;
                color: #003366 !important;
                border: 1px solid #0ea5e9;
            }
        }
    </style>
</head>
<body onload="setTimeout(function(){ window.print(); }, 500);">
    
    <!-- ✅ Print/Close buttons -->
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-print">
            📄 Download/Print PDF
        </button>
        <button onclick="if(window.history.length > 1){ window.history.back(); } else { window.close(); }" class="btn btn-close">
            ✖ Close
        </button>
    </div>

    <!-- ✅ Header -->
    <div class="header">
        <h2>YOUR UNIVERSITY</h2>
        <h3>HOSTEL MOVEMENT REPORT</h3>
        <p><strong>Period:</strong> <?php echo $period_display; ?></p>
        <p style="font-size: 8pt; color: #64748b;">
            Generated on <?php echo date('d-M-Y h:i A'); ?>
        </p>
    </div>

    <!-- ✅ Filter Information -->
    <div class="filter-info">
        <div class="filter-info-grid">
            <div class="filter-item">
                <strong>Hostel Type:</strong>
                <span><?php echo $hostel_filter ?: ($is_admin ? 'All Hostels' : $user_hostel); ?></span>
            </div>
            
            <div class="filter-item">
                <strong>Block:</strong>
                <span><?php echo $block_filter ?: ($is_admin ? 'All Blocks' : $user_block); ?></span>
            </div>
            
            <div class="filter-item">
                <strong>Pass Type:</strong>
                <span>
                    <?php 
                        if ($pass_type == 'EX') echo 'Extended Leave';
                        elseif ($pass_type == 'DP') echo 'Day Pass';
                        elseif ($pass_type == 'FV') echo 'Faculty Visit';
                        else echo 'All Types';
                    ?>
                </span>
            </div>
            
            <div class="filter-item">
                <strong>Status:</strong>
                <span><?php echo $status_filter ?: 'All Status'; ?></span>
            </div>
            
            <div class="filter-item">
                <strong>Generated By:</strong>
                <span><?php echo $_SESSION['staff_user'] ?? 'System'; ?></span>
            </div>
            
            <div class="filter-item">
                <strong>Role:</strong>
                <span><?php echo $_SESSION['role'] ?? 'N/A'; ?></span>
            </div>
        </div>
    </div>

    <!-- ✅ Statistics Summary -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="label">Total Records</div>
            <div class="value"><?php echo $total_records; ?></div>
        </div>
        
        <div class="stat-card" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
            <div class="label">Currently Out</div>
            <div class="value">
                <?php
                mysqli_data_seek($result, 0);
                $out_count = 0;
                while($row = mysqli_fetch_assoc($result)) {
                    if ($row['status'] == 'Out') $out_count++;
                }
                echo $out_count;
                mysqli_data_seek($result, 0);
                ?>
            </div>
        </div>
        
        <div class="stat-card" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
            <div class="label">Returned</div>
            <div class="value">
                <?php
                $returned_count = $total_records - $out_count;
                echo $returned_count;
                ?>
            </div>
        </div>
        
        <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
            <div class="label">Return Rate</div>
            <div class="value">
                <?php 
                    $rate = $total_records > 0 ? round(($returned_count / $total_records) * 100) : 0;
                    echo $rate . '%';
                ?>
            </div>
        </div>
    </div>

    <!-- ✅ Data Table -->
    <table>
        <thead>
            <tr>
                <th>SL</th>
                <th>Serial No</th>
                <th>Name</th>
                <?php if($pass_type !== 'FV'): ?>
                <th>Roll No</th><th>Class</th><th>Year</th>
                <?php endif; ?>
                <th>Hostel</th><th>Block</th>
                <th>Phone</th>
                <?php if($pass_type !== 'FV'): ?>
                <th>Parent Name</th><th>Parent Phone</th><th>District</th>
                <?php endif; ?>
                <th><?php echo ($pass_type === 'FV') ? 'Visit Date' : 'Out Date'; ?></th>
                <th><?php echo ($pass_type === 'FV') ? 'Entry Time' : 'Exit Time'; ?></th>
                <th><?php echo ($pass_type === 'FV') ? 'Expected Out' : 'Return Time'; ?></th>
                <?php if($pass_type !== 'FV'): ?>
                <th>Return Date</th>
                <th>Expected Return</th>
                <?php endif; ?>
                <th>Reason</th>
                <th>Teacher</th>
                <th>Supervisor</th>
                <th>Pass Type</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if($total_records == 0): ?>
                <tr>
                    <td colspan="14" style="text-align: center; padding: 30px; color: #94a3b8; font-style: italic;">
                        📭 No records found for the selected filters.
                    </td>
                </tr>
            <?php else: ?>
                <?php 
                $sl = 1;
                mysqli_data_seek($result, 0);
                while($row = mysqli_fetch_assoc($result)): 
                ?>
                <tr>
                    <?php $is_fv = ($row['pass_type'] === 'FV'); $pf = ['EX'=>'Extended','DP'=>'Day Pass','FV'=>'Faculty Visit']; ?>
                    <td><?php echo $sl++; ?></td>
                    <td><span class="serial-code"><?php echo htmlspecialchars($row['serial_no']); ?></span></td>
                    <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                    <?php if(!$is_fv): ?>
                    <td><?php echo htmlspecialchars($row['roll_no'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['class_name'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['academic_year'] ?: '-'); ?></td>
                    <?php endif; ?>
                    <td><?php echo htmlspecialchars($row['hostel_type'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['block_name'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['phone_no'] ?: '-'); ?></td>
                    <?php if(!$is_fv): ?>
                    <td><?php echo htmlspecialchars($row['parent_name'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['parent_phone'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['district'] ?: '-'); ?></td>
                    <?php endif; ?>
                    <td><?php echo date('d-M-y', strtotime($row['out_date'])); ?></td>
                    <td><?php echo date('h:i A', strtotime($row['out_time'])); ?></td>
                    <td><?php echo $row['in_time'] ? date('h:i A', strtotime($row['in_time'])) : '-'; ?></td>
                    <?php if(!$is_fv): ?>
                    <td><?php echo $row['in_date'] ? date('d-M-y', strtotime($row['in_date'])) : '-'; ?></td>
                    <td><?php
                        if ($row['pass_type']=='EX' && $row['expected_return_date']) {
                            $exp = strtotime($row['expected_return_date']);
                            $overdue = ($row['status']=='Out' && strtotime(date('Y-m-d')) > $exp);
                            echo $overdue ? '<span style="color:#ef4444;font-weight:bold;">'.date('d-M-y',$exp).' ⚠️</span>' : date('d-M-y',$exp);
                        } else echo '-';
                    ?></td>
                    <?php endif; ?>
                    <td><?php echo htmlspecialchars($row['reason'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['teacher_name'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['supervisor_name'] ?: '-'); ?></td>
                    <td><?php echo $pf[$row['pass_type']] ?? $row['pass_type']; ?></td>
                    <td><span class="<?php echo ($row['status']=='Returned') ? 'status-returned' : 'status-out'; ?>"><?php echo $row['status']; ?></span></td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- ✅ Footer with signatures -->
    <div class="footer">
        <div class="footer-grid">
            <div class="signature-box">
                <strong>Prepared By</strong>
                <div style="margin-top: 20px; color: #64748b;">
                    <?php echo $_SESSION['staff_user'] ?? 'System'; ?>
                </div>
                <div class="signature-line"></div>
            </div>
            
            <div class="signature-box">
                <strong>Authorized Signature</strong>
                <div style="margin-top: 20px;">&nbsp;</div>
                <div class="signature-line"></div>
            </div>
        </div>
        
        <div class="footer-note">
            🔒 This is a computer-generated report from Hostel Management System<br>
            Report ID: REP-<?php echo date('YmdHis'); ?> | Date Range: <?php echo date('d-M-Y', strtotime($start_date)) . ' to ' . date('d-M-Y', strtotime($end_date)); ?>
        </div>
    </div>

</body>
</html>

<?php
mysqli_close($conn);
?>
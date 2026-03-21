<?php
include 'security-check.php';
include 'db_connect.php';
include 'lang-switcher.php';

if (!isset($_SESSION['staff_user']) || $_SESSION['role'] != 'Admin') {
    header("Location: staff-options.php"); exit();
}

// ── 1. FILTERS ──────────────────────────────────────────────────────────
$filter        = $_GET['filter']      ?? 'today';
$custom_start  = $_GET['start_date']  ?? date('Y-m-d');
$custom_end    = $_GET['end_date']    ?? date('Y-m-d');
$sel_hostel    = $_GET['hostel']      ?? '';   // Block-wise filter: hostel
$sel_block     = $_GET['block']       ?? '';   // Block-wise filter: block

switch($filter) {
    case 'week':   $where = "out_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"; break;
    case 'month':  $where = "MONTH(out_date)=MONTH(CURDATE()) AND YEAR(out_date)=YEAR(CURDATE())"; break;
    case 'custom': $where = "out_date BETWEEN '$custom_start' AND '$custom_end'"; break;
    default:       $where = "out_date = CURDATE()"; $filter = 'today';
}
// Append hostel/block filter if selected
$block_where = $where;
if($sel_hostel) $block_where .= " AND hostel_type='".mysqli_real_escape_string($conn,$sel_hostel)."'";
if($sel_block)  $block_where .= " AND block_name='".mysqli_real_escape_string($conn,$sel_block)."'";

// ── 2. FETCH ALL BLOCKS for dropdown ─────────────────────────────────────
$blocks_res = mysqli_query($conn, "SELECT hostel_type, block_name FROM hostel_blocks WHERE is_active=1 ORDER BY hostel_type, display_order");
$hostel_blocks = [];
while($b = mysqli_fetch_assoc($blocks_res)) {
    $hostel_blocks[$b['hostel_type']][] = $b['block_name'];
}

// ── 3. STATS (respect block filter) ──────────────────────────────────────
$live_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE status='Out' AND $block_where"))['c'];
$total      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE $block_where"))['c'];
$returned   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE status='Returned' AND $block_where"))['c'];
$late_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE pass_type='EX' AND status='Out' AND expected_return_date < CURDATE() AND $block_where"))['c'];

// ── 4. BLOCK-WISE BREAKDOWN (admin only) ─────────────────────────────────
$bwise_res = mysqli_query($conn,
    "SELECT hostel_type, block_name, COUNT(*) as exits,
            SUM(CASE WHEN status='Out' THEN 1 ELSE 0 END) as currently_out
     FROM extended_logs WHERE $where AND block_name IS NOT NULL AND block_name!=''
     GROUP BY hostel_type, block_name ORDER BY hostel_type, block_name");
$bw_labels=[]; $bw_exits=[]; $bw_out=[]; $bw_colors=[];
while($r=mysqli_fetch_assoc($bwise_res)){
    $bw_labels[] = $r['block_name'].' ('.(strpos($r['hostel_type'],'Boy')!==false?'B':'G').')';
    $bw_exits[]  = $r['exits'];
    $bw_out[]    = $r['currently_out'];
    $bw_colors[] = strpos($r['hostel_type'],'Boy')!==false ? 'rgba(37,99,235,.7)' : 'rgba(219,39,119,.7)';
}

// ── 5. FLOOR TRAFFIC (Boys vs Girls, block filter applied) ────────────────
$floor_res = mysqli_query($conn,
    "SELECT CASE WHEN room_no REGEXP '^[0-9]' THEN LEFT(room_no,1)
                 WHEN room_no REGEXP '^[A-Z]-[0-9]' THEN SUBSTRING_INDEX(room_no,'-',1)
                 ELSE '?' END as fl, hostel_type, COUNT(*) as cnt
     FROM extended_logs WHERE $block_where AND room_no IS NOT NULL AND room_no!=''
     GROUP BY fl, hostel_type ORDER BY fl");
$fl_labels=[]; $fl_boys=[]; $fl_girls=[]; $fl_seen=[];
while($r=mysqli_fetch_assoc($floor_res)){
    $k="Floor ".$r['fl'];
    if(!in_array($k,$fl_seen)){ $fl_seen[]=$k; $fl_labels[]=$k; $fl_boys[]=0; $fl_girls[]=0; }
    $i=array_search($k,$fl_labels);
    if($r['hostel_type']=='Boys Hostel') $fl_boys[$i]+=$r['cnt']; else $fl_girls[$i]+=$r['cnt'];
}

// ── 6. PASS TYPE ─────────────────────────────────────────────────────────
$pass_res = mysqli_query($conn,
    "SELECT pass_type, hostel_type, COUNT(*) as cnt FROM extended_logs WHERE $block_where
     GROUP BY pass_type, hostel_type ORDER BY pass_type");
$pl=[]; $pd=[]; $pc=[];
while($r=mysqli_fetch_assoc($pass_res)){
    $nm=$r['pass_type']=='DP'?'Day Pass':($r['pass_type']=='EX'?'Extended':'Faculty Visit');
    $gn=$r['hostel_type']=='Boys Hostel'?'Boys':'Girls';
    $pl[]="$nm ($gn)"; $pd[]=$r['cnt'];
    $pc[]=$r['hostel_type']=='Boys Hostel'
        ? ($r['pass_type']=='DP'?'#3b82f6':($r['pass_type']=='EX'?'#16a34a':'#8b5cf6'))
        : ($r['pass_type']=='DP'?'#ec4899':($r['pass_type']=='EX'?'#f472b6':'#a855f7'));
}

// ── 7. PEAK EXIT HOURS ────────────────────────────────────────────────────
$hours_res = mysqli_query($conn,
    "SELECT HOUR(out_time) as hr, COUNT(*) as cnt
     FROM extended_logs WHERE $block_where AND out_time IS NOT NULL
     GROUP BY hr ORDER BY hr");
// Init all 24 hours as 0
$hr_labels = array_map(fn($h) => sprintf('%02d:00',$h), range(0,23));
$hr_data   = array_fill(0, 24, 0);
while($r=mysqli_fetch_assoc($hours_res)) $hr_data[(int)$r['hr']] = $r['cnt'];
// Color peak hours amber, rest blue
$hr_colors = array_map(fn($v,$i) => ($i>=6&&$i<=9||$i>=16&&$i<=20) ? 'rgba(217,119,6,.8)' : 'rgba(37,99,235,.6)', $hr_data, array_keys($hr_data));

// ── 8. MONTHLY TREND ──────────────────────────────────────────────────────
$trend_res = mysqli_query($conn,
    "SELECT DATE(out_date) as dt, hostel_type,
            SUM(CASE WHEN status='Out' THEN 1 ELSE 0 END) as oc,
            SUM(CASE WHEN status='Returned' THEN 1 ELSE 0 END) as ic
     FROM extended_logs WHERE MONTH(out_date)=MONTH(CURDATE()) AND YEAR(out_date)=YEAR(CURDATE())
     ".($sel_hostel?" AND hostel_type='".mysqli_real_escape_string($conn,$sel_hostel)."'":'')."
     ".($sel_block?" AND block_name='".mysqli_real_escape_string($conn,$sel_block)."'":'')."
     GROUP BY dt, hostel_type ORDER BY dt");
$td=[]; $tbo=[]; $tbi=[]; $tgo=[]; $tgi=[]; $ts=[];
while($r=mysqli_fetch_assoc($trend_res)){
    $dl=date('d M',strtotime($r['dt']));
    if(!in_array($dl,$ts)){ $ts[]=$dl; $td[]=$dl; $tbo[]=0; $tbi[]=0; $tgo[]=0; $tgi[]=0; }
    $i=array_search($dl,$td);
    if($r['hostel_type']=='Boys Hostel'){ $tbo[$i]=$r['oc']; $tbi[$i]=$r['ic']; }
    else { $tgo[$i]=$r['oc']; $tgi[$i]=$r['ic']; }
}

// ── 9. WEEKLY COMPARISON (This week vs Last week) ─────────────────────────
$wk_res = mysqli_query($conn,
    "SELECT
        SUM(CASE WHEN out_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) THEN 1 ELSE 0 END) as this_week,
        SUM(CASE WHEN out_date BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE())+7 DAY)
                              AND DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE())+1 DAY) THEN 1 ELSE 0 END) as last_week
     FROM extended_logs WHERE $block_where");
$wk = mysqli_fetch_assoc($wk_res);

// ── 10. TOP ROOMS ─────────────────────────────────────────────────────────
$room_res = mysqli_query($conn,
    "SELECT room_no, COUNT(*) as exits FROM extended_logs
     WHERE $block_where AND room_no IS NOT NULL AND room_no!=''
     GROUP BY room_no ORDER BY exits DESC LIMIT 5");

// ── 11. LATE RETURNS ──────────────────────────────────────────────────────
$late_res = mysqli_query($conn,
    "SELECT serial_no, student_name, roll_no, class_name, room_no,
            expected_return_date, DATEDIFF(CURDATE(),expected_return_date) as overdue,
            phone_no, district, hostel_type, block_name
     FROM extended_logs WHERE pass_type='EX' AND status='Out'
     AND expected_return_date IS NOT NULL AND expected_return_date < CURDATE() AND $block_where
     ORDER BY overdue DESC LIMIT 20");
$late_rows = mysqli_num_rows($late_res);

// ── 12. PERIOD LABEL ─────────────────────────────────────────────────────
$period = match($filter){
    'today'=>'Today','week'=>'Last 7 Days','month'=>date('F Y'),
    'custom'=>date('d M',strtotime($custom_start)).' - '.date('d M Y',strtotime($custom_end)),default=>''
};

// ── 13. PDF DATA for export ───────────────────────────────────────────────
$pdf_filter_label = ($sel_hostel ? $sel_hostel : 'All Hostels') . ($sel_block ? " / $sel_block" : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Analytics — Admin</title>
<?php include 'session-monitor-header.php'; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
:root{
    --bg:#f1f5f9;--surface:#fff;--border:#e2e8f0;--text:#0f172a;--muted:#64748b;
    --blue:#2563eb;--green:#059669;--red:#dc2626;--amber:#d97706;--purple:#7c3aed;
    --shadow:0 1px 3px rgba(0,0,0,.06),0 1px 2px rgba(0,0,0,.04);--r:10px;--gap:20px;
}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);font-size:14px;line-height:1.5;}
.container{padding:28px 28px 60px;min-height:100vh;}

/* Page header */
.pg-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;padding-top:8px;}
.pg-head h1{font-family:'Space Grotesk',sans-serif;font-size:20px;font-weight:700;display:flex;align-items:center;gap:10px;}
.icon-wrap{width:36px;height:36px;background:linear-gradient(135deg,#2563eb,#7c3aed);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:15px;}
.period-chip{font-size:12px;font-weight:500;color:var(--muted);background:var(--surface);border:1px solid var(--border);padding:4px 12px;border-radius:20px;white-space:nowrap;}

/* Export row */
.export-row{display:flex;gap:8px;justify-content:flex-end;margin-bottom:16px;flex-wrap:wrap;}
.btn-exp{height:32px;padding:0 14px;border:none;border-radius:7px;font-size:12px;font-weight:600;font-family:inherit;cursor:pointer;display:flex;align-items:center;gap:5px;transition:opacity .15s;}
.btn-exp:hover{opacity:.85;}
.be-pdf{background:#dc2626;color:#fff;} .be-print{background:#3b82f6;color:#fff;}

/* Filter bar */
.filter-wrap{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:12px 18px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:16px;box-shadow:var(--shadow);}
.fl-label{font-size:12px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;white-space:nowrap;}
.filter-form{display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex:1;}
.filter-form select,.filter-form input[type=date]{height:34px;padding:0 10px;border:1px solid var(--border);border-radius:7px;font-size:13px;font-family:inherit;color:var(--text);background:#f8fafc;outline:none;transition:border-color .15s;}
.filter-form select:focus,.filter-form input[type=date]:focus{border-color:var(--blue);background:#fff;}
.crange{display:flex;align-items:center;gap:6px;} .crange span{font-size:12px;color:var(--muted);}
.btn-apply{height:34px;padding:0 16px;background:var(--blue);color:#fff;border:none;border-radius:7px;font-size:13px;font-weight:600;font-family:inherit;cursor:pointer;display:flex;align-items:center;gap:6px;transition:background .15s;white-space:nowrap;}
.btn-apply:hover{background:#1d4ed8;}
.filter-divider{width:1px;height:24px;background:var(--border);flex-shrink:0;}
.block-filter-label{font-size:12px;font-weight:600;color:var(--purple);white-space:nowrap;display:flex;align-items:center;gap:5px;}

/* Active block filter badge */
.active-filter{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:16px;}
.af-chip{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;padding:4px 10px;border-radius:20px;font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:6px;}
.af-chip a{color:#1d4ed8;text-decoration:none;margin-left:2px;opacity:.6;}
.af-chip a:hover{opacity:1;}

/* Stats */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:var(--gap);margin-bottom:var(--gap);}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:18px 20px;box-shadow:var(--shadow);display:flex;align-items:center;gap:14px;transition:box-shadow .2s;}
.stat-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.08);}
.stat-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.si-red{background:#fef2f2;color:var(--red);} .si-blue{background:#eff6ff;color:var(--blue);} .si-green{background:#f0fdf4;color:var(--green);} .si-amber{background:#fffbeb;color:var(--amber);}
/* Dynamic color change when overdue > 5 */
.si-amber.danger{background:#fef2f2 !important;color:var(--red) !important;}
.stat-num{font-family:'Space Grotesk',sans-serif;font-size:28px;font-weight:700;line-height:1;margin-bottom:3px;}
.sn-red{color:var(--red);} .sn-blue{color:var(--blue);} .sn-green{color:var(--green);} .sn-amber{color:var(--amber);}
.sn-amber.danger{color:var(--red) !important;}
.stat-lbl{font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;}

/* Week comparison mini-strip */
.week-strip{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:14px 20px;box-shadow:var(--shadow);display:flex;align-items:center;gap:20px;margin-bottom:var(--gap);flex-wrap:wrap;}
.week-item{display:flex;flex-direction:column;gap:2px;}
.week-val{font-family:'Space Grotesk',sans-serif;font-size:22px;font-weight:700;}
.week-lbl{font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;}
.week-sep{width:1px;height:40px;background:var(--border);}
.week-arrow{font-size:13px;font-weight:600;padding:4px 10px;border-radius:20px;}
.up{background:#fef2f2;color:var(--red);} .down{background:#f0fdf4;color:var(--green);} .same{background:#f8fafc;color:var(--muted);}

/* Charts */
.charts-row{display:grid;grid-template-columns:1fr 1fr;gap:var(--gap);margin-bottom:var(--gap);}
.chart-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:20px;box-shadow:var(--shadow);}
.chart-card.fw{grid-column:1/-1;}
.chart-hd{font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;display:flex;align-items:center;gap:8px;}

/* Tables */
.tbl-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);box-shadow:var(--shadow);margin-bottom:var(--gap);overflow:hidden;}
.tbl-top{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:10px;}
.tbl-top h3{font-size:13px;font-weight:600;display:flex;align-items:center;gap:8px;}
.tbl-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;}
table{width:100%;border-collapse:collapse;}
thead th{background:#f8fafc !important;padding:9px 14px;text-align:left;font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;border-bottom:1px solid var(--border);white-space:nowrap;}
tbody td{padding:10px 14px;font-size:13px;border-bottom:1px solid #f1f5f9;vertical-align:middle;white-space:nowrap;}
td.wrap{white-space:normal;min-width:100px;max-width:160px;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover td{background:#f8fafc;}
.bdg{display:inline-flex;align-items:center;gap:3px;padding:2px 9px;border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap;}
.bdg-red{background:#fef2f2;color:#b91c1c;} .bdg-amber{background:#fffbeb;color:#b45309;} .bdg-green{background:#f0fdf4;color:#15803d;} .bdg-blue{background:#eff6ff;color:#1d4ed8;} .bdg-purple{background:#f5f3ff;color:#6d28d9;}
.empty{padding:28px;text-align:center;color:var(--muted);font-size:13px;}
.all-ok{display:inline-flex;align-items:center;gap:8px;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;padding:10px 18px;border-radius:8px;font-size:13px;font-weight:600;}

/* PDF loading overlay */
.pdf-loading{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:9999;align-items:center;justify-content:center;flex-direction:column;gap:12px;color:#fff;font-size:15px;font-weight:600;}
.pdf-spinner{width:40px;height:40px;border:3px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .8s linear infinite;}
@keyframes spin{to{transform:rotate(360deg)}}

@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:900px){.charts-row{grid-template-columns:1fr;} .chart-card.fw{grid-column:auto;}}
@media(max-width:700px){.container{padding:16px 14px 60px;} .stats-grid{grid-template-columns:1fr 1fr;gap:12px;} .stat-num{font-size:22px;}}
@media print{.export-row,.filter-wrap,.pg-head .period-chip,nav,.sidebar,.pdf-loading{display:none!important;} body{background:#fff;}}
</style>
</head>
<body>

<?php include 'navbar.php'; ?>
<?php include 'sidebar.php'; ?>

<!-- PDF Loading Overlay -->
<div class="pdf-loading" id="pdfOverlay">
    <div class="pdf-spinner"></div>
    <span>Generating PDF...</span>
</div>

<div class="container" id="reportContent">

<!-- Page Header -->
<div class="pg-head">
    <h1><span class="icon-wrap"><i class="fas fa-chart-line"></i></span> Analytics Dashboard</h1>
    <span class="period-chip"><i class="fas fa-calendar-alt"></i>&nbsp; <?= $period ?></span>
</div>

<!-- Export Buttons -->
<div class="export-row">
    <button class="btn-exp be-print" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
    <button class="btn-exp be-pdf" onclick="exportPDF()"><i class="fas fa-file-pdf"></i> Export PDF</button>
</div>

<!-- Filter Bar (Date + Block filter in one bar) -->
<div class="filter-wrap">
    <span class="fl-label"><i class="fas fa-calendar-alt"></i>&nbsp; Period</span>
    <form class="filter-form" method="GET" id="filterForm">
        <select name="filter" id="fSel" onchange="toggleDates()">
            <option value="today"  <?= $filter=='today' ?'selected':'' ?>>Today</option>
            <option value="week"   <?= $filter=='week'  ?'selected':'' ?>>Last 7 Days</option>
            <option value="month"  <?= $filter=='month' ?'selected':'' ?>>This Month</option>
            <option value="custom" <?= $filter=='custom'?'selected':'' ?>>Custom Range</option>
        </select>
        <div id="cDates" class="crange" style="display:<?= $filter=='custom'?'flex':'none' ?>;">
            <input type="date" name="start_date" value="<?= $custom_start ?>">
            <span>to</span>
            <input type="date" name="end_date" value="<?= $custom_end ?>">
        </div>

        <!-- Divider -->
        <div class="filter-divider"></div>

        <!-- Block-wise filter -->
        <span class="block-filter-label"><i class="fas fa-building"></i> Block</span>
        <select name="hostel" id="hostelSel" onchange="updateBlockOptions()">
            <option value="">All Hostels</option>
            <?php foreach($hostel_blocks as $ht=>$blocks): ?>
            <option value="<?= htmlspecialchars($ht) ?>" <?= $sel_hostel==$ht?'selected':'' ?>><?= $ht ?></option>
            <?php endforeach; ?>
        </select>
        <select name="block" id="blockSel">
            <option value="">All Blocks</option>
            <?php if($sel_hostel && isset($hostel_blocks[$sel_hostel])): ?>
                <?php foreach($hostel_blocks[$sel_hostel] as $bn): ?>
                <option value="<?= htmlspecialchars($bn) ?>" <?= $sel_block==$bn?'selected':'' ?>><?= $bn ?></option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>

        <button type="submit" class="btn-apply"><i class="fas fa-search"></i> Apply</button>
    </form>
</div>

<!-- Active Filter Chips -->
<?php if($sel_hostel || $sel_block): ?>
<div class="active-filter">
    <span style="font-size:12px;color:var(--muted);font-weight:600;">Showing:</span>
    <?php if($sel_hostel): ?>
    <span class="af-chip"><i class="fas fa-building"></i> <?= htmlspecialchars($sel_hostel) ?>
        <a href="?filter=<?= $filter ?>&start_date=<?= $custom_start ?>&end_date=<?= $custom_end ?>" title="Clear hostel filter">&times;</a>
    </span>
    <?php endif; ?>
    <?php if($sel_block): ?>
    <span class="af-chip"><i class="fas fa-door-open"></i> <?= htmlspecialchars($sel_block) ?>
        <a href="?filter=<?= $filter ?>&hostel=<?= urlencode($sel_hostel) ?>&start_date=<?= $custom_start ?>&end_date=<?= $custom_end ?>" title="Clear block filter">&times;</a>
    </span>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon si-red"><i class="fas fa-user-clock"></i></div>
        <div><div class="stat-num sn-red"><?= $live_count ?></div><div class="stat-lbl">Currently Outside</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-blue"><i class="fas fa-sign-out-alt"></i></div>
        <div><div class="stat-num sn-blue"><?= $total ?></div><div class="stat-lbl">Total Exits</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon si-green"><i class="fas fa-sign-in-alt"></i></div>
        <div><div class="stat-num sn-green"><?= $returned ?></div><div class="stat-lbl">Returned</div></div>
    </div>
    <div class="stat-card">
        <!-- Overdue card turns red if > 5 -->
        <div class="stat-icon si-amber <?= $late_count>5?'danger':'' ?>" id="overdueIcon"><i class="fas fa-clock"></i></div>
        <div>
            <div class="stat-num sn-amber <?= $late_count>5?'danger':'' ?>" id="overdueNum"><?= $late_count ?></div>
            <div class="stat-lbl">Overdue (EX)</div>
        </div>
    </div>
</div>

<!-- Weekly Comparison Strip -->
<div class="week-strip">
    <div class="week-item">
        <span class="week-val" style="color:var(--blue)"><?= $wk['this_week'] ?></span>
        <span class="week-lbl">This Week</span>
    </div>
    <div class="week-sep"></div>
    <div class="week-item">
        <span class="week-val" style="color:var(--muted)"><?= $wk['last_week'] ?></span>
        <span class="week-lbl">Last Week</span>
    </div>
    <div class="week-sep"></div>
    <div class="week-item">
        <?php
        $diff = $wk['this_week'] - $wk['last_week'];
        $pct  = $wk['last_week'] > 0 ? round(abs($diff)/$wk['last_week']*100) : 0;
        if($diff > 0)      echo "<span class='week-arrow up'><i class='fas fa-arrow-up'></i> +$pct% vs last week</span>";
        elseif($diff < 0)  echo "<span class='week-arrow down'><i class='fas fa-arrow-down'></i> -$pct% vs last week</span>";
        else               echo "<span class='week-arrow same'>No change vs last week</span>";
        ?>
    </div>
</div>

<!-- Block-wise Chart (full width) -->
<?php if(!empty($bw_labels)): ?>
<div class="chart-card fw" style="margin-bottom:var(--gap);">
    <div class="chart-hd"><i class="fas fa-building" style="color:var(--purple)"></i> Block-wise Activity (All Hostels)</div>
    <canvas id="blockChart" height="90"></canvas>
</div>
<?php endif; ?>

<!-- Floor Traffic + Pass Type -->
<div class="charts-row">
    <div class="chart-card">
        <div class="chart-hd"><i class="fas fa-layer-group" style="color:var(--blue)"></i> Floor Traffic — Boys vs Girls</div>
        <canvas id="floorChart" height="230"></canvas>
    </div>
    <div class="chart-card">
        <div class="chart-hd"><i class="fas fa-chart-pie" style="color:var(--purple)"></i> Pass Type Distribution</div>
        <canvas id="passChart" height="230"></canvas>
    </div>
</div>

<!-- Peak Exit Hours (full width) -->
<div class="chart-card fw" style="margin-bottom:var(--gap);">
    <div class="chart-hd">
        <i class="fas fa-clock" style="color:var(--amber)"></i> Peak Exit Hours
        <span style="font-size:11px;color:var(--muted);font-weight:400;margin-left:4px;">— <span style="color:var(--amber);font-weight:600;">amber</span> = peak periods (morning 6-9, evening 4-8)</span>
    </div>
    <canvas id="hoursChart" height="80"></canvas>
</div>

<!-- Monthly Trend (full width) -->
<div class="chart-card fw" style="margin-bottom:var(--gap);">
    <div class="chart-hd"><i class="fas fa-chart-line" style="color:var(--green)"></i> This Month — Daily In / Out Trend</div>
    <canvas id="trendChart" height="100"></canvas>
</div>

<!-- Top Rooms -->
<div class="tbl-card">
    <div class="tbl-top"><h3><i class="fas fa-fire" style="color:var(--amber)"></i> Top 5 Active Rooms</h3></div>
    <div class="tbl-scroll">
    <?php if(mysqli_num_rows($room_res)>0): ?>
    <table>
        <thead><tr><th>#</th><th>Room</th><th>Total Exits</th><th>Activity</th></tr></thead>
        <tbody>
        <?php $rk=1; while($r=mysqli_fetch_assoc($room_res)): ?>
        <tr>
            <td style="color:var(--muted);font-weight:600;"><?= $rk++ ?></td>
            <td><strong><?= htmlspecialchars($r['room_no']) ?></strong></td>
            <td><?= $r['exits'] ?> exits</td>
            <td><?php if($r['exits']>=10): ?><span class="bdg bdg-red"><i class="fas fa-fire"></i> High</span>
                <?php elseif($r['exits']>=5): ?><span class="bdg bdg-amber">Moderate</span>
                <?php else: ?><span class="bdg bdg-green">Normal</span><?php endif; ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty">No room data for selected period.</div><?php endif; ?>
    </div>
</div>

<!-- Overdue Returns -->
<div class="tbl-card">
    <div class="tbl-top">
        <h3><i class="fas fa-exclamation-triangle" style="color:var(--red)"></i> Overdue Extended Passes</h3>
        <?php if($late_rows>0): ?><span class="bdg bdg-red"><?= $late_rows ?> Overdue</span><?php endif; ?>
    </div>
    <div class="tbl-scroll">
    <?php if($late_rows>0): ?>
    <table>
        <thead>
            <tr><th>Serial</th><th>Student</th><th>Roll</th><th>Class</th><th>Room</th>
            <th>Hostel / Block</th><th>Exp. Return</th><th>Overdue</th><th>Phone</th><th>District</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php while($r=mysqli_fetch_assoc($late_res)): ?>
        <tr>
            <td><strong><?= htmlspecialchars($r['serial_no']) ?></strong></td>
            <td class="wrap"><?= htmlspecialchars($r['student_name']) ?></td>
            <td><?= htmlspecialchars($r['roll_no']) ?></td>
            <td class="wrap"><?= htmlspecialchars($r['class_name']) ?></td>
            <td><?= $r['room_no']?:'—' ?></td>
            <td><?= htmlspecialchars($r['hostel_type']) ?> / <?= htmlspecialchars($r['block_name']) ?></td>
            <td><?= date('d M Y',strtotime($r['expected_return_date'])) ?></td>
            <td><span class="bdg bdg-red"><?= $r['overdue'] ?> day<?= $r['overdue']>1?'s':'' ?></span></td>
            <td><?= htmlspecialchars($r['phone_no']) ?></td>
            <td><?= htmlspecialchars($r['district']) ?></td>
            <td><a href="download-gatepass.php?serial=<?= urlencode($r['serial_no']) ?>" target="_blank"
                   style="font-size:12px;font-weight:600;color:var(--blue);text-decoration:none;">
                   <i class="fas fa-external-link-alt"></i> View</a></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty"><span class="all-ok"><i class="fas fa-check-circle"></i> All students returned on time!</span></div>
    <?php endif; ?>
    </div>
</div>

</div><!-- /container -->

<!-- Block options JSON for JS dropdown update -->
<script>
const blockMap = <?php echo json_encode($hostel_blocks); ?>;

Chart.defaults.font.family = "'DM Sans',sans-serif";
Chart.defaults.font.size   = 12;
Chart.defaults.color       = '#64748b';

// ── Toggle custom date inputs ──
function toggleDates(){
    document.getElementById('cDates').style.display =
        document.getElementById('fSel').value==='custom' ? 'flex' : 'none';
}

// ── Update block dropdown when hostel changes ──
function updateBlockOptions(){
    const hostel = document.getElementById('hostelSel').value;
    const sel    = document.getElementById('blockSel');
    sel.innerHTML = '<option value="">All Blocks</option>';
    if(hostel && blockMap[hostel]){
        blockMap[hostel].forEach(b => {
            const o = document.createElement('option');
            o.value = b; o.textContent = b;
            sel.appendChild(o);
        });
    }
}

// ── Block-wise Chart ──
<?php if(!empty($bw_labels)): ?>
new Chart(document.getElementById('blockChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($bw_labels); ?>,
        datasets: [
            { label:'Total Exits',       data:<?php echo json_encode($bw_exits); ?>, backgroundColor:<?php echo json_encode($bw_colors); ?>, borderRadius:5, borderSkipped:false },
            { label:'Currently Outside', data:<?php echo json_encode($bw_out); ?>,   backgroundColor:'rgba(220,38,38,.25)', borderRadius:5, borderSkipped:false }
        ]
    },
    options:{
        responsive:true, maintainAspectRatio:true,
        plugins:{legend:{position:'top',labels:{boxWidth:10,boxHeight:10,padding:14}}},
        scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{stepSize:1},grid:{color:'#f1f5f9'}}}
    }
});
<?php endif; ?>

// ── Floor Traffic ──
new Chart(document.getElementById('floorChart'), {
    type:'bar',
    data:{labels:<?php echo json_encode($fl_labels);?>,datasets:[
        {label:'Boys', data:<?php echo json_encode($fl_boys);?>, backgroundColor:'rgba(37,99,235,.65)', borderRadius:5,borderSkipped:false},
        {label:'Girls',data:<?php echo json_encode($fl_girls);?>,backgroundColor:'rgba(219,39,119,.65)',borderRadius:5,borderSkipped:false}
    ]},
    options:{responsive:true,maintainAspectRatio:true,
        plugins:{legend:{position:'top',labels:{boxWidth:10,boxHeight:10,padding:14}}},
        scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{stepSize:1},grid:{color:'#f1f5f9'}}}}
});

// ── Pass Type Doughnut ──
new Chart(document.getElementById('passChart'),{
    type:'doughnut',
    data:{labels:<?php echo json_encode($pl);?>,datasets:[{data:<?php echo json_encode($pd);?>,backgroundColor:<?php echo json_encode($pc);?>,borderWidth:3,borderColor:'#fff',hoverOffset:8}]},
    options:{responsive:true,maintainAspectRatio:true,cutout:'58%',
        plugins:{legend:{position:'bottom',labels:{boxWidth:10,boxHeight:10,padding:14}}}}
});

// ── Peak Exit Hours ──
new Chart(document.getElementById('hoursChart'),{
    type:'bar',
    data:{
        labels:<?php echo json_encode($hr_labels);?>,
        datasets:[{label:'Exits',data:<?php echo json_encode($hr_data);?>,backgroundColor:<?php echo json_encode($hr_colors);?>,borderRadius:4,borderSkipped:false}]
    },
    options:{responsive:true,maintainAspectRatio:true,
        plugins:{legend:{display:false},tooltip:{callbacks:{title:t=>'Hour: '+t[0].label,label:c=>c.parsed.y+' exits'}}},
        scales:{x:{grid:{display:false},ticks:{maxRotation:0,font:{size:10}}},y:{beginAtZero:true,ticks:{stepSize:1},grid:{color:'#f1f5f9'}}}}
});

// ── Monthly Trend ──
new Chart(document.getElementById('trendChart'),{
    type:'line',
    data:{labels:<?php echo json_encode($td);?>,datasets:[
        {label:'Boys Out',      data:<?php echo json_encode($tbo);?>,borderColor:'#2563eb',backgroundColor:'rgba(37,99,235,.07)', borderWidth:2,tension:.4,fill:true,pointRadius:2,pointHoverRadius:5},
        {label:'Boys Returned', data:<?php echo json_encode($tbi);?>,borderColor:'#059669',backgroundColor:'rgba(5,150,105,.07)', borderWidth:2,tension:.4,fill:true,pointRadius:2,pointHoverRadius:5},
        {label:'Girls Out',     data:<?php echo json_encode($tgo);?>,borderColor:'#db2777',backgroundColor:'rgba(219,39,119,.07)',borderWidth:2,tension:.4,fill:true,pointRadius:2,pointHoverRadius:5},
        {label:'Girls Returned',data:<?php echo json_encode($tgi);?>,borderColor:'#d97706',backgroundColor:'rgba(217,119,6,.07)', borderWidth:2,tension:.4,fill:true,pointRadius:2,pointHoverRadius:5}
    ]},
    options:{responsive:true,maintainAspectRatio:true,
        plugins:{legend:{position:'top',labels:{boxWidth:10,boxHeight:10,padding:16}}},
        scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{stepSize:1},grid:{color:'#f1f5f9'}}}}
});

// ── PDF Export (html2canvas + jsPDF) ──
async function exportPDF(){
    const overlay = document.getElementById('pdfOverlay');
    overlay.style.display = 'flex';
    try {
        const { jsPDF } = window.jspdf;
        const content   = document.getElementById('reportContent');
        const canvas    = await html2canvas(content, { scale:1.5, useCORS:true, backgroundColor:'#f1f5f9' });
        const imgData   = canvas.toDataURL('image/jpeg', 0.92);
        const pdf       = new jsPDF({ orientation:'portrait', unit:'mm', format:'a4' });
        const pw        = pdf.internal.pageSize.getWidth();
        const ph        = pdf.internal.pageSize.getHeight();
        const iw        = pw;
        const ih        = (canvas.height * pw) / canvas.width;
        let yPos        = 0;
        // Multi-page support
        while(yPos < ih){
            if(yPos > 0) pdf.addPage();
            pdf.addImage(imgData,'JPEG', 0, -yPos, iw, ih);
            yPos += ph;
        }
        pdf.save('Analytics_<?php echo date('Y-m-d'); ?>.pdf');
    } catch(e){ alert('PDF export failed. Try Print instead.'); }
    overlay.style.display = 'none';
}
</script>

<?php include 'staff-footer.php'; ?>
</body>
</html>

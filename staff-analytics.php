<?php
include 'security-check.php';
include 'db_connect.php';

if (!isset($_SESSION['staff_user'])) { header("Location: login.php"); exit(); }

$staff_hostel = $_SESSION['hostel_type'] ?? null;
$staff_block  = $_SESSION['block_name']  ?? null;

// ── Filters ──
$filter       = $_GET['filter']     ?? 'month';
$custom_start = $_GET['start_date'] ?? date('Y-m-01');
$custom_end   = $_GET['end_date']   ?? date('Y-m-t');

switch($filter) {
    case 'today':  $base = "out_date = CURDATE()"; break;
    case 'week':   $base = "out_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"; break;
    case 'month':  $base = "MONTH(out_date)=MONTH(CURDATE()) AND YEAR(out_date)=YEAR(CURDATE())"; break;
    case 'custom': $base = "out_date BETWEEN '$custom_start' AND '$custom_end'"; break;
    default:       $base = "MONTH(out_date)=MONTH(CURDATE()) AND YEAR(out_date)=YEAR(CURDATE())";
}
// Always scope to staff's assigned hostel/block
$where = $base;
if($staff_hostel) $where .= " AND hostel_type='".mysqli_real_escape_string($conn,$staff_hostel)."'";
if($staff_block)  $where .= " AND block_name='".mysqli_real_escape_string($conn,$staff_block)."'";

// ── Stats ──
$live_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE status='Out' AND $where"))['c'];
$total      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE $where"))['c'];
$returned   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE status='Returned' AND $where"))['c'];
$late_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE pass_type='EX' AND status='Out' AND expected_return_date IS NOT NULL AND expected_return_date < CURDATE() AND $where"))['c'];

// ── Weekly Comparison ──
$wk_base = $base; // no hostel/block scope for week strip to keep it relevant
if($staff_hostel) $wk_base .= " AND hostel_type='".mysqli_real_escape_string($conn,$staff_hostel)."'";
if($staff_block)  $wk_base .= " AND block_name='".mysqli_real_escape_string($conn,$staff_block)."'";
$wk_res = mysqli_query($conn,
    "SELECT SUM(CASE WHEN out_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY) THEN 1 ELSE 0 END) as tw,
            SUM(CASE WHEN out_date BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE())+7 DAY)
                     AND DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE())+1 DAY) THEN 1 ELSE 0 END) as lw
     FROM extended_logs WHERE $where");
$wk = mysqli_fetch_assoc($wk_res);

// ── Floor Traffic ──
$floor_res = mysqli_query($conn,
    "SELECT CASE WHEN room_no REGEXP '^[0-9]' THEN LEFT(room_no,1)
                 WHEN room_no REGEXP '^[A-Z]-[0-9]' THEN SUBSTRING_INDEX(room_no,'-',1)
                 ELSE '?' END as fl, COUNT(*) as cnt
     FROM extended_logs WHERE $where AND room_no IS NOT NULL AND room_no!=''
     GROUP BY fl ORDER BY fl");
$fl_labels=[]; $fl_data=[];
while($r=mysqli_fetch_assoc($floor_res)){ $fl_labels[]="Floor ".$r['fl']; $fl_data[]=$r['cnt']; }

// ── Class-wise ──
$class_res = mysqli_query($conn,
    "SELECT COALESCE(NULLIF(class_name,''),'Not Specified') as cn, COUNT(*) as cnt
     FROM extended_logs WHERE status='Out' AND $where GROUP BY cn ORDER BY cnt DESC");
$cl=[]; $cd=[];
while($r=mysqli_fetch_assoc($class_res)){ $cl[]=$r['cn']; $cd[]=$r['cnt']; }

// ── Pass Type ──
$pass_res = mysqli_query($conn, "SELECT pass_type, COUNT(*) as cnt FROM extended_logs WHERE $where GROUP BY pass_type");
$pl=[]; $pd=[];
while($r=mysqli_fetch_assoc($pass_res)){
    $pl[]=$r['pass_type']=='DP'?'Day Pass':($r['pass_type']=='EX'?'Extended':'Faculty Visit');
    $pd[]=$r['cnt'];
}

// ── Peak Exit Hours ──
$hrs_res = mysqli_query($conn,
    "SELECT HOUR(out_time) as hr, COUNT(*) as cnt FROM extended_logs WHERE $where AND out_time IS NOT NULL
     GROUP BY hr ORDER BY hr");
$hr_data = array_fill(0,24,0);
$hr_labels = array_map(fn($h)=>sprintf('%02d:00',$h), range(0,23));
while($r=mysqli_fetch_assoc($hrs_res)) $hr_data[(int)$r['hr']]=$r['cnt'];
$hr_colors = array_map(fn($v,$i)=>($i>=6&&$i<=9||$i>=16&&$i<=20)?'rgba(217,119,6,.8)':'rgba(37,99,235,.6)', $hr_data, array_keys($hr_data));

// ── Trend ──
$trend_res = mysqli_query($conn,
    "SELECT DATE(out_date) as dt,
            SUM(CASE WHEN status='Out' THEN 1 ELSE 0 END) as oc,
            SUM(CASE WHEN status='Returned' THEN 1 ELSE 0 END) as ic
     FROM extended_logs WHERE $where GROUP BY dt ORDER BY dt");
$td=[]; $to_=[]; $ti=[]; $mv=0;
while($r=mysqli_fetch_assoc($trend_res)){
    $td[]=date('d M',strtotime($r['dt'])); $to_[]=$r['oc']; $ti[]=$r['ic'];
    $mv=max($mv,$r['oc'],$r['ic']);
}
$ymax = $mv>100 ? ceil($mv/50)*50 : 100;

// ── Top Rooms ──
$room_res = mysqli_query($conn,
    "SELECT room_no, COUNT(*) as exits FROM extended_logs
     WHERE $where AND room_no IS NOT NULL AND room_no!=''
     GROUP BY room_no ORDER BY exits DESC LIMIT 5");

// ── Late Returns ──
$late_res = mysqli_query($conn,
    "SELECT serial_no, student_name, roll_no, class_name, room_no,
            expected_return_date, DATEDIFF(CURDATE(),expected_return_date) as overdue,
            phone_no, district
     FROM extended_logs WHERE pass_type='EX' AND status='Out'
     AND expected_return_date IS NOT NULL AND expected_return_date < CURDATE() AND $where
     ORDER BY overdue DESC LIMIT 20");
$late_rows = mysqli_num_rows($late_res);

$period = match($filter){
    'today'=>'Today','week'=>'Last 7 Days','month'=>date('F Y'),
    'custom'=>date('d M',strtotime($custom_start)).' - '.date('d M Y',strtotime($custom_end)),default=>''
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= t('analytics_page_title') ?></title>
<?php include 'session-monitor-header.php'; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="toast.css"><script src="toast.js"></script>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
:root{--bg:#f1f5f9;--surface:#fff;--border:#e2e8f0;--text:#0f172a;--muted:#64748b;
    --blue:#2563eb;--green:#059669;--red:#dc2626;--amber:#d97706;--purple:#7c3aed;
    --shadow:0 1px 3px rgba(0,0,0,.06),0 1px 2px rgba(0,0,0,.04);--r:10px;--gap:20px;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--text);font-size:14px;line-height:1.5;}
.container{padding:28px 28px 60px;min-height:100vh;}
.pg-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;padding-top:8px;}
.pg-head h1{font-family:'Space Grotesk',sans-serif;font-size:20px;font-weight:700;display:flex;align-items:center;gap:10px;}
.icon-wrap{width:36px;height:36px;background:linear-gradient(135deg,#059669,#2563eb);border-radius:8px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:15px;}
.scope-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;}
.scope-tag{background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:5px;}
.export-row{display:flex;gap:8px;justify-content:flex-end;margin-bottom:16px;flex-wrap:wrap;}
.btn-exp{height:32px;padding:0 14px;border:none;border-radius:7px;font-size:12px;font-weight:600;font-family:inherit;cursor:pointer;display:flex;align-items:center;gap:5px;transition:opacity .15s;}
.btn-exp:hover{opacity:.85;}
.be-pdf{background:#dc2626;color:#fff;} .be-print{background:#3b82f6;color:#fff;} .be-excel{background:#059669;color:#fff;}
.filter-wrap{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:12px 18px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:20px;box-shadow:var(--shadow);}
.fl-label{font-size:12px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;white-space:nowrap;}
.filter-form{display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex:1;}
.filter-form select,.filter-form input[type=date]{height:34px;padding:0 10px;border:1px solid var(--border);border-radius:7px;font-size:13px;font-family:inherit;color:var(--text);background:#f8fafc;outline:none;transition:border-color .15s;}
.filter-form select:focus,.filter-form input[type=date]:focus{border-color:var(--blue);background:#fff;}
.crange{display:flex;align-items:center;gap:6px;} .crange span{font-size:12px;color:var(--muted);}
.btn-apply{height:34px;padding:0 16px;background:var(--blue);color:#fff;border:none;border-radius:7px;font-size:13px;font-weight:600;font-family:inherit;cursor:pointer;display:flex;align-items:center;gap:6px;transition:background .15s;white-space:nowrap;}
.btn-apply:hover{background:#1d4ed8;}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:var(--gap);margin-bottom:var(--gap);}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:18px 20px;box-shadow:var(--shadow);display:flex;align-items:center;gap:14px;}
.stat-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.si-red{background:#fef2f2;color:var(--red);} .si-blue{background:#eff6ff;color:var(--blue);} .si-green{background:#f0fdf4;color:var(--green);} .si-amber{background:#fffbeb;color:var(--amber);}
.si-amber.danger{background:#fef2f2!important;color:var(--red)!important;}
.stat-num{font-family:'Space Grotesk',sans-serif;font-size:28px;font-weight:700;line-height:1;margin-bottom:3px;}
.sn-red{color:var(--red);} .sn-blue{color:var(--blue);} .sn-green{color:var(--green);} .sn-amber{color:var(--amber);}
.sn-amber.danger{color:var(--red)!important;}
.stat-lbl{font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;}
.week-strip{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:14px 20px;box-shadow:var(--shadow);display:flex;align-items:center;gap:20px;margin-bottom:var(--gap);flex-wrap:wrap;}
.week-val{font-family:'Space Grotesk',sans-serif;font-size:22px;font-weight:700;}
.week-lbl{font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;}
.week-sep{width:1px;height:40px;background:var(--border);}
.week-arrow{font-size:13px;font-weight:600;padding:4px 10px;border-radius:20px;}
.up{background:#fef2f2;color:var(--red);} .down{background:#f0fdf4;color:var(--green);} .same{background:#f8fafc;color:var(--muted);}
.charts-row{display:grid;grid-template-columns:1fr 1fr;gap:var(--gap);margin-bottom:var(--gap);}
.chart-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--r);padding:20px;box-shadow:var(--shadow);}
.chart-card.fw{grid-column:1/-1;}
.chart-hd{font-size:13px;font-weight:600;color:var(--text);margin-bottom:16px;display:flex;align-items:center;gap:8px;}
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
.bdg-red{background:#fef2f2;color:#b91c1c;} .bdg-amber{background:#fffbeb;color:#b45309;} .bdg-green{background:#f0fdf4;color:#15803d;}
.empty{padding:28px;text-align:center;color:var(--muted);font-size:13px;}
.all-ok{display:inline-flex;align-items:center;gap:8px;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;padding:10px 18px;border-radius:8px;font-size:13px;font-weight:600;}
.pdf-loading{display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:9999;align-items:center;justify-content:center;flex-direction:column;gap:12px;color:#fff;font-size:15px;font-weight:600;}
.pdf-spinner{width:40px;height:40px;border:3px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .8s linear infinite;}
@keyframes spin{to{transform:rotate(360deg)}}
@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:900px){.charts-row{grid-template-columns:1fr;} .chart-card.fw{grid-column:auto;}}
@media(max-width:700px){.container{padding:16px 14px 60px;} .stats-grid{grid-template-columns:1fr 1fr;gap:12px;} .stat-num{font-size:22px;}}
@media print{.export-row,.filter-wrap,nav,.sidebar,.pdf-loading{display:none!important;} body{background:#fff;}}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>
<?php include 'lang-switcher.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="pdf-loading" id="pdfOverlay">
    <div class="pdf-spinner"></div><span>Generating PDF...</span>
</div>

<div class="container" id="reportContent">

<div class="pg-head">
    <h1><span class="icon-wrap"><i class="fas fa-chart-bar"></i></span> <?= t('analytics_heading') ?>
        <span style="font-size:13px;font-weight:400;color:var(--muted);margin-left:2px;">— <?= $period ?></span>
    </h1>
</div>

<?php if($staff_hostel || $staff_block): ?>
<div class="scope-row">
    <?php if($staff_hostel): ?><span class="scope-tag"><i class="fas fa-building"></i> <?= htmlspecialchars($staff_hostel) ?></span><?php endif; ?>
    <?php if($staff_block): ?><span class="scope-tag"><i class="fas fa-door-open"></i> <?= htmlspecialchars($staff_block) ?></span><?php endif; ?>
</div>
<?php endif; ?>

<div class="export-row">
    <button class="btn-exp be-print" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
    <button class="btn-exp be-pdf"   onclick="exportPDF()"><i class="fas fa-file-pdf"></i> PDF</button>
    <button class="btn-exp be-excel" onclick="exportExcel()"><i class="fas fa-file-excel"></i> Excel</button>
</div>

<div class="filter-wrap">
    <span class="fl-label"><i class="fas fa-filter"></i>&nbsp; Filter</span>
    <form class="filter-form" method="GET">
        <select name="filter" id="fSel" onchange="toggleDates()">
            <option value="today"  <?= $filter=='today' ?'selected':'' ?>><?= t('analytics_filter_today') ?></option>
            <option value="week"   <?= $filter=='week'  ?'selected':'' ?>><?= t('analytics_filter_week') ?></option>
            <option value="month"  <?= $filter=='month' ?'selected':'' ?>><?= t('analytics_filter_month') ?></option>
            <option value="custom" <?= $filter=='custom'?'selected':'' ?>><?= t('analytics_filter_custom') ?></option>
        </select>
        <div id="cDates" class="crange" style="display:<?= $filter=='custom'?'flex':'none' ?>;">
            <input type="date" name="start_date" value="<?= $custom_start ?>">
            <span>to</span>
            <input type="date" name="end_date" value="<?= $custom_end ?>">
        </div>
        <button type="submit" class="btn-apply"><i class="fas fa-search"></i> <?= t('analytics_btn_apply') ?></button>
    </form>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon si-red"><i class="fas fa-user-clock"></i></div>
        <div><div class="stat-num sn-red"><?= $live_count ?></div><div class="stat-lbl"><?= t('analytics_live_label') ?></div></div>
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
        <div class="stat-icon si-amber <?= $late_count>5?'danger':'' ?>"><i class="fas fa-clock"></i></div>
        <div><div class="stat-num sn-amber <?= $late_count>5?'danger':'' ?>"><?= $late_count ?></div><div class="stat-lbl">Overdue (EX)</div></div>
    </div>
</div>

<!-- Weekly Comparison -->
<div class="week-strip">
    <div><span class="week-val" style="color:var(--blue)"><?= $wk['tw'] ?></span><br><span class="week-lbl">This Week</span></div>
    <div class="week-sep"></div>
    <div><span class="week-val" style="color:var(--muted)"><?= $wk['lw'] ?></span><br><span class="week-lbl">Last Week</span></div>
    <div class="week-sep"></div>
    <div>
    <?php
    $diff=$wk['tw']-$wk['lw']; $pct=$wk['lw']>0?round(abs($diff)/$wk['lw']*100):0;
    if($diff>0) echo "<span class='week-arrow up'><i class='fas fa-arrow-up'></i> +$pct% vs last week</span>";
    elseif($diff<0) echo "<span class='week-arrow down'><i class='fas fa-arrow-down'></i> -$pct% vs last week</span>";
    else echo "<span class='week-arrow same'>No change vs last week</span>";
    ?>
    </div>
</div>

<!-- Class-wise Chart -->
<?php if(!empty($cl)): ?>
<div class="chart-card fw" style="margin-bottom:var(--gap);">
    <div class="chart-hd"><i class="fas fa-graduation-cap" style="color:var(--purple)"></i> <?= t('analytics_chart_classwise') ?></div>
    <div style="position:relative;height:<?= max(240,count($cl)*34) ?>px;">
        <canvas id="classChart"></canvas>
    </div>
</div>
<?php endif; ?>

<div class="charts-row">
    <div class="chart-card">
        <div class="chart-hd"><i class="fas fa-layer-group" style="color:var(--blue)"></i> <?= t('analytics_chart_floor') ?></div>
        <canvas id="floorChart" height="230"></canvas>
    </div>
    <div class="chart-card">
        <div class="chart-hd"><i class="fas fa-chart-pie" style="color:var(--green)"></i> <?= t('analytics_chart_pass_type') ?></div>
        <canvas id="passChart" height="230"></canvas>
    </div>
</div>

<!-- Peak Exit Hours -->
<div class="chart-card fw" style="margin-bottom:var(--gap);">
    <div class="chart-hd">
        <i class="fas fa-clock" style="color:var(--amber)"></i> Peak Exit Hours
        <span style="font-size:11px;color:var(--muted);font-weight:400;margin-left:4px;">— <span style="color:var(--amber);font-weight:600;">amber</span> = peak periods</span>
    </div>
    <canvas id="hoursChart" height="80"></canvas>
</div>

<!-- Trend -->
<div class="chart-card fw" style="margin-bottom:var(--gap);">
    <div class="chart-hd"><i class="fas fa-chart-line" style="color:var(--amber)"></i> <?= t('analytics_chart_trend') ?></div>
    <canvas id="trendChart" height="100"></canvas>
</div>

<!-- Top Rooms -->
<div class="tbl-card">
    <div class="tbl-top"><h3><i class="fas fa-fire" style="color:var(--amber)"></i> <?= t('analytics_party_rooms_title') ?></h3></div>
    <div class="tbl-scroll">
    <?php if(mysqli_num_rows($room_res)>0): ?>
    <table>
        <thead><tr><th>#</th><th><?= t('analytics_th_room') ?></th><th><?= t('analytics_th_exits') ?></th><th><?= t('analytics_th_status') ?></th></tr></thead>
        <tbody>
        <?php $rk=1; while($r=mysqli_fetch_assoc($room_res)): ?>
        <tr>
            <td style="color:var(--muted);font-weight:600;"><?= $rk++ ?></td>
            <td><strong><?= htmlspecialchars($r['room_no']) ?></strong></td>
            <td><?= $r['exits'] ?> exits</td>
            <td><?php if($r['exits']>=10): ?><span class="bdg bdg-red"><i class="fas fa-fire"></i> <?= t('analytics_badge_high') ?></span>
                <?php elseif($r['exits']>=5): ?><span class="bdg bdg-amber">Moderate</span>
                <?php else: ?><span class="bdg bdg-green">Normal</span><?php endif; ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty"><?= t('analytics_no_room_data') ?></div><?php endif; ?>
    </div>
</div>

<!-- Overdue -->
<div class="tbl-card">
    <div class="tbl-top">
        <h3><i class="fas fa-exclamation-triangle" style="color:var(--red)"></i> <?= t('analytics_late_title') ?></h3>
        <?php if($late_rows>0): ?><span class="bdg bdg-red"><?= $late_rows ?> <?= t('analytics_overdue') ?></span><?php endif; ?>
    </div>
    <div class="tbl-scroll">
    <?php if($late_rows>0): ?>
    <table>
        <thead>
            <tr><th><?= t('analytics_th_serial') ?></th><th><?= t('analytics_th_name') ?></th>
            <th><?= t('analytics_th_roll') ?></th><th><?= t('analytics_th_class') ?></th>
            <th><?= t('analytics_th_room') ?></th><th><?= t('analytics_th_expected_return') ?></th>
            <th><?= t('analytics_th_days_overdue') ?></th><th><?= t('analytics_th_phone') ?></th>
            <th><?= t('analytics_th_district') ?></th><th><?= t('analytics_th_action') ?></th></tr>
        </thead>
        <tbody>
        <?php while($r=mysqli_fetch_assoc($late_res)): ?>
        <tr>
            <td><strong><?= htmlspecialchars($r['serial_no']) ?></strong></td>
            <td class="wrap"><?= htmlspecialchars($r['student_name']) ?></td>
            <td><?= htmlspecialchars($r['roll_no']) ?></td>
            <td class="wrap"><?= htmlspecialchars($r['class_name']) ?></td>
            <td><?= $r['room_no']?:'—' ?></td>
            <td><?= date('d M Y',strtotime($r['expected_return_date'])) ?></td>
            <td><span class="bdg bdg-red"><?= $r['overdue'] ?> day<?= $r['overdue']>1?'s':'' ?></span></td>
            <td><?= htmlspecialchars($r['phone_no']) ?></td>
            <td><?= htmlspecialchars($r['district']) ?></td>
            <td><a href="download-gatepass.php?serial=<?= urlencode($r['serial_no']) ?>" target="_blank"
                   style="font-size:12px;font-weight:600;color:var(--blue);text-decoration:none;">
                   <i class="fas fa-external-link-alt"></i> <?= t('analytics_btn_view_pass') ?></a></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty"><span class="all-ok"><i class="fas fa-check-circle"></i> <?= t('analytics_all_returned') ?></span></div>
    <?php endif; ?>
    </div>
</div>

</div>
<div id="toast-container"></div>

<script>
Chart.defaults.font.family="'DM Sans',sans-serif";
Chart.defaults.font.size=12; Chart.defaults.color='#64748b';

function toggleDates(){
    document.getElementById('cDates').style.display=document.getElementById('fSel').value==='custom'?'flex':'none';
}

<?php if(!empty($cl)): ?>
new Chart(document.getElementById('classChart'),{type:'bar',
    data:{labels:<?php echo json_encode($cl);?>,datasets:[{label:'Students Out',data:<?php echo json_encode($cd);?>,
    backgroundColor:['rgba(124,58,237,.7)','rgba(37,99,235,.7)','rgba(5,150,105,.7)','rgba(217,119,6,.7)','rgba(220,38,38,.7)','rgba(219,39,119,.7)','rgba(14,165,233,.7)','rgba(168,85,247,.7)','rgba(34,197,94,.7)','rgba(249,115,22,.7)'],
    borderWidth:0,borderRadius:4,barThickness:20}]},
    options:{indexAxis:'y',responsive:true,maintainAspectRatio:false,
        plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>c.parsed.x+' student'+(c.parsed.x!==1?'s':'')}}},
        scales:{x:{beginAtZero:true,ticks:{stepSize:1,callback:v=>Number.isInteger(v)?v:null},grid:{color:'#f1f5f9'}},
                y:{ticks:{autoSkip:false,font:{size:12}},grid:{display:false}}}}
});
<?php endif; ?>

new Chart(document.getElementById('floorChart'),{type:'bar',
    data:{labels:<?php echo json_encode($fl_labels);?>,datasets:[{label:'Exits',data:<?php echo json_encode($fl_data);?>,backgroundColor:'rgba(37,99,235,.65)',borderRadius:5,borderSkipped:false}]},
    options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{display:false}},
        scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{stepSize:1},grid:{color:'#f1f5f9'}}}}
});
new Chart(document.getElementById('passChart'),{type:'doughnut',
    data:{labels:<?php echo json_encode($pl);?>,datasets:[{data:<?php echo json_encode($pd);?>,backgroundColor:['#2563eb','#059669','#d97706'],borderWidth:3,borderColor:'#fff',hoverOffset:8}]},
    options:{responsive:true,maintainAspectRatio:true,cutout:'58%',plugins:{legend:{position:'bottom',labels:{boxWidth:10,boxHeight:10,padding:14}}}}
});
new Chart(document.getElementById('hoursChart'),{type:'bar',
    data:{labels:<?php echo json_encode($hr_labels);?>,datasets:[{label:'Exits',data:<?php echo json_encode($hr_data);?>,backgroundColor:<?php echo json_encode($hr_colors);?>,borderRadius:4,borderSkipped:false}]},
    options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{display:false},tooltip:{callbacks:{title:t=>'Hour: '+t[0].label,label:c=>c.parsed.y+' exits'}}},
        scales:{x:{grid:{display:false},ticks:{maxRotation:0,font:{size:10}}},y:{beginAtZero:true,ticks:{stepSize:1},grid:{color:'#f1f5f9'}}}}
});
new Chart(document.getElementById('trendChart'),{type:'line',
    data:{labels:<?php echo json_encode($td);?>,datasets:[
        {label:'Out',     data:<?php echo json_encode($to_);?>,borderColor:'#dc2626',backgroundColor:'rgba(220,38,38,.07)',borderWidth:2,tension:.4,fill:true,pointRadius:2,pointHoverRadius:5},
        {label:'Returned',data:<?php echo json_encode($ti);?>, borderColor:'#059669',backgroundColor:'rgba(5,150,105,.07)',borderWidth:2,tension:.4,fill:true,pointRadius:2,pointHoverRadius:5}
    ]},
    options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{position:'top',labels:{boxWidth:10,boxHeight:10,padding:16}}},
        scales:{x:{grid:{display:false}},y:{beginAtZero:true,max:<?php echo $ymax;?>,ticks:{stepSize:<?php echo $ymax>100?50:10;?>},grid:{color:'#f1f5f9'}}}}
});

async function exportPDF(){
    const overlay=document.getElementById('pdfOverlay');
    overlay.style.display='flex';
    try{
        const {jsPDF}=window.jspdf;
        const canvas=await html2canvas(document.getElementById('reportContent'),{scale:1.5,useCORS:true,backgroundColor:'#f1f5f9'});
        const pdf=new jsPDF({orientation:'portrait',unit:'mm',format:'a4'});
        const pw=pdf.internal.pageSize.getWidth(), ph=pdf.internal.pageSize.getHeight();
        const ih=(canvas.height*pw)/canvas.width;
        let y=0;
        while(y<ih){if(y>0)pdf.addPage(); pdf.addImage(canvas.toDataURL('image/jpeg',.92),'JPEG',0,-y,pw,ih); y+=ph;}
        pdf.save('Analytics_<?php echo date('Y-m-d');?>.pdf');
    }catch(e){alert('PDF failed. Try Print.');}
    overlay.style.display='none';
}

function exportExcel(){
    const data=[
        ['Analytics - <?php echo addslashes($period);?>'],['Generated',new Date().toLocaleString()],
        <?php if($staff_hostel): ?>['Hostel','<?php echo addslashes($staff_hostel);?>'],<?php endif; ?>
        <?php if($staff_block): ?>['Block','<?php echo addslashes($staff_block);?>'],<?php endif; ?>
        [],['Summary'],['Currently Outside',<?php echo $live_count;?>],['Total Exits',<?php echo $total;?>],
        ['Returned',<?php echo $returned;?>],['Overdue',<?php echo $late_count;?>],
        ['This Week',<?php echo $wk['tw'];?>],['Last Week',<?php echo $wk['lw'];?>],
        [],['Class-wise'],['Class','Count'],
        <?php foreach($cl as $i=>$l): ?>['<?php echo addslashes($l);?>',<?php echo $cd[$i];?>],<?php endforeach; ?>
        [],['Top Rooms'],['Room','Exits'],
        <?php mysqli_data_seek($room_res,0); while($r=mysqli_fetch_assoc($room_res)): ?>['<?php echo $r['room_no'];?>',<?php echo $r['exits'];?>],<?php endwhile; ?>
    ];
    const wb=XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb,XLSX.utils.aoa_to_sheet(data),'Analytics');
    XLSX.writeFile(wb,'Analytics_<?php echo date('Y-m-d');?>.xlsx');
    showToast('Excel downloaded!','success',2000);
}
</script>

<?php include 'staff-footer.php'; ?>
</body>
</html>

<?php
include 'security-check.php';
include 'db_connect.php';

if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}

$staff_user   = $_SESSION['staff_user'];
$staff_hostel = $_SESSION['hostel_type'] ?? null;
$staff_block  = $_SESSION['block_name']  ?? null;
$is_admin     = ($_SESSION['role'] ?? '') === 'Admin';

// ── AJAX HANDLERS ─────────────────────────────────────────────
if (isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    $action = $_POST['ajax_action'];

    // ── Approve ──
    if ($action === 'approve') {
        $id = intval($_POST['id'] ?? 0);
        $req = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM gate_pass_requests WHERE id = $id LIMIT 1"));
        if (!$req) { echo json_encode(['success'=>false,'msg'=>'Request not found']); exit(); }

        // ── Check: Student abhi bahar toh nahi hai? ──
        $roll_esc = mysqli_real_escape_string($conn, $req['roll_no']);
        $outside = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT serial_no, out_date FROM extended_logs
             WHERE roll_no = '$roll_esc' AND out_time IS NOT NULL AND in_time IS NULL
             LIMIT 1"
        ));
        if ($outside) {
            $out_on = date('d M Y', strtotime($outside['out_date']));
            echo json_encode(['success'=>false, 'msg'=>"⚠️ Student is currently outside! (Pass: {$outside['serial_no']}, Date: $out_on). Cannot approve a new request."]);
            exit();
        }

        // Move file to approved/DATE/ folder
        $new_file = $req['application_file'];
        if (!empty($req['application_file']) && file_exists($req['application_file'])) {
            $dir = 'uploads/application/approved/' . date('Y-m-d') . '/';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $newpath = $dir . basename($req['application_file']);
            rename($req['application_file'], $newpath);
            $new_file = $newpath;
            // FIX: Prepared statement for file path update
            $fp_stmt = mysqli_prepare($conn, "UPDATE gate_pass_requests SET application_file = ? WHERE id = ?");
            mysqli_stmt_bind_param($fp_stmt, 'si', $newpath, $id);
            mysqli_stmt_execute($fp_stmt);
            mysqli_stmt_close($fp_stmt);
        }

        // FIX: Prepared statement for status update
        $upd_stmt = mysqli_prepare($conn, "UPDATE gate_pass_requests SET status = 'Approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($upd_stmt, 'si', $staff_user, $id);
        mysqli_stmt_execute($upd_stmt);
        mysqli_stmt_close($upd_stmt);

        // FIX: Prepared statement for INSERT into extended_logs
        $sn       = getNextSerial($conn, $req['pass_type'], $req['block_name'], $req['hostel_type']);
        $name     = $req['student_name'];
        $roll     = $req['roll_no'];
        $room     = $req['room_no'] ?? '';
        $cls      = $req['class_name'];
        $yr       = $req['academic_year'] ?? '';
        $blk      = $req['block_name'];
        $hs       = $req['hostel_type'];
        $ph       = $req['phone_no'];
        $pp       = $req['parent_contact'] ?? '';
        $pn       = $req['parent_incharge_name'] ?? '';
        $pt       = $req['pass_type'];
        $dist     = $req['district'];
        $rsn      = $req['reason'];
        $tch      = $req['approved_teacher'] ?? $staff_user;
        $afile    = $new_file ?? '';
        $erd      = $req['expected_return_date'] ?: null;
        $now_date = date('Y-m-d');
        $now_time = date('H:i:s');
        $empty_pt = ''; // pass_type_new intentionally empty — column is redundant

        $ins_stmt = mysqli_prepare($conn,
            "INSERT INTO extended_logs
             (serial_no, student_name, roll_no, room_no, class_name, academic_year,
              block_name, hostel_type, out_date, out_time, district, phone_no,
              parent_name, parent_phone, expected_return_date, reason, teacher_name,
              application_file, supervisor_name, pass_type, pass_type_new, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Out')");
        mysqli_stmt_bind_param($ins_stmt, 'ssssssssssssssssssss',
            $sn, $name, $roll, $room, $cls, $yr,
            $blk, $hs, $now_date, $now_time, $dist, $ph,
            $pn, $pp, $erd, $rsn, $tch,
            $afile, $staff_user, $pt, $empty_pt);
        mysqli_stmt_execute($ins_stmt);
        mysqli_stmt_close($ins_stmt);

        echo json_encode(['success'=>true, 'msg'=>'Application approved successfully!', 'approved_by'=>$staff_user, 'new_file'=>$new_file]);
        exit();
    }

    // ── Reject ──
    if ($action === 'reject') {
        $id     = intval($_POST['id'] ?? 0);
        $reason = mysqli_real_escape_string($conn, trim($_POST['reason'] ?? ''));

        $req = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT application_file FROM gate_pass_requests WHERE id = $id LIMIT 1"));
        if (!$req) { echo json_encode(['success'=>false,'msg'=>'Request not found']); exit(); }

        // Delete file
        if (!empty($req['application_file']) && file_exists($req['application_file'])) {
            unlink($req['application_file']);
        }

        // FIX: Prepared statement for reject update
        $rej_stmt = mysqli_prepare($conn, "UPDATE gate_pass_requests SET status = 'Rejected', rejection_reason = ?, approved_by = ?, approved_at = NOW(), application_file = NULL WHERE id = ?");
        mysqli_stmt_bind_param($rej_stmt, 'ssi', $reason, $staff_user, $id);
        mysqli_stmt_execute($rej_stmt);
        mysqli_stmt_close($rej_stmt);

        echo json_encode(['success'=>true]);
        exit();
    }

    // ── Bulk Delete (Admin only) ──
    if ($action === 'bulk_delete') {
        if (!$is_admin) {
            echo json_encode(['success'=>false,'msg'=>'❌ Permission denied!']);
            exit();
        }
        $ids = json_decode($_POST['ids'] ?? '[]', true);
        if (empty($ids)) { echo json_encode(['success'=>false,'msg'=>'No records selected']); exit(); }

        $deleted = 0;
        foreach ($ids as $bid) {
            $bid = intval($bid);
            $r   = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT application_file FROM gate_pass_requests WHERE id=$bid LIMIT 1"));
            if (!$r) continue;
            if (!empty($r['application_file']) && file_exists($r['application_file'])) unlink($r['application_file']);
            mysqli_query($conn, "DELETE FROM gate_pass_requests WHERE id=$bid");
            $deleted++;
        }
        echo json_encode(['success'=>true, 'msg'=>"🗑️ $deleted records deleted!"]);
        exit();
    }


    if ($action === 'delete') {
        // Double check — sirf admin delete kar sakta hai
        if (!$is_admin) {
            echo json_encode(['success'=>false, 'msg'=>'❌ Permission denied! Only Admin can delete records.']);
            exit();
        }
        $id  = intval($_POST['id'] ?? 0);
        $req = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT application_file FROM gate_pass_requests WHERE id = $id LIMIT 1"));
        if (!$req) { echo json_encode(['success'=>false,'msg'=>'Record not found']); exit(); }

        // Delete file if exists
        if (!empty($req['application_file']) && file_exists($req['application_file'])) {
            unlink($req['application_file']);
        }

        // Delete from DB
        mysqli_query($conn, "DELETE FROM gate_pass_requests WHERE id = $id");

        echo json_encode(['success'=>true, 'msg'=>'Record deleted successfully!']);
        exit();
    }

    exit();
}

// ── FILTERS ───────────────────────────────────────────────────
$status_filter = $_GET['status'] ?? 'Pending';
$search        = mysqli_real_escape_string($conn, $_GET['search'] ?? '');
$start_date    = mysqli_real_escape_string($conn, $_GET['start_date'] ?? date('Y-m-01'));
$end_date      = mysqli_real_escape_string($conn, $_GET['end_date']   ?? date('Y-m-t'));

// ── FETCH applications from gate_pass_requests ────────────────
$where = ["DATE(created_at) BETWEEN '$start_date' AND '$end_date'"];

if ($status_filter !== 'All') {
    $where[] = "status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}

if (!empty($search)) {
    $where[] = "(student_name LIKE '%$search%' OR request_serial LIKE '%$search%' OR roll_no LIKE '%$search%')";
}

// Staff sees only their hostel/block (admin sees all)
if (!$is_admin) {
    if ($staff_hostel) {
        $hs = mysqli_real_escape_string($conn, $staff_hostel);
        $where[] = "hostel_type='$hs'";
    }
    if ($staff_block) {
        $bl = mysqli_real_escape_string($conn, $staff_block);
        $where[] = "block_name='$bl'";
    }
}

$where_sql = implode(' AND ', $where);
$apps = mysqli_query($conn,
    "SELECT * FROM gate_pass_requests WHERE $where_sql ORDER BY created_at DESC LIMIT 500");

// Count per status for tabs
$counts = [];
foreach (['Pending','Approved','Rejected','All'] as $s) {
    $w2 = ["DATE(created_at) BETWEEN '$start_date' AND '$end_date'"];
    if (!$is_admin) {
        if ($staff_hostel) $w2[] = "hostel_type='" . mysqli_real_escape_string($conn,$staff_hostel) . "'";
        if ($staff_block)  $w2[] = "block_name='"  . mysqli_real_escape_string($conn,$staff_block)  . "'";
    }
    if ($s !== 'All') $w2[] = "status='$s'";
    $cr = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) as c FROM gate_pass_requests WHERE " . implode(' AND ',$w2)));
    $counts[$s] = $cr['c'] ?? 0;
}
// ── Approved date folders from filesystem ──
$approved_folders = [];
$approved_base    = 'uploads/application/approved/';
if ($status_filter === 'Approved' && is_dir($approved_base)) {
    $items = array_diff(scandir($approved_base), ['.','..']);
    foreach ($items as $item) {
        if (is_dir($approved_base . $item) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $item)) {
            $files = array_diff(scandir($approved_base . $item), ['.','..']);
            $cnt   = count(array_filter($files, fn($f) => is_file($approved_base . $item . '/' . $f)));
            $approved_folders[$item] = $cnt;
        }
    }
    krsort($approved_folders); // newest first
}

// Selected approved date folder
$approved_date = $_GET['approved_date'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('apps_page_title') ?></title>
    <?php include 'session-monitor-header.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="toast.css">
    <script src="toast.js"></script>
    <style>
    /* Design tokens (--ms-*, --page-*) and dark mode overrides are
       defined globally in navbar.php + dark-overrides.css.
       No need to redefine them per page. */

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--page-bg); }
        .main-content { margin-left: 250px; padding: 24px; }

        /* ── Page header ── */
        .page-header {
            background: linear-gradient(135deg,#166534,#15803d);
            color: white; padding: 24px 28px; border-radius: 12px;
            margin-bottom: 20px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .page-header h2 { font-size: 20px; font-weight: 700; }
        .page-header p  { font-size: 13px; opacity: .85; margin-top: 4px; }

        /* ── Status tabs ── */
        .status-tabs { display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; }
        .tab-btn {
            padding: 8px 18px; border-radius: 20px; border: 2px solid var(--page-border);
            background: var(--page-container); font-size: 13px; font-weight: 600; cursor: pointer;
            transition: all .2s; color: var(--page-muted);
        }
        .tab-btn:hover  { border-color: var(--badge-green-fg); color: var(--badge-green-fg); }
        .tab-btn.active { background: #166534; color: white; border-color: var(--badge-green-fg); }
        .tab-btn .cnt   { background: rgba(255,255,255,.25); padding: 1px 7px; border-radius: 10px; margin-left: 6px; font-size: 11px; }
        .tab-btn:not(.active) .cnt { background: var(--page-bg); color: var(--page-muted); }

        /* ── Filters bar ── */
        .filters-bar {
            background: var(--page-container); border-radius: 10px; padding: 14px 18px;
            display: flex; gap: 12px; align-items: center; flex-wrap: wrap;
            margin-bottom: 16px; box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }
        .filters-bar input, .filters-bar select {
            padding: 8px 12px; border: 1.5px solid #e2e8f0; border-radius: 7px;
            font-size: 13px; outline: none; font-family: inherit;
        }
        .filters-bar input:focus, .filters-bar select:focus { border-color: var(--badge-green-fg); }
        .filters-bar input[type=text] { flex: 1; min-width: 200px; }
        .btn-filter {
            background: #166534; color: white; border: none; padding: 8px 18px;
            border-radius: 7px; font-weight: 600; font-size: 13px; cursor: pointer;
        }

        /* ── Table ── */
        .table-card {
            background: var(--page-container); border-radius: 12px; overflow: hidden;
            box-shadow: 0 1px 4px rgba(0,0,0,.07);
        }
        .table-info {
            padding: 12px 18px; font-size: 13px; color: var(--page-muted);
            border-bottom: 1px solid #f1f5f9;
        }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: #1e293b; color: white; padding: 12px 14px;
            font-size: 12px; font-weight: 600; letter-spacing: .05em;
            text-align: left; white-space: nowrap;
        }
        tbody tr { border-bottom: 1px solid #f1f5f9; transition: background .15s; }
        tbody tr:hover { background: var(--page-bg); }
        tbody td { padding: 11px 14px; font-size: 13px; color: var(--page-text); vertical-align: middle; }
        .no-records { text-align: center; padding: 60px 20px; color: var(--ms-muted); }
        .no-records i { font-size: 40px; display: block; margin-bottom: 12px; }

        /* ── Status badge ── */
        .badge {
            display: inline-block; padding: 3px 10px; border-radius: 20px;
            font-size: 11px; font-weight: 700; white-space: nowrap;
        }
        .badge-pending  { background: var(--badge-amber-bg); color: var(--badge-amber-fg); }
        .badge-approved { background: var(--badge-green-bg); color: var(--badge-green-fg); }
        .badge-rejected { background: #fee2e2; color: #dc2626; }

        /* ── Pass type badge ── */
        .pass-badge {
            display: inline-block; padding: 2px 8px; border-radius: 5px;
            font-size: 11px; font-weight: 700;
        }
        .pass-dp { background: #e0f2fe; color: #0369a1; }
        .pass-ex { background: #fce7f3; color: #be185d; }
        .pass-fv { background: #ede9fe; color: #7c3aed; }

        /* ── View button ── */
        .btn-view-app {
            background: #166534; color: white; border: none; padding: 6px 14px;
            border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;
            display: inline-flex; align-items: center; gap: 5px; transition: all .2s;
        }
        .btn-view-app:hover { background: #15803d; transform: translateY(-1px); }

        /* ── MODAL ── */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,.6); z-index: 9999;
            align-items: center; justify-content: center; padding: 16px;
        }
        .modal-overlay.open { display: flex; }
        .modal-box {
            background: var(--page-container); border-radius: 14px; width: 100%; max-width: 1150px;
            max-height: 92vh; overflow: hidden; display: flex; flex-direction: column;
            box-shadow: 0 24px 60px rgba(0,0,0,.3);
        }
        .modal-header {
            padding: 16px 22px; border-bottom: 1px solid #e2e8f0;
            display: flex; justify-content: space-between; align-items: center;
            background: var(--page-bg); flex-shrink: 0;
        }
        .modal-header h3 { font-size: 16px; font-weight: 700; color: var(--page-text); }
        .modal-close {
            background: #e2e8f0; border: none; width: 32px; height: 32px;
            border-radius: 50%; cursor: pointer; font-size: 18px; color: var(--page-muted);
            display: flex; align-items: center; justify-content: center;
        }
        .modal-body { display: flex; overflow: hidden; flex: 1; }

        /* Left — file preview */
        .modal-preview {
            flex: 1; background: #0f172a; display: flex; align-items: center;
            justify-content: center; min-height: 400px; position: relative;
        }
        .modal-preview img { max-width: 100%; max-height: 80vh; object-fit: contain; display: block; }
        .modal-preview iframe { width: 100%; height: 80vh; border: none; }
        .no-file-msg { color: var(--ms-muted); text-align: center; }
        .no-file-msg i { font-size: 48px; display: block; margin-bottom: 12px; }

        /* Right — details + actions */
        .modal-sidebar {
            width: 280px; padding: 20px; border-left: 1px solid #e2e8f0;
            overflow-y: auto; flex-shrink: 0; display: flex;
            flex-direction: column; gap: 14px;
        }
        .detail-row { display: flex; flex-direction: column; gap: 3px; }
        .detail-row .lbl { font-size: 10px; font-weight: 700; color: var(--ms-muted); text-transform: uppercase; letter-spacing: .08em; }
        .detail-row .val { font-size: 14px; color: var(--page-text); font-weight: 600; }
        .detail-section-title {
            font-size: 10px; font-weight: 800; color: var(--badge-green-fg);
            text-transform: uppercase; letter-spacing: .1em;
            padding: 4px 8px; background: var(--page-bg); border-radius: 5px;
            margin: 4px 0 2px;
        }
        .mono { font-family: monospace; }
        .divider { border: none; border-top: 1px solid #e2e8f0; margin: 4px 0; }

        /* Action buttons in modal */
        .modal-actions { display: flex; flex-direction: column; gap: 10px; margin-top: auto; }
        .btn-approve {
            background: #166534; color: white; border: none; padding: 12px;
            border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: all .2s;
        }
        .btn-approve:hover { background: #15803d; }
        .btn-reject {
            background: var(--page-container); color: #dc2626; border: 2px solid #dc2626; padding: 11px;
            border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: all .2s;
        }
        .btn-reject:hover { background: #fee2e2; }
        .reject-reason {
            display: none; width: 100%;
            padding: 8px 10px; border: 1.5px solid #e2e8f0; border-radius: 7px;
            font-family: inherit; font-size: 13px; resize: vertical; min-height: 70px;
            outline: none;
        }
        .reject-reason:focus { border-color: #dc2626; }
        .btn-reject-confirm {
            background: #dc2626; color: white; border: none; padding: 10px;
            border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer;
            display: none; align-items: center; justify-content: center; gap: 6px;
        }
        .btn-reject-cancel {
            background: var(--page-bg); color: var(--page-muted); border: none; padding: 8px;
            border-radius: 7px; font-size: 12px; cursor: pointer;
            display: none; font-weight: 600;
        }

        @media(max-width:768px) {
            .main-content { margin-left: 0; padding: 12px; }
            .modal-body { flex-direction: column; }
            .modal-sidebar { width: 100%; border-left: none; border-top: 1px solid #e2e8f0; }
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
<?php include 'sidebar.php'; ?>

<div class="main-content">

    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h2><i class="fas fa-file-alt"></i> <?= t('apps_header_title') ?></h2>
            <p><?= t('apps_header_sub') ?></p>
        </div>
    </div>

    <!-- Status Tabs -->
    <div class="status-tabs">
        <?php
        $tab_labels = [
            'Pending'  => t('apps_tab_pending'),
            'Approved' => t('apps_tab_approved'),
            'Rejected' => t('apps_tab_rejected'),
            'All'      => t('apps_tab_all'),
        ];
        foreach ($tab_labels as $s => $label):
            $active = ($status_filter === $s) ? 'active' : '';
            $icon   = match($s) {
                'Pending'  => 'clock',
                'Approved' => 'check-circle',
                'Rejected' => 'times-circle',
                default    => 'list'
            };
        ?>
        <a href="?status=<?= $s ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>&search=<?= urlencode($_GET['search'] ?? '') ?>"
           style="text-decoration:none;">
            <button class="tab-btn <?= $active ?>">
                <i class="fas fa-<?= $icon ?>"></i> <?= $label ?>
                <span class="cnt"><?= $counts[$s] ?></span>
            </button>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Filters -->
    <form method="GET" class="filters-bar">
        <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
        <input type="text" name="search" placeholder="<?= t('apps_filter_search') ?>"
               value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        <label style="font-size:12px; color:#64748b; white-space:nowrap;"><?= t('apps_filter_from') ?></label>
        <input type="date" name="start_date" value="<?= $start_date ?>">
        <label style="font-size:12px; color:#64748b; white-space:nowrap;"><?= t('apps_filter_to') ?></label>
        <input type="date" name="end_date" value="<?= $end_date ?>">
        <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> <?= t('apps_filter_btn') ?></button>
    </form>

    <!-- ── APPROVED: Folder view ── -->
    <?php if ($status_filter === 'Approved' && empty($approved_date)): ?>
    <div style="background:white; border-radius:12px; padding:20px; box-shadow:0 1px 4px rgba(0,0,0,.07);">
        <div style="font-size:13px; color:#64748b; margin-bottom:16px;">
            <i class="fas fa-folder-open" style="color:#166534;"></i>
            <?= t('apps_approved_org') ?>
        </div>
        <?php if (empty($approved_folders)): ?>
            <div style="text-align:center; padding:40px; color:#94a3b8;">
                <i class="fas fa-folder" style="font-size:40px; display:block; margin-bottom:12px;"></i>
                <p><?= t('apps_no_approved') ?></p>
            </div>
        <?php else: ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:12px;">
            <?php foreach ($approved_folders as $date => $cnt):
                $d_obj   = DateTime::createFromFormat('Y-m-d', $date);
                $d_label = $d_obj ? $d_obj->format('d M Y') : $date;
                $d_day   = $d_obj ? $d_obj->format('l') : '';
            ?>
            <a href="?status=Approved&approved_date=<?= urlencode($date) ?>"
               style="text-decoration:none; background:#f8fafc; border:2px solid #e2e8f0; border-radius:10px;
                      padding:16px 14px; text-align:center; transition:all .2s; display:block;">
                <i class="fas fa-folder" style="font-size:28px; color:#166534; display:block; margin-bottom:8px;"></i>
                <div style="font-size:13px; font-weight:700; color:#1e293b;"><?= $d_label ?></div>
                <div style="font-size:11px; color:#64748b; margin-top:2px;"><?= $d_day ?></div>
                <div style="margin-top:8px; background:#dcfce7; color:#166534; padding:2px 8px; border-radius:10px; font-size:11px; font-weight:700; display:inline-block;">
                    <?= $cnt ?> <?= $cnt != 1 ? t('apps_files') : t('apps_file') ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php elseif ($status_filter === 'Approved' && !empty($approved_date)): ?>
    <!-- ── APPROVED: Files inside selected date folder ── -->
    <div style="background:white; border-radius:12px; padding:20px; box-shadow:0 1px 4px rgba(0,0,0,.07);">
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
            <a href="?status=Approved" style="background:#f1f5f9; color:#475569; padding:6px 14px; border-radius:6px; text-decoration:none; font-size:13px; font-weight:600;">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <span style="font-size:15px; font-weight:700; color:#1e293b;">
                <i class="fas fa-folder-open" style="color:#166534;"></i>
                Approved — <?= date('d M Y', strtotime($approved_date)) ?>
            </span>
        </div>
        <?php
        $folder_path = $approved_base . $approved_date . '/';
        $files_in    = is_dir($folder_path) ? array_diff(scandir($folder_path), ['.','..']) : [];
        $files_in    = array_filter($files_in, fn($f) => is_file($folder_path . $f));
        ?>
        <?php if (empty($files_in)): ?>
            <div style="text-align:center; padding:40px; color:#94a3b8;">
                <i class="fas fa-file-slash" style="font-size:36px; display:block; margin-bottom:10px;"></i>
                <p><?= t('apps_no_files_folder') ?></p>
            </div>
        <?php else: ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:12px;">
            <?php foreach ($files_in as $fname):
                $fpath = $folder_path . $fname;
                $ext   = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
                $kb    = round(filesize($fpath) / 1024);
            ?>
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:14px; text-align:center;">
                <div style="font-size:32px; margin-bottom:8px;"><?= in_array($ext,['jpg','jpeg','png']) ? '🖼️' : '📄' ?></div>
                <div style="font-size:11px; font-weight:700; color:#1e293b; word-break:break-all; margin-bottom:4px;"><?= htmlspecialchars($fname) ?></div>
                <div style="font-size:10px; color:#94a3b8; margin-bottom:8px;"><?= $kb ?> KB</div>
                <a href="<?= htmlspecialchars($fpath) ?>" target="_blank"
                   style="background:#166534; color:white; padding:5px 12px; border-radius:6px; font-size:11px; text-decoration:none; font-weight:600;">
                    <i class="fas fa-eye"></i> View
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <?php else: ?>
    <!-- Table — Pending / Rejected / All -->
    <div class="table-card">
        <div class="table-info" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <span>
                <?= t('apps_showing') ?> <strong><?= mysqli_num_rows($apps) ?></strong> <?= t('apps_applications') ?>
                | <?= t('apps_th_status') ?>: <strong><?= $status_filter ?></strong>
                | <?= date('d M Y', strtotime($start_date)) ?> — <?= date('d M Y', strtotime($end_date)) ?>
            </span>
            <?php if ($is_admin && $status_filter === 'All'): ?>
            <!-- Bulk delete toolbar — sirf Admin + All tab -->
            <div id="bulk-toolbar" style="display:none; align-items:center; gap:8px;">
                <span id="bulk-count" style="font-size:12px; color:#64748b;"></span>
                <button onclick="doBulkDelete()"
                    style="background:#dc2626; color:white; border:none; padding:6px 14px;
                           border-radius:6px; font-size:12px; font-weight:700; cursor:pointer;">
                    <i class="fas fa-trash"></i> <?= t('apps_btn_delete_selected') ?>
                </button>
                <button onclick="clearSelection()"
                    style="background:#f1f5f9; color:#475569; border:none; padding:6px 12px;
                           border-radius:6px; font-size:12px; font-weight:600; cursor:pointer;">
                    <?= t('apps_btn_clear') ?>
                </button>
            </div>
            <?php endif; ?>
        </div>

        <?php if (mysqli_num_rows($apps) === 0): ?>
            <div class="no-records">
                <i class="fas fa-inbox"></i>
                <p><?= t('apps_no_records') ?></p>
            </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <?php if ($is_admin && $status_filter === 'All'): ?>
                    <th style="width:36px;">
                        <input type="checkbox" id="chk-all" onchange="toggleAll(this)"
                               style="width:15px; height:15px; accent-color:#fff; cursor:pointer;">
                    </th>
                    <?php endif; ?>
                    <th>#</th>
                    <th><?= t('apps_th_serial') ?></th>
                    <th><?= t('apps_th_name') ?></th>
                    <th><?= t('apps_th_roll') ?></th>
                    <th><?= t('apps_th_class') ?></th>
                    <th><?= t('apps_th_pass_type') ?></th>
                    <th><?= t('apps_th_submitted') ?></th>
                    <th><?= t('apps_th_status') ?></th>
                    <th><?= t('apps_th_action') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php $n = 1; while ($row = mysqli_fetch_assoc($apps)): ?>
                <tr>
                    <?php if ($is_admin && $status_filter === 'All'): ?>
                    <td>
                        <input type="checkbox" class="row-chk" value="<?= $row['id'] ?>"
                               onchange="updateBulkToolbar()"
                               style="width:15px; height:15px; accent-color:#166534; cursor:pointer;">
                    </td>
                    <?php endif; ?>
                    <td><?= $n++ ?></td>
                    <td style="font-family:monospace; font-weight:700; color:#166534;"><?= htmlspecialchars($row['request_serial'] ?? '-') ?></td>
                    <td style="font-weight:600;"><?= htmlspecialchars($row['student_name']) ?></td>
                    <td><?= htmlspecialchars($row['roll_no'] ?? '-') ?></td>
                    <td style="font-size:12px;"><?= htmlspecialchars($row['class_name'] ?? '-') ?></td>
                    <td>
                        <?php $pt = $row['pass_type'] ?? ''; ?>
                        <span class="pass-badge pass-<?= strtolower($pt) ?>"><?= $pt ?: '-' ?></span>
                    </td>
                    <td style="font-size:12px; color:#64748b;">
                        <?= date('d M Y', strtotime($row['created_at'])) ?><br>
                        <span style="color:#94a3b8;"><?= date('h:i A', strtotime($row['created_at'])) ?></span>
                    </td>
                    <td>
                        <?php $st = $row['status'] ?? 'Pending'; ?>
                        <span class="badge badge-<?= strtolower($st) ?>"><?= $st ?></span>
                    </td>
                    <td>
                        <button class="btn-view-app" onclick="openModal(<?= htmlspecialchars(json_encode($row), ENT_QUOTES) ?>)">
                            <i class="fas fa-eye"></i> <?= t('apps_btn_view') ?>
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; /* end else — Pending/Rejected/All table */ ?>
</div>

<!-- ═══════════════════════════════════
     APPLICATION PREVIEW MODAL
     ═══════════════════════════════════ -->
<div class="modal-overlay" id="appModal">
    <div class="modal-box">

        <div class="modal-header">
            <h3 id="modal-title"><i class="fas fa-file-alt"></i> <?= t('apps_modal_review') ?></h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>

        <div class="modal-body">
            <!-- File preview -->
            <div class="modal-preview" id="modal-preview-area">
                <div class="no-file-msg">
                    <i class="fas fa-file-slash"></i>
                    <p><?= t('apps_no_file') ?></p>
                </div>
            </div>

            <!-- Details + Actions -->
            <div class="modal-sidebar">

                <!-- Student Info Section -->
                <div class="detail-section-title"><?= t('apps_section_student') ?></div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_serial') ?></span>
                    <span class="val mono" id="md-serial">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_name') ?></span>
                    <span class="val" id="md-name">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_roll') ?></span>
                    <span class="val" id="md-roll">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_room') ?></span>
                    <span class="val" id="md-room">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_class') ?></span>
                    <span class="val" id="md-class">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_year') ?></span>
                    <span class="val" id="md-year">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_phone') ?></span>
                    <span class="val" id="md-phone">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_parent_contact') ?></span>
                    <span class="val" id="md-parent-phone">—</span>
                </div>
                <div class="detail-row" id="md-parent-name-row">
                    <span class="lbl"><?= t('apps_lbl_parent_incharge') ?></span>
                    <span class="val" id="md-parent-name">—</span>
                </div>

                <hr class="divider">

                <!-- Pass Info Section -->
                <div class="detail-section-title"><?= t('apps_section_pass') ?></div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_pass_type') ?></span>
                    <span class="val" id="md-pass">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_hostel_block') ?></span>
                    <span class="val" id="md-hostel">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_district') ?></span>
                    <span class="val" id="md-district">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_reason') ?></span>
                    <span class="val" id="md-reason" style="font-size:12px; font-weight:400; line-height:1.4;">—</span>
                </div>
                <div class="detail-row" id="md-return-date-row">
                    <span class="lbl"><?= t('apps_lbl_return_date') ?></span>
                    <span class="val" id="md-return-date">—</span>
                </div>
                <div class="detail-row" id="md-return-time-row">
                    <span class="lbl"><?= t('apps_lbl_return_time') ?></span>
                    <span class="val" id="md-return-time">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_teacher') ?></span>
                    <span class="val" id="md-teacher">—</span>
                </div>

                <hr class="divider">

                <!-- Status Section -->
                <div class="detail-section-title"><?= t('apps_section_status') ?></div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_submitted') ?></span>
                    <span class="val" id="md-date" style="font-size:12px;">—</span>
                </div>
                <div class="detail-row">
                    <span class="lbl"><?= t('apps_lbl_status') ?></span>
                    <span id="md-status">—</span>
                </div>
                <div class="detail-row" id="md-approved-by-row" style="display:none;">
                    <span class="lbl"><?= t('apps_lbl_approved_by') ?></span>
                    <span class="val" id="md-approved-by">—</span>
                </div>
                <div class="detail-row" id="md-rejection-row" style="display:none;">
                    <span class="lbl"><?= t('apps_lbl_rejection') ?></span>
                    <span class="val" id="md-rejection" style="font-size:12px; color:#dc2626;">—</span>
                </div>

                <hr class="divider">

                <!-- Action buttons — only for Pending -->
                <div class="modal-actions" id="modal-action-btns">
                    <button class="btn-approve" id="btn-approve-main" onclick="doApprove()">
                        <i class="fas fa-check-circle"></i> <?= t('apps_btn_approve') ?>
                    </button>
                    <button class="btn-reject" id="btn-reject-main" onclick="showRejectBox()">
                        <i class="fas fa-times-circle"></i> <?= t('apps_btn_reject') ?>
                    </button>
                    <textarea class="reject-reason" id="reject-reason-box"
                              placeholder="<?= t('apps_reject_placeholder') ?>"></textarea>
                    <button class="btn-reject-confirm" id="btn-reject-confirm"
                            onclick="doReject()" style="display:flex;">
                        <i class="fas fa-trash-alt"></i> <?= t('apps_btn_confirm_reject') ?>
                    </button>
                    <button class="btn-reject-cancel" id="btn-reject-cancel"
                            onclick="hideRejectBox()" style="display:block;">
                        <?= t('apps_btn_cancel') ?>
                    </button>
                </div>

                <?php if ($is_admin): ?>
                <!-- Admin-only delete button — shown for ALL statuses -->
                <div id="admin-delete-btn" style="margin-top:8px; display:none;">
                    <button onclick="doDelete()"
                        style="width:100%; background:white; color:#94a3b8; border:1.5px dashed #e2e8f0;
                               padding:8px; border-radius:8px; font-size:12px; font-weight:600;
                               cursor:pointer; transition:all .2s;"
                        onmouseover="this.style.borderColor='#dc2626';this.style.color='#dc2626';"
                        onmouseout="this.style.borderColor='#e2e8f0';this.style.color='#94a3b8';">
                        <i class="fas fa-trash"></i> <?= t('apps_btn_delete') ?>
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div id="toast-container"></div>

<script>
var currentId = null;

// PHP translations passed to JS
var lang = {
    approving:       <?= json_encode(t('apps_approving')) ?>,
    rejecting:       <?= json_encode(t('apps_rejecting')) ?>,
    toastApproved:   <?= json_encode(t('apps_toast_approved')) ?>,
    toastRejected:   <?= json_encode(t('apps_toast_rejected')) ?>,
    justNow:         <?= json_encode(t('apps_just_now')) ?>,
    noFile:          <?= json_encode(t('apps_no_file')) ?>,
    deleted:         <?= json_encode(t('apps_deleted')) ?>,
    selected:        <?= json_encode(t('apps_selected')) ?>,
    modalReview:     <?= json_encode(t('apps_modal_review')) ?>,
    approveBtn:      <?= json_encode('<i class="fas fa-check-circle"></i> ' . t('apps_btn_approve')) ?>,
    bulkDeleteConfirm: <?= json_encode("⚠️ " . t('apps_btn_delete_selected') . "?\n\nThis CANNOT be undone!") ?>,
    deleteConfirm:   <?= json_encode("⚠️ " . t('apps_btn_delete') . "?\n\nThis CANNOT be undone!") ?>,
};

// helper — format date
function fmtDate(d) { if(!d||d==='0000-00-00') return '—'; var x=new Date(d); return isNaN(x)?d:x.toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'}); }
function fmtTime(t) { if(!t) return '—'; return t.substring(0,5); }
function setText(id,v){ var e=document.getElementById(id); if(e) e.textContent=v||'—'; }

function openModal(row) {
    currentId = row.id;

    // ── Student Info ──
    setText('md-serial',  row.request_serial);
    setText('md-name',    row.student_name);
    setText('md-roll',    row.roll_no);
    setText('md-room',    row.room_no);
    setText('md-class',   row.class_name);
    setText('md-year',    row.academic_year);
    setText('md-phone',   row.phone_no);
    setText('md-parent-phone', row.parent_contact);
    setText('md-parent-name',  row.parent_incharge_name);

    // ── Pass Details ──
    setText('md-pass',     row.pass_type);
    setText('md-hostel',   (row.hostel_type||'') + ' — ' + (row.block_name||''));
    setText('md-district', row.district);
    setText('md-reason',   row.reason);
    setText('md-return-date', fmtDate(row.expected_return_date));
    setText('md-return-time', fmtTime(row.expected_return_time || row.return_time));
    setText('md-teacher',  row.approved_teacher);

    // ── Status ──
    var d = new Date(row.created_at);
    setText('md-date', d.toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'}) + ' ' + d.toLocaleTimeString('en-IN',{hour:'2-digit',minute:'2-digit'}));

    var st = row.status || 'Pending';
    document.getElementById('md-status').innerHTML = '<span class="badge badge-'+st.toLowerCase()+'">'+st+'</span>';

    // Approved/Rejected by
    var abRow = document.getElementById('md-approved-by-row');
    var rjRow = document.getElementById('md-rejection-row');
    if (row.approved_by) {
        setText('md-approved-by', row.approved_by + (row.approved_at ? ' · '+fmtDate(row.approved_at) : ''));
        abRow.style.display = 'flex';
    } else { abRow.style.display = 'none'; }

    if (st === 'Rejected' && row.rejection_reason) {
        setText('md-rejection', row.rejection_reason);
        rjRow.style.display = 'flex';
    } else { rjRow.style.display = 'none'; }

    // Modal title
    document.getElementById('modal-title').innerHTML = '<i class="fas fa-file-alt"></i> ' + (row.student_name||lang.modalReview) + ' <span style="font-size:12px;font-weight:400;color:#64748b;">'+( row.request_serial||'')+'</span>';

    // Show/hide action buttons — only Pending
    document.getElementById('modal-action-btns').style.display = (st==='Pending') ? 'flex' : 'none';
    hideRejectBox();

    // Admin delete button — always visible for admin, all statuses
    var delBtn = document.getElementById('admin-delete-btn');
    if (delBtn) delBtn.style.display = 'block';

    // File preview
    var preview = document.getElementById('modal-preview-area');
    if (row.application_file) {
        var ext = row.application_file.split('.').pop().toLowerCase();
        if (['jpg','jpeg','png','gif','webp'].includes(ext)) {
            preview.innerHTML = '<img src="'+row.application_file+'" alt="Application">';
        } else if (ext==='pdf') {
            preview.innerHTML = '<iframe src="'+row.application_file+'"></iframe>';
        } else {
            preview.innerHTML = '<div class="no-file-msg"><i class="fas fa-file"></i><p>'+row.application_file+'</p></div>';
        }
    } else {
        preview.innerHTML = '<div class="no-file-msg"><i class="fas fa-file-slash"></i><p>'+lang.noFile+'</p></div>';
    }

    document.getElementById('appModal').classList.add('open');
}

function closeModal() {
    document.getElementById('appModal').classList.remove('open');
    currentId = null;
}

// Close on overlay click
document.getElementById('appModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// ── Reject box toggle ──
function showRejectBox() {
    document.getElementById('reject-reason-box').style.display  = 'block';
    document.getElementById('btn-reject-confirm').style.display = 'flex';
    document.getElementById('btn-reject-cancel').style.display  = 'block';
    document.getElementById('btn-reject-main').style.display    = 'none';
}
function hideRejectBox() {
    document.getElementById('reject-reason-box').style.display  = 'none';
    document.getElementById('btn-reject-confirm').style.display = 'none';
    document.getElementById('btn-reject-cancel').style.display  = 'none';
    document.getElementById('btn-reject-main').style.display    = 'flex';
    document.getElementById('reject-reason-box').value = '';
}

// ── Approve ──
function doApprove() {
    if (!currentId) return;
    var btn = document.getElementById('btn-approve-main');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + lang.approving;

    fetch('view-applications.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'ajax_action=approve&id=' + currentId
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            showToast(lang.toastApproved, 'success');
            // Update modal status in-place — no reload needed
            document.getElementById('md-status').innerHTML = '<span class="badge badge-approved">Approved</span>';
            document.getElementById('md-approved-by-row').style.display = 'flex';
            setText('md-approved-by', res.approved_by + ' · ' + lang.justNow);
            document.getElementById('modal-action-btns').style.display = 'none';
            // Update table row badge too — reload after short delay
            setTimeout(() => window.location.reload(), 1500);
        } else {
            showToast(res.msg || 'Error!', 'error');
            btn.disabled = false;
            btn.innerHTML = lang.approveBtn;
        }
    });
}

// ── Bulk Select ──
function toggleAll(chk) {
    document.querySelectorAll('.row-chk').forEach(c => c.checked = chk.checked);
    updateBulkToolbar();
}
function updateBulkToolbar() {
    var checked = document.querySelectorAll('.row-chk:checked');
    var toolbar  = document.getElementById('bulk-toolbar');
    var countEl  = document.getElementById('bulk-count');
    if (!toolbar) return;
    if (checked.length > 0) {
        toolbar.style.display = 'flex';
        countEl.textContent   = checked.length + ' ' + lang.selected;
    } else {
        toolbar.style.display = 'none';
    }
    // Sync select-all checkbox
    var all = document.querySelectorAll('.row-chk');
    var chkAll = document.getElementById('chk-all');
    if (chkAll) chkAll.checked = all.length > 0 && checked.length === all.length;
}
function clearSelection() {
    document.querySelectorAll('.row-chk').forEach(c => c.checked = false);
    var ca = document.getElementById('chk-all');
    if (ca) ca.checked = false;
    updateBulkToolbar();
}
function doBulkDelete() {
    var checked = document.querySelectorAll('.row-chk:checked');
    if (!checked.length) return;
    if (!confirm(lang.bulkDeleteConfirm)) return;

    var ids = Array.from(checked).map(c => c.value);
    fetch('view-applications.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'ajax_action=bulk_delete&ids=' + encodeURIComponent(JSON.stringify(ids))
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            showToast(res.msg, 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast(res.msg || 'Error!', 'error');
        }
    });
}

// ── Delete (Admin only) ──
function doDelete() {
    if (!currentId) return;
    if (!confirm(lang.deleteConfirm)) return;

    fetch('view-applications.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'ajax_action=delete&id=' + currentId
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            showToast(lang.deleted, 'success');
            setTimeout(() => { closeModal(); window.location.reload(); }, 1000);
        } else {
            showToast(res.msg || 'Error!', 'error');
        }
    });
}

// ── Reject ──
function doReject() {
    if (!currentId) return;
    var reason = document.getElementById('reject-reason-box').value.trim();
    document.getElementById('btn-reject-confirm').disabled = true;
    document.getElementById('btn-reject-confirm').innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + lang.rejecting;

    fetch('view-applications.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'ajax_action=reject&id=' + currentId + '&reason=' + encodeURIComponent(reason)
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            showToast(lang.toastRejected, 'success');
            setTimeout(() => window.location.reload(), 1200);
        } else {
            showToast(res.msg || 'Error!', 'error');
        }
    });
}
</script>

<?php include 'staff-footer.php'; ?>
</body>
</html>

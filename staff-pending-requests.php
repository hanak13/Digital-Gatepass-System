<?php
// ─────────────────────────────────────────────
// staff-pending-requests.php
// Step 5: Staff sees all pending requests
// Requires staff login (staff_user session)
// ─────────────────────────────────────────────
session_start();
require_once 'db_connect.php';

// Staff auth check
if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}

// ══════════════════════════════════════════════
// AUTO-DELETE: 24h se purani Pending requests
// Yeh page load hote hi chalega — cron ka wait nahi
// ══════════════════════════════════════════════
$cutoff = date('Y-m-d H:i:s', strtotime('-24 hours'));

// Step 1: File paths lo pehle (taaki disk se bhi delete ho sake)
$old_files_result = mysqli_query($conn,
    "SELECT id, request_serial, student_name, application_file 
     FROM gate_pass_requests 
     WHERE status = 'Pending' AND created_at < '$cutoff'"
);

if ($old_files_result && mysqli_num_rows($old_files_result) > 0) {
    $ids_to_delete = [];

    while ($old = mysqli_fetch_assoc($old_files_result)) {
        $ids_to_delete[] = (int)$old['id'];

        // Uploaded file bhi disk se hatao (agar hai toh)
        if (!empty($old['application_file']) && file_exists($old['application_file'])) {
            @unlink($old['application_file']);
        }

        // Activity log mein entry
        $serial  = mysqli_real_escape_string($conn, $old['request_serial']);
        $name    = mysqli_real_escape_string($conn, $old['student_name']);
        $ip      = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        mysqli_query($conn,
            "INSERT INTO activity_logs (user, action, ip_address) 
             VALUES ('System', 'Auto-deleted expired request: $serial - $name', '$ip')"
        );
    }

    // Step 2: DELETE from DB (single shot using IN clause)
    if (!empty($ids_to_delete)) {
        $ids_str = implode(',', $ids_to_delete);
        mysqli_query($conn, "DELETE FROM gate_pass_requests WHERE id IN ($ids_str)");
    }
}
// ══════════════════════════════════════════════

$staff_user  = $_SESSION['staff_user'];
// ✅ FIX: login.php sets $_SESSION['role'], not 'staff_role'
$staff_role  = $_SESSION['role'] ?? 'Staff';

// ── Staff ke hostel & block session se lo ──
$sess_hostel = $_SESSION['hostel_type'] ?? null; // e.g. "Girls Hostel"
$sess_block  = $_SESSION['block_name']  ?? null; // e.g. "Block A"
$is_admin    = ($staff_role === 'Admin');          // Admin = sab dikhega

// ── Filters from GET params ──
$filter_type   = $_GET['type']   ?? '';   // DP, EX, FV
$filter_hostel = $_GET['hostel'] ?? '';   // Boys Hostel, Girls Hostel
$filter_search = trim($_GET['q'] ?? '');  // name/roll search
$page          = max(1, intval($_GET['page'] ?? 1));
$per_page      = 20;
$offset        = ($page - 1) * $per_page;

// ── Build WHERE clause ──
$where  = "WHERE status = 'Pending'";
$params = [];
$types  = '';

// ✅ AUTO-FILTER: Staff sirf apne hostel+block ke requests dekhe
// Admin ka hostel/block NULL hota hai — usse sab dikhega
if (!$is_admin && !empty($sess_hostel) && !empty($sess_block)) {
    $where   .= " AND hostel_type = ? AND block_name = ?";
    $params[] = $sess_hostel;
    $params[] = $sess_block;
    $types   .= 'ss';
}

if (!empty($filter_type)) {
    $where   .= " AND pass_type = ?";
    $params[] = $filter_type;
    $types   .= 's';
}
// ⚠️ Admin hi hostel manually filter kar sakta hai, staff ko already auto-filter ho gaya
if ($is_admin && !empty($filter_hostel)) {
    $where   .= " AND hostel_type = ?";
    $params[] = $filter_hostel;
    $types   .= 's';
}
if (!empty($filter_search)) {
    $where   .= " AND (student_name LIKE ? OR roll_no LIKE ? OR request_serial LIKE ?)";
    $search_val = '%' . $filter_search . '%';
    $params[]   = $search_val;
    $params[]   = $search_val;
    $params[]   = $search_val;
    $types     .= 'sss';
}

// ── Count total for pagination ──
$count_sql  = "SELECT COUNT(*) as total FROM gate_pass_requests $where";
$count_stmt = mysqli_prepare($conn, $count_sql);
if (!empty($types)) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}
mysqli_stmt_execute($count_stmt);
$total_rows = mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt))['total'];
$total_pages = ceil($total_rows / $per_page);
mysqli_stmt_close($count_stmt);

// ── Fetch pending requests ──
$sql = "SELECT id, request_serial, student_name, roll_no, class_name, hostel_type, 
               block_name, pass_type, district, reason, created_at
        FROM gate_pass_requests 
        $where
        ORDER BY created_at ASC
        LIMIT ? OFFSET ?";

$params[] = $per_page;
$params[] = $offset;
$types   .= 'ii';

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$requests = mysqli_stmt_get_result($stmt);

// Pass type labels & colors
$pass_meta = [
    'DP' => ['label' => t('pending_pass_day'),      'color' => '#1e7e45', 'bg' => '#e8f5ee'],
    'EX' => ['label' => t('pending_pass_extended'),  'color' => '#8b4000', 'bg' => '#fff3e0'],
    'FV' => ['label' => t('pending_pass_family'),    'color' => '#1a3a7a', 'bg' => '#e8eeff'],
];

$success_msg = $_SESSION['success'] ?? '';
$error_msg   = $_SESSION['error']   ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('pending_page_title') ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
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

:root {
    --bg: #f0ede8; --card: #fff; --primary: #1a3a2a;
    --accent: #c8a96e; --text: #2c2c2c; --muted: #7a7a7a;
    --border: #e0dbd0;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); }

/* ── Top nav ── */
.topbar {
    background: var(--primary);
    color: #fff;
    padding: .9rem 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: .5rem;
}
.topbar h1 { font-size: 1.05rem; font-weight: 600; letter-spacing: .04em; }
.topbar .staff-info { font-size: .82rem; opacity: .75; }
.topbar a { color: #c8a96e; font-size: .82rem; text-decoration: none; }

/* ── Page content ── */
.page { max-width: 1200px; margin: 0 auto; padding: 1.5rem; }

/* ── Stats row ── */
.stats { display: flex; gap: .8rem; flex-wrap: wrap; margin-bottom: 1.2rem; }
.stat-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: .8rem 1.2rem;
    min-width: 120px;
    text-align: center;
}
.stat-card .num { font-size: 1.6rem; font-weight: 700; color: var(--primary); }
.stat-card .lbl { font-size: .75rem; color: var(--muted); margin-top: .2rem; }

/* ── Filters bar ── */
.filters {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 1rem 1.2rem;
    display: flex;
    gap: .8rem;
    flex-wrap: wrap;
    align-items: flex-end;
    margin-bottom: 1.2rem;
}
.filter-group { display: flex; flex-direction: column; gap: .3rem; }
.filter-group label { font-size: .75rem; color: var(--muted); font-weight: 500; }
select, input[type=text] {
    padding: .45rem .75rem;
    border: 1.5px solid var(--border);
    border-radius: 6px;
    font-family: inherit;
    font-size: .88rem;
    background: #fafaf8;
    outline: none;
}
select:focus, input:focus { border-color: var(--primary); }
.btn-filter {
    padding: .5rem 1.1rem;
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: 6px;
    font-family: inherit;
    font-size: .88rem;
    font-weight: 600;
    cursor: pointer;
    align-self: flex-end;
}
.btn-clear {
    padding: .5rem .9rem;
    background: #fff;
    color: var(--muted);
    border: 1.5px solid var(--border);
    border-radius: 6px;
    font-family: inherit;
    font-size: .85rem;
    cursor: pointer;
    align-self: flex-end;
    text-decoration: none;
    display: inline-block;
}

/* ── Alert messages ── */
.alert {
    border-radius: 8px;
    padding: .8rem 1rem;
    margin-bottom: 1rem;
    font-size: .88rem;
    font-weight: 500;
}
.alert-success { background: #e8f5ee; border: 1px solid #b2d8bf; color: #1e7e45; }
.alert-error   { background: #fdf0ef; border: 1px solid #e8b4b0; color: #c0392b; }

/* ── Table ── */
.table-wrap {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 10px;
    overflow: hidden;
    overflow-x: auto;
}
table { width: 100%; border-collapse: collapse; font-size: .88rem; }
thead tr { background: var(--primary); color: #fff; }
thead th { padding: .8rem 1rem; text-align: left; font-weight: 500; white-space: nowrap; }
tbody tr:hover { background: #fafaf8; }
tbody td { padding: .75rem 1rem; border-bottom: 1px solid var(--border); vertical-align: middle; }
tbody tr:last-child td { border-bottom: none; }

/* ── Pass type badge ── */
.pass-badge {
    display: inline-block;
    font-size: .75rem;
    font-weight: 700;
    padding: .2rem .65rem;
    border-radius: 12px;
    letter-spacing: .04em;
}

/* ── Time indicator: older requests highlight ── */
.time-old { color: #c0392b; font-weight: 600; }

/* ── Action button ── */
.btn-approve {
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: .4rem .9rem;
    font-size: .82rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    transition: background .2s;
    white-space: nowrap;
}
.btn-approve:hover { background: #254d38; }

/* ── Empty state ── */
.empty {
    text-align: center;
    padding: 3rem;
    color: var(--muted);
}
.empty .icon { font-size: 3rem; margin-bottom: .8rem; }

/* ── Pagination ── */
.pagination {
    display: flex;
    gap: .4rem;
    justify-content: center;
    margin-top: 1.2rem;
    flex-wrap: wrap;
}
.page-btn {
    padding: .4rem .8rem;
    border: 1.5px solid var(--border);
    border-radius: 6px;
    background: #fff;
    color: var(--text);
    text-decoration: none;
    font-size: .85rem;
    transition: all .2s;
}
.page-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }
.page-btn:hover:not(.active) { background: #f0ede8; }
</style>
</head>
<body>

<!-- Top Nav -->
<div class="topbar">
    <h1>🏫 <?= t('pending_topbar_title') ?></h1>
    <div>
        <span class="staff-info"><?= t('pending_logged_in') ?> <?= htmlspecialchars($staff_user) ?></span>
        &nbsp;|&nbsp;
        <a href="admin-dashboard.php"><?= t('pending_link_dashboard') ?></a>
        &nbsp;|&nbsp;
        <a href="logout.php"><?= t('pending_link_logout') ?></a>
    </div>
</div>

<div class="page">

    <?php if ($success_msg): ?>
        <div class="alert alert-success">✅ <?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <?php if (!$is_admin && $sess_hostel && $sess_block): ?>
    <!-- ✅ Staff ko dikhao ki wo kis hostel+block ke requests dekh raha hai -->
    <div style="background:#e8f4fd;border-left:4px solid #1a7fc1;padding:10px 16px;border-radius:6px;margin-bottom:16px;font-size:14px;color:#1a3a5c;">
        🏠 <strong><?= t('pending_showing_for') ?></strong>
        <?= htmlspecialchars($sess_hostel) ?> — <?= htmlspecialchars($sess_block) ?>
        &nbsp;|&nbsp; <em><?= t('pending_other_hidden') ?></em>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats">
        <div class="stat-card">
            <div class="num"><?= $total_rows ?></div>
            <div class="lbl"><?= t('pending_lbl_pending') ?></div>
        </div>
        <?php
        // Count by type
        $type_counts = [];
        $tc_res = mysqli_query($conn, "SELECT pass_type, COUNT(*) as cnt FROM gate_pass_requests WHERE status='Pending' GROUP BY pass_type");
        while ($tc = mysqli_fetch_assoc($tc_res)) {
            $type_counts[$tc['pass_type']] = $tc['cnt'];
        }
        foreach (['DP' => t('pending_filter_day_pass'), 'EX' => t('pending_filter_extended')] as $t_key => $tl):
        ?>
        <div class="stat-card">
            <div class="num"><?= $type_counts[$t_key] ?? 0 ?></div>
            <div class="lbl"><?= $tl ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Filters -->
    <form method="GET" action="">
        <div class="filters">
            <div class="filter-group">
                <label><?= t('pending_filter_pass_type') ?></label>
                <select name="type">
                    <option value=""><?= t('pending_filter_all_types') ?></option>
                    <option value="DP" <?= $filter_type == 'DP' ? 'selected' : '' ?>><?= t('pending_filter_day_pass') ?></option>
                    <option value="EX" <?= $filter_type == 'EX' ? 'selected' : '' ?>><?= t('pending_filter_extended') ?></option>
                </select>
            </div>
            <?php if ($is_admin): ?>
            <div class="filter-group">
                <label><?= t('pending_filter_hostel') ?></label>
                <select name="hostel">
                    <option value=""><?= t('pending_filter_all_hostels') ?></option>
                    <option value="Boys Hostel"  <?= $filter_hostel == 'Boys Hostel'  ? 'selected' : '' ?>><?= t('pending_filter_boys') ?></option>
                    <option value="Girls Hostel" <?= $filter_hostel == 'Girls Hostel' ? 'selected' : '' ?>><?= t('pending_filter_girls') ?></option>
                </select>
            </div>
            <?php endif; ?>
            <div class="filter-group">
                <label><?= t('pending_filter_search_label') ?></label>
                <input type="text" name="q" value="<?= htmlspecialchars($filter_search) ?>" placeholder="<?= htmlspecialchars(t('pending_filter_search_placeholder')) ?>" style="min-width:200px">
            </div>
            <button type="submit" class="btn-filter"><?= t('pending_btn_search') ?></button>
            <a href="staff-pending-requests.php" class="btn-clear"><?= t('pending_btn_clear') ?></a>
        </div>
    </form>

    <!-- Table -->
    <div class="table-wrap">
        <?php if (mysqli_num_rows($requests) == 0): ?>
            <div class="empty">
                <div class="icon">🎉</div>
                <p><?= ($filter_type || $filter_hostel || $filter_search) ? t('pending_empty_with_filter') : t('pending_empty_no_filter') ?></p>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= t('pending_th_request_no') ?></th>
                    <th><?= t('pending_th_student') ?></th>
                    <th><?= t('pending_th_roll') ?></th>
                    <th><?= t('pending_th_hostel') ?></th>
                    <th><?= t('pending_th_pass_type') ?></th>
                    <th><?= t('pending_th_going_to') ?></th>
                    <th><?= t('pending_th_submitted') ?></th>
                    <th><?= t('pending_th_action') ?></th>
                </tr>
            </thead>
            <tbody>
            <?php
            $row_num = $offset + 1;
            while ($req = mysqli_fetch_assoc($requests)):
                $meta = $pass_meta[$req['pass_type']] ?? ['label'=>$req['pass_type'], 'color'=>'#555', 'bg'=>'#eee'];

                // Hours elapsed since request was submitted
                $submitted_ago = (time() - strtotime($req['created_at'])) / 3600;
                $time_class    = $submitted_ago > 2 ? 'time-old' : '';
                $time_display  = date('d M, h:i A', strtotime($req['created_at']));
            ?>
                <tr>
                    <td><?= $row_num++ ?></td>
                    <td><strong><?= htmlspecialchars($req['request_serial']) ?></strong></td>
                    <td><?= htmlspecialchars(strtoupper($req['student_name'])) ?></td>
                    <td><?= htmlspecialchars($req['roll_no']) ?></td>
                    <td>
                        <?= htmlspecialchars($req['hostel_type']) ?><br>
                        <small style="color:var(--muted)"><?= htmlspecialchars($req['block_name']) ?></small>
                    </td>
                    <td>
                        <span class="pass-badge"
                            style="background:<?= $meta['bg'] ?>;color:<?= $meta['color'] ?>">
                            <?= $meta['label'] ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($req['district']) ?></td>
                    <td class="<?= $time_class ?>"><?= $time_display ?></td>
                    <td>
                        <!-- Approve button → approve-request.php which redirects to form -->
                        <a href="approve-request.php?id=<?= $req['id'] ?>" class="btn-approve">
                            <?= t('pending_btn_approve') ?>
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($p = 1; $p <= $total_pages; $p++):
            $query_str = http_build_query(array_filter([
                'type'   => $filter_type,
                'hostel' => $filter_hostel,
                'q'      => $filter_search,
                'page'   => $p,
            ]));
        ?>
            <a href="?<?= $query_str ?>" class="page-btn <?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

</div><!-- .page -->

</body>
</html>

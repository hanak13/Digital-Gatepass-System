<?php
// ─────────────────────────────────────────────
// form-approve-request.php
// Step 6: Staff sees auto-filled student data,
// sets out time, saves → actual gate pass created
// Serial format: ABDP26020001 (Block+Hostel+Type+YYMMXXXX)
// ─────────────────────────────────────────────
session_start();
require_once 'db_connect.php';

// Staff auth check
if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}

// ── Get request_id from URL (set by approve-request.php) ──
$request_id = intval($_GET['request_id'] ?? 0);
if (!$request_id) {
    header("Location: staff-pending-requests.php");
    exit();
}

// ── Load request from DB ──
$stmt = mysqli_prepare($conn, "SELECT * FROM gate_pass_requests WHERE id = ? AND status = 'Pending'");
mysqli_stmt_bind_param($stmt, "i", $request_id);
mysqli_stmt_execute($stmt);
$r = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$r) {
    $_SESSION['error'] = "Request not found or already processed.";
    header("Location: staff-pending-requests.php");
    exit();
}

// ── Handle form submission (POST = staff saving the approval) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error'] = "Security token error. Try again.";
        header("Location: staff-pending-requests.php");
        exit();
    }

    $action = $_POST['action'] ?? '';  // 'approve' or 'reject'

    if ($action === 'reject') {
        // ── REJECT flow ──
        $rejection_reason = trim($_POST['rejection_reason'] ?? 'No reason given');
        $staff_user       = $_SESSION['staff_user'];

        $stmt = mysqli_prepare($conn,
            "UPDATE gate_pass_requests 
             SET status='Rejected', approved_by=?, approved_at=NOW(), rejection_reason=?
             WHERE id=?"
        );
        mysqli_stmt_bind_param($stmt, "ssi", $staff_user, $rejection_reason, $request_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $_SESSION['success'] = "Request {$r['request_serial']} rejected.";
        header("Location: staff-pending-requests.php");
        exit();
    }

    // ── APPROVE flow ──
    // Collect staff inputs
    $out_date      = $_POST['out_date'];
    $out_time      = $_POST['out_time'];
    $return_date   = !empty($_POST['expected_return_date']) ? $_POST['expected_return_date'] : null;
    $return_time   = !empty($_POST['expected_return_time']) ? $_POST['expected_return_time'] : null;
    $teacher_name  = trim($_POST['teacher_name']);
    $supervisor    = trim($_POST['supervisor_name']);
    $staff_user    = $_SESSION['staff_user'];

    // Generate actual gatepass serial: Block+Hostel+PassType+YYMMXXXX
    // e.g. ABDP26020001
    $gatepass_serial = getNextSerial($conn, $r['pass_type'], $r['block_name'], $r['hostel_type']);

    // ── Insert into extended_logs (actual gate pass record) ──
    $sql = "INSERT INTO extended_logs 
            (serial_no, student_name, roll_no, room_no, class_name, academic_year,
             block_name, hostel_type, out_date, out_time, district, phone_no,
             parent_name, parent_phone, expected_return_date, reason,
             teacher_name, application_file, supervisor_name, pass_type, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Out')";

    // ⚠️ PHP bind_param does not accept expressions (ternary) directly — store in variable first
    $parent_name_val  = !empty($r['parent_name']) ? $r['parent_name'] : ($r['parent_incharge_name'] ?? '');
    $parent_phone_val = $r['parent_contact'] ?? '';  // parent_contact = phone number

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssssssssssssssssssss",
        $gatepass_serial,
        $r['student_name'],
        $r['roll_no'],
        $r['room_no'],
        $r['class_name'],
        $r['academic_year'],
        $r['block_name'],
        $r['hostel_type'],
        $out_date,
        $out_time,
        $r['district'],
        $r['phone_no'],
        $parent_name_val,   // parent_name column
        $parent_phone_val,  // parent_phone column
        $return_date,
        $r['reason'],
        $teacher_name,
        $r['application_file'],
        $supervisor,
        $r['pass_type']
    );

    if (!mysqli_stmt_execute($stmt)) {
        error_log("Extended log insert failed: " . mysqli_stmt_error($stmt));
        $_SESSION['error'] = "Failed to create gate pass. Please try again.";
        header("Location: form-approve-request.php?request_id=$request_id");
        exit();
    }
    mysqli_stmt_close($stmt);

    // ── Update original request status to Approved ──
    // ✅ FIX: Also save approved_teacher in gate_pass_requests
    $upd = mysqli_prepare($conn,
        "UPDATE gate_pass_requests 
         SET status='Approved', approved_by=?, approved_at=NOW(), approved_teacher=?
         WHERE id=?"
    );
    mysqli_stmt_bind_param($upd, "ssi", $staff_user, $teacher_name, $request_id);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    // ── Activity log ──
    $log_action = "Gate pass approved: {$r['request_serial']} → $gatepass_serial";
    $log_stmt   = mysqli_prepare($conn, "INSERT INTO activity_logs (user, action, ip_address) VALUES (?, ?, ?)");
    $ip         = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    mysqli_stmt_bind_param($log_stmt, "sss", $staff_user, $log_action, $ip);
    mysqli_stmt_execute($log_stmt);
    mysqli_stmt_close($log_stmt);

    // ── Store gatepass serial in session for download ──
    $_SESSION['approved_gatepass'] = $gatepass_serial;
    $_SESSION['success'] = "Gate pass $gatepass_serial created successfully!";
    header("Location: staff-pending-requests.php");
    exit();
}

// ── GET: Render the approval form ──
$csrf = generateCSRFToken();
$pass_labels = ['DP' => 'Day Pass', 'EX' => 'Extended Pass']; // FV = Teachers only, not from student form
$pass_label  = $pass_labels[$r['pass_type']] ?? $r['pass_type'];
$is_extended = $r['pass_type'] === 'EX';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Approve Request — <?= htmlspecialchars($r['request_serial']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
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
    --border: #e0dbd0; --danger: #c0392b; --danger-bg: #fdf0ef;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); padding: 2rem 1rem; }

.page { max-width: 720px; margin: 0 auto; }

/* ── Back link ── */
.back { display: inline-flex; align-items: center; gap: .4rem; color: var(--muted); font-size: .85rem; text-decoration: none; margin-bottom: 1.2rem; }
.back:hover { color: var(--primary); }

/* ── Header ── */
.page-header { margin-bottom: 1.5rem; }
.page-header h1 { font-family: 'Playfair Display', serif; font-size: 1.6rem; color: var(--primary); }
.page-header p { color: var(--muted); font-size: .88rem; margin-top: .3rem; }

/* ── Request card (student info — read only) ── */
.student-card {
    background: #f0f7f2;
    border: 1.5px solid #b2d8bf;
    border-radius: 10px;
    padding: 1.2rem 1.5rem;
    margin-bottom: 1.5rem;
}
.student-card .heading {
    font-size: .7rem;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: var(--primary);
    margin-bottom: .8rem;
}
.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem .8rem; }
@media(max-width:480px) { .info-grid { grid-template-columns: 1fr; } }
.info-row { display: flex; flex-direction: column; gap: .15rem; }
.info-row .lbl { font-size: .72rem; color: var(--muted); font-weight: 500; text-transform: uppercase; letter-spacing: .07em; }
.info-row .val { font-size: .9rem; font-weight: 500; color: var(--text); }

/* ── Pass type badge ── */
.pass-badge {
    display: inline-block;
    font-size: .78rem; font-weight: 700;
    padding: .25rem .8rem;
    border-radius: 12px;
    background: #e8f5ee; color: #1e7e45;
}
.pass-badge.EX { background: #fff3e0; color: #8b4000; }
.pass-badge.FV { background: #e8eeff; color: #1a3a7a; }

/* ── Staff form card ── */
.card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 1.8rem;
    box-shadow: 0 4px 20px rgba(0,0,0,.05);
}
.section-label {
    font-size: .7rem; font-weight: 700; letter-spacing: .12em;
    text-transform: uppercase; color: var(--accent);
    border-bottom: 1px solid var(--border);
    padding-bottom: .5rem; margin: 1.5rem 0 1rem;
}
.section-label:first-child { margin-top: 0; }

.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
@media(max-width:500px) { .grid-2 { grid-template-columns: 1fr; } .card { padding: 1.2rem; } }

.field { display: flex; flex-direction: column; gap: .35rem; }
label { font-size: .8rem; font-weight: 500; color: var(--muted); }
label .req { color: var(--danger); }
input, select {
    padding: .6rem .85rem;
    border: 1.5px solid var(--border);
    border-radius: 7px;
    font-family: inherit;
    font-size: .92rem;
    color: var(--text);
    background: #fafaf8;
    outline: none;
    transition: border .2s;
}
input:focus, select:focus { border-color: var(--primary); background: #fff; }

/* ── Action buttons ── */
.actions { display: flex; gap: .8rem; margin-top: 1.5rem; flex-wrap: wrap; }
.btn {
    padding: .75rem 1.6rem;
    border-radius: 8px;
    font-family: inherit;
    font-size: .92rem;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: all .2s;
    text-align: center;
}
.btn-approve { background: var(--primary); color: #fff; flex: 1; min-width: 160px; }
.btn-approve:hover { background: #254d38; }
.btn-reject { background: #fff; color: var(--danger); border: 1.5px solid var(--danger); }
.btn-reject:hover { background: var(--danger-bg); }

/* ── Reject modal ── */
.modal-overlay {
    display: none;
    position: fixed; inset: 0;
    background: rgba(0,0,0,.5);
    z-index: 100;
    align-items: center;
    justify-content: center;
}
.modal-overlay.open { display: flex; }
.modal {
    background: #fff;
    border-radius: 12px;
    padding: 1.8rem;
    width: min(460px, 92vw);
    box-shadow: 0 8px 40px rgba(0,0,0,.2);
}
.modal h3 { font-size: 1.1rem; color: var(--danger); margin-bottom: .8rem; }
.modal textarea {
    width: 100%;
    border: 1.5px solid var(--border);
    border-radius: 7px;
    padding: .6rem .85rem;
    font-family: inherit;
    font-size: .9rem;
    min-height: 80px;
    resize: vertical;
    outline: none;
}
.modal textarea:focus { border-color: var(--danger); }
.modal-btns { display: flex; gap: .7rem; margin-top: 1rem; }
.btn-confirm-reject { background: var(--danger); color: #fff; flex: 1; }
.btn-cancel { background: #f0ede8; color: var(--text); }
</style>
</head>
<body>

<div class="page">
    <a href="staff-pending-requests.php" class="back">← Back to Pending List</a>

    <div class="page-header">
        <h1>Approve Gate Pass Request</h1>
        <p>Review student details and set departure information to generate the actual gate pass.</p>
    </div>

    <!-- Student info (read-only display) -->
    <div class="student-card">
        <div class="heading">📋 Student Request — <?= htmlspecialchars($r['request_serial']) ?></div>
        <div class="info-grid">
            <div class="info-row">
                <span class="lbl">Student Name</span>
                <span class="val"><?= htmlspecialchars(strtoupper($r['student_name'])) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Roll No</span>
                <span class="val"><?= htmlspecialchars($r['roll_no']) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Class</span>
                <span class="val"><?= htmlspecialchars(strtoupper($r['class_name'])) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Hostel / Block</span>
                <span class="val"><?= htmlspecialchars(strtoupper($r['hostel_type'])) ?> — <?= htmlspecialchars(strtoupper($r['block_name'])) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Mobile</span>
                <span class="val"><?= htmlspecialchars($r['phone_no']) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Pass Type</span>
                <span class="val">
                    <span class="pass-badge <?= $r['pass_type'] ?>"><?= $pass_label ?></span>
                </span>
            </div>
            <div class="info-row">
                <span class="lbl">Going To</span>
                <span class="val"><?= htmlspecialchars(strtoupper($r['district'])) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Reason</span>
                <span class="val"><?= htmlspecialchars(strtoupper($r['reason'])) ?></span>
            </div>
            <?php if (!empty($r['parent_contact'])): ?>
            <div class="info-row">
                <span class="lbl">Parent Contact</span>
                <span class="val"><?= htmlspecialchars(strtoupper($r['parent_contact'])) ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($r['expected_return_date'])): ?>
            <div class="info-row">
                <span class="lbl">Expected Return</span>
                <span class="val"><?= date('d M Y', strtotime($r['expected_return_date'])) ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($r['application_file'])): ?>
            <div class="info-row" style="grid-column:1/-1">
                <span class="lbl">Application File</span>
                <span class="val">
                    <a href="<?= htmlspecialchars($r['application_file']) ?>" target="_blank"
                       style="color:var(--primary)">📄 View Document</a>
                </span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Staff fills this form -->
    <div class="card">
        <form method="POST" action="form-approve-request.php?request_id=<?= $request_id ?>">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="approve" id="formAction">

            <div class="section-label">Departure Details</div>

            <div class="grid-2">
                <div class="field">
                    <label>Out Date <span class="req">*</span></label>
                    <input type="date" name="out_date" required
                        value="<?= date('Y-m-d') ?>"
                        min="<?= date('Y-m-d') ?>">
                </div>
                <div class="field">
                    <label>Out Time <span class="req">*</span></label>
                    <input type="time" name="out_time" required
                        value="<?= date('H:i') ?>">
                </div>
            </div>

            <?php if ($is_extended): ?>
            <!-- Extended pass: return date/time required -->
            <div class="grid-2" style="margin-top:1rem">
                <div class="field">
                    <label>Expected Return Date <span class="req">*</span></label>
                    <input type="date" name="expected_return_date" required
                        value="<?= htmlspecialchars($r['expected_return_date'] ?? '') ?>"
                        min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                </div>
                <div class="field">
                    <label>Expected Return Time <span class="req">*</span></label>
                    <input type="time" name="expected_return_time" required>
                </div>
            </div>
            <?php else: ?>
            <!-- Hidden fields so POST doesn't break -->
            <input type="hidden" name="expected_return_date" value="">
            <input type="hidden" name="expected_return_time" value="">
            <?php endif; ?>

            <div class="section-label">Authorization</div>

            <div class="grid-2">
                <div class="field">
                    <label>Teacher / Warden Name <span class="req">*</span></label>
                    <input type="text" name="teacher_name" required maxlength="100"
                        value="<?= htmlspecialchars($_SESSION['staff_user']) ?>"
                        placeholder="Approving authority name">
                </div>
                <div class="field">
                    <label>Supervisor Name <span class="req">*</span></label>
                    <input type="text" name="supervisor_name" required maxlength="100"
                        value="<?= htmlspecialchars($_SESSION['staff_user']) ?>"
                        placeholder="Supervisor on duty">
                </div>
            </div>

            <!-- Action buttons -->
            <div class="actions">
                <button type="submit" class="btn btn-approve" id="approveBtn">
                    ✅ Approve & Generate Gate Pass
                </button>
                <button type="button" class="btn btn-reject" onclick="openRejectModal()">
                    ✕ Reject
                </button>
            </div>

        </form>
    </div>

</div><!-- .page -->

<!-- ── Reject modal (inline form) ── -->
<div class="modal-overlay" id="rejectModal">
    <div class="modal">
        <h3>✕ Reject Request</h3>
        <p style="font-size:.87rem;color:var(--muted);margin-bottom:.8rem">
            Request: <strong><?= htmlspecialchars($r['request_serial']) ?></strong> — 
            <?= htmlspecialchars(strtoupper($r['student_name'])) ?>
        </p>
        <form method="POST" action="form-approve-request.php?request_id=<?= $request_id ?>">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="reject">
            <textarea name="rejection_reason" placeholder="Reason for rejection (optional)" rows="3"></textarea>
            <div class="modal-btns">
                <button type="submit" class="btn btn-confirm-reject">Confirm Reject</button>
                <button type="button" class="btn btn-cancel" onclick="closeRejectModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRejectModal()  { document.getElementById('rejectModal').classList.add('open'); }
function closeRejectModal() { document.getElementById('rejectModal').classList.remove('open'); }

// Close modal on overlay click
document.getElementById('rejectModal').addEventListener('click', function(e) {
    if (e.target === this) closeRejectModal();
});

// Prevent double submit on approve
document.querySelector('.btn-approve').addEventListener('click', function() {
    setTimeout(() => { this.disabled = true; this.textContent = 'Processing…'; }, 50);
});
</script>

</body>
</html>

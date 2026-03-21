<?php
// ─────────────────────────────────────────────
// student-request-success.php
// Step 3: Show confirmation with request number
// ─────────────────────────────────────────────
session_start();
require_once 'lang-helper.php';

// Agar session nahi hai toh wapas form pe bhejo
if (empty($_SESSION['submitted_request'])) {
    header("Location: student-request-gatepass.php");
    exit();
}

$r = $_SESSION['submitted_request'];

// Pass type ka readable naam — FV yahan show nahi hoga (Teachers ke liye hai)
$pass_labels = ['DP' => t('success_pass_dp'), 'EX' => t('success_pass_ex')];
$pass_label  = $pass_labels[$r['pass_type']] ?? $r['pass_type'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('success_page_title') ?> — <?= htmlspecialchars($r['request_serial']) ?></title>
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
    --bg: #f5f3ef; --card: #fff; --primary: #1a3a2a;
    --accent: #c8a96e; --text: #2c2c2c; --muted: #7a7a7a;
    --border: #e0dbd0; --success: #1e7e45;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg); color: var(--text);
    min-height: 100vh; display: flex;
    align-items: center; justify-content: center;
    padding: 2rem 1rem;
}
.wrap { max-width: 600px; width: 100%; }

/* ── Success badge ── */
.success-badge {
    background: #e8f5ee;
    border: 1px solid #b2d8bf;
    border-radius: 50px;
    color: var(--success);
    font-weight: 600;
    font-size: .85rem;
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .4rem 1rem;
    margin-bottom: 1.2rem;
    letter-spacing: .04em;
}

/* ── Big request number ── */
.request-number {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2.8rem, 10vw, 4.5rem);
    color: var(--primary);
    letter-spacing: .06em;
    line-height: 1;
    margin: .5rem 0 .3rem;
}
.request-sub { font-size: .85rem; color: var(--muted); margin-bottom: 1.5rem; }

/* ── Card ── */
.card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 4px 24px rgba(0,0,0,.06);
    text-align: center;
}

/* ── Details grid ── */
.details {
    background: #fafaf8;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 1.2rem 1.5rem;
    text-align: left;
    margin: 1.5rem 0;
}
.detail-row {
    display: flex;
    justify-content: space-between;
    padding: .5rem 0;
    font-size: .88rem;
    border-bottom: 1px solid var(--border);
    gap: 1rem;
}
.detail-row:last-child { border-bottom: none; }
.detail-row .label { color: var(--muted); white-space: nowrap; }
.detail-row .value { font-weight: 500; text-align: right; word-break: break-word; }

/* ── Status badge ── */
.status-pending {
    display: inline-block;
    background: #fff4e0;
    color: #b07000;
    border: 1px solid #f0c060;
    border-radius: 20px;
    padding: .25rem .9rem;
    font-size: .82rem;
    font-weight: 600;
    letter-spacing: .05em;
}

/* ── Instruction box ── */
.instruction {
    background: #f0f7f2;
    border-left: 3px solid var(--primary);
    border-radius: 6px;
    padding: .8rem 1rem;
    font-size: .84rem;
    color: var(--primary);
    text-align: left;
    margin: 1rem 0 1.5rem;
}

/* ── Buttons ── */
.btn-group { display: flex; gap: .8rem; flex-wrap: wrap; justify-content: center; }
.btn {
    padding: .75rem 1.6rem;
    border-radius: 8px;
    font-family: inherit;
    font-size: .9rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    border: none;
    transition: all .2s;
}
.btn-primary { background: var(--primary); color: #fff; }
.btn-primary:hover { background: #254d38; }
.btn-outline { background: #fff; color: var(--primary); border: 1.5px solid var(--primary); }
.btn-outline:hover { background: #f0f7f2; }
</style>
</head>
<body>
<?php include 'lang-switcher.php'; ?>
<div class="wrap">
    <div class="card">
        <!-- Success indicator -->
        <div class="success-badge"><?= t('success_badge') ?></div>

        <!-- Big request number -->
        <div class="request-number"><?= htmlspecialchars($r['request_serial']) ?></div>
        <p class="request-sub"><?= t('success_request_sub') ?></p>

        <!-- Pending status -->
        <span class="status-pending"><?= t('success_pending') ?></span>

        <!-- Details -->
        <div class="details">
            <div class="detail-row">
                <span class="label"><?= t('success_label_name') ?></span>
                <span class="value"><?= htmlspecialchars(strtoupper($r['student_name'])) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><?= t('success_label_roll') ?></span>
                <span class="value"><?= htmlspecialchars($r['roll_no']) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><?= t('success_label_class') ?></span>
                <span class="value"><?= htmlspecialchars(strtoupper($r['class_name'])) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><?= t('success_label_hostel') ?></span>
                <span class="value"><?= htmlspecialchars(strtoupper($r['hostel_type'])) ?> — <?= htmlspecialchars(strtoupper($r['block_name'])) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><?= t('success_label_pass_type') ?></span>
                <span class="value"><?= htmlspecialchars($pass_label) ?></span>
            </div>
            <div class="detail-row">
                <span class="label"><?= t('success_label_going_to') ?></span>
                <span class="value"><?= htmlspecialchars(strtoupper($r['district'])) ?></span>
            </div>
            <?php if (!empty($r['return_date'])): ?>
            <div class="detail-row">
                <span class="label"><?= t('success_label_return_date') ?></span>
                <span class="value"><?= date('d M Y', strtotime($r['return_date'])) ?></span>
            </div>
            <?php endif; ?>
            <div class="detail-row">
                <span class="label"><?= t('success_label_submitted') ?></span>
                <span class="value"><?= htmlspecialchars($r['created_at']) ?></span>
            </div>
        </div>

        <!-- Instruction -->
        <div class="instruction">
            <?= t('success_instruction') ?>
        </div>

        <!-- Buttons -->
        <div class="btn-group">
            <a href="download-receipt.php" class="btn btn-primary"><?= t('success_btn_print') ?></a>
            <a href="student-request-gatepass.php" class="btn btn-outline"><?= t('success_btn_another') ?></a>
        </div>

    </div><!-- .card -->
</div>
</body>
</html>

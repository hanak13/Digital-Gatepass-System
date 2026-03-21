<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['security_user'])) {
    header("Location: security-login.php"); exit();
}

$security_name = $_SESSION['security_name'] ?? 'Security';
$gate_location = $_SESSION['security_gate'] ?? 'Main Gate';

$today  = date('Y-m-d');
$out_r  = mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE DATE(out_date)='$today' AND status='Out'");
$ret_r  = mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE DATE(out_date)='$today' AND status='Returned'");
$tot_r  = mysqli_query($conn, "SELECT COUNT(*) as c FROM extended_logs WHERE DATE(out_date)='$today'");
$c_out  = $out_r ? mysqli_fetch_assoc($out_r)['c'] : 0;
$c_ret  = $ret_r ? mysqli_fetch_assoc($ret_r)['c'] : 0;
$c_tot  = $tot_r ? mysqli_fetch_assoc($tot_r)['c'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('sec_page_title') ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.4/html5-qrcode.min.js"></script>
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

        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',Arial,sans-serif; background:#0f172a; min-height:100vh; color:white; }

        .navbar { background:#1e293b; padding:14px 24px; display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #334155; }
        .navbar h2 { font-size:18px; display:flex; align-items:center; gap:10px; }
        .navbar h2 i { color:#fbbf24; }
        .navbar p { font-size:12px; color:#94a3b8; margin-top:2px; }
        .navbar-right { display:flex; align-items:center; gap:12px; }
        .user-badge { background:#334155; padding:6px 14px; border-radius:20px; font-size:13px; }
        .btn-logout { background:#dc2626; color:white; border:none; padding:8px 16px; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer; }

        .container { max-width:900px; margin:0 auto; padding:24px 16px; }

        .stats { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:24px; }
        .stat-card { background:#1e293b; border:1px solid #334155; border-radius:12px; padding:20px; text-align:center; }
        .stat-card i { font-size:28px; margin-bottom:8px; display:block; }
        .stat-card.out i   { color:#f87171; }
        .stat-card.ret i   { color:#4ade80; }
        .stat-card.tot i   { color:#60a5fa; }
        .stat-card h3 { font-size:30px; font-weight:800; margin-bottom:4px; }
        .stat-card p  { font-size:12px; color:#94a3b8; }

        .actions { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
        .action-card { background:#1e293b; border:1px solid #334155; border-radius:14px; padding:30px 20px; text-align:center; cursor:pointer; transition:0.2s; }
        .action-card:hover { background:#263348; transform:translateY(-3px); border-color:#475569; }
        .action-card i  { font-size:46px; margin-bottom:14px; display:block; }
        .action-card.verify i { color:#38bdf8; }
        .action-card.scan i   { color:#a78bfa; }
        .action-card h3 { font-size:17px; font-weight:700; margin-bottom:8px; }
        .action-card p  { font-size:13px; color:#94a3b8; line-height:1.5; }

        /* Verify Modal */
        .modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); z-index:9999; align-items:center; justify-content:center; padding:16px; }
        .modal.open { display:flex; }
        .modal-box { background:white; border-radius:16px; width:100%; max-width:440px; overflow:hidden; color:#1e293b; }
        .modal-head { background:#1e293b; color:white; padding:16px 20px; display:flex; justify-content:space-between; align-items:center; }
        .modal-head h3 { margin:0; font-size:17px; }
        .modal-close { background:none; border:none; color:white; font-size:26px; cursor:pointer; }
        .modal-body { padding:24px; }
        .modal-body label { display:block; font-weight:600; color:#334155; margin-bottom:8px; font-size:14px; }
        .modal-body input { width:100%; padding:12px; border:2px solid #cbd5e1; border-radius:8px; font-size:15px; font-family:monospace; text-transform:uppercase; margin-bottom:14px; }
        .modal-body input:focus { outline:none; border-color:#1e293b; }
        .btn-verify { width:100%; padding:13px; background:#1e293b; color:white; border:none; border-radius:8px; font-size:14px; font-weight:700; cursor:pointer; }
        .btn-cancel { width:100%; padding:10px; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px; cursor:pointer; font-weight:600; color:#64748b; margin-top:8px; }

        /* Scan Modal — FULL SCREEN like qr-scanner-camera.php */
        .scan-modal { display:none; position:fixed; inset:0; background:#0f172a; z-index:9999; flex-direction:column; }
        .scan-modal.open { display:flex; }
        .scan-head { background:#1e293b; padding:14px 20px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #334155; }
        .scan-head h3 { color:white; margin:0; font-size:17px; }
        .scan-body { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:20px; }

        /* Reader — html5-qrcode injects camera here */
        #reader { width:100%; max-width:500px; border-radius:12px; overflow:hidden; border:3px solid #a78bfa; background:black; }

        .scan-status { margin-top:16px; font-size:16px; font-weight:700; color:#4ade80; text-align:center; }
        .scan-hint   { margin-top:8px; font-size:13px; color:#94a3b8; text-align:center; }
        .btn-close-scan { margin-top:20px; padding:12px 40px; background:#dc2626; color:white; border:none; border-radius:8px; font-size:15px; font-weight:700; cursor:pointer; }

        @media (max-width:600px) {
            .stats   { grid-template-columns:1fr 1fr; }
            .actions { grid-template-columns:1fr; }
            .stat-card.tot { grid-column:span 2; }
        }
    </style>
</head>
<body>

<div class="navbar">
    <div>
        <h2><i class="fas fa-shield-alt"></i> <?= t('sec_navbar_title') ?></h2>
        <p><?= htmlspecialchars($gate_location) ?></p>
    </div>
    <div class="navbar-right">
        <?php include 'lang-switcher.php'; ?>
        <span class="user-badge"><i class="fas fa-user"></i> <?= htmlspecialchars($security_name) ?></span>
        <form method="POST" action="security-logout.php" style="display:inline;">
            <button type="submit" class="btn-logout"><i class="fas fa-sign-out-alt"></i> <?= t('sec_btn_logout') ?></button>
        </form>
    </div>
</div>

<div class="container">
    <div class="stats">
        <div class="stat-card out">
            <i class="fas fa-sign-out-alt"></i>
            <h3><?= $c_out ?></h3>
            <p><?= t('sec_stat_out') ?></p>
        </div>
        <div class="stat-card ret">
            <i class="fas fa-check-circle"></i>
            <h3><?= $c_ret ?></h3>
            <p><?= t('sec_stat_returned') ?></p>
        </div>
        <div class="stat-card tot">
            <i class="fas fa-list"></i>
            <h3><?= $c_tot ?></h3>
            <p><?= t('sec_stat_total') ?></p>
        </div>
    </div>

    <div class="actions">
        <div class="action-card verify" onclick="openVerifyModal()">
            <i class="fas fa-search"></i>
            <h3><?= t('sec_action_verify_title') ?></h3>
            <p><?= t('sec_action_verify_desc') ?></p>
        </div>
        <div class="action-card scan" onclick="openScanModal()">
            <i class="fas fa-barcode"></i>
            <h3><?= t('sec_action_scan_title') ?></h3>
            <p><?= t('sec_action_scan_desc') ?></p>
        </div>
    </div>
</div>


<!-- VERIFY MODAL -->
<div id="verifyModal" class="modal">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fas fa-search"></i> <?= t('sec_modal_verify_title') ?></h3>
            <button class="modal-close" onclick="closeVerifyModal()">&times;</button>
        </div>
        <div class="modal-body">
            <label><?= t('sec_modal_serial_label') ?></label>
            <input type="text" id="serialInput" placeholder="<?= htmlspecialchars(t('sec_modal_serial_placeholder')) ?>"
                   onkeypress="if(event.key==='Enter') verifyNow()">
            <button class="btn-verify" onclick="verifyNow()">
                <i class="fas fa-check-circle"></i> <?= t('sec_btn_verify_now') ?>
            </button>
            <button class="btn-cancel" onclick="closeVerifyModal()"><?= t('sec_btn_cancel') ?></button>
        </div>
    </div>
</div>


<!-- SCAN MODAL — FULL SCREEN with live camera like qr-scanner-camera.php -->
<div id="scanModal" class="scan-modal">
    <div class="scan-head">
        <h3><i class="fas fa-barcode"></i> <?= t('sec_scan_title') ?></h3>
        <button onclick="closeScanModal()" style="background:none;border:none;color:white;font-size:26px;cursor:pointer;">&times;</button>
    </div>
    <div class="scan-body">

        <!-- html5-qrcode renders live camera feed here -->
        <div id="reader"></div>

        <p class="scan-status" id="statusMsg"><?= t('sec_scan_starting') ?></p>
        <p class="scan-hint"><?= t('sec_scan_hint') ?></p>

        <button class="btn-close-scan" onclick="closeScanModal()">
            <i class="fas fa-times"></i> <?= t('sec_btn_close_scanner') ?>
        </button>
    </div>
</div>

<!-- JS translation strings passed from PHP -->
<div id="jsLang" style="display:none"
    data-scan-starting="<?= htmlspecialchars(t('sec_scan_starting')) ?>"
    data-scan-success="<?= htmlspecialchars(t('sec_scan_success')) ?>"
    data-alert-serial="<?= htmlspecialchars(t('sec_alert_enter_serial')) ?>">
</div>


<script>
// ── Read PHP translations for JS use ──────────────────
const _lang = document.getElementById('jsLang').dataset;

// ── VERIFY MODAL ──────────────────────────────────────
function openVerifyModal() {
    document.getElementById('verifyModal').classList.add('open');
    setTimeout(() => document.getElementById('serialInput').focus(), 100);
}
function closeVerifyModal() {
    document.getElementById('verifyModal').classList.remove('open');
    document.getElementById('serialInput').value = '';
}
function verifyNow() {
    const s = document.getElementById('serialInput').value.trim().toUpperCase();
    if (!s) { alert(_lang.alertSerial); return; }
    closeVerifyModal();
    window.open('barcode-pass.php?serial=' + encodeURIComponent(s), '_blank');
}
document.getElementById('verifyModal').addEventListener('click', function(e) {
    if (e.target === this) closeVerifyModal();
});
let html5QrcodeScanner = null;

function openScanModal() {
    document.getElementById('scanModal').classList.add('open');
    document.getElementById('statusMsg').innerText = _lang.scanStarting;
    let config = {
        fps: 10,
        qrbox: { width: 280, height: 150 },
        videoConstraints: { facingMode: "environment" }
    };

    html5QrcodeScanner = new Html5QrcodeScanner("reader", config, false);

    html5QrcodeScanner.render(
        function onScanSuccess(decodedText) {
            document.getElementById('statusMsg').innerText = _lang.scanSuccess;
            html5QrcodeScanner.clear();

            let serial = decodedText.trim().toUpperCase();

            setTimeout(() => {
                closeScanModal();
                window.open('barcode-pass.php?serial=' + encodeURIComponent(serial), '_blank');
            }, 800);
        },
        function onScanFailure(error) {

        }
    );
}

function closeScanModal() {
    if (html5QrcodeScanner) {
        html5QrcodeScanner.clear().catch(() => {});
        html5QrcodeScanner = null;
    }
    document.getElementById('reader').innerHTML = '';
    document.getElementById('scanModal').classList.remove('open');
}
</script>
<?php include 'security-footer.php'; ?>
</body>
</html>
<?php
// ─────────────────────────────────────────────
// qr-scanner-camera.php
// QR Code Scanner — Camera-based gate pass return
// ─────────────────────────────────────────────
include 'db_connect.php'; // loads lang-helper.php → t() available
?>
<!DOCTYPE html>
<html lang="<?= $_SESSION['lang'] ?? 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('qr_scan_page_title') ?></title>
    <?php include 'session-monitor-header.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.4/html5-qrcode.min.js"></script>
    <script src="uppercase-input-solution.js"></script>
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

        body {
            background: #f0f9ff;
            font-family: 'Segoe UI', sans-serif;
        }
        .scan-container {
            max-width: 500px;
            margin: 30px auto;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
        }
        #reader {
            width: 100%;
            border-radius: 8px;
            overflow: hidden;
            border: 3px solid #003366;
            background: black;
        }
        .status-msg {
            margin-top: 15px;
            font-weight: bold;
            color: #003366;
            font-size: 18px;
        }
        .manual-btn {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            background: #e2e8f0;
            color: #333;
            padding: 10px 20px;
            border-radius: 5px;
        }
        .manual-btn:hover {
            background: #cbd5e1;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>
<?php include 'lang-switcher.php'; ?>
<?php include 'sidebar.php'; ?>

    <div class="scan-container">
        <h2 style="color: #003366;"><?= t('qr_scan_heading') ?></h2>
        <p><?= t('qr_scan_subtext') ?></p>

        <div id="reader"></div>

        <div class="status-msg" id="statusMsg"><?= t('qr_scan_status_starting') ?></div>

        <form id="scanForm" action="process-return.php" method="POST" style="display:none;">
            <input type="hidden" name="serial_no" id="serialInput">
        </form>

        <a href="manual-return-entry.php" class="manual-btn"><?= t('qr_scan_switch_manual') ?></a>
    </div>

    <script>
        // Translations passed to JS
        var lang = {
            scanSuccess: <?= json_encode(t('qr_scan_success')) ?>,
        };

        // 1. Success: QR scan ho gaya
        function onScanSuccess(decodedText, decodedResult) {
            document.getElementById('statusMsg').innerText = lang.scanSuccess;
            document.getElementById('statusMsg').style.color = "green";

            // Scanner rok do
            html5QrcodeScanner.clear();

            // Put value in hidden form and submit
            document.getElementById('serialInput').value = decodedText;
            document.getElementById('scanForm').submit();
        }

        // 2. Scan fail — silently ignore
        function onScanFailure(error) {
            // Chupchap raho
        }

        // 3. Scanner config — back camera prefer
        let config = {
            fps: 10,
            qrbox: { width: 250, height: 250 },
            videoConstraints: { facingMode: "environment" }
        };

        // 4. Start
        let html5QrcodeScanner = new Html5QrcodeScanner("reader", config, false);
        html5QrcodeScanner.render(onScanSuccess, onScanFailure);
    </script>

<?php include 'staff-footer.php'; ?>
</body>
</html>

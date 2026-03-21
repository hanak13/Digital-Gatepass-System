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

.security-footer {
    background: #1e293b;
    color: white;
    margin-top: 0;
    font-family: 'Segoe UI', Arial, sans-serif;
    border-top: 2px solid #334155;
}

.security-footer .footer-quote-strip {
    background: rgba(0,0,0,0.3);
    text-align: center;
    padding: 12px 20px;
    border-bottom: 1px solid #334155;
}
.security-footer .quote-text {
    font-size: 13px;
    font-style: italic;
    color: #94a3b8;
}
.security-footer .quote-author {
    font-size: 11px;
    color: #64748b;
    margin-top: 3px;
}

.security-footer .footer-body {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    padding: 18px 40px;
    gap: 20px;
}

.security-footer .footer-brand {
    display: flex;
    align-items: center;
    gap: 12px;
}
.security-footer .footer-logo {
    height: 36px;
    width: auto;
    filter: brightness(0) invert(1);
    opacity: 0.8;
}
.security-footer .footer-brand-text h3 {
    font-size: 15px;
    font-weight: 800;
    margin: 0;
    letter-spacing: 1px;
    color: white;
}
.security-footer .footer-brand-text p {
    font-size: 10px;
    color: #64748b;
    margin: 2px 0 0 0;
}

.security-footer .footer-links {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    justify-content: center;
}
.security-footer .footer-links a {
    color: #94a3b8;
    text-decoration: none;
    font-size: 12px;
    transition: color 0.2s;
    display: flex;
    align-items: center;
    gap: 5px;
}
.security-footer .footer-links a:hover { color: #fbbf24; }

.security-footer .footer-meta {
    text-align: right;
    font-size: 11px;
    color: #64748b;
    line-height: 1.7;
}

.security-footer .footer-bottom {
    background: rgba(0,0,0,0.3);
    text-align: center;
    padding: 8px 20px;
    font-size: 11px;
    color: #475569;
    border-top: 1px solid #334155;
}

@media (max-width: 600px) {
    .security-footer .footer-body { flex-direction: column; align-items: center; text-align: center; padding: 20px; }
    .security-footer .footer-meta { text-align: center; }
    .security-footer .footer-links { gap: 12px; }
}
</style>

<footer class="security-footer">

    <!-- Quote -->
    <div class="footer-quote-strip">
        <div class="quote-text">"Poverty kills illiteracy, literacy eradicates poverty."</div>
        <div class="quote-author">— Institution Founder</div>
    </div>

    <!-- Main Footer -->
    <div class="footer-body">

        <!-- Brand -->
        <div class="footer-brand">
            <?php
            $logo_path = 'uploads/bg/logo.png';
            if (file_exists($logo_path)): ?>
                <img src="<?= $logo_path ?>" class="footer-logo" alt="Institute Logo">
            <?php endif; ?>
            <div class="footer-brand-text">
                <h3>YOUR UNIVERSITY</h3>
                <p>Security Management Portal</p>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="footer-links">
            <a href="security-dashboard.php">
                <i class="fas fa-shield-alt"></i> Dashboard
            </a>
            <a href="barcode-pass.php" onclick="return false;" style="pointer-events:none; opacity:0.4;">
                <i class="fas fa-barcode"></i> Scan Pass
            </a>
            <a href="security-logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>

        <!-- Meta -->
        <div class="footer-meta">
            <div>Version 1.0.0</div>
            <div>Developed by Development Team</div>
            <div><?= date('Y') ?> &copy; Your University</div>
        </div>

    </div>

    <!-- Bottom Bar -->
    <div class="footer-bottom">
        &copy; <?= date('Y') ?> Your University — Your Institute Name &nbsp;|&nbsp;
        All Rights Reserved
    </div>

</footer>

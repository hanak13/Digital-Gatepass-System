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

/* ── Staff Footer — Image 5 style, green-gold theme ── */
.kiss-footer {
    background: #f5f3ef;
    color: white;
    width: 100%;
    font-family: 'DM Sans', 'Segoe UI', Arial, sans-serif;
}

/* Top social bar */
.footer-top-bar {
    background: linear-gradient(135deg, #166534 0%, #15803d 100%);
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 40px;
    flex-wrap: wrap;
    gap: 10px;
}
.footer-top-bar span { font-size: 12px; opacity: 0.9; }
.footer-social-icons { display: flex; gap: 14px; }
.footer-social-icons a {
    color: rgba(255,255,255,0.8);
    font-size: 14px;
    text-decoration: none;
    transition: color 0.2s;
}
.footer-social-icons a:hover { color: #c8a96e; }

/* 4 column body */
.footer-body {
    display: grid;
    grid-template-columns: 1.8fr 1.2fr 1.2fr 1.3fr;
    gap: 30px;
    padding: 34px 40px 26px;
    border-bottom: 1px solid #e0dbd0;
}

/* Logo + about col */
.footer-brand-col .footer-logo-wrap {
    width: 72px; height: 72px;
    background: rgba(26,58,42,0.08);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin-bottom: 14px;
    border: 2px solid rgba(200,169,110,0.5);
}
.footer-brand-col .footer-logo-wrap img {
    height: 50px; width: 50px;
    object-fit: contain;
    filter: none;
    opacity: 0.9;
}
.footer-brand-col .footer-logo-wrap i { font-size: 30px; color: #c8a96e; }
.footer-brand-col h3 {
    font-size: 14px; font-weight: 800;
    letter-spacing: 1px; margin: 0 0 4px;
    text-transform: uppercase;
    color: #1a3a2a;
}
.footer-brand-col p {
    font-size: 12px; color: #7a7a7a;
    line-height: 1.7; margin: 0 0 14px;
}
.footer-brand-col .footer-social-col { display: flex; gap: 10px; margin-top: 12px; }
.footer-brand-col .footer-social-col a {
    width: 32px; height: 32px;
    background: rgba(26,58,42,0.08);
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    color: rgba(255,255,255,0.7);
    text-decoration: none;
    font-size: 13px;
    transition: all 0.2s;
    border: 1px solid rgba(255,255,255,0.1);
}
.footer-brand-col .footer-social-col a:hover { background: #c8a96e; color: #fff; }

/* Column heading */
.footer-col h4 {
    font-size: 12px; font-weight: 800;
    letter-spacing: 1.3px; text-transform: uppercase;
    color: #1a3a2a; margin: 0 0 14px;
    padding-bottom: 8px;
    border-bottom: 2px solid #c8a96e;
    display: inline-block;
}

/* Links */
.footer-col ul { list-style: none; padding: 0; margin: 0; }
.footer-col ul li { margin-bottom: 8px; }
.footer-col ul li a {
    color: #555;
    text-decoration: none;
    font-size: 13px;
    display: flex; align-items: center; gap: 7px;
    transition: color 0.2s, padding-left 0.2s;
}
.footer-col ul li a i { font-size: 10px; color: #c8a96e; }
.footer-col ul li a:hover { color: #c8a96e; padding-left: 4px; }

/* Info items */
.footer-info-item {
    display: flex; align-items: flex-start;
    gap: 9px; margin-bottom: 10px;
    font-size: 12.5px; color: #555;
    line-height: 1.5;
}
.footer-info-item i { color: #c8a96e; margin-top: 2px; width: 14px; flex-shrink: 0; }

/* Bottom bar */
.footer-bottom {
    background: #e0dbd0;
    text-align: center;
    padding: 9px 20px;
    font-size: 11px;
    color: #7a7a7a;
}

@media (max-width: 900px) { .footer-body { grid-template-columns: 1fr 1fr; } }
@media (max-width: 540px) {
    .footer-body { grid-template-columns: 1fr; padding: 20px; }
    .footer-top-bar { padding: 10px 20px; flex-direction: column; gap: 8px; }
}
</style>

<footer class="kiss-footer">

    <!-- Top bar -->
    <div class="footer-top-bar">
        <span><i class="fas fa-share-alt" style="margin-right:6px"></i><?= t('footer_social_label') ?></span>
        <div class="footer-social-icons">
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
            <a href="#"><i class="fab fa-youtube"></i></a>
            <a href="#"><i class="fab fa-linkedin-in"></i></a>
        </div>
    </div>

    <div class="footer-body">

        <!-- Col 1: Brand + Logo -->
        <div class="footer-col footer-brand-col">
            <div class="footer-logo-wrap">
                <?php if (file_exists('uploads/bg/logo.png')): ?>
                    <img src="uploads/bg/logo.png" alt="Institute Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
            </div>
            <h3>Your University</h3>
            <p><?= t('footer_about') ?></p>
            <p style="font-size:11px;font-style:italic;color:#7a7a7a;border-left:2px solid #c8a96e;padding-left:8px;line-height:1.6">
                "<?= t('footer_quote') ?>"<br>
                <span style="color:#c8a96e;font-style:normal">&mdash; <?= t('footer_quote_author') ?></span>
            </p>
        </div>

        <!-- Col 2: Quick Links -->
        <div class="footer-col">
            <h4><?= t('footer_quick_links') ?></h4>
            <ul>
                <li><a href="admin-dashboard.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_dashboard') ?></a></li>
                <li><a href="staff-pending-requests.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_pending') ?></a></li>
                <li><a href="admin-staff.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_staff') ?></a></li>
                <li><a href="admin-masters.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_masters') ?></a></li>
                <li><a href="admin-settings.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_settings') ?></a></li>
                <li><a href="logout.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_logout') ?></a></li>
            </ul>
        </div>

        <!-- Col 3: Student Links -->
        <div class="footer-col">
            <h4><?= t('footer_student_area') ?></h4>
            <ul>
                <li><a href="student-options.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_student_home') ?></a></li>
                <li><a href="student-request-gatepass.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_request_pass') ?></a></li>
                <li><a href="student-search-pass.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_download_pass') ?></a></li>
                <li><a href="student-view-qr.php"><i class="fas fa-chevron-right"></i> <?= t('footer_link_qr') ?></a></li>
            </ul>
        </div>

        <!-- Col 4: System Info -->
        <div class="footer-col">
            <h4><?= t('footer_system_info') ?></h4>
            <div class="footer-info-item">
                <i class="fas fa-map-marker-alt"></i>
                <span><?= t('footer_address') ?></span>
            </div>
            <div class="footer-info-item">
                <i class="fas fa-code-branch"></i>
                <span><?= t('footer_version') ?></span>
            </div>
            <div class="footer-info-item">
                <i class="fas fa-users-cog"></i>
                <span><?= t('footer_developer') ?></span>
            </div>
            <div class="footer-info-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Academic Year <?php echo date('Y').'-'.(date('Y')+1); ?></span>
            </div>
            <div class="footer-info-item">
                <i class="fas fa-shield-alt"></i>
                <span><?= t('footer_secured') ?></span>
            </div>
        </div>

    </div>

    <div class="footer-bottom">
        &copy; <?php echo date('Y'); ?> Your University &mdash; <?= t('footer_copyright') ?> &nbsp;|&nbsp; <?= t('footer_rights') ?> &nbsp;|&nbsp; Development Team
    </div>

</footer>

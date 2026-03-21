<!-- staff-request-notification-box.php -->
<!-- Add this box to your staff-options.php page -->

<?php
// Fetch pending requests count
$pending_count_query = "SELECT COUNT(*) as count FROM gate_pass_requests WHERE status = 'Pending'";
$pending_result = $conn->query($pending_count_query);
$pending_count = $pending_result->fetch_assoc()['count'] ?? 0;

// Fetch recent pending requests (last 3)
$recent_requests_query = "SELECT request_serial, student_name, pass_type, requested_at 
                          FROM gate_pass_requests 
                          WHERE status = 'Pending' 
                          ORDER BY requested_at DESC 
                          LIMIT 3";
$recent_requests = $conn->query($recent_requests_query);
?>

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

.notification-box {
    background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
    color: white;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 8px 20px rgba(255, 107, 107, 0.3);
    position: relative;
    overflow: hidden;
    cursor: pointer;
    transition: transform 0.3s, box-shadow 0.3s;
}

.notification-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 25px rgba(255, 107, 107, 0.4);
}

.notification-box::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
    animation: pulse 3s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.1); opacity: 0.8; }
}

.notification-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: white;
    color: #ff6b6b;
    font-size: 1.5rem;
    font-weight: bold;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    animation: bounce 2s infinite;
}

@keyframes bounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

.notification-icon {
    font-size: 3rem;
    margin-bottom: 10px;
    animation: ring 2s ease-in-out infinite;
}

@keyframes ring {
    0%, 100% { transform: rotate(0deg); }
    10%, 30% { transform: rotate(-10deg); }
    20%, 40% { transform: rotate(10deg); }
}

.request-preview {
    background: rgba(255,255,255,0.2);
    border-radius: 8px;
    padding: 10px;
    margin-top: 15px;
    font-size: 0.9rem;
}

.request-preview-item {
    padding: 5px 0;
    border-bottom: 1px solid rgba(255,255,255,0.3);
}

.request-preview-item:last-child {
    border-bottom: none;
}

.no-requests {
    background: rgba(255,255,255,0.2);
    padding: 15px;
    border-radius: 8px;
    text-align: center;
    margin-top: 10px;
}
</style>

<div class="col-lg-4 col-md-6 mb-4">
    <a href="staff-pending-requests.php" style="text-decoration: none; color: inherit;">
        <div class="notification-box">
            <?php if ($pending_count > 0): ?>
                <div class="notification-badge"><?php echo $pending_count; ?></div>
            <?php endif; ?>
            
            <div class="text-center">
                <i class="fas fa-bell notification-icon"></i>
                <h4 class="mb-2"><?= t('notif_title') ?></h4>
                
                <?php if ($pending_count > 0): ?>
                    <p class="mb-2">
                        <strong><?php echo $pending_count; ?></strong> 
                        <?php echo $pending_count == 1 ? t('notif_pending_approval_one') : t('notif_pending_approval'); ?>
                    </p>
                    
                    <div class="request-preview">
                        <small><i class="fas fa-list"></i> <?= t('notif_recent') ?></small>
                        <?php while ($req = $recent_requests->fetch_assoc()): ?>
                            <div class="request-preview-item">
                                <i class="fas fa-user"></i> 
                                <strong><?php echo htmlspecialchars($req['student_name']); ?></strong>
                                <br>
                                <small>
                                    <i class="fas fa-id-card"></i> <?php echo $req['request_serial']; ?> 
                                    (<?php echo $req['pass_type'] == 'DP' ? t('pending_filter_day_pass') : t('pending_filter_extended'); ?>)
                                </small>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <button class="btn btn-light mt-3 w-100" style="font-weight: 600;">
                        <i class="fas fa-arrow-right"></i> <?= t('notif_btn_review') ?>
                    </button>
                <?php else: ?>
                    <div class="no-requests">
                        <i class="fas fa-check-circle" style="font-size: 2rem;"></i>
                        <p class="mb-0 mt-2"><?= t('notif_all_clear') ?></p>
                        <small><?= t('notif_no_pending') ?></small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </a>
</div>

<!-- Alternative: Simpler Version if you prefer less animation -->
<!--
<div class="col-lg-3 col-md-6 mb-3">
    <div class="card border-warning" style="border-width: 3px;">
        <div class="card-body text-center">
            <i class="fas fa-inbox fa-3x text-warning mb-3"></i>
            <h5>Pending Requests</h5>
            <h2 class="text-warning"><?php echo $pending_count; ?></h2>
            <a href="staff-pending-requests.php" class="btn btn-warning btn-sm mt-2">
                <i class="fas fa-eye"></i> View All
            </a>
        </div>
    </div>
</div>
-->

<?php
// view-request-details.php
// Staff reviews full student request before approving
// Shows: all details + application file/photo preview + Approve / Reject buttons

include 'security-check.php';
include 'db_connect.php';
if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php"); exit();
}

// Validate ID
if (empty($_GET['id'])) {
    header("Location: staff-pending-requests.php"); exit();
}

$req_id       = intval($_GET['id']);
$staff_hostel = $_SESSION['hostel_type'] ?? '';
$staff_block  = $_SESSION['block_name']  ?? '';

// Fetch request — staff can only view their own hostel+block requests
$result = executeQuery($conn,
    "SELECT * FROM gate_pass_requests WHERE id = ? AND hostel_type = ? AND block_name = ?",
    'iss', [$req_id, $staff_hostel, $staff_block]
);

if (!$result || mysqli_num_rows($result) === 0) {
    $_SESSION['error'] = 'Request not found or access denied!';
    header("Location: staff-pending-requests.php"); exit();
}
$req = mysqli_fetch_assoc($result);

// Parse parent info stored in reason field: "purpose | Parent: name | Parent Ph: phone"
$reason_full  = $req['reason'] ?? '';
$parent_name  = '';
$parent_phone = '';
$purpose_text = $reason_full;

// Extract parent details from combined reason string
if (preg_match('/\|\s*Parent:\s*(.+?)\s*\|\s*Parent Ph:\s*(.+)$/', $reason_full, $m)) {
    $parent_name  = trim($m[1]);
    $parent_phone = trim($m[2]);
    $purpose_text = trim(preg_replace('/\|.*$/', '', $reason_full));
}

$is_dp     = ($req['pass_type'] === 'DP');
$is_image  = fn($p) => preg_match('/\.(jpg|jpeg|png|gif)$/i', $p);

// Check if already processed
$is_pending = ($req['status'] === 'Pending');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Request - <?php echo htmlspecialchars($req['student_name']); ?></title>
    <?php if (file_exists('session-monitor-header.php')) include 'session-monitor-header.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { min-height: 100vh; background: #f0fdf4; display: flex; flex-direction: column; }

        .page-wrapper {
            flex: 1; padding: 28px 20px;
            max-width: 960px; margin: 0 auto; width: 100%;
        }

        /* Top navigation bar */
        .top-nav {
            display: flex; justify-content: space-between;
            align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 10px;
        }
        .top-nav h2 { font-size: 22px; color: #2c3e50; display: flex; align-items: center; gap: 8px; }
        .top-nav h2 i { color: #16a34a; }

        .btn-back {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px; background: #16a34a; color: white;
            border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600;
        }
        .btn-back:hover { background: #46b8da; color: white; }

        /* Already processed banner */
        .status-banner {
            padding: 12px 18px; border-radius: 8px; margin-bottom: 20px;
            font-weight: 600; font-size: 15px; display: flex; align-items: center; gap: 8px;
        }
        .status-banner.approved { background: #d4edda; color: #155724; }
        .status-banner.rejected { background: #f8d7da; color: #721c24; }

        /* Main card */
        .detail-card {
            background: white; border-radius: 14px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden; margin-bottom: 22px;
        }

        /* Card header strip */
        .card-header {
            background: linear-gradient(135deg, #2980b9, #16a34a);
            padding: 20px 24px; color: white;
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 10px;
        }
        .card-header .student-title { font-size: 20px; font-weight: 700; }
        .card-header .serial-no { font-family: monospace; font-size: 14px; opacity: 0.85; }

        .pass-badge-header {
            padding: 5px 14px; border-radius: 20px;
            font-size: 13px; font-weight: 700; letter-spacing: 0.5px;
        }
        .pass-badge-header.dp { background: rgba(255,255,255,0.25); color: white; }
        .pass-badge-header.ex { background: #f39c12; color: white; }

        /* Info sections */
        .card-body { padding: 24px; }

        .section-title {
            font-size: 13px; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; color: #16a34a; margin-bottom: 14px;
            padding-bottom: 6px; border-bottom: 2px solid #eaf4fb;
        }

        /* Info grid — 2 columns */
        .info-grid {
            display: grid; grid-template-columns: 1fr 1fr;
            gap: 12px 24px; margin-bottom: 22px;
        }
        .info-item label {
            font-size: 11px; text-transform: uppercase;
            letter-spacing: 0.5px; color: #aaa; display: block; margin-bottom: 3px;
        }
        .info-item .val {
            font-size: 15px; color: #2c3e50; font-weight: 600;
        }
        .info-item .val.highlight { color: #2980b9; }

        /* Full-width row */
        .info-full { margin-bottom: 22px; }
        .info-full label {
            font-size: 11px; text-transform: uppercase;
            letter-spacing: 0.5px; color: #aaa; display: block; margin-bottom: 4px;
        }
        .info-full .val {
            font-size: 14px; color: #2c3e50;
            background: #f8f9fa; padding: 10px 14px;
            border-radius: 8px; line-height: 1.5;
        }

        /* File preview section */
        .files-section { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 22px; }

        .file-card {
            border: 2px solid #e9ecef; border-radius: 10px;
            overflow: hidden; text-align: center;
        }
        .file-card-header {
            background: #f8f9fa; padding: 8px 14px;
            font-size: 12px; font-weight: 700; color: #555;
            text-transform: uppercase; letter-spacing: 0.5px;
            border-bottom: 1px solid #e9ecef;
        }
        .file-card-body { padding: 14px; }

        .file-card-body img {
            max-width: 100%; max-height: 200px;
            border-radius: 6px; object-fit: contain;
        }
        .pdf-icon {
            font-size: 48px; color: #e74c3c; margin-bottom: 8px; display: block;
        }
        .file-card-body a {
            display: inline-block; margin-top: 8px;
            padding: 6px 14px; background: #2980b9; color: white;
            border-radius: 6px; font-size: 13px; text-decoration: none;
            font-weight: 600;
        }
        .file-card-body a:hover { background: #2471a3; }
        .no-file { color: #aaa; font-size: 13px; padding: 20px 0; }

        /* Action buttons — Approve + Reject */
        .action-bar {
            display: flex; gap: 14px;
            padding: 20px 24px; border-top: 1px solid #f0f0f0;
            background: #fafafa; flex-wrap: wrap;
        }
        .btn-approve {
            flex: 1; padding: 13px;
            background: #27ae60; color: white; border: none;
            border-radius: 10px; font-size: 16px; font-weight: 700;
            cursor: pointer; transition: 0.2s; text-align: center;
            text-decoration: none; display: flex;
            align-items: center; justify-content: center; gap: 8px;
        }
        .btn-approve:hover { background: #219a52; color: white; }

        .btn-reject-page {
            padding: 13px 22px; background: #e74c3c; color: white;
            border: none; border-radius: 10px; font-size: 16px;
            font-weight: 700; cursor: pointer; transition: 0.2s;
            display: flex; align-items: center; gap: 8px;
        }
        .btn-reject-page:hover { background: #c0392b; }

        /* Reject modal */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.55); z-index: 999;
            align-items: center; justify-content: center;
        }
        .modal-overlay.active { display: flex; }
        .modal-box {
            background: white; border-radius: 14px;
            padding: 28px; width: 90%; max-width: 440px;
            box-shadow: 0 12px 40px rgba(0,0,0,0.2);
        }
        .modal-box h3 { margin-bottom: 12px; color: #2c3e50; }
        .modal-box textarea {
            width: 100%; padding: 10px; border: 1px solid #ddd;
            border-radius: 8px; resize: vertical; min-height: 80px;
            font-family: inherit; font-size: 14px;
        }
        .modal-actions {
            display: flex; gap: 10px; margin-top: 14px; justify-content: flex-end;
        }
        .btn-cancel-modal {
            padding: 8px 18px; background: #eee; border: none;
            border-radius: 8px; cursor: pointer; font-size: 14px;
        }
        .btn-confirm-reject {
            padding: 8px 18px; background: #e74c3c; color: white;
            border: none; border-radius: 8px; cursor: pointer;
            font-size: 14px; font-weight: 600;
        }

        @media (max-width: 600px) {
            .info-grid { grid-template-columns: 1fr; }
            .files-section { grid-template-columns: 1fr; }
            .action-bar { flex-direction: column; }
            .btn-approve { flex: unset; }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
    <?php include 'sidebar.php'; ?>

    <div class="page-wrapper">

        <!-- Top nav -->
        <div class="top-nav">
            <h2><i class="fas fa-file-alt"></i> Review Request</h2>
            <a href="staff-pending-requests.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Requests
            </a>
        </div>

        <!-- If already processed — show banner, hide action buttons -->
        <?php if (!$is_pending): ?>
        <div class="status-banner <?php echo strtolower($req['status']); ?>">
            <i class="fas fa-<?php echo $req['status']==='Approved' ? 'check-circle' : 'times-circle'; ?>"></i>
            This request has already been <strong><?php echo $req['status']; ?></strong>
            <?php if ($req['approved_by']): ?> by <strong><?php echo htmlspecialchars($req['approved_by']); ?></strong><?php endif; ?>.
        </div>
        <?php endif; ?>

        <!-- Main detail card -->
        <div class="detail-card">

            <!-- Header strip -->
            <div class="card-header">
                <div>
                    <div class="student-title"><?php echo htmlspecialchars($req['student_name']); ?></div>
                    <div class="serial-no"><?php echo htmlspecialchars($req['request_serial']); ?></div>
                </div>
                <span class="pass-badge-header <?php echo $is_dp ? 'dp' : 'ex'; ?>">
                    <i class="fas fa-<?php echo $is_dp ? 'clock' : 'calendar-alt'; ?>"></i>
                    <?php echo $is_dp ? 'Day Pass' : 'Extended Pass'; ?>
                </span>
            </div>

            <div class="card-body">

                <!-- Student Info -->
                <div class="section-title"><i class="fas fa-user"></i> Student Information</div>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Roll Number</label>
                        <div class="val highlight"><?php echo htmlspecialchars($req['roll_no']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Class</label>
                        <div class="val"><?php echo htmlspecialchars($req['class_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Mobile</label>
                        <div class="val"><?php echo htmlspecialchars($req['phone_no']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Parent/Guardian Mobile</label>
                        <div class="val"><?php echo $parent_phone ? htmlspecialchars($parent_phone) : '—'; ?></div>
                    </div>
                    <?php if ($parent_name): ?>
                    <div class="info-item">
                        <label>Parent / Guardian Name</label>
                        <div class="val"><?php echo htmlspecialchars($parent_name); ?></div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Hostel Info -->
                <div class="section-title"><i class="fas fa-building"></i> Hostel Details</div>
                <div class="info-grid" style="margin-bottom:22px;">
                    <div class="info-item">
                        <label>Hostel</label>
                        <div class="val"><?php echo htmlspecialchars($req['hostel_type']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Block</label>
                        <div class="val"><?php echo htmlspecialchars($req['block_name']); ?></div>
                    </div>
                </div>

                <!-- Pass / Visit Info -->
                <div class="section-title"><i class="fas fa-map-marker-alt"></i> Visit Details</div>
                <div class="info-grid" style="margin-bottom:14px;">
                    <div class="info-item">
                        <label>Going To (District)</label>
                        <div class="val highlight"><?php echo htmlspecialchars($req['district']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Out Date</label>
                        <div class="val"><?php echo date('d M Y', strtotime($req['out_date'])); ?></div>
                    </div>
                    <?php if (!$is_dp && $req['expected_return_date']): ?>
                    <div class="info-item">
                        <label>Expected Return</label>
                        <div class="val"><?php echo date('d M Y', strtotime($req['expected_return_date'])); ?></div>
                    </div>
                    <?php endif; ?>
                    <div class="info-item">
                        <label>Submitted On</label>
                        <div class="val"><?php echo date('d M Y, h:i A', strtotime($req['created_at'])); ?></div>
                    </div>
                </div>

                <?php if ($purpose_text && $purpose_text !== 'Not specified'): ?>
                <div class="info-full" style="margin-bottom:22px;">
                    <label>Purpose / Reason</label>
                    <div class="val"><?php echo htmlspecialchars($purpose_text); ?></div>
                </div>
                <?php endif; ?>

                <!-- Application File + Photo Preview -->
                <div class="section-title"><i class="fas fa-paperclip"></i> Uploaded Documents</div>
                <div class="files-section">

                    <!-- Application document -->
                    <div class="file-card">
                        <div class="file-card-header"><i class="fas fa-file-alt"></i> Application</div>
                        <div class="file-card-body">
                            <?php
                            $app_file = $req['application_file'] ?? '';
                            if ($app_file && file_exists($app_file)):
                                if ($is_image($app_file)): ?>
                                    <img src="<?php echo htmlspecialchars($app_file); ?>" alt="Application">
                                <?php else: ?>
                                    <i class="fas fa-file-pdf pdf-icon"></i>
                                    <div style="font-size:13px;color:#666;">PDF Document</div>
                                <?php endif; ?>
                                <a href="<?php echo htmlspecialchars($app_file); ?>" target="_blank">
                                    <i class="fas fa-external-link-alt"></i> Open
                                </a>
                            <?php else: ?>
                                <div class="no-file"><i class="fas fa-exclamation-circle"></i> No file uploaded</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- ✅ FIXED: Student Photo Display -->
                    <div class="file-card">
                        <div class="file-card-header"><i class="fas fa-user-circle"></i> Student Photo</div>
                        <div class="file-card-body">
                            <?php
                            // Check if student_photo column exists and has value
                            $photo = $req['student_photo'] ?? '';
                            if (!empty($photo) && file_exists($photo)): ?>
                                <!-- ✅ Show Photo with Zoom on Click -->
                                <img src="<?php echo htmlspecialchars($photo); ?>" 
                                     alt="Student Photo" 
                                     onclick="openImageModal(this.src)"
                                     style="cursor: zoom-in;">
                                <a href="<?php echo htmlspecialchars($photo); ?>" 
                                   download 
                                   style="display: inline-block; margin-top: 10px;">
                                    <i class="fas fa-download"></i> Download Photo
                                </a>
                            <?php else: ?>
                                <!-- No Photo Available -->
                                <div class="no-file" style="padding:30px 0;">
                                    <i class="fas fa-user-circle" 
                                       style="font-size:48px;color:#ddd;display:block;margin-bottom:8px;"></i>
                                    <div style="font-size:13px;color:#999;">No photo uploaded</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>

                <!-- Rejection reason if rejected -->
                <?php if ($req['status'] === 'Rejected' && $req['rejection_reason']): ?>
                <div class="info-full">
                    <label>Rejection Reason</label>
                    <div class="val" style="border-left:4px solid #e74c3c;">
                        <?php echo htmlspecialchars($req['rejection_reason']); ?>
                    </div>
                </div>
                <?php endif; ?>

            </div><!-- /card-body -->

            <!-- Approve + Reject buttons — only if still Pending -->
            <?php if ($is_pending): ?>
            <div class="action-bar">
                <!-- Approve: goes to approve-request.php which redirects to correct manual form -->
                <a href="approve-request.php?id=<?php echo $req['id']; ?>" class="btn-approve">
                    <i class="fas fa-check"></i> Approve — Open Form
                </a>
                <button class="btn-reject-page" onclick="openReject(<?php echo $req['id']; ?>)">
                    <i class="fas fa-times"></i> Reject
                </button>
            </div>
            <?php endif; ?>

        </div><!-- /detail-card -->
    </div>

    <!-- Reject modal -->
    <div class="modal-overlay" id="rejectModal">
        <div class="modal-box">
            <h3><i class="fas fa-times-circle" style="color:#e74c3c;"></i> Reject Request</h3>
            <p style="margin-bottom:12px;color:#666;font-size:14px;">Enter reason (student will see this):</p>
            <textarea id="rejectReason" placeholder="e.g. Incomplete application, Documents missing..."></textarea>
            <div class="modal-actions">
                <button class="btn-cancel-modal" onclick="closeReject()">Cancel</button>
                <form id="rejectForm" method="POST" action="reject-request.php">
                    <input type="hidden" name="request_id" id="rejectRequestId">
                    <input type="hidden" name="rejection_reason" id="rejectReasonInput">
                    <input type="hidden" name="redirect_to" value="view-request-details.php?id=<?php echo $req['id']; ?>">
                    <button type="button" class="btn-confirm-reject" onclick="confirmReject()">Confirm Reject</button>
                </form>
            </div>
        </div>
    </div>

    <!-- ✅ Image Zoom Modal -->
    <div id="imageModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:9999; cursor:zoom-out;" onclick="closeImageModal()">
        <img id="modalImage" style="position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); max-width:90%; max-height:90%; border-radius:8px; box-shadow:0 10px 40px rgba(0,0,0,0.5);">
        <button onclick="closeImageModal()" style="position:absolute; top:20px; right:20px; background:white; border:none; border-radius:50%; width:40px; height:40px; font-size:20px; cursor:pointer; box-shadow:0 2px 10px rgba(0,0,0,0.3);">×</button>
    </div>

    <script>
        // Image zoom modal functions
        function openImageModal(src) {
            document.getElementById('modalImage').src = src;
            document.getElementById('imageModal').style.display = 'block';
            document.body.style.overflow = 'hidden'; // Prevent background scrolling
        }

        function closeImageModal() {
            document.getElementById('imageModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Close on ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeImageModal();
        });

        // Reject modal functions
        function openReject(id) {
            document.getElementById('rejectRequestId').value = id;
            document.getElementById('rejectReason').value = '';
            document.getElementById('rejectModal').classList.add('active');
        }
        function closeReject() {
            document.getElementById('rejectModal').classList.remove('active');
        }
        function confirmReject() {
            const reason = document.getElementById('rejectReason').value.trim();
            if (!reason) { alert('Please enter a rejection reason!'); return; }
            document.getElementById('rejectReasonInput').value = reason;
            document.getElementById('rejectForm').submit();
        }
        document.getElementById('rejectModal').addEventListener('click', function(e) {
            if (e.target === this) closeReject();
        });
    </script>
    <?php include 'staff-footer.php'; ?>
</body>
</html>
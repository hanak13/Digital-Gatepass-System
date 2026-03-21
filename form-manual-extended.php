<?php
// ============================================================
// FILE: form-manual-extended.php
// PURPOSE: Manual entry form for Extended Leave (EX) pass
//          Long-term / home-going student log
// LANG KEYS: form_ext_* | form_shared_*
// ============================================================
include 'security-check.php';
include 'db_connect.php'; 
require_once 'uppercase-sanitizer.php';
require_once 'lang-helper.php';

// Auto-fill from approved request
$request_id_to_update = '';
if (isset($_GET['request_id']) && isset($_SESSION['approve_request'])) {
    $req = $_SESSION['approve_request'];
    $auto_fill = [
        'student_name' => $req['student_name'] ?? '',
        'roll_no' => $req['roll_no'] ?? '',
        'room_no' => $req['room_no'] ?? '',
        'class_name' => $req['class_name'] ?? '',
        'academic_year' => $req['academic_year'] ?? '',
        'block_name' => $req['block_name'] ?? $_SESSION['block_name'],
        'hostel_type' => $req['hostel_type'] ?? $_SESSION['hostel_type'],
        'phone_no' => $req['phone_no'] ?? '',
        'parent_contact' => $req['parent_contact'] ?? '',
        'parent_incharge_name' => $req['parent_incharge_name'] ?? '',
        'district' => $req['district'] ?? '',
        'expected_return_date' => $req['expected_return_date'] ?? '',
        'reason' => $req['reason'] ?? '',
        'teacher_name'  => $req['teacher_name']  ?? '',
        'dp_name'       => $req['dp_name']       ?? '',
        'application_file' => $req['application_file'] ?? ''
    ];
    $request_id_to_update = $_GET['request_id'];
}

// ✅ Check if staff has hostel/block assigned
if (!isset($_SESSION['hostel_type']) || !isset($_SESSION['block_name'])) {
    die("<!DOCTYPE html><html><head><meta charset='UTF-8'><link rel='stylesheet' href='toast.css'><script src='toast.js'></script></head><body><div id='toast-container'></div><script>showToast('Error: Your account is not assigned to a hostel/block. Contact admin.', 'error', 4000); setTimeout(() => window.location='staff-options.php', 4000);</script></body></html>");
}

// Generate next Serial No with new format: [Block][Hostel][EX][YYMM][XXXX]
$auto_serial = getNextSerial($conn, 'EX', $_SESSION['block_name'], $_SESSION['hostel_type']); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= t('form_ext_page_title') ?></title>
    <?php include 'session-monitor-header.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="toast.css">
    <script src="toast.js"></script>
    <script src="uppercase-input-solution.js"></script>
    <style>
    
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

        body { padding: 20px; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .main-content { margin-left: 250px; padding: 20px; }
        .form-container {
            max-width: 900px; margin: 20px auto; background: white; 
            padding: 30px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-top: 5px solid #166534;
        }
        .header-box { text-align: center; margin-bottom: 20px; color: #166534; }
        .assignment-info {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 10px;
        }
        .info-badge {
            background: #dcfce7;
            color: #166534;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .input-group { margin-bottom: 15px; }
        .input-group.full-width { grid-column: span 2; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #555; font-size: 14px; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; }
        .locked { background-color: #f0fdf4; color: #64748b; font-weight: bold; cursor: not-allowed; }
        .serial-display {
            font-family: 'Courier New', monospace;
            font-size: 18px;
            color: #166534;
            background: #f0fdf4;
            padding: 10px 15px;
            border-radius: 6px;
            border: 2px solid #16a34a;
        }
        .btn-group { display: flex; gap: 15px; margin-top: 20px; grid-column: span 2; }
        .btn { flex: 1; padding: 15px; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; color: #201f1e; transition: 0.3s; }
        .btn-save { background-color: #10b981; }
        .btn-print { background-color: #166534; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 8px 16px rgba(0,0,0,0.2); }
        
        /* Dropdown with "Other" option */
        .manual-input {
            display: none;
            margin-top: 5px;
        }
        
        /* Camera Section Styling */
        .camera-box { 
            border: 2px dashed #16a34a; 
            padding: 15px; text-align: center; border-radius: 8px; 
            background: #f0fdf4; margin-bottom: 15px;
            grid-column: span 2;
        }
        #video { width: 100%; max-width: 350px; border-radius: 8px; display: none; margin: 10px auto; border: 3px solid #333; }
        #canvas { display: none; }
        #photo_preview { width: 100%; max-width: 350px; display: none; margin: 10px auto; border-radius: 8px; border: 3px solid #10b981; }
        
        .camera-btn { background: #16a34a; color: #201f1e; padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; margin: 5px; }
        .camera-btn:hover { background: #0284c7; }
        .capture-btn { background: #dc2626; display: none; }
        
        .section-header {
            grid-column: span 2;
            background: #f0fdf4;
            padding: 10px 15px;
            border-radius: 5px;
            margin-top: 15px;
            margin-bottom: 5px;
            font-weight: 600;
            color: #1e293b;
            border-left: 4px solid #16a34a;
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="form-container">
            <div class="header-box">
                <h2><?= t('form_ext_heading') ?></h2>
                <p><?= t('form_ext_sub') ?></p>
                
                <div class="assignment-info">
                    <span class="info-badge">
                        <i class="fas fa-building"></i> <?php echo $_SESSION['hostel_type']; ?>
                    </span>
                    <span class="info-badge">
                        <i class="fas fa-door-open"></i> <?php echo $_SESSION['block_name']; ?>
                    </span>
                </div>
            </div>

            <form action="process-entry.php" method="POST" enctype="multipart/form-data" class="form-grid">
                <input type="hidden" name="pass_type" value="EX">
                <input type="hidden" name="request_id" value="<?php echo $request_id_to_update; ?>">
                
                <div class="input-group">
                    <label><?= t('form_ext_lbl_serial') ?></label>
                    <input type="text" name="serial_no" value="<?php echo $auto_serial; ?>" class="locked serial-display" readonly>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_out_date') ?></label>
                    <input type="date" name="out_date" value="<?php echo date('Y-m-d'); ?>" readonly class="locked">
                </div>

                <!-- SECTION: Student Information -->
                <div class="section-header">
                    <i class="fas fa-user"></i> <?= t('form_ext_section_student') ?>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_student_name') ?></label>
                    <input type="text" name="student_name" value="<?php echo htmlspecialchars($auto_fill['student_name'] ?? ''); ?>" style="text-transform: uppercase;" required>
                </div>
                
                <div class="input-group">
                    <label><?= t('form_ext_lbl_roll') ?></label>
                    <input type="text" name="roll_no" value="<?php echo htmlspecialchars($auto_fill['roll_no'] ?? ''); ?>" required>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_room') ?></label>
                    <input type="text" name="room_no" value="<?php echo htmlspecialchars($auto_fill['room_no'] ?? ''); ?>" placeholder="<?= t('form_ext_lbl_room_placeholder') ?>" required>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_class') ?></label>
                    <select name="class_select" id="classSelect" onchange="toggleManual('classSelect', 'manualClass')" required>
                        <option value=""><?= t('form_shared_select_programme') ?></option>
                        <?php
                        // Fetch programmes from database grouped by category
                        $res = mysqli_query($conn, "SELECT * FROM programmes ORDER BY category, prog_name");
                        $current_category = '';
                        $selected_class = $auto_fill['class_name'] ?? '';
                        
                        if(mysqli_num_rows($res) > 0) {
                            while ($row = mysqli_fetch_assoc($res)) {
                                if($row['category'] != $current_category) {
                                    if($current_category != '') echo '</optgroup>';
                                    $current_category = $row['category'];
                                    $category_labels = [
                                        'UG-Science' => '🔬 B.Sc Honours - Science',
                                        'UG-Arts' => '📚 B.A Honours - Arts',
                                        'UG-Commerce' => '💼 Commerce & Professional',
                                        'PG-Science' => '🎓 M.Sc - Science',
                                        'PG-Arts' => '🎓 M.A - Arts',
                                        'PG-Commerce' => '🎓 M.Com - Commerce'
                                    ];
                                    $label = $category_labels[$current_category] ?? $current_category;
                                    echo "<optgroup label='$label'>";
                                }
                                $selected = ($row['prog_name'] == $selected_class) ? 'selected' : '';
                                echo "<option value='".$row['prog_name']."' $selected>".$row['prog_name']."</option>";
                            }
                            if($current_category != '') echo '</optgroup>';
                        } else {
                            echo "<option value='BCA'>BCA</option>";
                            echo "<option value='BBA'>BBA</option>";
                            echo "<option value='B.Sc (Hons) Computer Science'>B.Sc (Hons) Computer Science</option>";
                            echo "<option value='B.Com (Hons)'>B.Com (Hons)</option>";
                        }
                        ?>
                        <option value="other"><?= t('form_shared_other_manual') ?></option>
                    </select>
                    <input type="text" name="manual_class" id="manualClass" class="manual-input" placeholder="<?= t('form_shared_type_programme') ?>" style="text-transform: uppercase;">
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_year') ?></label>
                    <select name="academic_year" required>
                        <option value=""><?= t('form_shared_select_year') ?></option>
                        <option value="1st Year" <?php echo ($auto_fill['academic_year'] ?? '') == '1st Year' ? 'selected' : ''; ?>><?= t('form_shared_1st_year') ?></option>
                        <option value="2nd Year" <?php echo ($auto_fill['academic_year'] ?? '') == '2nd Year' ? 'selected' : ''; ?>><?= t('form_shared_2nd_year') ?></option>
                        <option value="3rd Year" <?php echo ($auto_fill['academic_year'] ?? '') == '3rd Year' ? 'selected' : ''; ?>><?= t('form_shared_3rd_year') ?></option>
                        <option value="4th Year" <?php echo ($auto_fill['academic_year'] ?? '') == '4th Year' ? 'selected' : ''; ?>><?= t('form_shared_4th_year') ?></option>
                    </select>
                </div>

                <div class="input-group full-width">
                    <label><?= t('form_ext_lbl_hostel') ?></label>
                    <div style="display: flex; gap: 10px;">
                        <input type="text" name="hostel_type" value="<?php echo $_SESSION['hostel_type']; ?>" class="locked" readonly style="flex: 1;">
                        <input type="text" name="block_name" value="<?php echo $_SESSION['block_name']; ?>" class="locked" readonly style="flex: 1;">
                    </div>
                </div>

                <!-- SECTION: Contact Information -->
                <div class="section-header">
                    <i class="fas fa-phone"></i> <?= t('form_ext_section_contact') ?>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_phone') ?></label>
                    <input type="tel" name="phone_no" value="<?php echo htmlspecialchars($auto_fill['phone_no'] ?? ''); ?>" pattern="[6-9][0-9]{9}" placeholder="<?= t('form_shared_phone_placeholder') ?>" required>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_parent_phone') ?></label>
                    <input type="tel" name="parent_contact" value="<?php echo htmlspecialchars($auto_fill['parent_contact'] ?? ''); ?>" pattern="[6-9][0-9]{9}" placeholder="<?= t('form_shared_phone_placeholder') ?>" required>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_parent_name') ?></label>
                    <input type="text" name="parent_incharge_name" value="<?php echo htmlspecialchars($auto_fill['parent_incharge_name'] ?? ''); ?>" placeholder="<?= t('form_ext_lbl_parent_placeholder') ?>" required>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_district') ?></label>
                    <select name="dist_select" id="distSelect" onchange="toggleManual('distSelect', 'manualDist')" required>
                        <option value=""><?= t('form_shared_select_district') ?></option>
                        <?php
                        $res = mysqli_query($conn, "SELECT * FROM districts ORDER BY dist_name");
                        $selected_district = $auto_fill['district'] ?? '';
                        
                        if(mysqli_num_rows($res) > 0) {
                            while ($row = mysqli_fetch_assoc($res)) {
                                $selected = ($row['dist_name'] == $selected_district) ? 'selected' : '';
                                echo "<option value='".$row['dist_name']."' $selected>".$row['dist_name']."</option>";
                            }
                        }
                        ?>
                        <option value="other"><?= t('form_shared_other_district') ?></option>
                    </select>
                    <input type="text" name="manual_dist" id="manualDist" class="manual-input" placeholder="<?= t('form_shared_type_district') ?>">
                </div>

                <!-- SECTION: Leave Details -->
                <div class="section-header">
                    <i class="fas fa-calendar-alt"></i> <?= t('form_ext_section_leave') ?>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_out_time') ?></label>
                    <input type="text" name="out_time" value="<?php echo date('H:i:s'); ?>" readonly class="locked">
                </div>

                <div class="input-group">
                    <label><i class="fas fa-calendar-check"></i> <?= t('form_ext_lbl_return_date') ?> <span style="color: #dc2626;">*</span></label>
                    <input type="date" name="expected_return_date" value="<?php echo htmlspecialchars($auto_fill['expected_return_date'] ?? ''); ?>" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                    <small style="color: #64748b; font-size: 11px;">
                        <i class="fas fa-info-circle"></i> <?= t('form_ext_return_hint') ?>
                    </small>
                </div>

                <div class="input-group full-width">
                    <label><?= t('form_ext_lbl_reason') ?></label>
                    <textarea name="reason" rows="2" required><?php echo htmlspecialchars($auto_fill['reason'] ?? ''); ?></textarea>
                </div>

                <!-- SECTION: Approval Details -->
                <div class="section-header">
                    <i class="fas fa-user-check"></i> <?= t('form_ext_section_approval') ?>
                </div>

                <div class="input-group">
                    <label><?= t('form_ext_lbl_teacher') ?></label>
                    <input type="text" name="teacher_name" value="<?php echo htmlspecialchars($auto_fill['teacher_name'] ?? ''); ?>" required>
                </div>
                
                <?php if (($auto_fill['hostel_type'] ?? $_SESSION['hostel_type'] ?? '') === 'Girls Hostel'): ?>
                <div class="input-group">
                    <label><?= t('form_ext_lbl_dp') ?> <small>(<?= t('form_ext_dp_note') ?>)</small></label>
                    <input type="text" name="dp_name" value="<?php echo htmlspecialchars($auto_fill['dp_name'] ?? ''); ?>" placeholder="<?= t('form_ext_dp_placeholder') ?>">
                </div>
                <?php endif; ?>
                
                <!-- ✅ CAMERA SECTION -->
                <div class="camera-box">
                    <label style="font-weight: bold; color: #333; display: block; margin-bottom: 10px;">
                        <i class="fas fa-camera"></i> <?= t('form_ext_section_photo') ?>
                    </label>
                    
                    <?php if (!empty($auto_fill['application_file']) && file_exists($auto_fill['application_file'])): ?>
                    <div style="background:#dcfce7; border:1px solid #16a34a; border-radius:8px; padding:10px; margin-bottom:10px;">
                        <i class="fas fa-check-circle" style="color:#16a34a;"></i>
                        <strong><?= t('form_shared_file_uploaded') ?></strong><br>
                        <?php $ext = strtolower(pathinfo($auto_fill['application_file'], PATHINFO_EXTENSION));
                              if (in_array($ext, ['jpg','jpeg','png'])): ?>
                        <img src="<?= htmlspecialchars($auto_fill['application_file']) ?>"
                             style="max-width:100%; max-height:200px; margin-top:8px; border-radius:6px; display:block;">
                        <?php else: ?>
                        <a href="<?= htmlspecialchars($auto_fill['application_file']) ?>" target="_blank"
                           style="color:#166534; font-weight:bold;">
                            <i class="fas fa-file-pdf"></i> <?= t('form_shared_view_file') ?>
                        </a>
                        <?php endif; ?>
                        <input type="hidden" name="existing_application_file" value="<?= htmlspecialchars($auto_fill['application_file']) ?>">
                    </div>
                    <?php endif; ?>
                    <input type="file" name="application_file" id="fileInput" 
                           accept=".pdf,.jpg,.png,.jpeg"
                           onchange="previewFile(this)">
                    
                    <!-- Live file preview -->
                    <div id="file-preview-box" style="display:none; margin:10px 0; padding:10px;
                         background:#f0fdf4; border:1px solid #16a34a; border-radius:8px;">
                        <img id="preview-img" src="" alt="Preview"
                             style="display:none; max-width:100%; max-height:220px;
                                    border-radius:6px; margin-bottom:6px;">
                        <div id="preview-pdf" style="display:none; text-align:center;">
                            <div style="font-size:40px;">📄</div>
                            <div id="preview-pdf-name" style="font-size:12px; color:#166534; font-weight:600;"></div>
                        </div>
                        <div id="preview-info" style="font-size:11px; color:#166534; margin-top:6px;">
                            <i class="fas fa-check-circle"></i>
                            <span id="preview-filename"></span> — <span id="preview-filesize"></span>
                            <button type="button" onclick="clearFilePreview()"
                                    style="margin-left:10px; background:#dc2626; color:white; border:none;
                                           border-radius:4px; padding:2px 8px; font-size:10px; cursor:pointer;">
                                ✕ Remove
                            </button>
                        </div>
                    </div>
                    <p style="font-size: 12px; color: #666; margin: 5px 0;">OR</p>
                    <input type="hidden" name="webcam_image" id="webcam_image">
                    
                    <video id="video" autoplay playsinline></video>
                    <canvas id="canvas"></canvas>
                    <img id="photo_preview" alt="Captured Photo">
                    <button type="button" class="camera-btn" onclick="startCamera()">
                        <i class="fas fa-video"></i> <?= t('form_ext_btn_camera') ?>
                    </button>
                    <button type="button" class="camera-btn capture-btn" id="snapBtn" onclick="takeSnapshot()">
                        <i class="fas fa-dot-circle"></i> <?= t('form_ext_btn_capture') ?>
                    </button>
                </div>

                <div class="btn-group">
                    <button type="submit" name="action" value="save" class="btn btn-save"><?= t('form_ext_btn_save') ?></button>
                    <button type="submit" name="action" value="print" class="btn btn-print"><?= t('form_ext_btn_print') ?></button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleManual(selectId, inputId) {
            var select = document.getElementById(selectId);
            var input = document.getElementById(inputId);
            if(select && input) {
                input.style.display = (select.value === 'other') ? 'block' : 'none';
                if(select.value !== 'other') {
                    input.value = '';
                }
            }
        }

        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const photoPreview = document.getElementById('photo_preview');
        const webcamInput = document.getElementById('webcam_image');
        const snapBtn = document.getElementById('snapBtn');
        const fileInput = document.getElementById('fileInput');
        let stream = null;

        function startCamera() {
            const constraints = {
                video: {
                    facingMode: { ideal: "environment" },
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                }
            };

            navigator.mediaDevices.getUserMedia(constraints)
                .then(mediaStream => {
                    stream = mediaStream;
                    video.style.display = "block";
                    photoPreview.style.display = "none";
                    snapBtn.style.display = "inline-block";
                    video.srcObject = stream;
                    
                    if(fileInput) fileInput.value = ""; 
                    webcamInput.value = "";
                })
                .catch(err => {
                    showToast("Camera Error: " + err, 'error', 4000);
                });
        }

        function takeSnapshot() {
            if (!video.srcObject) return;

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            
            const dataURL = canvas.toDataURL('image/jpeg');
            webcamInput.value = dataURL; 
            
            photoPreview.src = dataURL;
            photoPreview.style.display = "block";
            
            if (stream) {
                const tracks = stream.getTracks();
                tracks.forEach(track => track.stop());
                video.style.display = "none";
                snapBtn.style.display = "none";
            }
        }
    </script>
    <div id="toast-container"></div>

<script>
// ── File select preview ────────────────────────────────────────
function previewFile(input) {
    const file = input.files[0];
    if (!file) return;

    const box     = document.getElementById('file-preview-box');
    const imgEl   = document.getElementById('preview-img');
    const pdfEl   = document.getElementById('preview-pdf');
    const pdfName = document.getElementById('preview-pdf-name');

    box.style.display = 'block';
    document.getElementById('preview-filename').textContent = file.name;
    document.getElementById('preview-filesize').textContent = (file.size / 1024).toFixed(1) + ' KB';

    const ext = file.name.split('.').pop().toLowerCase();

    if (['jpg','jpeg','png'].includes(ext)) {
        imgEl.style.display = 'block';
        pdfEl.style.display = 'none';
        const reader = new FileReader();
        reader.onload = e => { imgEl.src = e.target.result; };
        reader.readAsDataURL(file);
    } else if (ext === 'pdf') {
        imgEl.style.display  = 'none';
        pdfEl.style.display  = 'block';
        pdfName.textContent  = file.name;
    }
}

// ── Clear file preview ─────────────────────────────────────────
function clearFilePreview() {
    const fi = document.getElementById('fileInput');
    if (fi) fi.value = '';
    const box = document.getElementById('file-preview-box');
    if (box) box.style.display = 'none';
}

// ── Camera capture preview ─────────────────────────────────────
// After takeSnapshot(), also show in preview box
const _origTakeSnapshot = window.takeSnapshot;
document.addEventListener('DOMContentLoaded', function() {
    // Hook into capture button - show preview-box with captured image
    const snapBtn = document.getElementById('snapBtn');
    if (snapBtn) {
        snapBtn.addEventListener('click', function() {
            setTimeout(() => {
                const photoPreview = document.getElementById('photo_preview');
                const webcamImg    = document.getElementById('webcam_image');
                if (photoPreview && photoPreview.src && photoPreview.src !== window.location.href) {
                    const box   = document.getElementById('file-preview-box');
                    const imgEl = document.getElementById('preview-img');
                    const pdfEl = document.getElementById('preview-pdf');
                    if (box && imgEl) {
                        box.style.display   = 'block';
                        imgEl.style.display = 'block';
                        imgEl.src           = photoPreview.src;
                        pdfEl.style.display = 'none';
                        document.getElementById('preview-filename').textContent = '<?= t('form_shared_camera_capture') ?>';
                        document.getElementById('preview-filesize').textContent = '';
                    }
                }
            }, 300); // wait for canvas to render
        });
    }
});
</script>
<?php include 'staff-footer.php'; ?>
</body>
</html>
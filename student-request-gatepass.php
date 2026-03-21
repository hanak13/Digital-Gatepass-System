<?php
// ─────────────────────────────────────────────
// student-request-gatepass.php
// Step 1: Student fills gate pass request form
// No login required — open form
// ─────────────────────────────────────────────
session_start();
require_once 'db_connect.php';
require_once 'lang-helper.php'; // Load language translations

// Student page flag — navbar ko pata chale (USER: STUDENT dikhane ke liye)
$_SESSION["is_student_page"] = true;

// Generate CSRF token
$csrf = generateCSRFToken();

// Fetch classes and districts from DB
$classes   = mysqli_query($conn, "SELECT class_name FROM classes ORDER BY class_name");
$districts = mysqli_query($conn, "SELECT dist_name FROM districts ORDER BY dist_name");

// Error message agar koi ho session se
$error = $_SESSION['form_error'] ?? '';
$old   = $_SESSION['form_data'] ?? [];  // Failed submission ka data re-fill karne ke liye
unset($_SESSION['form_error'], $_SESSION['form_data']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= t('gatepass_page_title') ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
<!-- Select2 for searchable dropdowns -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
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
    --bg: #f5f3ef;
    --card: #ffffff;
    --primary: #1a3a2a;
    --accent: #c8a96e;
    --text: #2c2c2c;
    --muted: #7a7a7a;
    --border: #e0dbd0;
    --error: #c0392b;
    --radius: 10px;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    padding: 0 1rem 2rem;
}
/* ── Header ── */
.header {
    text-align: center;
    margin-bottom: 2rem;
}
.header h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(1.6rem, 4vw, 2.2rem);
    color: var(--primary);
}
.header p { color: var(--muted); margin-top: .4rem; font-size: .92rem; }

/* ── Card ── */
.card {
    background: var(--card);
    border-radius: var(--radius);
    border: 1px solid var(--border);
    max-width: 780px;
    margin: 0 auto;
    padding: 2rem 2.5rem;
    box-shadow: 0 4px 24px rgba(0,0,0,.06);
}

/* ── Section divider ── */
.section-label {
    font-size: .72rem;
    font-weight: 600;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--accent);
    border-bottom: 1px solid var(--border);
    padding-bottom: .5rem;
    margin: 1.8rem 0 1.2rem;
}

/* ── Grid ── */
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
@media(max-width:560px) { .grid-2 { grid-template-columns: 1fr; } .card { padding: 1.2rem; } }

/* ── Form elements ── */
.field { display: flex; flex-direction: column; gap: .38rem; }
label { font-size: .82rem; font-weight: 500; color: var(--muted); }
label span.req { color: var(--error); margin-left: 2px; }
input, select, textarea {
    width: 100%;
    padding: .6rem .85rem;
    border: 1.5px solid var(--border);
    border-radius: 7px;
    font-family: inherit;
    font-size: .93rem;
    color: var(--text);
    background: #fafaf8;
    transition: border .2s;
    outline: none;
}
input:focus, select:focus, textarea:focus { border-color: var(--primary); background: #fff; }
textarea { resize: vertical; min-height: 80px; }

/* ── Pass type cards ── */
/* 2 columns only — FV removed (Teachers ke liye) */
.pass-types { display: grid; grid-template-columns: repeat(2,1fr); gap: .75rem; max-width: 420px; }
@media(max-width:500px) { .pass-types { grid-template-columns: 1fr; } }
.pass-card {
    border: 2px solid var(--border);
    border-radius: var(--radius);
    padding: .9rem;
    cursor: pointer;
    transition: all .2s;
    text-align: center;
    position: relative;
}
.pass-card input[type=radio] { position: absolute; opacity: 0; }
.pass-card .icon { font-size: 1.6rem; display: block; margin-bottom: .4rem; }
.pass-card .title { font-weight: 600; font-size: .9rem; color: var(--primary); }
.pass-card .desc { font-size: .75rem; color: var(--muted); margin-top: .2rem; }
.pass-card.selected { border-color: var(--primary); background: #f0f7f2; }

/* ── Extended-only fields ── */
#extended-fields { display: none; }
#extended-fields.show { display: block; }
/* ── Day Pass return time field ── */
#daypass-fields { display: none; }
#daypass-fields.show { display: block; }

/* ── File upload ── */
.file-area {
    border: 2px dashed var(--border);
    border-radius: var(--radius);
    padding: 1.2rem;
    text-align: center;
    cursor: pointer;
    transition: border-color .2s;
    position: relative;
}
.file-area:hover { border-color: var(--accent); }
.file-area input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
.file-area p { font-size: .85rem; color: var(--muted); }
.file-name { font-size: .82rem; color: var(--primary); margin-top: .4rem; font-weight: 500; }

/* ── Error box ── */
.error-box {
    background: #fdf0ef;
    border: 1px solid #e8b4b0;
    color: var(--error);
    border-radius: 8px;
    padding: .85rem 1rem;
    font-size: .88rem;
    margin-bottom: 1.2rem;
}

/* ── Submit button ── */
.btn-submit {
    width: 100%;
    padding: .9rem;
    background: var(--primary);
    color: #fff;
    border: none;
    border-radius: var(--radius);
    font-family: inherit;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    letter-spacing: .04em;
    margin-top: 1.5rem;
    transition: background .2s, transform .1s;
}
.btn-submit:hover { background: #254d38; }
.btn-submit:active { transform: scale(.98); }

.note { font-size: .78rem; color: var(--muted); text-align: center; margin-top: .8rem; }

/* ── Select2 custom styling — theme match ── */
.select2-container .select2-selection--single {
    height: auto !important;
    padding: .6rem .85rem !important;
    border: 1.5px solid var(--border) !important;
    border-radius: 7px !important;
    font-family: inherit !important;
    font-size: .93rem !important;
    background: #fafaf8 !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 1.4 !important;
    color: var(--text) !important;
    padding-left: 0 !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 100% !important;
    top: 0 !important;
}
.select2-container--default.select2-container--focus .select2-selection--single,
.select2-container--default.select2-container--open .select2-selection--single {
    border-color: var(--primary) !important;
    background: #fff !important;
    outline: none !important;
}
.select2-dropdown {
    border: 1.5px solid var(--primary) !important;
    border-radius: 7px !important;
    font-family: 'DM Sans', sans-serif !important;
    font-size: .9rem !important;
}
.select2-container--default .select2-results__option--highlighted {
    background-color: var(--primary) !important;
}
.select2-search--dropdown .select2-search__field {
    border: 1.5px solid var(--border) !important;
    border-radius: 5px !important;
    padding: .45rem .7rem !important;
    font-family: inherit !important;
}
.select2-container { width: 100% !important; }
</style>
</head>
<body>

<?php require_once 'navbar.php'; // Navbar — session already started above ?>
<?php include 'lang-switcher.php'; // Floating language switcher UI ?>

<div class="header">
    <h1><?= t('gatepass_header_title') ?></h1>
    <p><?= t('gatepass_header_sub') ?></p>
</div>

<div class="card">

    <?php if ($error): ?>
        <div class="error-box">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Form action = submit-pass-request.php -->
    <form action="submit-pass-request.php" method="POST" enctype="multipart/form-data" id="passForm">

        <!-- CSRF token -->
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

        <!-- ── Section: Student Info ── -->
        <div class="section-label"><?= t('section_student_details') ?></div>

        <div class="grid-2">
            <div class="field">
                <label><?= t('label_full_name') ?> <span class="req">*</span></label>
                <input type="text" name="student_name" required maxlength="100"
                    value="<?= htmlspecialchars($old['student_name'] ?? '') ?>"
                    placeholder="<?= t('placeholder_name') ?>">
            </div>
            <div class="field">
                <label><?= t('label_roll_no') ?> <span class="req">*</span></label>
                <input type="text" name="roll_no" required maxlength="50"
                    value="<?= htmlspecialchars($old['roll_no'] ?? '') ?>">
            </div>
        </div>

        <div class="grid-2" style="margin-top:1rem">
            <div class="field">
                <label><?= t('label_class') ?> <span class="req">*</span></label>
                <select name="class_name" id="classSelect" required>
                    <option value=""><?= t('select_class') ?></option>
                    <?php while($c = mysqli_fetch_assoc($classes)): ?>
                        <option value="<?= htmlspecialchars($c['class_name']) ?>"
                            <?= ($old['class_name'] ?? '') == $c['class_name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['class_name']) ?>
                        </option>
                    <?php endwhile; ?>
                    <option value="__other__"><?= t('option_none_above') ?></option>
                </select>
                <input type="text" id="classManual" name="class_name_manual"
                    placeholder="<?= t('placeholder_class_manual') ?>"
                    style="display:none; margin-top:.5rem; width:100%; padding:10px 12px;
                           border:1.5px solid #166534; border-radius:8px; font-size:14px;
                           background:#f0fdf4; outline:none;"
                    maxlength="100"
                    value="<?= ($old['class_name_manual'] ?? '') ?>">
            </div>
            <div class="field">
                <label><?= t('label_room_no') ?></label>
                <input type="text" name="room_no" maxlength="20"
                    value="<?= htmlspecialchars($old['room_no'] ?? '') ?>"
                    placeholder="<?= t('placeholder_room') ?>">
            </div>
        </div>

        <div class="grid-2" style="margin-top:1rem">
            <div class="field">
                <label><?= t('label_hostel') ?> <span class="req">*</span></label>
                <select name="hostel_type" required id="hostelSelect">
                    <option value=""><?= t('select_hostel') ?></option>
                    <option value="Boys Hostel"  <?= ($old['hostel_type'] ?? '') == 'Boys Hostel'  ? 'selected' : '' ?>><?= t('option_boys_hostel') ?></option>
                    <option value="Girls Hostel" <?= ($old['hostel_type'] ?? '') == 'Girls Hostel' ? 'selected' : '' ?>><?= t('option_girls_hostel') ?></option>
                </select>
            </div>
            <div class="field">
                <label><?= t('label_block') ?> <span class="req">*</span></label>
                <select name="block_name" required>
                    <option value=""><?= t('select_block') ?></option>
                    <option value="Block A" <?= ($old['block_name'] ?? '') == 'Block A' ? 'selected' : '' ?>>Block A</option>
                    <option value="Block B" <?= ($old['block_name'] ?? '') == 'Block B' ? 'selected' : '' ?>>Block B</option>
                </select>
            </div>
        </div>

        <div class="grid-2" style="margin-top:1rem">
            <div class="field">
                <label><?= t('label_mobile') ?> <span class="req">*</span></label>
                <input type="tel" name="phone" id="phoneInput" required pattern="[6-9][0-9]{9}" maxlength="10"
                    value="<?= htmlspecialchars($old['phone'] ?? '') ?>"
                    placeholder="<?= t('placeholder_mobile') ?>">
            </div>
            <div class="field">
                <label><?= t('label_academic_year') ?></label>
                <select name="academic_year">
                    <option value=""><?= t('select_year') ?></option>
                    <?php
                    $years = ['1st Year','2nd Year','3rd Year','4th Year'];
                    foreach ($years as $y):
                    ?>
                        <option value="<?= $y ?>" <?= ($old['academic_year'] ?? '') == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Girls hostel: parent/in-charge name required -->
        <div class="field" style="margin-top:1rem" id="parentInchargeField">
            <label><?= t('label_parent_incharge') ?> <span class="req" id="parentInchargeReq" style="display:none">*</span></label>
            <input type="text" name="parent_incharge_name" id="parentInchargeInput" maxlength="100"
                value="<?= htmlspecialchars($old['parent_incharge_name'] ?? '') ?>"
                placeholder="<?= t('placeholder_parent_incharge') ?>">
        </div>

        <!-- ── Section: Pass Type ── -->
        <div class="section-label"><?= t('section_pass_type') ?></div>

        <div class="pass-types" id="passTypeContainer">
            <label class="pass-card <?= ($old['pass_type'] ?? '') == 'DP' ? 'selected' : '' ?>">
                <input type="radio" name="pass_type" value="DP" <?= ($old['pass_type'] ?? '') == 'DP' ? 'checked' : '' ?>>
                <span class="icon">🌤️</span>
                <div class="title"><?= t('pass_dp_title') ?></div>
                <div class="desc"><?= t('pass_dp_desc') ?></div>
            </label>
            <label class="pass-card <?= ($old['pass_type'] ?? '') == 'EX' ? 'selected' : '' ?>">
                <input type="radio" name="pass_type" value="EX" <?= ($old['pass_type'] ?? '') == 'EX' ? 'checked' : '' ?>>
                <span class="icon">📅</span>
                <div class="title"><?= t('pass_ex_title') ?></div>
                <div class="desc"><?= t('pass_ex_desc') ?></div>
            </label>
        </div>

        <!-- Extended-only: return date + purpose -->
        <div id="extended-fields" class="<?= ($old['pass_type'] ?? '') == 'EX' ? 'show' : '' ?>" style="margin-top:1rem">
            <div class="grid-2">
                <div class="field">
                    <label><?= t('label_return_date') ?> <span class="req">*</span></label>
                    <input type="date" name="return_date" id="returnDate"
                        value="<?= htmlspecialchars($old['return_date'] ?? '') ?>"
                        min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                </div>
                <div class="field">
                    <label><?= t('label_purpose') ?> <span class="req">*</span></label>
                    <input type="text" name="purpose" id="purposeInput" maxlength="255"
                        value="<?= htmlspecialchars($old['purpose'] ?? '') ?>"
                        placeholder="<?= t('placeholder_purpose') ?>">
                </div>
            </div>
        </div>

        <!-- Day Pass only: expected return time -->
        <div id="daypass-fields" class="<?= ($old['pass_type'] ?? '') == 'DP' ? 'show' : '' ?>" style="margin-top:1rem;">
            <div class="grid-2">
                <div class="field">
                    <label><?= t('label_dp_return_date') ?> <span class="req">*</span></label>
                    <input type="date" name="dp_return_date" id="dpReturnDate"
                        value="<?= htmlspecialchars($old['dp_return_date'] ?? date('Y-m-d')) ?>"
                        min="<?= date('Y-m-d') ?>">
                </div>
                <div class="field">
                    <label><?= t('label_return_time') ?> <span class="req">*</span></label>
                    <input type="time" name="return_time" id="returnTime"
                        value="<?= htmlspecialchars($old['return_time'] ?? '') ?>">
                </div>
            </div>
        </div>

        <!-- Approved Teacher — always visible -->
        <div class="field" style="margin-top:1rem; max-width:400px">
            <label><?= t('label_approved_teacher') ?> <span class="req">*</span></label>
            <input type="text" name="approved_teacher" required maxlength="100"
                value="<?= htmlspecialchars($old['approved_teacher'] ?? '') ?>"
                placeholder="<?= t('placeholder_teacher') ?>">
        </div>

        <!-- ── Section: Destination & Reason ── -->
        <div class="section-label"><?= t('section_destination') ?></div>

        <div class="grid-2">
            <div class="field">
                <label><?= t('label_district') ?> <span class="req">*</span></label>
                <select name="district" id="distSelect" required>
                    <option value=""><?= t('select_district') ?></option>
                    <?php while($d = mysqli_fetch_assoc($districts)): ?>
                        <option value="<?= htmlspecialchars($d['dist_name']) ?>"
                            <?= ($old['district'] ?? '') == $d['dist_name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d['dist_name']) ?>
                        </option>
                    <?php endwhile; ?>
                    <option value="__other__"><?= t('option_none_above') ?></option>
                </select>
                <input type="text" id="distManual" name="district_manual"
                    placeholder="<?= t('placeholder_dist_manual') ?>"
                    style="display:none; margin-top:.5rem; width:100%; padding:10px 12px;
                           border:1.5px solid #166534; border-radius:8px; font-size:14px;
                           background:#f0fdf4; outline:none;"
                    maxlength="100"
                    value="<?= ($old['district_manual'] ?? '') ?>">
            </div>
            <div class="field">
                <label><?= t('label_reason') ?> <span class="req">*</span></label>
                <input type="text" name="reason" required maxlength="255"
                    value="<?= htmlspecialchars($old['reason'] ?? '') ?>"
                    placeholder="<?= t('placeholder_reason') ?>">
            </div>
        </div>

        <!-- ── Section: Parent/Guardian ── -->
        <div class="section-label"><?= t('section_parent') ?></div>

        <!-- Self Responsibility checkbox -->
        <label style="display:flex; align-items:center; gap:10px; margin-bottom:14px; cursor:pointer; width:fit-content;">
            <input type="checkbox" id="selfResponsibleChk" style="width:17px; height:17px; accent-color:#166534; cursor:pointer;">
            <span style="font-size:14px; font-weight:600; color:#374151;"><?= t('self_responsible') ?> <span style="font-size:12px; font-weight:400; color:#6b7280;"><?= t('self_responsible_note') ?></span></span>
        </label>

        <div class="grid-2">
            <div class="field">
                <label><?= t('label_parent_name') ?> <span class="req">*</span></label>
                <input type="text" name="parent_name" id="parentNameInput" required maxlength="100"
                    value="<?= htmlspecialchars($old['parent_incharge_name'] ?? $old['parent_name'] ?? '') ?>">
            </div>
            <div class="field">
                <label><?= t('label_parent_mobile') ?> <span class="req">*</span></label>
                <input type="tel" name="parent_phone" id="parentPhoneInput" required pattern="[6-9][0-9]{9}" maxlength="10"
                    value="<?= htmlspecialchars($old['parent_phone'] ?? '') ?>"
                    placeholder="<?= t('placeholder_parent_mobile') ?>">
            </div>
        </div>

        <!-- ── Section: Upload ── -->
        <div class="section-label"><?= t('section_upload') ?></div>

        <div class="file-area" id="fileArea">
            <input type="file" name="application_file" id="fileInput"
                accept=".jpg,.jpeg,.png,.pdf">
            <p><?= t('upload_click') ?></p>
            <p style="font-size:.75rem;margin-top:.3rem"><?= t('upload_format') ?></p>
            <div class="file-name" id="fileName"></div>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn-submit" id="submitBtn">
            <?= t('btn_submit') ?>
        </button>
        <p class="note"><?= t('submit_note') ?></p>

    </form>
</div><!-- .card -->

<script>
// ── Select2 — searchable dropdowns (without tags, manual handled separately) ──
$(document).ready(function() {
    $('select[name="class_name"]').select2({
        placeholder: '<?= t('select_class_search') ?>',
        allowClear: true,
        width: '100%'
    });
    $('select[name="district"]').select2({
        placeholder: '<?= t('select_dist_search') ?>',
        allowClear: true,
        width: '100%'
    });
});

// ── "None of the above" toggle — class (Select2 compatible) ──
$('#classSelect').on('change', function() {
    const manual = document.getElementById('classManual');
    if (this.value === '__other__') {
        manual.style.display = 'block';
        manual.required = true;
        manual.focus();
    } else {
        manual.style.display = 'none';
        manual.required = false;
        manual.value = '';
    }
});

// ── "None of the above" toggle — district (Select2 compatible) ──
$('#distSelect').on('change', function() {
    const manual = document.getElementById('distManual');
    if (this.value === '__other__') {
        manual.style.display = 'block';
        manual.required = true;
        manual.focus();
    } else {
        manual.style.display = 'none';
        manual.required = false;
        manual.value = '';
    }
});

// ── Pass type selection highlight ──
document.querySelectorAll('.pass-card').forEach(card => {
    card.addEventListener('click', function() {
        document.querySelectorAll('.pass-card').forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');

        const val = this.querySelector('input').value;
        const extFields  = document.getElementById('extended-fields');
        const dpFields   = document.getElementById('daypass-fields');
        const returnDate = document.getElementById('returnDate');
        const dpReturnDate = document.getElementById('dpReturnDate');
        const returnTime = document.getElementById('returnTime');
        const purposeInput = document.getElementById('purposeInput');

        // Reset all
        extFields.classList.remove('show');
        dpFields.classList.remove('show');
        if(returnDate)    returnDate.required   = false;
        if(dpReturnDate)  dpReturnDate.required = false;
        if(returnTime)    returnTime.required   = false;
        if(purposeInput)  purposeInput.required = false;

        if (val === 'EX') {
            extFields.classList.add('show');
            if(returnDate)   returnDate.required  = true;
            if(purposeInput) purposeInput.required = true;
        } else if (val === 'DP') {
            dpFields.classList.add('show');
            if(dpReturnDate) dpReturnDate.required = true;
            if(returnTime)   returnTime.required   = true;
        }
    });
});

// ── Self Responsible checkbox — auto fill parent fields ──
document.getElementById('selfResponsibleChk').addEventListener('change', function() {
    const studentPhone = document.getElementById('phoneInput')?.value || '';
    const parentName   = document.getElementById('parentNameInput');
    const parentPhone  = document.getElementById('parentPhoneInput');

    if (this.checked) {
        // Auto-fill with student details
        if (parentName)  { parentName.value  = 'Self Responsible'; parentName.readOnly  = true; parentName.style.background  = '#f0fdf4'; }
        if (parentPhone) { parentPhone.value = studentPhone;        parentPhone.readOnly = true; parentPhone.style.background = '#f0fdf4'; }
    } else {
        // Clear and unlock
        if (parentName)  { parentName.value  = ''; parentName.readOnly  = false; parentName.style.background  = ''; }
        if (parentPhone) { parentPhone.value = ''; parentPhone.readOnly = false; parentPhone.style.background = ''; }
    }
});

// ── Girls hostel: parent_incharge required ──
document.getElementById('hostelSelect').addEventListener('change', function() {
    const req = document.getElementById('parentInchargeReq');
    const inp = document.getElementById('parentInchargeInput');
    if (this.value === 'Girls Hostel') {
        req.style.display = 'inline';
        inp.required = true;
    } else {
        req.style.display = 'none';
        inp.required = false;
    }
});

// ── File name display ──
document.getElementById('fileInput').addEventListener('change', function() {
    const name = this.files[0]?.name || '';
    document.getElementById('fileName').textContent = name ? '✅ ' + name : '';
});

// ── Prevent double submit ──
document.getElementById('passForm').addEventListener('submit', function() {
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('submitBtn').textContent = '<?= t('submitting') ?>';
});
</script>
</body>
</html>

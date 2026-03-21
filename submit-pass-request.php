<?php
// ─────────────────────────────────────────────
// submit-pass-request.php
// Step 2: Process form → save to DB → redirect
// ─────────────────────────────────────────────
session_start();
require_once 'db_connect.php';

// ── Only POST allowed ──
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: student-request-gatepass.php");
    exit();
}

// ── CSRF Check ──
if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['form_error'] = "Security token mismatch. Please try again.";
    header("Location: student-request-gatepass.php");
    exit();
}

// ── Helper: get trimmed POST value ──
function post($key, $default = '') {
    return trim($_POST[$key] ?? $default);
}

// ── Collect & sanitize inputs ──
// ✅ FIX: ucwords — "john doe" → "John Doe" (consistent & readable)
$student_name        = ucwords(strtolower(post('student_name')));
$roll_no             = post('roll_no');
$room_no             = post('room_no')       ?: null;
$class_name          = post('class_name');
// If "None of the above" selected, use the manual value
if ($class_name === '__other__') {
    $class_name = post('class_name_manual');
}

$academic_year       = post('academic_year') ?: null;
$hostel_type         = post('hostel_type');
$block_name          = post('block_name');
$phone               = post('phone');
$parent_incharge     = !empty(post('parent_incharge_name')) ? ucwords(strtolower(post('parent_incharge_name'))) : null;
$pass_type           = post('pass_type');

$district            = post('district');
// If "None of the above" selected, use the manual value
if ($district === '__other__') {
    $district = post('district_manual');
}
$reason              = post('reason');
$parent_name         = ucwords(strtolower(post('parent_name')));
$parent_phone        = post('parent_phone');
$return_date         = post('return_date')   ?: null;       // EX pass return date
$dp_return_date      = post('dp_return_date') ?: null;      // DP pass return date
$return_time         = post('return_time')   ?: null;       // Day pass return time
$purpose             = post('purpose')       ?: null;
$approved_teacher    = post('approved_teacher');            // Teacher who approved

// ── For DP pass, use dp_return_date as the expected_return_date ──
if ($pass_type === 'DP' && $dp_return_date) {
    $return_date = $dp_return_date;
}
// ── Required field validation ──
$required = [
    'student_name'     => $student_name,
    'roll_no'          => $roll_no,
    'class_name'       => $class_name,
    'hostel_type'      => $hostel_type,
    'block_name'       => $block_name,
    'phone'            => $phone,
    'pass_type'        => $pass_type,
    'district'         => $district,
    'reason'           => $reason,
    'parent_name'      => $parent_name,
    'parent_phone'     => $parent_phone,
    'approved_teacher' => $approved_teacher,
];

foreach ($required as $field => $value) {
    if (empty($value)) {
        $_SESSION['form_error'] = "Please fill all required fields. Missing: $field";
        $_SESSION['form_data']  = $_POST; // re-fill form
        header("Location: student-request-gatepass.php");
        exit();
    }
}

// ── Check: Student abhi bahar toh nahi hai? ──
// extended_logs mein roll_no se check — out_time set hai but in_time NULL = abhi bahar hai
$roll_escaped = mysqli_real_escape_string($conn, $roll_no);
$outside_check = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT id, serial_no, out_date, pass_type
     FROM extended_logs
     WHERE roll_no = '$roll_escaped'
       AND out_time IS NOT NULL
       AND in_time IS NULL
     ORDER BY out_date DESC
     LIMIT 1"
));
if ($outside_check) {
    $out_on   = date('d M Y', strtotime($outside_check['out_date']));
    $pass_ref = $outside_check['serial_no'] ?? '';
    $_SESSION['form_error'] = "⚠️ You are currently outside the hostel (Pass: $pass_ref, Date: $out_on). New request cannot be submitted until you return.";
    $_SESSION['form_data']  = $_POST;
    header("Location: student-request-gatepass.php");
    exit();
}


if (!validatePhone($phone)) {
    $_SESSION['form_error'] = "Invalid student mobile number. Must be 10 digits starting with 6-9.";
    $_SESSION['form_data']  = $_POST;
    header("Location: student-request-gatepass.php");
    exit();
}
if (!validatePhone($parent_phone)) {
    $_SESSION['form_error'] = "Invalid parent mobile number. Must be 10 digits starting with 6-9.";
    $_SESSION['form_data']  = $_POST;
    header("Location: student-request-gatepass.php");
    exit();
}

// ── Validate pass_type — only DP and EX allowed from student form (FV = Teachers only)
$allowed_pass_types = ['DP', 'EX'];
if (!in_array($pass_type, $allowed_pass_types)) {
    $_SESSION['form_error'] = "Invalid pass type selected.";
    $_SESSION['form_data']  = $_POST;
    header("Location: student-request-gatepass.php");
    exit();
}
if ($pass_type === 'EX' && empty($return_date)) {
    $_SESSION['form_error'] = "Return date is required for Extended Pass.";
    $_SESSION['form_data']  = $_POST;
    header("Location: student-request-gatepass.php");
    exit();
}
if ($pass_type === 'DP' && empty($dp_return_date)) {
    $_SESSION['form_error'] = "Return date is required for Day Pass.";
    $_SESSION['form_data']  = $_POST;
    header("Location: student-request-gatepass.php");
    exit();
}
if ($pass_type === 'DP' && empty($return_time)) {
    $_SESSION['form_error'] = "Expected return time is required for Day Pass.";
    $_SESSION['form_data']  = $_POST;
    header("Location: student-request-gatepass.php");
    exit();
}

// ── Girls Hostel: parent_incharge required ──
if ($hostel_type === 'Girls Hostel' && empty($parent_incharge)) {
    $_SESSION['form_error'] = "Parent / In-charge name is required for Girls Hostel.";
    $_SESSION['form_data']  = $_POST;
    header("Location: student-request-gatepass.php");
    exit();
}

// ── Generate SL No using db_connect ka safe getNextRequestSerial() ──
// getNextRequestSerial() already db_connect.php mein define hai — transaction safe + unique check ke saath
$request_serial = getNextRequestSerial($conn);

// ── Compress file to under 300KB and rename to SL no ──
function compressAndRename($file, $upload_dir, $sl_no) {
    $tmp      = $file['tmp_name'];
    $origName = $file['name'];
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    // Validate MIME
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mime     = finfo_file($finfo, $tmp);
    finfo_close($finfo);

    $allowed_mime = ['image/jpeg','image/png','image/jpg','application/pdf'];
    if (!in_array($mime, $allowed_mime)) return false;

    $target_bytes = 300 * 1024; // 300 KB

    // ── IMAGE: compress using GD ──
    if (in_array($mime, ['image/jpeg','image/png','image/jpg'])) {
        $save_ext  = 'jpg';
        $save_name = $sl_no . '.' . $save_ext;
        $save_path = $upload_dir . $save_name;

        $src = ($mime === 'image/png') ? imagecreatefrompng($tmp) : imagecreatefromjpeg($tmp);
        if (!$src) return false;

        // ── Resize if too large (max 1500px wide/tall) ──
        $orig_w = imagesx($src);
        $orig_h = imagesy($src);
        $max_dim = 1500;
        if ($orig_w > $max_dim || $orig_h > $max_dim) {
            $ratio  = min($max_dim / $orig_w, $max_dim / $orig_h);
            $new_w  = (int)($orig_w * $ratio);
            $new_h  = (int)($orig_h * $ratio);
            $resized = imagecreatetruecolor($new_w, $new_h);
            // Preserve transparency for PNG
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $src, 0, 0, 0, 0, $new_w, $new_h, $orig_w, $orig_h);
            imagedestroy($src);
            $src = $resized;
        }

        // Try quality 85 → 70 → 55 → 40 until under 300KB
        foreach ([85, 70, 55, 40] as $quality) {
            ob_start();
            imagejpeg($src, null, $quality);
            $data = ob_get_clean();
            if (strlen($data) <= $target_bytes || $quality === 40) {
                file_put_contents($save_path, $data);
                break;
            }
        }
        imagedestroy($src);
        return $save_name;
    }

    // ── PDF: if under 300KB just rename; else try ghostscript ──
    if ($mime === 'application/pdf') {
        $save_name = $sl_no . '.pdf';
        $save_path = $upload_dir . $save_name;

        if (filesize($tmp) <= $target_bytes) {
            // Already small, just move it
            move_uploaded_file($tmp, $save_path);
            return $save_name;
        }

        // Try ghostscript for PDF compression
        $tmp_out = $upload_dir . 'tmp_' . $sl_no . '.pdf';
        $gs_cmd  = "gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/screen "
                 . "-dNOPAUSE -dQUIET -dBATCH "
                 . "-sOutputFile=" . escapeshellarg($tmp_out) . " "
                 . escapeshellarg($tmp) . " 2>/dev/null";
        exec($gs_cmd);

        if (file_exists($tmp_out) && filesize($tmp_out) < filesize($tmp)) {
            rename($tmp_out, $save_path);
        } else {
            // GS not available or didn't help — just save as-is
            if (file_exists($tmp_out)) unlink($tmp_out);
            move_uploaded_file($tmp, $save_path);
        }
        return $save_name;
    }
    return false;
}

// ── Handle file upload ──
$application_file = null;
if (!empty($_FILES['application_file']['name'])) {
    $upload_dir = 'uploads/requests/' . date('Y-m-d') . '/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0755, true);

    $saved_name = compressAndRename($_FILES['application_file'], $upload_dir, $request_serial);
    if ($saved_name === false) {
        $_SESSION['form_error'] = "File upload failed. Please use JPG, PNG, or PDF (max 5MB).";
        $_SESSION['form_data']  = $_POST;
        header("Location: student-request-gatepass.php");
        exit();
    }
    $application_file = $upload_dir . $saved_name;
}

// reason clean rakho — parent details alag column mein save honge
$reason_full = $reason;

// ── DB Insert using prepared statement ──
// ── DB Insert: parent_contact = phone, parent_name = guardian name, parent_incharge_name = girls hostel incharge ──
$sql = "INSERT INTO gate_pass_requests 
        (request_serial, student_name, roll_no, room_no, class_name, academic_year,
         block_name, hostel_type, phone_no, parent_contact, parent_name, parent_incharge_name,
         pass_type, expected_return_date, return_time, district, reason, 
         approved_teacher, application_file, status, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?)";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    error_log("Prepare failed: " . mysqli_error($conn));
    $_SESSION['form_error'] = "Database error. Please try again.";
    header("Location: student-request-gatepass.php");
    exit();
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// 20 placeholders: serial,name,roll,room,class,year,block,hostel,phone,
//                  parent_contact,parent_name,parent_incharge_name,pass_type,
//                  return_date,return_time,district,reason,approved_teacher,file,ip
mysqli_stmt_bind_param($stmt, "ssssssssssssssssssss",
    $request_serial,
    $student_name,
    $roll_no,
    $room_no,
    $class_name,
    $academic_year,
    $block_name,
    $hostel_type,
    $phone,
    $parent_phone,        // parent_contact = parent phone number
    $parent_name,         // parent_name = parent/guardian ka naam
    $parent_incharge,     // parent_incharge_name = girls hostel ke liye incharge naam
    $pass_type,
    $return_date,
    $return_time,
    $district,
    $reason_full,
    $approved_teacher,
    $application_file,
    $ip
);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Execute failed: " . mysqli_stmt_error($stmt));
    $_SESSION['form_error'] = "Could not save request. Please try again.";
    $_SESSION['form_data']  = $_POST;
    header("Location: student-request-gatepass.php");
    exit();
}
$inserted_id = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);

// ── Activity log ──
$log_action = "Student request submitted: " . $request_serial;
$log_stmt = mysqli_prepare($conn, "INSERT INTO activity_logs (user, action, ip_address) VALUES (?, ?, ?)");
if ($log_stmt) {
    mysqli_stmt_bind_param($log_stmt, "sss", $student_name, $log_action, $ip);
    mysqli_stmt_execute($log_stmt);
    mysqli_stmt_close($log_stmt);
}

// ── Store all data in session for success/receipt pages ──
// Note: success page 'submitted_request' key expect karta hai
$_SESSION['submitted_request'] = [
    'id'               => $inserted_id,
    'request_serial'   => $request_serial,
    'student_name'     => $student_name,
    'roll_no'          => $roll_no,
    'room_no'          => $room_no,
    'class_name'       => $class_name,
    'hostel_type'      => $hostel_type,
    'block_name'       => $block_name,
    'phone'            => $phone,
    'pass_type'        => $pass_type,
    'district'         => $district,
    'reason'           => $reason,
    'parent_name'      => $parent_name,
    'parent_phone'     => $parent_phone,
    'return_date'      => $return_date,
    'return_time'      => $return_time,
    'purpose'          => $purpose,
    'approved_teacher' => $approved_teacher,
    'application_file' => $application_file,
    'created_at'       => date('d M Y, h:i A'),
];

// ── Redirect to success page ──
header("Location: student-request-success.php");
exit();
?>

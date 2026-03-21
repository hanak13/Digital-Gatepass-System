<?php
// ✅ FIXED VERSION - Enhanced Security
// Start session first — lang-helper needs $_SESSION
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone Setup
date_default_timezone_set('Asia/Kolkata');

// Database Configuration
// FIX: Read credentials from environment variables so secrets are never hardcoded.
// Set these in your server environment or a .env loader before deploying:
//   DB_HOST, DB_USER, DB_PASS, DB_NAME
// Fallback to localhost/root only for local development.
$servername = getenv('DB_HOST') ?: 'localhost';
$username   = getenv('DB_USER') ?: 'root';
$password   = getenv('DB_PASS') ?: '';
$dbname     = getenv('DB_NAME') ?: 'db';

// Warn if running with an empty password outside of localhost (safety net)
if ($password === '' && ($_SERVER['SERVER_NAME'] ?? 'localhost') !== 'localhost') {
    error_log('SECURITY WARNING: DB_PASS is empty on a non-localhost server. Set the DB_PASS environment variable.');
}

// Create Connection
$conn = mysqli_connect($servername, $username, $password, $dbname);

// Check Connection
if (!$conn) {
    error_log("Database connection failed: " . mysqli_connect_error());
    die("<h3>System Error</h3><p>Unable to connect to database. Please contact the administrator.</p>");
}

// Set UTF-8 encoding
mysqli_set_charset($conn, "utf8mb4");

// ═══════════════════════════════════════════════════════════════
// ✅ NEW: PREPARED STATEMENT HELPER FUNCTION
// ═══════════════════════════════════════════════════════════════
if (!function_exists('executeQuery')) {
    /**
     * Execute prepared statement safely
     * @param mysqli $conn Database connection
     * @param string $sql SQL query with ? placeholders
     * @param string $types Parameter types (s=string, i=int, d=double, b=blob)
     * @param array $params Parameters array
     * @return mysqli_result|bool Query result or false on error
     */
    function executeQuery($conn, $sql, $types = '', $params = []) {
        $stmt = mysqli_prepare($conn, $sql);
        
        if (!$stmt) {
            error_log("Prepare failed: " . mysqli_error($conn));
            return false;
        }
        
        // Bind parameters if present
        if (!empty($types) && !empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        
        // Execute query
        if (!mysqli_stmt_execute($stmt)) {
            error_log("Execute failed: " . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            return false;
        }
        
        // Get result
        $result = mysqli_stmt_get_result($stmt);
        mysqli_stmt_close($stmt);
        
        return $result;
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ IMPROVED: Serial Number Generation with Better Security
// ═══════════════════════════════════════════════════════════════
if (!function_exists('getNextSerial')) {
    function getNextSerial($conn, $type, $block = null, $hostel = null) {
        // Start session if needed
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Get block and hostel from session
        if ($block === null && isset($_SESSION['block_name'])) {
            $block = $_SESSION['block_name'];
        }
        if ($hostel === null && isset($_SESSION['hostel_type'])) {
            $hostel = $_SESSION['hostel_type'];
        }
        
        // Generate codes
        $block_code = ($block == 'Block A') ? 'A' : 'B';
        $hostel_code = ($hostel == 'Girls Hostel') ? 'G' : 'B';
        
        // Create prefix
        $prefix = $block_code . $hostel_code . $type . date('ym');
        $prefix_len = strlen($prefix);
        $SERIAL_DIGITS = 4;
        
        // Transaction with retry
        $max_attempts = 1000;
        $attempt = 0;
        
        while ($attempt < $max_attempts) {
            mysqli_begin_transaction($conn);
            
            try {
                // ✅ FIXED: Using prepared statement
                $sql = "SELECT serial_no FROM extended_logs 
                        WHERE serial_no LIKE CONCAT(?, '%') 
                        ORDER BY id DESC, serial_no DESC 
                        LIMIT 1 
                        FOR UPDATE";
                
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $prefix);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                
                if ($result && mysqli_num_rows($result) > 0) {
                    $row = mysqli_fetch_assoc($result);
                    $last_serial = $row['serial_no'];
                    $number_part = substr($last_serial, $prefix_len);
                    $last_number = (int)$number_part;
                    $new_number = $last_number + 1;
                } else {
                    $new_number = 0;
                }
                
                mysqli_stmt_close($stmt);
                
                // Generate new serial
                $serial = $prefix .'-'. str_pad($new_number, $SERIAL_DIGITS, '0', STR_PAD_LEFT);
                
                // Check uniqueness
                $check_sql = "SELECT serial_no FROM extended_logs WHERE serial_no = ? FOR UPDATE";
                $check_stmt = mysqli_prepare($conn, $check_sql);
                mysqli_stmt_bind_param($check_stmt, 's', $serial);
                mysqli_stmt_execute($check_stmt);
                $check_result = mysqli_stmt_get_result($check_stmt);
                
                if ($check_result && mysqli_num_rows($check_result) == 0) {
                    mysqli_stmt_close($check_stmt);
                    mysqli_commit($conn);
                    return $serial;
                } else {
                    mysqli_stmt_close($check_stmt);
                    mysqli_rollback($conn);
                    $attempt++;
                    usleep(50000 * ($attempt + 1));
                    continue;
                }
                
            } catch (Exception $e) {
                mysqli_rollback($conn);
                error_log("Serial generation error (attempt $attempt): " . $e->getMessage());
                $attempt++;
                usleep(50000 * ($attempt + 1));
            }
        }
        
        // Fallback
        $timestamp_suffix = substr(time(), -4);
        $fallback_serial = $prefix . $timestamp_suffix;
        error_log("WARNING: Serial generation fell back to timestamp: $fallback_serial");
        
        return $fallback_serial;
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ NEW: Request Serial Number Generator (YYMMXXXX format)
// ═══════════════════════════════════════════════════════════════

if (!function_exists('getNextRequestSerial')) {
    /*
     * Request serial format: YYMM + LETTER + 4DIGITS
     * Example: 2602A0001, 2602A0002 ... 2602A9999, 2602B0001 ...
     * Letter A-Z automatically aage badhta hai jab 9999 full ho jaye
     * Gatepass serial (ABDP26020001) se clearly alag dikhta hai
     *
     * @param mysqli $conn Database connection
     * @return string Request serial e.g. "2602A0001"
     */
    function getNextRequestSerial($conn) {
        $prefix        = date('ym'); // e.g. "2602"
        $SERIAL_DIGITS = 4;
        $max_attempts  = 100;
        $attempt       = 0;

        while ($attempt < $max_attempts) {
            mysqli_begin_transaction($conn);

            try {
                // Is month ke saare serials mein se last wala dhundho
                $sql = "SELECT request_serial FROM gate_pass_requests 
                        WHERE request_serial LIKE CONCAT(?, '%') 
                        ORDER BY id DESC 
                        LIMIT 1 
                        FOR UPDATE";

                $stmt = mysqli_prepare($conn, $sql);
                if (!$stmt) throw new Exception("Prepare failed: " . mysqli_error($conn));

                mysqli_stmt_bind_param($stmt, 's', $prefix);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if ($result && mysqli_num_rows($result) > 0) {
                    $row         = mysqli_fetch_assoc($result);
                    $last_serial = $row['request_serial']; // e.g. "2602-A-0042"

                    // Validate karo ki naya format hai: YYMM-A-NNNN
                    // preg_match se check — agar purana format hai toh A-0001 se fresh start
                    if (preg_match('/^\d{4}-([A-Z])-(\d{4})$/', $last_serial, $m)) {
                        // ✅ Naya format — letter aur number extract karo
                        $last_letter = $m[1];       // "A"
                        $last_number = (int)$m[2];  // 42

                        if ($last_number >= 9999) {
                            // Letter badhao: A→B, B→C ... Z→A (rollover)
                            $new_letter = ($last_letter === 'Z') ? 'A' : chr(ord($last_letter) + 1);
                            $new_number = 1;
                        } else {
                            $new_letter = $last_letter;
                            $new_number = $last_number + 1;
                        }
                    } else {
                        // ⚠️ Purana format (e.g. "26020001") — naya format A-0001 se shuru karo
                        $new_letter = 'A';
                        $new_number = 1;
                    }
                } else {
                    // Is month ka pehla request — A se shuru
                    $new_letter = 'A';
                    $new_number = 1;
                }

                mysqli_stmt_close($stmt);

                // Final serial: YYMM-LETTER-4DIGITS e.g. "2602-A-0001"
                $serial = $prefix . '-' . $new_letter . '-' . str_pad($new_number, $SERIAL_DIGITS, '0', STR_PAD_LEFT);

                // Uniqueness verify karo
                $check_stmt = mysqli_prepare($conn, "SELECT request_serial FROM gate_pass_requests WHERE request_serial = ? FOR UPDATE");
                mysqli_stmt_bind_param($check_stmt, 's', $serial);
                mysqli_stmt_execute($check_stmt);
                $check_result = mysqli_stmt_get_result($check_stmt);

                if ($check_result && mysqli_num_rows($check_result) == 0) {
                    mysqli_stmt_close($check_stmt);
                    mysqli_commit($conn);
                    return $serial; // ✅ Unique serial return
                } else {
                    mysqli_stmt_close($check_stmt);
                    mysqli_rollback($conn);
                    $attempt++;
                    usleep(10000);
                    continue;
                }

            } catch (Exception $e) {
                mysqli_rollback($conn);
                error_log("Request serial error (attempt $attempt): " . $e->getMessage());
                $attempt++;
                usleep(10000);
            }
        }

        // Fallback — rare case
        $fallback = $prefix . '-A-' . substr(time(), -4);
        error_log("WARNING: Request serial fallback: $fallback");
        return $fallback;
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ KEEP EXISTING: Gatepass Serial Number Generator
// This generates format: BLOCK+HOSTEL+TYPE+YYMMXXXX
// Example: ABDP26020014
// NO CHANGES NEEDED to the existing getNextSerial() function!
// ═══════════════════════════════════════════════════════════════

if (!function_exists('cleanInput')) {
    function cleanInput($conn, $data) {
        // FIX: Removed htmlspecialchars() — that is OUTPUT encoding and must only be applied
        // when rendering data into HTML, not when storing to the database.
        // Applying it here caused double-encoding (&amp;amp;, &amp;quot;, etc.) on retrieval.
        $data = trim($data);
        $data = stripslashes($data);
        return mysqli_real_escape_string($conn, $data);
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ NEW: Input Validation Functions
// ═══════════════════════════════════════════════════════════════
if (!function_exists('validatePhone')) {
    function validatePhone($phone) {
        // 10 digit phone number validation
        return preg_match('/^[6-9][0-9]{9}$/', $phone);
    }
}

if (!function_exists('validateEmail')) {
    function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('validateDate')) {
    function validateDate($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ IMPROVED: File Upload with Enhanced Security
// ═══════════════════════════════════════════════════════════════
if (!function_exists('uploadFile')) {
    function uploadFile($file, $target_dir = "uploads/") {
        // Validate upload
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        // Create directory
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        
        // Get file info
        $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        
        // ✅ NEW: MIME type validation
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file["tmp_name"]);
        finfo_close($finfo);
        
        // Allowed types with MIME validation
        $allowed_types = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf'
        ];
        
        // Validate extension AND MIME type
        if (!isset($allowed_types[$imageFileType]) || $allowed_types[$imageFileType] !== $mime) {
            error_log("Invalid file type: extension=$imageFileType, mime=$mime");
            return false;
        }
        
        // Check file size (5MB max)
        if ($file["size"] > 5000000) {
            return false;
        }
        
        // Generate unique filename
        $unique_name = uniqid() . "_" . time() . "." . $imageFileType;
        $target_file = $target_dir . $unique_name;
        
        // ✅ NEW: For images, re-encode them (prevents embedded scripts)
        if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
            $image = null;
            
            switch($imageFileType) {
                case 'jpg':
                case 'jpeg':
                    $image = imagecreatefromjpeg($file["tmp_name"]);
                    break;
                case 'png':
                    $image = imagecreatefrompng($file["tmp_name"]);
                    break;
                case 'gif':
                    $image = imagecreatefromgif($file["tmp_name"]);
                    break;
            }
            
            if ($image) {
                // Re-save image (strips any embedded code)
                switch($imageFileType) {
                    case 'jpg':
                    case 'jpeg':
                        imagejpeg($image, $target_file, 90);
                        break;
                    case 'png':
                        imagepng($image, $target_file, 9);
                        break;
                    case 'gif':
                        imagegif($image, $target_file);
                        break;
                }
                imagedestroy($image);
                return $unique_name;
            }
        }
        
        // For PDFs, just move
        if (move_uploaded_file($file["tmp_name"], $target_file)) {
            return $unique_name;
        }
        
        return false;
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ NEW: CSRF Token Generation & Validation
// ═══════════════════════════════════════════════════════════════
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('validateCSRFToken')) {
    function validateCSRFToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ NEW: Password Hashing Functions
// ═══════════════════════════════════════════════════════════════
if (!function_exists('hashPassword')) {
    function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}

if (!function_exists('verifyPassword')) {
    function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ NEW: Session Timeout Management
// ═══════════════════════════════════════════════════════════════
if (!function_exists('checkSessionTimeout')) {
    function checkSessionTimeout($timeout = 3600) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (isset($_SESSION['last_activity'])) {
            $elapsed = time() - $_SESSION['last_activity'];
            
            if ($elapsed > $timeout) {
                session_unset();
                session_destroy();
                header("Location: login.php?timeout=1");
                exit();
            }
        }
        
        $_SESSION['last_activity'] = time();
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ Connection Close Function
// ═══════════════════════════════════════════════════════════════
if (!function_exists('closeConnection')) {
    function closeConnection($conn) {
        mysqli_close($conn);
    }
}
require_once __DIR__ . '/lang-helper.php';

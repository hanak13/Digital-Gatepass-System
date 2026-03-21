<?php
define('AUTO_CHECK_LOG_FILE', 'logs/faculty-auto-out.log');
define('AUTO_CHECK_INTERVAL', 60); // Seconds between checks (60 = 1 minute)
define('ENABLE_NOTIFICATIONS', true); // Show toast notifications
function autoCheckFacultyExpired($conn, $log_activity = true) {
    $current_date = date('Y-m-d');
    $current_time = date('H:i:s');
    $current_datetime = date('Y-m-d H:i:s');
    
    // First, SELECT the faculty who will be auto-marked (for logging)
    $select_query = "SELECT id, serial_no, student_name, in_time, out_date, hostel_type, block_name
                     FROM extended_logs 
                     WHERE pass_type = 'FV' 
                     AND status = 'Out' 
                     AND out_date = '$current_date'
                     AND in_time IS NOT NULL
                     AND in_time <= '$current_time'";
    
    $result = mysqli_query($conn, $select_query);
    $faculty_list = [];
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $faculty_list[] = $row;
        }
    }
    
    $count = count($faculty_list);
    
    // If no faculty to auto-mark, return early
    if ($count == 0) {
        return [
            'count' => 0,
            'faculty' => [],
            'message' => 'No faculty to auto-mark at this time'
        ];
    }
    
    // UPDATE query to mark them as returned
    $update_query = "UPDATE extended_logs 
                     SET status = 'Returned', 
                         auto_return = 1,
                         in_date = '$current_date'
                     WHERE pass_type = 'FV' 
                     AND status = 'Out' 
                     AND out_date = '$current_date'
                     AND in_time IS NOT NULL
                     AND in_time <= '$current_time'";
    
    $update_result = mysqli_query($conn, $update_query);
    $affected_rows = mysqli_affected_rows($conn);
    
    // Log activity if enabled
    if ($log_activity && $affected_rows > 0) {
        logAutoCheckActivity($conn, $faculty_list);
    }
    
    // Build response message
    $message = "$affected_rows faculty visitor(s) auto-marked as left (expected time passed)";
    
    return [
        'count' => $affected_rows,
        'faculty' => $faculty_list,
        'message' => $message,
        'timestamp' => $current_datetime
    ];
}

// ================================================================
// LOGGING FUNCTION: Track auto-check activities
// ================================================================

/**
 * Log auto-check activity to database and file
 * 
 * @param mysqli $conn Database connection
 * @param array $faculty_list List of faculty auto-marked
 */
function logAutoCheckActivity($conn, $faculty_list) {
    $current_datetime = date('Y-m-d H:i:s');
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'CRON';
    
    foreach ($faculty_list as $faculty) {
        $serial_no = $faculty['serial_no'];
        $name = mysqli_real_escape_string($conn, $faculty['student_name']);
        $expected_time = $faculty['in_time'];
        
        $action = "AUTO-OUT: Faculty '$name' ($serial_no) marked as left (Expected: $expected_time)";
        
        // Log to activity_logs table
        $log_query = "INSERT INTO activity_logs (user, action, ip_address, created_at) 
                      VALUES ('SYSTEM-AUTO', '$action', '$ip_address', '$current_datetime')";
        mysqli_query($conn, $log_query);
    }
    
    // Also log to file for debugging (if directory exists)
    if (file_exists('logs') && is_writable('logs')) {
        $log_message = "[" . $current_datetime . "] Auto-checked " . count($faculty_list) . " faculty\n";
        foreach ($faculty_list as $faculty) {
            $log_message .= "  - {$faculty['serial_no']}: {$faculty['student_name']} (Expected: {$faculty['in_time']})\n";
        }
        file_put_contents(AUTO_CHECK_LOG_FILE, $log_message, FILE_APPEND);
    }
}

// ================================================================
// SMART CHECK: With session throttling (use in admin pages)
// ================================================================

/**
 * Smart check with session throttling
 * Only runs once per minute to avoid excessive database queries
 * 
 * @param mysqli $conn Database connection
 * @return array Result from autoCheckFacultyExpired
 */
function smartAutoCheckFaculty($conn) {
    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if we should run (throttle to once per minute)
    if (!isset($_SESSION['last_faculty_check'])) {
        $_SESSION['last_faculty_check'] = time();
        return autoCheckFacultyExpired($conn, true);
    }
    
    $elapsed = time() - $_SESSION['last_faculty_check'];
    
    if ($elapsed >= AUTO_CHECK_INTERVAL) {
        $_SESSION['last_faculty_check'] = time();
        return autoCheckFacultyExpired($conn, true);
    }
    
    // Throttled - return empty result
    return [
        'count' => 0,
        'faculty' => [],
        'message' => 'Throttled (checked ' . $elapsed . 's ago)',
        'throttled' => true
    ];
}

// ================================================================
// GET STATISTICS: Recent auto-outs
// ================================================================

/**
 * Get faculty who were auto-marked as out recently (for notifications/dashboard)
 * 
 * @param mysqli $conn Database connection
 * @param int $minutes Look back this many minutes
 * @return array List of recently auto-marked faculty
 */
function getRecentAutoOuts($conn, $minutes = 5) {
    $time_ago = date('Y-m-d H:i:s', strtotime("-$minutes minutes"));
    
    $query = "SELECT serial_no, student_name, in_time, out_date, out_time, hostel_type, block_name, created_at
              FROM extended_logs 
              WHERE pass_type = 'FV' 
              AND auto_return = 1 
              AND status = 'Returned'
              AND in_date >= CURDATE()
              AND created_at <= NOW()
              ORDER BY created_at DESC
              LIMIT 20";
    
    $result = mysqli_query($conn, $query);
    $faculty = [];
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $faculty[] = $row;
        }
    }
    
    return $faculty;
}
function getUpcomingAutoOuts($conn, $minutes = 15) {
    $current_date = date('Y-m-d');
    $current_time = date('H:i:s');
    $future_time = date('H:i:s', strtotime("+$minutes minutes"));
    
    $query = "SELECT serial_no, student_name, in_time, out_time, hostel_type, block_name,
                     TIMEDIFF(in_time, '$current_time') as time_remaining
              FROM extended_logs 
              WHERE pass_type = 'FV' 
              AND status = 'Out' 
              AND out_date = '$current_date'
              AND in_time IS NOT NULL
              AND in_time > '$current_time'
              AND in_time <= '$future_time'
              ORDER BY in_time ASC";
    
    $result = mysqli_query($conn, $query);
    $faculty = [];
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $faculty[] = $row;
        }
    }
    
    return $faculty;
}
function generateAutoOutNotification($result) {
    if (!ENABLE_NOTIFICATIONS || $result['count'] == 0) {
        return '';
    }
    
    $count = $result['count'];
    $faculty_names = array_column($result['faculty'], 'student_name');
    $names_list = implode(', ', array_slice($faculty_names, 0, 3));
    
    if ($count > 3) {
        $names_list .= " and " . ($count - 3) . " more";
    }
    
    $html = "
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        showToast('🤖 Auto-Check: $count faculty marked as left ($names_list)', 'info', 5000);
    });
    </script>
    ";
    
    return $html;
}

if (php_sapi_name() === 'cli' && isset($argv[1]) && $argv[1] === 'cron') {
    // CLI mode - load database connection
    require_once __DIR__ . '/db_connect.php';
    
    echo "[" . date('Y-m-d H:i:s') . "] Starting faculty auto-check (CRON)\n";
    
    $result = autoCheckFacultyExpired($conn, true);
    
    echo "Result: {$result['message']}\n";
    
    if ($result['count'] > 0) {
        echo "Faculty auto-marked:\n";
        foreach ($result['faculty'] as $faculty) {
            echo "  - {$faculty['serial_no']}: {$faculty['student_name']} (Expected: {$faculty['in_time']})\n";
        }
    }
    
    echo "Done.\n\n";
    
    mysqli_close($conn);
    exit(0);
}
?>
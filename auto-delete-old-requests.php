<?php
/**
 * AUTO-EXPIRE OLD PENDING REQUESTS
 * 
 * Purpose: Pending gate pass requests jo 24 hours se zyada purani hain
 *          unhe 'Expired' status set karo (delete nahi — record preserve rehta hai)
 * Run via: Cron job (recommended: every hour)
 * 
 * Cron Setup Example:
 * 0 * * * * /usr/bin/php /path/to/project/auto-delete-old-requests.php
 * 
 * Author: System Auto-Cleanup
 * Date: February 2026
 */

// ✅ FIX: Direct browser access se protect karo — only cron/CLI allowed
// Admin dashboard se run karna ho toh admin-cleanup.php use karo instead
if (php_sapi_name() !== 'cli' && !isset($_SESSION['staff_user'])) {
    http_response_code(403);
    die('Access denied. This script runs via cron or admin panel only.');
}

require_once 'db_connect.php';

// Configuration
define('EXPIRE_AFTER_HOURS', 24); // 24 hours baad Pending → Expired ho jaayega
define('LOG_FILE', 'logs/auto-delete.log'); // Log file path

/**
 * Function: Log cleanup activity
 */
function logCleanup($message) {
    $log_dir = dirname(LOG_FILE);
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[$timestamp] $message\n";
    file_put_contents(LOG_FILE, $log_message, FILE_APPEND);
    
    // Also echo for cron email/output
    echo $log_message;
}

/**
 * Main cleanup function — Pending requests ko 24h baad Expired mark karo
 */
function cleanupOldRequests($conn) {
    // 24 ghante pehle ka cutoff time calculate karo
    $cutoff_time = date('Y-m-d H:i:s', strtotime('-' . EXPIRE_AFTER_HOURS . ' hours'));
    
    logCleanup("========================================");
    logCleanup("Starting auto-expire process");
    logCleanup("Cutoff time: $cutoff_time");
    
    // Step 1: Wo sab Pending requests dhundho jo 24h se purani hain
    $find_stmt = mysqli_prepare($conn,
        "SELECT id, request_serial, student_name, roll_no, created_at 
         FROM gate_pass_requests 
         WHERE status = 'Pending' 
         AND created_at < ?"
    );
    mysqli_stmt_bind_param($find_stmt, 's', $cutoff_time);
    mysqli_stmt_execute($find_stmt);
    $result = mysqli_stmt_get_result($find_stmt);
    
    if (!$result) {
        logCleanup("ERROR: Query failed - " . mysqli_error($conn));
        return;
    }
    
    $count = mysqli_num_rows($result);
    
    if ($count == 0) {
        logCleanup("No expired pending requests found. System clean.");
        mysqli_stmt_close($find_stmt);
        return;
    }
    
    logCleanup("Found $count old pending request(s) to expire:");
    
    // Step 2: Status 'Expired' set karo — delete nahi, record preserve rehta hai
    $expired = 0;
    $failed  = 0;
    
    // Prepared statement for UPDATE
    $update_stmt = mysqli_prepare($conn,
        "UPDATE gate_pass_requests SET status = 'Expired' WHERE id = ?"
    );
    // Prepared statement for activity log
    $log_stmt = mysqli_prepare($conn,
        "INSERT INTO activity_logs (user, action, ip_address) VALUES ('System Auto-Expire', ?, 'CRON')"
    );
    
    while ($row = mysqli_fetch_assoc($result)) {
        $id      = $row['id'];
        $serial  = $row['request_serial'];
        $name    = $row['student_name'];
        $roll    = $row['roll_no'];
        $created = $row['created_at'];
        
        // Age calculate karo (hours mein)
        $age_hours = round((time() - strtotime($created)) / 3600, 1);
        
        // Status → Expired
        mysqli_stmt_bind_param($update_stmt, 'i', $id);
        if (mysqli_stmt_execute($update_stmt)) {
            logCleanup("  ✓ Expired: #$serial - $name ($roll) - Age: {$age_hours}h");
            $expired++;
            
            // Activity log mein entry karo
            $log_action = "Auto-expired pending request: $serial - $name";
            mysqli_stmt_bind_param($log_stmt, 's', $log_action);
            mysqli_stmt_execute($log_stmt);
            
        } else {
            logCleanup("  ✗ FAILED: #$serial - " . mysqli_stmt_error($update_stmt));
            $failed++;
        }
    }
    
    mysqli_stmt_close($find_stmt);
    mysqli_stmt_close($update_stmt);
    mysqli_stmt_close($log_stmt);
    
    // Step 3: Summary
    logCleanup("----------------------------------------");
    logCleanup("Auto-expire completed:");
    logCleanup("  - Successfully expired: $expired request(s)");
    if ($failed > 0) {
        logCleanup("  - Failed: $failed request(s)");
    }
    logCleanup("========================================\n");
}

// Execute cleanup
try {
    cleanupOldRequests($conn);
    closeConnection($conn);
    
    // Exit with success code
    exit(0);
    
} catch (Exception $e) {
    logCleanup("CRITICAL ERROR: " . $e->getMessage());
    
    // Exit with error code
    exit(1);
}
?>

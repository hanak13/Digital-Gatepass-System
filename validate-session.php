<?php
/**
 * SESSION VALIDATION - ONE DEVICE LOGIN CHECK (WITH SETTING)
 * File: validate-session.php
 * Location: Project Root
 * 
 * ✅ SILENT MODE: No errors shown, just redirects
 * ✅ Uses JavaScript for guaranteed redirect
 * ✅ NEW: Checks one_device_mode setting before validating
 */

// Suppress all error display for this file
error_reporting(0);
@ini_set('display_errors', 0);

// Only check if user is logged in
if (isset($_SESSION['staff_user']) && isset($_SESSION['user_id']) && isset($_SESSION['session_token'])) {
    
    $session_token = $_SESSION['session_token'];
    $user_id = $_SESSION['user_id'];
    
    // Skip if no database connection
    if (!isset($conn) || !$conn) {
        return;
    }
    
    // ✅ NEW: Check current session token AND one_device_mode setting
    $check_sql = "SELECT session_token, one_device_mode FROM staff_users WHERE id = " . intval($user_id) . " LIMIT 1";
    $check_result = @mysqli_query($conn, $check_sql);
    
    if ($check_result && mysqli_num_rows($check_result) > 0) {
        $db_row = mysqli_fetch_assoc($check_result);
        $db_session_token = $db_row['session_token'];
        $one_device_mode = $db_row['one_device_mode'] ?? 'enabled'; // Default to enabled
        
        // ✅ Only check for device conflict if one_device_mode is enabled
        if ($one_device_mode === 'enabled') {
            // Check for device conflict
            if ($session_token !== $db_session_token) {
                // Device conflict - redirect to logged-out page
                session_unset();
                session_destroy();
                session_start();
                $_SESSION['logout_reason'] = 'device_conflict';
                
                // Use JavaScript redirect (works even if headers sent)
                echo '<script>window.location.replace("logged-out.php");</script>';
                exit();
            }
        }
        // If one_device_mode is disabled, skip the check entirely
        
    } else {
        // User not found - silent redirect to index.php
        session_unset();
        session_destroy();
        
        // Use JavaScript redirect (no error messages)
        echo '<script>window.location.replace("index.php");</script>';
        exit();
    }
}
?>
<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * LOGOUT SCRIPT - ONE DEVICE LOGIN COMPATIBLE
 * ═══════════════════════════════════════════════════════════════
 * 
 * Properly logs out user:
 * 1. Clears session token from database
 * 2. Destroys PHP session
 * 3. Redirects to logged-out page
 * 
 * ═══════════════════════════════════════════════════════════════
 */

session_start();

// Get user ID before destroying session
$user_id = $_SESSION['user_id'] ?? null;

// Clear session token from database
if ($user_id) {
    include 'db_connect.php';
    
    // ✅ Clear session token (allows user to login again from any device)
    $clear_sql = "UPDATE staff_users SET session_token = NULL WHERE id = $user_id";
    mysqli_query($conn, $clear_sql);
}

// Destroy session
session_unset();
session_destroy();

// Start new session for logout message
session_start();
$_SESSION['logout_reason'] = 'manual'; // Manual logout

// Redirect to logged-out page
header("Location: logged-out.php");
exit();
?>

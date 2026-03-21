<?php
/**
 * ✅ SECURE SESSION VALIDATION
 * Include yeh file har protected page ke top pe
 * Validates: Session, Device, Timeout
 */

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database
require_once 'db_connect.php';

// ═══════════════════════════════════════════════════════════════
// ✅ 1. CHECK IF USER IS LOGGED IN
// ═══════════════════════════════════════════════════════════════
if (!isset($_SESSION['staff_user']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ═══════════════════════════════════════════════════════════════
// ✅ 2. SESSION TIMEOUT CHECK (1 hour = 3600 seconds)
// ═══════════════════════════════════════════════════════════════
checkSessionTimeout(3600);

// ═══════════════════════════════════════════════════════════════
// ✅ 3. VALIDATE SESSION TOKEN (One Device Login)
// ═══════════════════════════════════════════════════════════════
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    // ⚡ PERFORMANCE FIX: Cache device_mode in session so we don't hit DB on every page.
    // Only re-fetch from DB every 5 minutes OR if session doesn't have it yet.
    $cache_age = time() - ($_SESSION['_sec_cached_at'] ?? 0);
    $needs_refresh = $cache_age > 300; // re-check DB every 5 minutes

    // ✅ force_relogin check: always hit DB (cheap query, critical for assignment refresh)
    // We fetch it separately so it doesn't bust the 5-min cache for token/device_mode
    $force_check = executeQuery($conn, "SELECT force_relogin FROM staff_users WHERE id = ?", 'i', [$user_id]);
    if ($force_check && ($frow = mysqli_fetch_assoc($force_check)) && !empty($frow['force_relogin'])) {
        // Reset flag in DB, then boot this staff out to re-login
        executeQuery($conn, "UPDATE staff_users SET force_relogin = 0 WHERE id = ?", 'i', [$user_id]);
        session_unset(); session_destroy();
        header("Location: login.php?reason=reassigned"); exit();
    }

    if ($needs_refresh) {
        $sql    = "SELECT session_token, one_device_mode, force_relogin FROM staff_users WHERE id = ?";
        $result = executeQuery($conn, $sql, 'i', [$user_id]);

        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            // Store in session cache so next 300 seconds skip DB
            $_SESSION['_sec_device_mode']    = $row['one_device_mode'] ?? 'enabled';
            $_SESSION['_sec_db_token']       = $row['session_token'];
            $_SESSION['_sec_force_relogin']  = $row['force_relogin'] ?? 0; // ← assignment change flag
            $_SESSION['_sec_cached_at']      = time();
        } else {
            // User deleted from DB
            session_unset(); session_destroy();
            header("Location: login.php"); exit();
        }
    }

    $device_mode  = $_SESSION['_sec_device_mode'] ?? 'enabled';
    $db_token     = $_SESSION['_sec_db_token']    ?? null;
    $client_token = $_SESSION['session_token']    ?? null;

    if ($device_mode === 'enabled' && $client_token !== $db_token) {
        // Token mismatch = another device logged in
        session_unset(); session_destroy();
        header("Location: logged-out.php?reason=device"); exit();
    }
}

// ═══════════════════════════════════════════════════════════════
// ✅ 4. XSS PROTECTION HELPER - Use when displaying user input
// ═══════════════════════════════════════════════════════════════
function escapeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// ═══════════════════════════════════════════════════════════════
// ✅ 5. LOGGING HELPER - Important actions log karne ke liye
// ═══════════════════════════════════════════════════════════════
function logActivity($conn, $action) {
    $username = $_SESSION['staff_user'] ?? 'Unknown';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    
    $sql = "INSERT INTO activity_logs (user, action, ip_address, created_at) 
            VALUES (?, ?, ?, NOW())";
    executeQuery($conn, $sql, 'sss', [$username, $action, $ip]);
}

// ✅ Session valid - User can access protected page
?>

<?php
/**
 * SESSION MONITOR HEADER
 * File: session-monitor-header.php
 * Include this file in the <head> section of all authenticated pages
 * 
 * USAGE:
 * Put this after session_start() and before </head>:
 * <?php include 'session-monitor-header.php'; ?>
 */

// Only output the script if user is logged in
if (isset($_SESSION['staff_user']) && isset($_SESSION['user_id'])) {
    echo '
    <!-- Session Monitor Script -->
    <script src="session-monitor.js"></script>
    <script>
        // Mark body as logged-in for session monitor
        document.addEventListener("DOMContentLoaded", function() {
            document.body.setAttribute("data-logged-in", "true");
        });
    </script>
    ';
}
?>

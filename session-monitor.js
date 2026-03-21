/**
 * SESSION MONITOR - Continuous Session Validation
 * This file checks every 5 seconds if the user's session is still valid
 * If another device logs in, it will detect and redirect to index.php
 */

(function() {
    // Only run if user is logged in (check for staff_user or session indicator)
    if (!document.body.getAttribute('data-logged-in')) {
        return; // Not logged in, don't monitor
    }
    
    // ⚡ PERFORMANCE FIX: Check session every 5 minutes instead of 30 seconds.
    // 30s was causing unnecessary DB load (one query per active user every 30s).
    // 5 minutes is safe — session timeout is 1 hour, so we catch logouts in time.
    const CHECK_INTERVAL = 300000; // 5 minutes
    
    function checkSession() {
        // Make AJAX request to validate session
        fetch('validate-session-ajax.php', {
            method: 'GET',
            credentials: 'same-origin', // Include cookies
            cache: 'no-cache'
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'invalid') {
                // Session is invalid - redirect to logged-out page
                window.location.replace('logged-out.php');
            }
            // If status is 'valid', continue monitoring
        })
        .catch(error => {
            // Network error - retry in next interval
            console.log('Session check failed, will retry...');
        });
    }
    
    // Start checking session every 5 seconds
    setInterval(checkSession, CHECK_INTERVAL);
    
    // Also check immediately on page load
    checkSession();
})();

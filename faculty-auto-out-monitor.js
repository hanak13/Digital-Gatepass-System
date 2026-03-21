/**
 * ================================================================
 * FACULTY AUTO-OUT: Real-Time JavaScript Monitor
 * ================================================================
 * 
 * This script runs in the background on view-logs.php and admin pages
 * to automatically check for faculty whose expected time has passed
 * and refresh the page when auto-marking occurs.
 * 
 * @version 1.0
 * @date 2026-02-12
 * ================================================================
 */

// ================================================================
// CONFIGURATION
// ================================================================
const AUTO_CHECK_CONFIG = {
    enabled: true,                    // Enable/disable auto-check
    interval: 300000,                 // ⚡ PERF FIX: Check every 5 min (was 60s — caused unnecessary polling)
    showNotifications: true,          // Show toast notifications
    autoRefresh: true,                // Auto-refresh page when faculty marked
    upcomingWarningMinutes: 15,       // Show warning when faculty will be marked in next N minutes
    soundEnabled: false,              // Play sound on auto-mark (optional)
    debugMode: false                  // Console logging for debugging
};

// ================================================================
// STATE MANAGEMENT
// ================================================================
let autoCheckInterval = null;
let lastCheckTime = null;
let isChecking = false;

// ================================================================
// MAIN AUTO-CHECK FUNCTION
// ================================================================
function checkFacultyAutoOut() {
    if (isChecking) {
        if (AUTO_CHECK_CONFIG.debugMode) {
            console.log('⏭️ Skipping check - already in progress');
        }
        return;
    }
    
    isChecking = true;
    lastCheckTime = new Date();
    
    if (AUTO_CHECK_CONFIG.debugMode) {
        console.log('🔍 Checking faculty auto-out...', lastCheckTime.toLocaleTimeString());
    }
    
    fetch('faculty-auto-out-ajax.php', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        handleAutoCheckResponse(data);
    })
    .catch(error => {
        console.error('❌ Auto-check error:', error);
        
        if (AUTO_CHECK_CONFIG.showNotifications) {
            showToast('Auto-check failed: ' + error.message, 'error', 3000);
        }
    })
    .finally(() => {
        isChecking = false;
    });
}

// ================================================================
// RESPONSE HANDLER
// ================================================================
function handleAutoCheckResponse(data) {
    if (!data.success) {
        console.error('❌ Auto-check failed:', data.error);
        return;
    }
    
    const { auto_marked, upcoming, recent, stats } = data;
    
    if (AUTO_CHECK_CONFIG.debugMode) {
        console.log('✅ Auto-check response:', data);
    }
    
    // Handle auto-marked faculty
    if (auto_marked.count > 0 && !auto_marked.throttled) {
        handleAutoMarked(auto_marked);
        
        // Auto-refresh page if enabled
        if (AUTO_CHECK_CONFIG.autoRefresh && stats.need_refresh) {
            setTimeout(() => {
                if (AUTO_CHECK_CONFIG.debugMode) {
                    console.log('🔄 Refreshing page due to auto-marked faculty...');
                }
                location.reload();
            }, 2000); // Wait 2 seconds to show notification first
        }
    }
    
    // Handle upcoming expirations
    if (upcoming.count > 0 && stats.show_warning) {
        handleUpcomingWarning(upcoming);
    }
    
    // Update UI indicators (if elements exist)
    updateUIIndicators(data);
}

// ================================================================
// AUTO-MARKED HANDLER
// ================================================================
function handleAutoMarked(auto_marked) {
    console.log(`🤖 ${auto_marked.count} faculty auto-marked as left`);
    
    if (AUTO_CHECK_CONFIG.showNotifications) {
        // Build notification message
        const facultyNames = auto_marked.faculty.map(f => f.student_name).slice(0, 3);
        let message = `🤖 Auto-Check: ${auto_marked.count} faculty marked as left`;
        
        if (facultyNames.length > 0) {
            message += `\n(${facultyNames.join(', ')})`;
            if (auto_marked.count > 3) {
                message += ` and ${auto_marked.count - 3} more`;
            }
        }
        
        showToast(message, 'info', 5000);
    }
    
    // Play sound if enabled
    if (AUTO_CHECK_CONFIG.soundEnabled) {
        playNotificationSound();
    }
    
    // Update badge/counter if element exists
    const badgeElement = document.getElementById('auto-out-badge');
    if (badgeElement) {
        badgeElement.textContent = auto_marked.count;
        badgeElement.classList.add('badge-pulse');
    }
}

// ================================================================
// UPCOMING WARNING HANDLER
// ================================================================
function handleUpcomingWarning(upcoming) {
    if (AUTO_CHECK_CONFIG.debugMode) {
        console.log(`⚠️ ${upcoming.count} faculty will be auto-marked soon`);
    }
    
    // Show warning in UI if element exists
    const warningElement = document.getElementById('upcoming-warning');
    if (warningElement) {
        const facultyList = upcoming.faculty.map(f => 
            `${f.student_name} (${f.time_remaining})`
        ).join(', ');
        
        warningElement.innerHTML = `
            <i class="fas fa-clock"></i>
            <strong>${upcoming.count} faculty</strong> will be auto-marked soon:
            <span class="upcoming-list">${facultyList}</span>
        `;
        warningElement.style.display = 'block';
    }
}

// ================================================================
// UI INDICATORS UPDATE
// ================================================================
function updateUIIndicators(data) {
    // Update last check time
    const lastCheckElement = document.getElementById('last-auto-check');
    if (lastCheckElement) {
        const time = new Date(data.timestamp).toLocaleTimeString();
        lastCheckElement.textContent = `Last check: ${time}`;
    }
    
    // Update stats counters
    if (data.recent && data.recent.count > 0) {
        const recentElement = document.getElementById('recent-auto-outs');
        if (recentElement) {
            recentElement.textContent = data.recent.count;
        }
    }
}

// ================================================================
// NOTIFICATION SOUND (Optional)
// ================================================================
function playNotificationSound() {
    try {
        const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBSuBzvLZiTYIG2m98OScTgwOUKng77ZiFAU7k9n0zHkpBSd3yO/eiz0KFWCy6OyrUxELSKDh8rtvIgUsiM/z2YoxBxpqwe/inVQNDlKp5O+7bSMGPJLY88p3KAQmeM3v34k9Cxpgsevtq1QTC0mi4/O9cCUGLIjP89qLMwgbbcPy45tSDw5TqOPvvHAmBz6T2fPJeCgEJ3nN8N6JPRUS');
        audio.play();
    } catch (e) {
        console.warn('Could not play notification sound:', e);
    }
}

// ================================================================
// START/STOP FUNCTIONS
// ================================================================
function startAutoCheck() {
    if (autoCheckInterval) {
        console.log('⚠️ Auto-check already running');
        return;
    }
    
    console.log('▶️ Starting faculty auto-check monitor...');
    
    // Run first check immediately
    checkFacultyAutoOut();
    
    // Then run at configured interval
    autoCheckInterval = setInterval(checkFacultyAutoOut, AUTO_CHECK_CONFIG.interval);
    
    if (AUTO_CHECK_CONFIG.debugMode) {
        console.log(`✅ Auto-check started (every ${AUTO_CHECK_CONFIG.interval/1000}s)`);
    }
}

function stopAutoCheck() {
    if (autoCheckInterval) {
        clearInterval(autoCheckInterval);
        autoCheckInterval = null;
        console.log('⏹️ Auto-check stopped');
    }
}

// ================================================================
// MANUAL TRIGGER (for testing)
// ================================================================
function manualCheckNow() {
    console.log('🔄 Manual check triggered...');
    checkFacultyAutoOut();
}

// ================================================================
// AUTO-START ON PAGE LOAD
// ================================================================
document.addEventListener('DOMContentLoaded', function() {
    if (AUTO_CHECK_CONFIG.enabled) {
        // Wait 2 seconds before starting to let page fully load
        setTimeout(startAutoCheck, 2000);
        
        console.log('📋 Faculty Auto-Out Monitor loaded');
        console.log('🔧 Config:', AUTO_CHECK_CONFIG);
    } else {
        console.log('⏸️ Faculty Auto-Out Monitor disabled in config');
    }
});

// ================================================================
// CLEANUP ON PAGE UNLOAD
// ================================================================
window.addEventListener('beforeunload', function() {
    stopAutoCheck();
});

// ================================================================
// EXPOSE PUBLIC API (for manual control from console)
// ================================================================
window.FacultyAutoOut = {
    start: startAutoCheck,
    stop: stopAutoCheck,
    checkNow: manualCheckNow,
    config: AUTO_CHECK_CONFIG,
    getStatus: () => ({
        running: autoCheckInterval !== null,
        lastCheck: lastCheckTime,
        interval: AUTO_CHECK_CONFIG.interval
    })
};

// ================================================================
// USAGE FROM BROWSER CONSOLE:
// ================================================================
/*

// Check status
FacultyAutoOut.getStatus()

// Manual check
FacultyAutoOut.checkNow()

// Stop auto-check
FacultyAutoOut.stop()

// Start auto-check
FacultyAutoOut.start()

// Change interval (then restart)
FacultyAutoOut.config.interval = 30000  // 30 seconds
FacultyAutoOut.stop()
FacultyAutoOut.start()

// Enable debug mode
FacultyAutoOut.config.debugMode = true

*/

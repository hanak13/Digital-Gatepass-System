// ============================================
// TOAST NOTIFICATION SYSTEM
// Modern replacement for alert() popups
// Usage: showToast('Message', 'success/error/warning/info', duration)
// ============================================

/**
 * Display a toast notification
 * @param {string} message - The message to display
 * @param {string} type - Type of toast: 'success', 'error', 'warning', 'info'
 * @param {number} duration - Display duration in milliseconds (default: 3000)
 */
function showToast(message, type = 'info', duration = 3000) {
    const container = document.getElementById('toast-container');
    
    // Fallback if container not found
    if(!container) {
        console.error('Toast container not found. Add <div id="toast-container"></div> to your HTML');
        console.log(`[${type.toUpperCase()}] ${message}`);
        
        // Fallback to alert for critical messages
        if(type === 'error') {
            alert(message);
        }
        return;
    }
    
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    
    // Add icon based on type
    const icon = getToastIcon(type);
    toast.innerHTML = `<span class="toast-icon">${icon}</span><span class="toast-message">${message}</span>`;
    
    // Add close button
    const closeBtn = document.createElement('span');
    closeBtn.className = 'toast-close';
    closeBtn.innerHTML = '×';
    closeBtn.onclick = function(e) {
        e.stopPropagation();
        removeToast(toast);
    };
    toast.appendChild(closeBtn);
    
    // Click anywhere on toast to dismiss
    toast.onclick = function() {
        removeToast(toast);
    };
    
    // Add to container
    container.appendChild(toast);
    
    // Auto remove after duration
    setTimeout(() => {
        removeToast(toast);
    }, duration);
    
    // Console logging for debugging
    console.log(`[${type.toUpperCase()}] ${message}`);
}

/**
 * Remove a toast with animation
 * @param {HTMLElement} toast - The toast element to remove
 */
function removeToast(toast) {
    if(!toast || !toast.parentElement) return;
    
    toast.classList.add('removing');
    
    setTimeout(() => {
        if(toast.parentElement) {
            toast.parentElement.removeChild(toast);
        }
    }, 300);
}

/**
 * Get icon for toast type
 * @param {string} type - Toast type
 * @returns {string} Icon HTML
 */
function getToastIcon(type) {
    const icons = {
        'success': '✓',
        'error': '✕',
        'warning': '⚠',
        'info': 'ℹ'
    };
    return icons[type] || icons['info'];
}

/**
 * Shortcut functions for common toast types
 */
function showSuccess(message, duration = 3000) {
    showToast(message, 'success', duration);
}

function showError(message, duration = 4000) {
    showToast(message, 'error', duration);
}

function showWarning(message, duration = 3500) {
    showToast(message, 'warning', duration);
}

function showInfo(message, duration = 3000) {
    showToast(message, 'info', duration);
}

/**
 * Show loading toast (doesn't auto-dismiss)
 * Returns the toast element so you can remove it manually
 */
function showLoading(message = 'Loading...') {
    const container = document.getElementById('toast-container');
    if(!container) return null;
    
    const toast = document.createElement('div');
    toast.className = 'toast toast-loading';
    toast.innerHTML = `
        <span class="toast-spinner"></span>
        <span class="toast-message">${message}</span>
    `;
    
    container.appendChild(toast);
    console.log(`[LOADING] ${message}`);
    
    return toast; // Return so caller can remove it later
}

/**
 * Remove loading toast
 */
function hideLoading(loadingToast) {
    if(loadingToast) {
        removeToast(loadingToast);
    }
}

/**
 * Clear all toasts
 */
function clearAllToasts() {
    const container = document.getElementById('toast-container');
    if(container) {
        container.innerHTML = '';
    }
}

// ============================================
// USAGE EXAMPLES (commented out)
// ============================================

/*
// Basic usage:
showToast('Entry saved successfully!', 'success');
showToast('An error occurred', 'error', 5000);
showToast('Please check your input', 'warning');
showToast('Processing your request', 'info');

// Shortcut functions:
showSuccess('Data saved!');
showError('Failed to connect');
showWarning('Session expiring soon');
showInfo('New update available');

// Loading toast:
const loader = showLoading('Uploading file...');
// ... do your async work ...
hideLoading(loader);
showSuccess('Upload complete!');

// Clear all toasts:
clearAllToasts();
*/

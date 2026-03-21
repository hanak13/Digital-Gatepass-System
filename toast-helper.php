<?php
// ============================================
// TOAST HELPER FOR PHP
// Use this when you don't have full HTML page
// ============================================

/**
 * Show toast notification and redirect back
 * Use this in PHP processing files
 * 
 * @param string $message - Message to display
 * @param string $type - Type: success, error, warning, info
 * @param string $redirect - Where to redirect (default: back)
 * @param int $duration - Toast duration in milliseconds
 */
function showToastAndRedirect($message, $type = 'success', $redirect = 'back', $duration = 3000) {
    // Escape message for JavaScript
    $safe_message = addslashes($message);
    
    // Build redirect URL
    $redirect_url = ($redirect === 'back') ? 'javascript:history.back()' : $redirect;
    
    ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Processing...</title>
    <link rel="stylesheet" href="toast.css">
    <script src="toast.js"></script>
    <style>
    /* ── Microsoft Fluent Override ── */
    :root {
        --ms-blue: #0078d4;
        --ms-bg: #faf9f7;
        --ms-card: #ffffff;
        --ms-border: #e1dfdd;
        --ms-text: #201f1e;
        --ms-muted: #8a8886;
        --ms-shadow: 0 1.6px 3.6px rgba(0,0,0,.07), 0 0.3px 0.9px rgba(0,0,0,.05);
    }
    body { 
        background: var(--ms-bg) !important; 
        color: var(--ms-text) !important;
        font-family: 'Segoe UI', 'DM Sans', sans-serif !important;
    }
    .card, .action-card, .staff-card, .role-card, .stat-card, .choice-card {
        background: var(--ms-card) !important;
        border: 1px solid var(--ms-border) !important;
        border-radius: 8px !important;
        box-shadow: var(--ms-shadow) !important;
        color: var(--ms-text) !important;
    }
    .card:hover, .action-card:hover, .staff-card:hover {
        box-shadow: 0 3.2px 7.2px rgba(0,0,0,.09) !important;
        transform: translateY(-2px) !important;
    }
    .welcome-banner, .dashboard-header {
        background: linear-gradient(135deg, #0f3460, #16213e) !important;
    }
    thead tr, thead th {
        background: #0078d4 !important;
    }
    .btn-primary, button[type="submit"]:not(.btn-danger):not(.btn-warning) {
        background: #0078d4 !important;
        border-color: #0078d4 !important;
    }
    .btn-primary:hover, button[type="submit"]:not(.btn-danger):not(.btn-warning):hover {
        background: #106ebe !important;
    }
    a { color: #0078d4; }
    a:hover { color: #005a9e; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }
        .processing {
            text-align: center;
            color: #64748b;
        }
        .spinner {
            border: 4px solid #f3f4f6;
            border-top: 4px solid #3b82f6;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div id="toast-container"></div>
    
    <div class="processing">
        <div class="spinner"></div>
        <p>Processing...</p>
    </div>
    
    <script>
        // Show toast
        showToast('<?php echo $safe_message; ?>', '<?php echo $type; ?>', <?php echo $duration; ?>);
        
        // Redirect after toast shows
        setTimeout(function() {
            <?php if ($redirect === 'back'): ?>
                window.history.back();
            <?php else: ?>
                window.location.href = '<?php echo $redirect; ?>';
            <?php endif; ?>
        }, <?php echo $duration; ?>);
    </script>
</body>
</html>
    <?php
    exit();
}

/**
 * Show toast with custom HTML page
 * Use when you want more control
 * 
 * @param string $message - Toast message
 * @param string $type - Toast type
 * @param string $pageTitle - Page title
 * @param string $pageContent - HTML content to show
 * @param string $redirect - Redirect URL (optional)
 * @param int $delay - Delay before redirect in ms (default: 0 = no auto redirect)
 */
function showToastWithPage($message, $type, $pageTitle, $pageContent, $redirect = null, $delay = 0) {
    $safe_message = addslashes($message);
    ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="toast.css">
    <script src="toast.js"></script>
</head>
<body>
    <div id="toast-container"></div>
    <?php echo $pageContent; ?>
    
    <script>
        showToast('<?php echo $safe_message; ?>', '<?php echo $type; ?>');
        
        <?php if ($redirect && $delay > 0): ?>
        setTimeout(function() {
            window.location.href = '<?php echo $redirect; ?>';
        }, <?php echo $delay; ?>);
        <?php endif; ?>
    </script>
</body>
</html>
    <?php
    exit();
}

/**
 * Store toast in session for next page
 * Use this when you want to show toast after redirect
 * 
 * @param string $message - Message to display
 * @param string $type - Type: success, error, warning, info
 */
function setToastMessage($message, $type = 'success') {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    $_SESSION['toast_message'] = $message;
    $_SESSION['toast_type'] = $type;
}

/**
 * Display toast from session (if exists)
 * Add this to your page's JavaScript section
 * 
 * @return string JavaScript code to show toast
 */
function displaySessionToast() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    if (isset($_SESSION['toast_message'])) {
        $message = addslashes($_SESSION['toast_message']);
        $type = $_SESSION['toast_type'] ?? 'info';
        
        // Clear session variables
        unset($_SESSION['toast_message']);
        unset($_SESSION['toast_type']);
        
        return "<script>showToast('$message', '$type');</script>";
    }
    
    return '';
}

/**
 * Check if toast container exists in current page
 * Add this at the end of your pages
 * 
 * @return string HTML for toast container if needed
 */
function ensureToastContainer() {
    return '<div id="toast-container"></div>';
}

/**
 * Get toast includes (CSS and JS)
 * Add this in your page's <head> section
 * 
 * @return string HTML to include toast files
 */
function getToastIncludes() {
    return '<link rel="stylesheet" href="toast.css">' . "\n" . 
           '<script src="toast.js"></script>';
}
?>

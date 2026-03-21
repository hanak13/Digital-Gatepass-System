<?php
/**
 * REDIRECT PAGE
 * -------------
 * Shows 5-second countdown before redirecting to home page
 * Displays reason for redirect
 */

// Get redirect reason and attempted page from URL
$reason = $_GET['reason'] ?? 'unknown';
$attempted_page = $_GET['page'] ?? 'unknown page';

// Customize message based on reason
$messages = [
    'direct_access' => 'Direct access to internal pages is not allowed.',
    'session_expired' => 'Your session has expired.',
    'unauthorized' => 'You are not authorized to access this page.',
    'unknown' => 'Invalid access detected.'
];

$message = $messages[$reason] ?? $messages['unknown'];

// Fetch background settings
include 'db_connect.php';
$settings = [];
$res = mysqli_query($conn, "SELECT * FROM system_settings");
while ($row = mysqli_fetch_assoc($res)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$bg_image = $settings['bg_login'] ?? 'default.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirecting...</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)),
                        url('uploads/bg/<?php echo htmlspecialchars($bg_image); ?>') center/cover;
            overflow: hidden;
        }

        .redirect-container {
            background: white;
            padding: 50px 60px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
            max-width: 600px;
            width: 90%;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .icon-container {
            margin-bottom: 30px;
        }

        .warning-icon {
            font-size: 80px;
            color: #f59e0b;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                opacity: 1;
            }
            50% {
                transform: scale(1.1);
                opacity: 0.8;
            }
        }

        h1 {
            color: #1e293b;
            font-size: 28px;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .message {
            color: #64748b;
            font-size: 16px;
            margin-bottom: 10px;
            line-height: 1.6;
        }

        .attempted-page {
            color: #94a3b8;
            font-size: 13px;
            margin-bottom: 30px;
            font-style: italic;
        }

        .countdown-container {
            margin: 30px 0;
        }

        .countdown-text {
            color: #475569;
            font-size: 16px;
            margin-bottom: 15px;
        }

        .countdown-number {
            font-size: 60px;
            font-weight: bold;
            color: #0ea5e9;
            margin: 20px 0;
            animation: countPulse 1s infinite;
        }

        @keyframes countPulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.2);
            }
        }

        .progress-bar-container {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin: 20px 0;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #0ea5e9, #38bdf8);
            width: 100%;
            animation: shrink 5s linear;
        }

        @keyframes shrink {
            from {
                width: 100%;
            }
            to {
                width: 0%;
            }
        }

        .redirect-info {
            color: #94a3b8;
            font-size: 14px;
            margin-top: 20px;
        }

        .manual-link {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 25px;
            background: #0ea5e9;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.3s;
        }

        .manual-link:hover {
            background: #0284c7;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(14, 165, 233, 0.3);
        }

        .security-info {
            margin-top: 30px;
            padding: 15px;
            background: #f1f5f9;
            border-radius: 10px;
            border-left: 4px solid #0ea5e9;
        }

        .security-info-title {
            color: #1e293b;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .security-info-text {
            color: #64748b;
            font-size: 13px;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="redirect-container">
        <!-- Warning Icon -->
        <div class="icon-container">
            <i class="fas fa-exclamation-triangle warning-icon"></i>
        </div>

        <!-- Main Message -->
        <h1>Access Denied</h1>
        <p class="message"><?php echo htmlspecialchars($message); ?></p>
        <p class="attempted-page">
            Attempted access: <strong><?php echo htmlspecialchars($attempted_page); ?></strong>
        </p>

        <!-- Countdown -->
        <div class="countdown-container">
            <p class="countdown-text">Redirecting to home page in</p>
            <div id="countdown" class="countdown-number">5</div>
            
            <!-- Progress Bar -->
            <div class="progress-bar-container">
                <div class="progress-bar"></div>
            </div>
        </div>

        <p class="redirect-info">
            <i class="fas fa-info-circle"></i> 
            You will be automatically redirected to the home page...
        </p>

        <!-- Manual Link -->
        <a href="index.php" class="manual-link">
            <i class="fas fa-home"></i> Go to Home Page Now
        </a>

        <!-- Security Info -->
        <div class="security-info">
            <div class="security-info-title">
                <i class="fas fa-shield-alt"></i> Security Notice
            </div>
            <div class="security-info-text">
                For security reasons, all users must enter the system through the main login page. 
                Direct access to internal pages is not permitted.
            </div>
        </div>
    </div>

    <script>
        // Countdown timer
        let seconds = 5;
        const countdownElement = document.getElementById('countdown');

        const timer = setInterval(() => {
            seconds--;
            countdownElement.textContent = seconds;
            
            if (seconds <= 0) {
                clearInterval(timer);
                // Redirect to index.php
                window.location.href = 'index.php';
            }
        }, 1000);

        // Allow manual navigation by clicking anywhere
        document.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                window.location.href = 'index.php';
            }
        });
    </script>
</body>
</html>

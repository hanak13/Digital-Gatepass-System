<?php
session_start();

// Get logout reason
$logout_reason = $_SESSION['logout_reason'] ?? 'manual';

// Clear the reason from session
unset($_SESSION['logout_reason']);

// Fetch background image
include 'db_connect.php';
$settings = [];
$res = mysqli_query($conn, "SELECT * FROM system_settings");
while ($row = mysqli_fetch_assoc($res)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$bg_image = $settings['bg_login'] ?? 'default.jpg';

// Determine message based on reason
$messages = [
    'device_conflict' => [
        'icon' => 'fa-mobile-alt',
        'title' => 'Logged Out - New Device Login Detected',
        'message' => 'You have been automatically logged out because you logged in from another device.',
        'detail' => 'Only one active session per user is allowed. Your previous session has been terminated.',
        'color' => '#f59e0b'
    ],
    'manual' => [
        'icon' => 'fa-sign-out-alt',
        'title' => 'Logged Out Successfully',
        'message' => 'You have been logged out of your account.',
        'detail' => 'Thank you for using the Hostel Management System.',
        'color' => '#10b981'
    ],
    'expired' => [
        'icon' => 'fa-clock',
        'title' => 'Session Expired',
        'message' => 'Your session has expired due to inactivity.',
        'detail' => 'Please login again to continue.',
        'color' => '#ef4444'
    ]
];

$info = $messages[$logout_reason] ?? $messages['manual'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logged Out | Hostel Management System</title>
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

        .logout-container {
            background: white;
            padding: 50px 60px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
            max-width: 550px;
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
            margin-bottom: 25px;
        }

        .logout-icon {
            font-size: 70px;
            color: <?php echo $info['color']; ?>;
            animation: fadeIn 1s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: scale(0.5);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        h1 {
            color: #1e293b;
            font-size: 26px;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .message {
            color: #475569;
            font-size: 16px;
            margin-bottom: 10px;
            line-height: 1.5;
        }

        .detail {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .device-warning {
            background: #fef3c7;
            border: 2px solid #fbbf24;
            border-radius: 10px;
            padding: 15px;
            margin: 25px 0;
            display: <?php echo ($logout_reason == 'device_conflict') ? 'block' : 'none'; ?>;
        }

        .device-warning-title {
            color: #92400e;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .device-warning-text {
            color: #b45309;
            font-size: 13px;
            line-height: 1.5;
        }

        .login-btn {
            display: inline-block;
            padding: 14px 35px;
            background: #0ea5e9;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
            transition: 0.3s;
            margin-top: 10px;
        }

        .login-btn:hover {
            background: #0284c7;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(14, 165, 233, 0.3);
        }

        .home-link {
            display: block;
            margin-top: 20px;
            color: #64748b;
            text-decoration: none;
            font-size: 14px;
            transition: 0.3s;
        }

        .home-link:hover {
            color: #0ea5e9;
        }

        .info-box {
            background: #f1f5f9;
            border-radius: 10px;
            padding: 15px;
            margin-top: 25px;
            border-left: 4px solid #0ea5e9;
        }

        .info-box-title {
            color: #1e293b;
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .info-box-text {
            color: #64748b;
            font-size: 12px;
            line-height: 1.5;
            text-align: left;
        }

        .info-box ul {
            margin: 8px 0 0 20px;
        }

        .info-box li {
            margin-bottom: 5px;
        }

        /* Auto-redirect countdown */
        .countdown-wrap {
            margin-top: 22px;
            font-size: 13px;
            color: #64748b;
        }
        #cdNum {
            font-weight: 700;
            color: #0ea5e9;
            font-size: 15px;
        }
        .cd-bar-track {
            height: 4px;
            background: #e2e8f0;
            border-radius: 4px;
            margin-top: 10px;
            overflow: hidden;
        }
        .cd-bar {
            height: 100%;
            width: 100%;
            background: #0ea5e9;
            border-radius: 4px;
            transition: width 1s linear;
        }
    </style>
</head>
<body>
    <div class="logout-container">
        <!-- Icon -->
        <div class="icon-container">
            <i class="fas <?php echo $info['icon']; ?> logout-icon"></i>
        </div>

        <!-- Title and Message -->
        <h1><?php echo $info['title']; ?></h1>
        <p class="message"><?php echo $info['message']; ?></p>
        <p class="detail"><?php echo $info['detail']; ?></p>

        <!-- Device Conflict Warning -->
        <div class="device-warning">
            <div class="device-warning-title">
                <i class="fas fa-exclamation-triangle"></i>
                <span>One Device Policy</span>
            </div>
            <div class="device-warning-text">
                For security reasons, you can only be logged in on one device at a time. 
                When you log in from a new device, all other sessions are automatically terminated.
            </div>
        </div>

        <!-- Login Button -->
        <a href="login.php" class="login-btn">
            <i class="fas fa-sign-in-alt"></i> Login Again
        </a>

        <!-- Auto-redirect countdown -->
        <div class="countdown-wrap">
            <span>Redirecting to login in </span>
            <span id="cdNum">10</span>
            <span> seconds...</span>
            <div class="cd-bar-track"><div class="cd-bar" id="cdBar"></div></div>
        </div>

        <!-- Info Box -->
        <?php if ($logout_reason == 'device_conflict'): ?>
        <div class="info-box">
            <div class="info-box-title">
                <i class="fas fa-info-circle"></i> Why this happened?
            </div>
            <div class="info-box-text">
                This can happen when:
                <ul>
                    <li>You logged in from a different computer or mobile device</li>
                    <li>Someone else used your credentials to login</li>
                    <li>You had an old session open in another browser</li>
                </ul>
                <strong>Note:</strong> Always logout properly when you're done to avoid confusion.
            </div>
        </div>
        <?php endif; ?>
    </div>
<script>
// Auto-redirect to login after 10 seconds with countdown
(function(){
    const total = 10;
    let left = total;
    const numEl = document.getElementById('cdNum');
    const barEl = document.getElementById('cdBar');

    const tick = setInterval(function(){
        left--;
        if(numEl) numEl.textContent = left;
        if(barEl) barEl.style.width = ((left / total) * 100) + '%';
        if(left <= 0){
            clearInterval(tick);
            window.location.href = 'login.php';
        }
    }, 1000);
})();
</script>
</body>
</html>

<?php
// Load database connection and fetch background settings
include 'db_connect.php';

// Fetch current background setting
$settings = [];
$res = mysqli_query($conn, "SELECT * FROM system_settings");
while ($row = mysqli_fetch_assoc($res)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Get dashboard background (or default)
$bg_image = $settings['bg_dashboard'] ?? 'default.jpg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hostel In-Out Log System</title>
    <style>
    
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

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 40px;
            background-color: #ffffff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-bottom: 3px solid #003366;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .university-logo {
            height: 60px;
            width: auto;
        }

        .university-name h1 {
            font-size: 22px;
            color: #003366;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        #real-time {
            font-size: 16px;
            font-weight: 600;
            color: #555;
            background: #f0f2f5;
            padding: 8px 15px;
            border-radius: 5px;
        }

        .login-btn {
            text-decoration: none;
            background-color: #003366;
            color: white;
            padding: 10px 25px;
            border-radius: 4px;
            font-weight: bold;
            transition: background 0.3s ease;
        }

        .login-btn:hover {
            background-color: #0056b3;
        }

        /* Hero Section Styling - NOW USES DYNAMIC BACKGROUND */
        .hero {
            height: calc(100vh - 93px);
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), 
                        url(uploads/bg/<?php echo htmlspecialchars($bg_image); ?>);
            background-size: cover;
            background-position: center;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            text-align: center;
        }

        .hero-content h2 {
            font-size: 48px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?>

<main class="hero">
    <div class="hero-content">
        <h2>Hostel In-Out Log System</h2>
        <p>Efficiently managing gate passes and campus security.</p>
    </div>
</main>

<script>
    function updateTime() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric', 
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit' 
        };
        document.getElementById('real-time').innerText = now.toLocaleString('en-US', options);
    }

    // Update time every second
    setInterval(updateTime, 1000);
    updateTime(); // Initial call
</script>

</body>
</html>
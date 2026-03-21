<?php
session_start();
include 'db_connect.php';

// Session timeout check
checkSessionTimeout(3600);

// Helper functions
function generateSessionToken() { return bin2hex(random_bytes(32)); }

function getDeviceInfo() {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $browser = 'Unknown'; $os = 'Unknown';
    if (preg_match('/Edge/i',$ua)) $browser='Edge';
    elseif (preg_match('/Chrome/i',$ua)) $browser='Chrome';
    elseif (preg_match('/Safari/i',$ua)) $browser='Safari';
    elseif (preg_match('/Firefox/i',$ua)) $browser='Firefox';
    if (preg_match('/Windows/i',$ua)) $os='Windows';
    elseif (preg_match('/Android/i',$ua)) $os='Android';
    elseif (preg_match('/iPhone|iPad/i',$ua)) $os='iOS';
    elseif (preg_match('/Mac/i',$ua)) $os='Mac';
    elseif (preg_match('/Linux/i',$ua)) $os='Linux';
    return "$browser on $os";
}

function getUserIP() {
    // Only trust REMOTE_ADDR — HTTP_CLIENT_IP and HTTP_X_FORWARDED_FOR
    // are trivially spoofable by any client and must not be used for security logging.
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

// Background from DB
$settings = [];
$res = mysqli_query($conn, "SELECT * FROM system_settings");
while ($row = mysqli_fetch_assoc($res)) $settings[$row['setting_key']] = $row['setting_value'];
$bg_image = $settings['bg_login'] ?? 'default.jpg';

// valid entry flag
$_SESSION['valid_entry'] = true;
$_SESSION['entry_time']  = time();

// Role setup
$role  = $_GET['role'] ?? null;
$error = '';

// Show info message if redirected due to assignment change
if (($_GET['reason'] ?? '') === 'reassigned') {
    $error = '🔄 Your hostel assignment was updated. Please log in again to continue.';
}

$csrf_token = generateCSRFToken();

// Role config
$roles = [
    'admin'    => ['color'=>'#c0392b', 'label'=>t('login_role_admin_label'),    'icon'=>'fa-user-shield',   'title'=>t('login_role_admin_title')],
    'staff'    => ['color'=>'#1a3a2a', 'label'=>t('login_role_staff_label'),    'icon'=>'fa-user-tie',      'title'=>t('login_role_staff_title')],
    'security' => ['color'=>'#374151', 'label'=>t('login_role_security_label'), 'icon'=>'fa-shield-alt',    'title'=>t('login_role_security_title')],
    'student'  => ['color'=>'#c8a96e', 'label'=>t('login_role_student_label'),  'icon'=>'fa-user-graduate', 'title'=>t('login_role_student_title'), 'redirect'=>'student-options.php'],
];

// Student direct redirect
if ($role === 'student') {
    header("Location: student-options.php"); exit();
}

// FIX: Removed runtime CREATE TABLE — DDL belongs in a one-time install/migration script.
// The security_users table is already defined in the schema.

// ── SECURITY LOGIN SUBMIT ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_security'])) {
    $su = trim($_POST['username'] ?? '');
    $sp = $_POST['password'] ?? '';
    if ($su && $sp) {
        // FIX: Use prepared statement to prevent SQL injection (was using raw mysqli_query with string interpolation)
        $sres = executeQuery($conn, "SELECT * FROM security_users WHERE username = ? AND is_active = 1 LIMIT 1", 's', [$su]);
        if ($sres && mysqli_num_rows($sres) === 1) {
            $srow = mysqli_fetch_assoc($sres);
            $valid_sec = false;

            // FIX: Auto-upgrade plaintext passwords to bcrypt on first login
            if (password_get_info($srow['password'])['algo'] !== null) {
                $valid_sec = password_verify($sp, $srow['password']);
            } elseif ($sp === $srow['password']) {
                // Plaintext match — hash it immediately
                $valid_sec = true;
                $hashed_sec = password_hash($sp, PASSWORD_BCRYPT, ['cost' => 12]);
                executeQuery($conn, "UPDATE security_users SET password = ? WHERE id = ?", 'si', [$hashed_sec, $srow['id']]);
            }

            if ($valid_sec) {
                $_SESSION['security_user'] = $srow['username'];
                $_SESSION['security_name'] = $srow['full_name'];
                $_SESSION['security_gate'] = $srow['gate_location'];
                $_SESSION['security_id']   = $srow['id'];
                session_regenerate_id(true);
                // FIX: Use prepared statement for UPDATE too
                executeQuery($conn, "UPDATE security_users SET last_login = NOW() WHERE id = ?", 'i', [$srow['id']]);
                header("Location: security-dashboard.php"); exit();
            }
        }
        $error = t('login_err_invalid');
    } else {
        $error = t('login_err_both_fields');
    }
}

// ── LOGIN FORM SUBMIT ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_login'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = t('login_err_invalid_request');
    } else {
        $u = cleanInput($conn, $_POST['username']);
        $p = $_POST['password'];
        $r = $_POST['role'] ?? 'staff';

        $res2 = executeQuery($conn, "SELECT * FROM staff_users WHERE username = ?", 's', [$u]);
        if ($res2 && mysqli_num_rows($res2) > 0) {
            $row = mysqli_fetch_assoc($res2);
            $valid = false;

            if (password_get_info($row['password'])['algo'] !== null) {
                $valid = verifyPassword($p, $row['password']);
            } elseif ($p === $row['password']) {
                $valid = true;
                $hashed = hashPassword($p);
                executeQuery($conn, "UPDATE staff_users SET password=? WHERE id=?", 'si', [$hashed, $row['id']]);
            }

            if ($valid) {
                $device = getDeviceInfo(); $ip = getUserIP(); $uid = $row['id'];
                $mode   = $row['one_device_mode'] ?? 'enabled';
                $token  = $mode === 'enabled' ? generateSessionToken() : null;

                if ($token) {
                    executeQuery($conn, "UPDATE staff_users SET session_token=?,device_info=?,last_login_ip=?,last_login_time=NOW() WHERE id=?", 'sssi', [$token,$device,$ip,$uid]);
                } else {
                    executeQuery($conn, "UPDATE staff_users SET session_token=NULL,device_info=?,last_login_ip=?,last_login_time=NOW() WHERE id=?", 'ssi', [$device,$ip,$uid]);
                }

                session_regenerate_id(true);
                $_SESSION['session_token'] = $token;
                $_SESSION['user_id']       = $uid;
                $_SESSION['staff_user']    = $row['username'];
                $_SESSION['role']          = $row['role'];
                $_SESSION['last_activity'] = time();
                $_SESSION['csrf_token']    = bin2hex(random_bytes(32));

                if ($row['role'] === 'Staff') {
                    $_SESSION['hostel_type'] = $row['hostel_type'];
                    $_SESSION['block_name']  = $row['block_name'];
                    if (empty($row['hostel_type']) || empty($row['block_name'])) {
                        $error = t('login_err_no_hostel');
                        session_destroy(); session_start();
                    } else { header("Location: staff-options.php"); exit(); }
                } else {
                    $_SESSION['hostel_type'] = null; $_SESSION['block_name'] = null;
                    header("Location: admin-dashboard.php"); exit();
                }
            } else {
                $error = t('login_err_invalid');
                error_log("Failed login: $u from ".getUserIP());
            }
        } else {
            $error = t('login_err_invalid');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $role ? htmlspecialchars($roles[$role]['title']).' '.t('login_page_title_suffix') : t('login_page_title_select') ?> | Hostel Management</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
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

:root {
    /* FIX: Removed --primary: #1a3a2a override — login was redefining the global
       Microsoft blue (#0078d4) with dark green, breaking any component on this page
       that uses var(--primary). The green theme is handled by --role-color only. */
    --accent:     #c8a96e;
    --cream:      #f5f3ef;
    --role-color: <?= $role ? $roles[$role]['color'] : '#1a3a2a' ?>;
}

* { margin:0; padding:0; box-sizing:border-box; }

body {
    min-height: 100vh;
    font-family: 'DM Sans', sans-serif;
    background:
        linear-gradient(rgba(0,0,0,0.55), rgba(0,0,0,0.55)),
        url('uploads/bg/<?= htmlspecialchars($bg_image) ?>') center/cover no-repeat fixed;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    overflow-y: auto;   /* ✅ allow scroll — was hidden, causing blocked layout */
    overflow-x: hidden; /* horizontal scroll nahi chahiye */
}

/* Mobile: align-items center scroll block karta hai jab content lamba ho */
@media (max-width: 768px) {
    body {
        align-items: center;
        justify-content: flex-start; /* ✅ top se shuru — scroll free */
        padding: 20px 0;
    }
}

/* ── Animated background particles ── */
.particles { position:fixed; inset:0; pointer-events:none; z-index:0; overflow:hidden; }
.particle {
    position: absolute;
    border-radius: 50%;
    background: rgba(200,169,110,0.12);
    animation: float linear infinite;
}
@keyframes float {
    0%   { transform: translateY(100vh) scale(0); opacity:0; }
    10%  { opacity:1; }
    90%  { opacity:0.6; }
    100% { transform: translateY(-10vh) scale(1); opacity:0; }
}

/* ── Navbar area ── */
.page-navbar { width:100%; position:fixed; top:0; z-index:100; }

/* ── Main wrap ── */
.page-wrap {
    position: relative; z-index:10;
    width: 100%; max-width: 1100px;
    padding: 100px 20px 40px;
    display: flex;
    flex-direction: column;
    align-items: center;
}

/* ── Header text ── */
.page-header {
    text-align: center;
    margin-bottom: 50px;
    animation: fadeDown 0.7s ease both;
}
.page-header h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(28px, 4vw, 42px);
    color: #1a1a1a; /* ✅ Light mode: dark text — background light hai */
    letter-spacing: 1px;
    margin-bottom: 8px;
    text-shadow: none;
}
.page-header p {
    font-size: 15px;
    color: rgba(0,0,0,0.6); /* ✅ Light mode: dark muted text */
    letter-spacing: 0.5px;
}

/* Restore white in dark mode */
[data-theme="dark"] .page-header h1 {
    color: #ffffff;
}
[data-theme="dark"] .page-header p {
    color: rgba(255,255,255,1);
}
.page-header .gold-line {
    width: 60px; height: 3px;
    background: var(--accent);
    margin: 14px auto 0;
    border-radius: 2px;
}

/* ── Role cards grid ── */
.roles-grid {
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
    justify-content: center;
    width: 100%;
}

.role-card {
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 18px;
    padding: 36px 28px;
    width: 220px;
    text-align: center;
    text-decoration: none;
    color: white;
    cursor: pointer;
    transition: all 0.35s cubic-bezier(0.34,1.56,0.64,1);
    animation: cardIn 0.6s ease both;
    position: relative;
    overflow: hidden;
}
.role-card::before {
    content:'';
    position:absolute; inset:0;
    background: linear-gradient(135deg, rgba(255,255,255,0.05) 0%, transparent 100%);
    border-radius: inherit;
}
.role-card:nth-child(1) { animation-delay: 0.1s; }
.role-card:nth-child(2) { animation-delay: 0.2s; }
.role-card:nth-child(3) { animation-delay: 0.3s; }
.role-card:nth-child(4) { animation-delay: 0.4s; }

.role-card:hover {
    transform: translateY(-12px) scale(1.04);
    background: rgba(255,255,255,0.2);
    border-color: var(--accent);
    box-shadow: 0 24px 60px rgba(0,0,0,0.35), 0 0 0 1px rgba(200,169,110,0.3);
}
.role-card .card-icon {
    width: 70px; height: 70px;
    border-radius: 50%;
    display: flex; align-items:center; justify-content:center;
    margin: 0 auto 18px;
    font-size: 28px;
    transition: all 0.3s ease;
}
.role-card:hover .card-icon { transform: scale(1.1) rotate(-5deg); }

.role-card h3 { font-size:17px; font-weight:700; margin-bottom:8px; color: #1a1a1a; } /* Light mode: dark */
.role-card p  { font-size:12px; color:rgba(0,0,0,0.6); line-height:1.5; } /* Light mode: dark muted */

/* Dark mode mein white wapas */
[data-theme="dark"] .role-card h3 { color: #ffffff; }
[data-theme="dark"] .role-card p  { color: rgba(255,255,255,1); }

/* Card icon colors */
.card-admin    .card-icon { background: rgba(192,57,43,0.25);  border: 2px solid rgba(192,57,43,0.5); color:#e74c3c; }
.card-staff    .card-icon { background: rgba(26,58,42,0.4);    border: 2px solid rgba(26,58,42,0.6);  color:#c8a96e; }
.card-security .card-icon { background: rgba(55,65,81,0.4);    border: 2px solid rgba(55,65,81,0.6);  color:#d1d5db; }
.card-student  .card-icon { background: rgba(200,169,110,0.2); border: 2px solid rgba(200,169,110,0.5); color:#c8a96e; }

/* ── Login Form Panel ── */
.login-panel {
    background: rgba(255,255,255,0.97);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    padding: 44px 40px;
    width: 100%; max-width: 420px;
    box-shadow: 0 30px 80px rgba(0,0,0,0.35);
    animation: panelIn 0.5s cubic-bezier(0.34,1.56,0.64,1) both;
}
@keyframes panelIn {
    from { opacity:0; transform: translateY(40px) scale(0.95); }
    to   { opacity:1; transform: translateY(0) scale(1); }
}

.panel-header { text-align:center; margin-bottom:30px; }
.panel-icon {
    width: 72px; height: 72px;
    border-radius: 50%;
    background: var(--role-color);
    display: flex; align-items:center; justify-content:center;
    margin: 0 auto 16px;
    font-size: 28px; color: white;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);  /* FIX: color-mix() replaced — no support in Chrome <111, Firefox <113, Safari <16.2 */
}
.panel-header h2 { font-size:24px; font-weight:700; color:#1a1a1a; margin-bottom:4px; }
.panel-header p  { font-size:13px; color:#888; }

/* form inputs */
.f-group { margin-bottom:20px; }
.f-group label { display:block; font-size:13px; font-weight:600; color:#555; margin-bottom:7px; }
.input-wrap { position:relative; }
.input-wrap i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#aaa; font-size:15px; }
.f-group input {
    width:100%; padding:13px 14px 13px 42px;
    border: 2px solid #e8e8e8; border-radius:10px;
    font-size:14px; font-family:'DM Sans',sans-serif;
    transition: border-color 0.2s, box-shadow 0.2s;
    outline: none; background: #fafafa; color:#222;
}
.f-group input:focus {
    border-color: var(--role-color);
    box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.08);  /* FIX: color-mix() replaced */
    background: #fff;
}

/* error */
.msg-error {
    background:#fef2f2; border:1px solid #fecaca;
    color:#b91c1c; padding:11px 14px; border-radius:8px;
    font-size:13px; margin-bottom:18px; text-align:center;
}
.msg-timeout {
    background:#fffbeb; border:1px solid #fde68a;
    color:#92400e; padding:11px 14px; border-radius:8px;
    font-size:13px; margin-bottom:18px; text-align:center;
}
.device-notice {
    background:#f0f9ff; border:1px solid #bae6fd;
    color:#0369a1; padding:10px 14px; border-radius:8px;
    font-size:12px; margin-bottom:18px;
    display:flex; align-items:center; gap:8px;
}

/* submit btn */
.login-btn {
    width:100%; padding:14px;
    background: var(--role-color);
    color:white; border:none; border-radius:10px;
    font-size:15px; font-weight:700; font-family:'DM Sans',sans-serif;
    cursor:pointer;
    transition: transform 0.2s, box-shadow 0.2s;
    letter-spacing: 0.3px;
}
.login-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);  /* FIX: color-mix() replaced */
}
.login-btn:active { transform: translateY(0); }

/* back link */
.back-link {
    display:block; text-align:center; margin-top:20px;
    color:#888; text-decoration:none; font-size:13px;
    transition: color 0.2s;
}
.back-link:hover { color: var(--role-color); }

/* ── Animations ── */
@keyframes fadeDown {
    from { opacity:0; transform:translateY(-24px); }
    to   { opacity:1; transform:translateY(0); }
}
@keyframes cardIn {
    from { opacity:0; transform:translateY(30px) scale(0.92); }
    to   { opacity:1; transform:translateY(0) scale(1); }
}

/* footer credits */
.page-footer {
    position:fixed; bottom:14px; left:0; right:0;
    text-align:center; font-size:11px;
    color:rgba(255, 255, 255, 0.6); z-index:10;
}

/* responsive */
@media(max-width:600px) {
    .role-card { width:160px; padding:26px 16px; }
    .roles-grid { gap:14px; }
    .login-panel { padding:30px 22px; }
    .page-header h1 { font-size:24px; }
}
</style>
</head>
<body>

<!-- Floating particles -->
<div class="particles" id="particles"></div>

<!-- Navbar -->
<div class="page-navbar"><?php include 'navbar.php'; ?>
    <?php include 'lang-switcher.php'; ?></div>

<div class="page-wrap">

<?php if (!$role): ?>
    <!-- ══ STEP 1: Role Selection ══ -->
    <div class="page-header">
        <h1>Welcome to Your University</h1>
        <p><?= t('login_subtitle') ?></p>
        <div class="gold-line"></div>
    </div>

    <div class="roles-grid">
        <a href="?role=admin" class="role-card card-admin">
            <div class="card-icon"><i class="fas fa-user-shield"></i></div>
            <h3><?= t('login_role_admin_title') ?></h3>
            <p><?= t('login_role_admin_desc') ?></p>
        </a>
        <a href="?role=staff" class="role-card card-staff">
            <div class="card-icon"><i class="fas fa-user-tie"></i></div>
            <h3><?= t('login_role_staff_title') ?></h3>
            <p><?= t('login_role_staff_desc') ?></p>
        </a>
        <a href="?role=security" class="role-card card-security">
            <div class="card-icon"><i class="fas fa-shield-alt"></i></div>
            <h3><?= t('login_role_security_title') ?></h3>
            <p><?= t('login_role_security_desc') ?></p>
        </a>
        <a href="?role=student" class="role-card card-student">
            <div class="card-icon"><i class="fas fa-user-graduate"></i></div>
            <h3><?= t('login_role_student_title') ?></h3>
            <p><?= t('login_role_student_desc') ?></p>
        </a>
    </div>

<?php else: ?>
    <!-- ══ STEP 2: Login Form ══ -->
    <div class="login-panel">
        <div class="panel-header">
            <div class="panel-icon">
                <i class="fas <?= $roles[$role]['icon'] ?>"></i>
            </div>
            <h2><?= htmlspecialchars($roles[$role]['label']) ?></h2>
            <p><?= t('login_system_sub') ?></p>
        </div>

        <!-- Device notice -->
        <div class="device-notice">
            <i class="fas fa-info-circle"></i>
            <?= t('login_device_notice') ?>
        </div>

        <!-- Timeout msg -->
        <?php if (isset($_GET['timeout'])): ?>
        <div class="msg-timeout"><i class="fas fa-clock"></i> <?= t('login_session_expired') ?></div>
        <?php endif; ?>

        <!-- Error -->
        <?php if ($error): ?>
        <div class="msg-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?php if ($role === 'security'): ?>
            <input type="hidden" name="do_security" value="1">
            <?php else: ?>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="do_login"   value="1">
            <input type="hidden" name="role"        value="<?= htmlspecialchars($role) ?>">
            <?php endif; ?>

            <div class="f-group">
                <label><?= t('login_label_username') ?></label>
                <div class="input-wrap">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="<?= htmlspecialchars(t('login_placeholder_username')) ?>" required autofocus>
                </div>
            </div>
            <div class="f-group">
                <label><?= t('login_label_password') ?></label>
                <div class="input-wrap">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="<?= htmlspecialchars(t('login_placeholder_password')) ?>" required>
                </div>
            </div>
            <button type="submit" class="login-btn">
                <i class="fas fa-sign-in-alt"></i> <?= t('login_btn_submit') ?>
            </button>
        </form>

        <a href="?" class="back-link">
            <i class="fas fa-arrow-left"></i> <?= t('login_back_to_roles') ?>
        </a>
    </div>
<?php endif; ?>

</div>

<div class="page-footer">&copy; <?= date('Y') ?> Your University &mdash; <?= t('login_footer') ?></div>

<script>
// ── Floating particles generator ──
(function() {
    const container = document.getElementById('particles');
    for (let i = 0; i < 18; i++) {
        const p = document.createElement('div');
        p.className = 'particle';
        const size = Math.random() * 60 + 20;
        p.style.cssText = `
            width:${size}px; height:${size}px;
            left:${Math.random()*100}%;
            animation-duration:${Math.random()*18+10}s;
            animation-delay:${Math.random()*10}s;
            opacity:${Math.random()*0.4+0.1};
        `;
        container.appendChild(p);
    }
})();
</script>

<?php closeConnection($conn); ?>
</body>
</html>

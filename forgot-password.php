<?php
session_start();
include 'db_connect.php';

// ── Fetch bg image from settings ──
$settings = [];
$res = mysqli_query($conn, "SELECT * FROM system_settings");
while ($row = mysqli_fetch_assoc($res)) $settings[$row['setting_key']] = $row['setting_value'];
$bg_image = $settings['bg_login'] ?? 'default.jpg';

$step    = 1;       // Step 1: enter username+secret | Step 2: set new password
$error   = '';
$success = '';
$verified_username = '';

// ── STEP 1: Verify username + secret code ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_verify'])) {
    $username = trim($_POST['username'] ?? '');
    $secret   = trim($_POST['secret_code'] ?? '');

    if (!$username || !$secret) {
        $error = 'Please fill in both fields.';
        $step  = 1;
    } else {
        // Fetch admin user
        $res2 = executeQuery($conn, "SELECT id, username FROM staff_users WHERE username=? AND role='Admin' LIMIT 1", 's', [$username]);

        if ($res2 && mysqli_num_rows($res2) > 0) {
            // Fetch secret hash from system_settings
            $sh_res   = mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key='reset_secret_hash' LIMIT 1");
            $sh_row   = $sh_res ? mysqli_fetch_assoc($sh_res) : null;
            $hash     = $sh_row['setting_value'] ?? null;

            if ($hash && password_verify($secret, $hash)) {
                // ✅ Verified — move to step 2
                $step = 2;
                $verified_username = $username;
            } else {
                $error = 'Invalid secret code. Please try again.';
                $step  = 1;
            }
        } else {
            // Vague error — don't reveal if username exists
            $error = 'Invalid username or secret code.';
            $step  = 1;
        }
    }
}

// ── STEP 2: Set new password ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_reset'])) {
    $username  = trim($_POST['username'] ?? '');
    $secret    = trim($_POST['secret_code'] ?? '');
    $new_pass  = $_POST['new_password']     ?? '';
    $conf_pass = $_POST['confirm_password'] ?? '';

    // Re-verify (prevents direct POST to step 2)
    $res3 = executeQuery($conn, "SELECT id FROM staff_users WHERE username=? AND role='Admin' LIMIT 1", 's', [$username]);
    $sh_r = mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_key='reset_secret_hash' LIMIT 1");
    $sh_v = $sh_r ? mysqli_fetch_assoc($sh_r) : null;
    $hash = $sh_v['setting_value'] ?? null;

    if (!$res3 || mysqli_num_rows($res3) === 0 || !$hash || !password_verify($secret, $hash)) {
        $error = 'Verification failed. Please start again.';
        $step  = 1;
    } elseif (strlen($new_pass) < 6) {
        $error = 'Password must be at least 6 characters.';
        $step  = 2;
        $verified_username = $username;
    } elseif ($new_pass !== $conf_pass) {
        $error = 'Passwords do not match.';
        $step  = 2;
        $verified_username = $username;
    } else {
        // ✅ All good — update password
        $hashed_new = password_hash($new_pass, PASSWORD_DEFAULT);
        executeQuery($conn, "UPDATE staff_users SET password=?, session_token=NULL WHERE username=? AND role='Admin'", 'ss', [$hashed_new, $username]);
        $success = 'Password reset successfully! Redirecting to login...';
        $step = 3; // done
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Forgot Password | Hostel Management System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box;}
body{
    font-family:'DM Sans',sans-serif;
    min-height:100vh;
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    background:linear-gradient(rgba(0,0,0,.55),rgba(0,0,0,.55)),
               url('uploads/bg/<?= htmlspecialchars($bg_image) ?>') center/cover no-repeat fixed;
    padding:20px;
}

/* Card */
.card{
    background:#fff;border-radius:16px;padding:40px 36px;
    width:100%;max-width:440px;
    box-shadow:0 20px 60px rgba(0,0,0,.3);
    animation:slideUp .4s ease;
}
@keyframes slideUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}

/* Header */
.card-head{text-align:center;margin-bottom:28px;}
.card-icon{
    width:60px;height:60px;border-radius:14px;
    background:linear-gradient(135deg,#c0392b,#e74c3c);
    display:inline-flex;align-items:center;justify-content:center;
    font-size:24px;color:#fff;margin-bottom:14px;
}
.card-head h2{font-size:20px;font-weight:700;color:#0f172a;margin-bottom:4px;}
.card-head p{font-size:13px;color:#64748b;}

/* Steps indicator */
.steps{display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:28px;}
.step-dot{
    width:28px;height:28px;border-radius:50%;border:2px solid #e2e8f0;
    display:flex;align-items:center;justify-content:center;
    font-size:12px;font-weight:700;color:#94a3b8;background:#fff;
    transition:all .3s;
}
.step-dot.active{border-color:#c0392b;background:#c0392b;color:#fff;}
.step-dot.done{border-color:#059669;background:#059669;color:#fff;}
.step-line{width:40px;height:2px;background:#e2e8f0;}
.step-line.done{background:#059669;}

/* Form */
.f-group{margin-bottom:18px;}
.f-group label{display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;}
.input-wrap{position:relative;}
.input-wrap i{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:14px;}
.input-wrap input{
    width:100%;padding:11px 14px 11px 38px;
    border:1px solid #e2e8f0;border-radius:8px;
    font-size:14px;font-family:inherit;color:#0f172a;
    background:#f8fafc;outline:none;
    transition:border-color .15s,background .15s;
}
.input-wrap input:focus{border-color:#c0392b;background:#fff;}

/* Strength meter */
.strength-wrap{margin-top:8px;}
.strength-bar{height:4px;border-radius:4px;background:#e2e8f0;overflow:hidden;margin-bottom:4px;}
.strength-fill{height:100%;width:0;border-radius:4px;transition:width .3s,background .3s;}
.strength-lbl{font-size:11px;color:#64748b;}

/* Messages */
.msg{padding:11px 14px;border-radius:8px;font-size:13px;font-weight:500;margin-bottom:18px;display:flex;align-items:center;gap:8px;}
.msg-error{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;}
.msg-success{background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;}

/* Buttons */
.btn-main{
    width:100%;padding:12px;background:linear-gradient(135deg,#c0392b,#e74c3c);
    color:#fff;border:none;border-radius:8px;font-size:15px;font-weight:600;
    font-family:inherit;cursor:pointer;transition:opacity .15s,transform .15s;
    display:flex;align-items:center;justify-content:center;gap:8px;
}
.btn-main:hover{opacity:.9;transform:translateY(-1px);}
.back-link{display:block;text-align:center;margin-top:18px;font-size:13px;color:#64748b;text-decoration:none;}
.back-link:hover{color:#c0392b;}

/* Success state */
.success-wrap{text-align:center;padding:10px 0;}
.success-wrap .big-icon{font-size:52px;color:#059669;margin-bottom:14px;}
.success-wrap h3{font-size:18px;font-weight:700;color:#0f172a;margin-bottom:6px;}
.success-wrap p{font-size:13px;color:#64748b;margin-bottom:20px;}
.cd-bar-track{height:4px;background:#e2e8f0;border-radius:4px;overflow:hidden;margin-top:14px;}
.cd-bar{height:100%;width:100%;background:#059669;border-radius:4px;transition:width 1s linear;}
</style>
</head>
<body>

<div class="card">
    <!-- Header -->
    <div class="card-head">
        <div class="card-icon"><i class="fas fa-key"></i></div>
        <h2>Admin Password Reset</h2>
        <p>Use your secret code to reset your password</p>
    </div>

    <!-- Steps indicator -->
    <div class="steps">
        <div class="step-dot <?= $step>=1?'active':'' ?> <?= $step>1?'done':'' ?>">
            <?= $step>1 ? '<i class="fas fa-check" style="font-size:10px"></i>' : '1' ?>
        </div>
        <div class="step-line <?= $step>1?'done':'' ?>"></div>
        <div class="step-dot <?= $step==2?'active':($step>2?'done':'') ?>">
            <?= $step>2 ? '<i class="fas fa-check" style="font-size:10px"></i>' : '2' ?>
        </div>
        <div class="step-line <?= $step>2?'done':'' ?>"></div>
        <div class="step-dot <?= $step==3?'done':'' ?>">
            <?= $step==3 ? '<i class="fas fa-check" style="font-size:10px"></i>' : '3' ?>
        </div>
    </div>

    <!-- Error -->
    <?php if($error): ?>
    <div class="msg msg-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- STEP 1: Username + Secret Code -->
    <?php if($step === 1): ?>
    <form method="POST">
        <input type="hidden" name="do_verify" value="1">
        <div class="f-group">
            <label>Admin Username</label>
            <div class="input-wrap">
                <i class="fas fa-user"></i>
                <input type="text" name="username" placeholder="Enter your admin username" required autofocus>
            </div>
        </div>
        <div class="f-group">
            <label>Secret Code</label>
            <div class="input-wrap">
                <i class="fas fa-shield-alt"></i>
                <input type="password" name="secret_code" placeholder="Enter your secret code" required>
            </div>
        </div>
        <button type="submit" class="btn-main">
            <i class="fas fa-arrow-right"></i> Verify Identity
        </button>
    </form>

    <!-- STEP 2: Set New Password -->
    <?php elseif($step === 2): ?>
    <form method="POST">
        <input type="hidden" name="do_reset" value="1">
        <input type="hidden" name="username" value="<?= htmlspecialchars($verified_username) ?>">
        <input type="hidden" name="secret_code" value="<?= htmlspecialchars($_POST['secret_code'] ?? '') ?>">
        <div class="f-group">
            <label>New Password</label>
            <div class="input-wrap">
                <i class="fas fa-lock"></i>
                <input type="password" name="new_password" id="newPass"
                       placeholder="Min 6 characters" required oninput="checkStrength(this.value)">
            </div>
            <!-- Password strength meter -->
            <div class="strength-wrap">
                <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                <span class="strength-lbl" id="strengthLbl">Enter a password</span>
            </div>
        </div>
        <div class="f-group">
            <label>Confirm Password</label>
            <div class="input-wrap">
                <i class="fas fa-lock"></i>
                <input type="password" name="confirm_password" placeholder="Re-enter new password" required>
            </div>
        </div>
        <button type="submit" class="btn-main">
            <i class="fas fa-save"></i> Reset Password
        </button>
    </form>

    <!-- STEP 3: Success -->
    <?php elseif($step === 3): ?>
    <div class="success-wrap">
        <div class="big-icon"><i class="fas fa-check-circle"></i></div>
        <h3>Password Reset!</h3>
        <p>Your admin password has been updated successfully.<br>Redirecting to login in <strong id="cdNum">5</strong> seconds...</p>
        <a href="login.php?role=admin" class="btn-main" style="text-decoration:none;">
            <i class="fas fa-sign-in-alt"></i> Login Now
        </a>
        <div class="cd-bar-track"><div class="cd-bar" id="cdBar"></div></div>
    </div>
    <?php endif; ?>

    <?php if($step !== 3): ?>
    <a href="login.php?role=admin" class="back-link">
        <i class="fas fa-arrow-left"></i> Back to Login
    </a>
    <?php endif; ?>
</div>

<script>
// Password strength checker
function checkStrength(val) {
    const fill = document.getElementById('strengthFill');
    const lbl  = document.getElementById('strengthLbl');
    let score  = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { w:'0%',   c:'#e2e8f0', t:'Too short' },
        { w:'25%',  c:'#ef4444', t:'Weak' },
        { w:'50%',  c:'#f97316', t:'Fair' },
        { w:'75%',  c:'#eab308', t:'Good' },
        { w:'90%',  c:'#22c55e', t:'Strong' },
        { w:'100%', c:'#059669', t:'Very Strong' },
    ];
    const l = levels[Math.min(score, 5)];
    fill.style.width = l.w;
    fill.style.background = l.c;
    lbl.textContent = l.t;
    lbl.style.color = l.c;
}

<?php if($step === 3): ?>
// Auto redirect after success
(function(){
    const total = 5; let left = total;
    const numEl = document.getElementById('cdNum');
    const barEl = document.getElementById('cdBar');
    const tick  = setInterval(function(){
        left--;
        if(numEl) numEl.textContent = left;
        if(barEl) barEl.style.width = ((left/total)*100)+'%';
        if(left <= 0){ clearInterval(tick); window.location.href = 'login.php?role=admin'; }
    }, 1000);
})();
<?php endif; ?>
</script>

</body>
</html>

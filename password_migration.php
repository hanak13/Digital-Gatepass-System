<?php
// Include database connection
include 'db_connect.php';

echo "<h2>🔐 Password Migration Script</h2>";
echo "<p>Converting plain text passwords to secure hashed passwords...</p>";
echo "<hr>";

// ✅ Fetch all users with plain text passwords
$sql = "SELECT id, username, password FROM staff_users";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("❌ Error fetching users: " . mysqli_error($conn));
}

$total_users = mysqli_num_rows($result);
$migrated = 0;
$already_hashed = 0;
$errors = 0;

echo "<p>📊 Total users found: <strong>$total_users</strong></p>";
echo "<hr>";

while ($row = mysqli_fetch_assoc($result)) {
    $user_id = $row['id'];
    $username = $row['username'];
    $current_password = $row['password'];
    
    // Check agar password already hashed hai
    $password_info = password_get_info($current_password);
    
    if ($password_info['algo'] !== null) {
        // Password already hashed
        echo "✅ User: <strong>$username</strong> - Already using hashed password (SKIP)<br>";
        $already_hashed++;
    } else {
        // Plain text password - hash it
        $hashed_password = hashPassword($current_password);
        
        // Update database
        $update_sql = "UPDATE staff_users SET password = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, 'si', $hashed_password, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "🔄 User: <strong>$username</strong> - Password hashed successfully!<br>";
            $migrated++;
        } else {
            echo "❌ User: <strong>$username</strong> - ERROR: " . mysqli_stmt_error($stmt) . "<br>";
            $errors++;
        }
        
        mysqli_stmt_close($stmt);
    }
}

echo "<hr>";
echo "<h3>📈 Migration Summary:</h3>";
echo "<ul>";
echo "<li>✅ <strong>$migrated</strong> passwords migrated to hashed format</li>";
echo "<li>⏭️ <strong>$already_hashed</strong> passwords already hashed (skipped)</li>";
echo "<li>❌ <strong>$errors</strong> errors occurred</li>";
echo "</ul>";

if ($migrated > 0) {
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-top: 20px;'>";
    echo "<strong>✅ SUCCESS!</strong><br>";
    echo "Passwords have been successfully migrated to secure hashed format.<br>";
    echo "<strong>⚠️ IMPORTANT:</strong> Delete this file (password_migration.php) after running!";
    echo "</div>";
}

if ($already_hashed == $total_users) {
    echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin-top: 20px;'>";
    echo "<strong>ℹ️ INFO:</strong><br>";
    echo "All passwords are already hashed. No migration needed!<br>";
    echo "You can safely delete this file.";
    echo "</div>";
}

if ($errors > 0) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-top: 20px;'>";
    echo "<strong>⚠️ WARNING!</strong><br>";
    echo "Some passwords failed to migrate. Please check the errors above and try again.";
    echo "</div>";
}

// Close connection
closeConnection($conn);

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ol>";
echo "<li>Verify that users can login with their existing passwords</li>";
echo "<li>After successful testing, DELETE this migration script file</li>";
echo "<li>Users' passwords are now secure! 🔐</li>";
echo "</ol>";
?>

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
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        max-width: 900px;
        margin: 50px auto;
        padding: 20px;
        background: #f5f5f5;
    }
    h2 {
        color: #2c3e50;
    }
    hr {
        border: none;
        border-top: 2px solid #ddd;
        margin: 20px 0;
    }
</style>

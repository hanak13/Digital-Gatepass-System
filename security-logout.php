<?php
session_start();

// Clear security session
unset($_SESSION['security_user']);
unset($_SESSION['security_name']);
unset($_SESSION['security_gate']);
unset($_SESSION['security_id']);

session_destroy();

header("Location: login.php?role=security");
exit();
?>

<?php
// reject-request.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';

if (!isset($_SESSION['staff_user'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: staff-pending-requests.php');
    exit();
}

$request_id       = intval($_POST['request_id'] ?? 0);
$rejection_reason = trim($_POST['rejection_reason'] ?? '');
$approved_by      = $_SESSION['staff_user'];

if ($request_id <= 0) {
    $_SESSION['error'] = 'Invalid request.';
    header('Location: staff-pending-requests.php');
    exit();
}

if (empty($rejection_reason)) {
    $_SESSION['error'] = 'Rejection reason required hai.';
    header('Location: staff-pending-requests.php');
    exit();
}

$stmt = mysqli_prepare($conn,
    "UPDATE gate_pass_requests 
     SET status='Rejected', approved_by=?, approved_at=NOW(), rejection_reason=?
     WHERE id=? AND status='Pending'"
);
mysqli_stmt_bind_param($stmt, 'ssi', $approved_by, $rejection_reason, $request_id);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($ok && mysqli_affected_rows($conn) > 0) {
    $_SESSION['success'] = 'Request reject kar diya gaya.';
} else {
    $_SESSION['error'] = 'Reject nahi ho saka. Request already processed ho sakta hai.';
}

header('Location: staff-pending-requests.php');
exit();
?>

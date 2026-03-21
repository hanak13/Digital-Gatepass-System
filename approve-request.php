<?php
// ─────────────────────────────────────────────
// approve-request.php
// Middleware: staff clicks Approve → load request
// → redirect to form-approve-request.php
// ─────────────────────────────────────────────
session_start();
require_once 'db_connect.php';

// Staff auth check
if (!isset($_SESSION['staff_user'])) {
    header("Location: login.php");
    exit();
}

$request_id = intval($_GET['id'] ?? 0);
if (!$request_id) {
    header("Location: staff-pending-requests.php");
    exit();
}

// Verify request exists and is still pending
$stmt = mysqli_prepare($conn, "SELECT id, status, request_serial FROM gate_pass_requests WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $request_id);
mysqli_stmt_execute($stmt);
$req = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$req || $req['status'] !== 'Pending') {
    $_SESSION['error'] = "Request not found or already processed.";
    header("Location: staff-pending-requests.php");
    exit();
}

// Redirect to approval form
header("Location: form-approve-request.php?request_id=" . $request_id);
exit();

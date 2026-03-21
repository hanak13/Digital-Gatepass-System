<?php
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || 
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
    // Allow access anyway for testing, but add warning
    // header('HTTP/1.1 403 Forbidden');
    // die('Direct access not allowed');
}

// Set JSON header
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Start session and connect to database
session_start();
require_once 'db_connect.php';
require_once 'faculty-auto-out-enhanced.php';

// Check if user is logged in (optional security)
if (!isset($_SESSION['staff_user'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Not authenticated',
        'count' => 0
    ]);
    exit;
}

try {
    // Run smart auto-check (with throttling)
    $result = smartAutoCheckFaculty($conn);
    
    // Get upcoming expirations (next 15 minutes)
    $upcoming = getUpcomingAutoOuts($conn, 15);
    
    // Get recent auto-outs (last 5 minutes)
    $recent = getRecentAutoOuts($conn, 5);
    
    // Build response
    $response = [
        'success' => true,
        'timestamp' => date('Y-m-d H:i:s'),
        'auto_marked' => [
            'count' => $result['count'],
            'faculty' => $result['faculty'],
            'message' => $result['message'],
            'throttled' => isset($result['throttled']) ? $result['throttled'] : false
        ],
        'upcoming' => [
            'count' => count($upcoming),
            'faculty' => $upcoming
        ],
        'recent' => [
            'count' => count($recent),
            'faculty' => $recent
        ],
        'stats' => [
            'need_refresh' => ($result['count'] > 0), // Should page reload?
            'show_warning' => (count($upcoming) > 0)  // Show upcoming warning?
        ]
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    // Error handling
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

mysqli_close($conn);
?>

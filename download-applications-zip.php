<?php
/**
 * Download multiple application files as a ZIP archive
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['staff_user'])) {
    die('Access denied. Please login first.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['files'])) {
    die('Invalid request.');
}

// Get files list
$files = json_decode($_POST['files'], true);

if (empty($files) || !is_array($files)) {
    die('No files selected.');
}

// Validate that all files exist and are within uploads directory
$valid_files = [];
foreach ($files as $file) {
    // Security check - ensure file is in uploads directory
    $real_path = realpath($file);
    $uploads_path = realpath('uploads/');
    
    if ($real_path && $uploads_path && 
        strpos($real_path, $uploads_path) === 0 && 
        file_exists($real_path)) {
        $valid_files[] = $real_path;
    }
}

if (empty($valid_files)) {
    die('No valid files found.');
}

// Create ZIP file
$zip_filename = 'applications_' . date('Y-m-d_His') . '.zip';
$zip_path = sys_get_temp_dir() . '/' . $zip_filename;

$zip = new ZipArchive();

if ($zip->open($zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
    die('Could not create ZIP file.');
}

// Add files to ZIP
foreach ($valid_files as $file) {
    $filename = basename($file);
    $zip->addFile($file, $filename);
}

$zip->close();

// Check if ZIP was created successfully
if (!file_exists($zip_path)) {
    die('ZIP file creation failed.');
}

// Send ZIP file to browser
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
header('Content-Length: ' . filesize($zip_path));
header('Pragma: no-cache');
header('Expires: 0');

// Output file and delete
readfile($zip_path);
unlink($zip_path);

exit();
?>

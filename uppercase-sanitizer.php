<?php
/**
 * ========================================
 * PHP UPPERCASE INPUT SANITIZER
 * ========================================
 * Converts all POST/GET inputs to UPPERCASE
 * EXCEPT: userid, password, email fields
 * 
 * Usage: Include at the top of your PHP files AFTER db_connect.php
 * require_once 'uppercase-sanitizer.php';
 */

// ✅ Fields to EXCLUDE from uppercase conversion
$EXCLUDED_FIELDS = [
    'userid',
    'user_id',
    'username', 
    'user_name',
    'password',
    'pass',
    'old_password',
    'new_password',
    'confirm_password',
    'email',
    'search',
    'file',
    'image'
];

/**
 * Check if field should be excluded from uppercase
 */
function shouldExcludeField($fieldName) {
    global $EXCLUDED_FIELDS;
    
    $fieldLower = strtolower($fieldName);
    
    foreach ($EXCLUDED_FIELDS as $excluded) {
        if (strpos($fieldLower, $excluded) !== false) {
            return true;
        }
    }
    
    return false;
}

/**
 * Convert array values to uppercase recursively
 * Skips excluded fields
 */
function uppercaseArray(&$array) {
    foreach ($array as $key => &$value) {
        // Skip excluded fields
        if (shouldExcludeField($key)) {
            continue;
        }
        
        if (is_array($value)) {
            // Recursively process nested arrays
            uppercaseArray($value);
        } elseif (is_string($value)) {
            // Convert string to uppercase
            $value = strtoupper($value);
        }
    }
}

// ✅ Auto-convert $_POST inputs to uppercase
if (!empty($_POST)) {
    uppercaseArray($_POST);
}

// ✅ Auto-convert $_GET inputs to uppercase
if (!empty($_GET)) {
    uppercaseArray($_GET);
}

/**
 * Helper function for form processing
 * Use this when manually processing form data
 */
function getUppercaseInput($source, $key, $default = '') {
    if (!isset($source[$key])) {
        return $default;
    }
    
    $value = $source[$key];
    
    // Skip uppercase if excluded field
    if (shouldExcludeField($key)) {
        return $value;
    }
    
    return is_string($value) ? strtoupper($value) : $value;
}

// Example usage in your forms:
// $name = getUppercaseInput($_POST, 'student_name');
// $password = getUppercaseInput($_POST, 'password'); // Will NOT be uppercased

?>

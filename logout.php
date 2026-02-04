<?php
/**
 * AH CATERING - Logout
 * Handles user logout functionality
 */

// Define system access constant
define('SYSTEM_ACCESS', true);

// Start session with secure settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
session_start();

// Include required files
require_once 'includes/functions.php';

// Check if user is logged in before logout
if (isLoggedIn()) {
    // Destroy session securely
    destroyAdminSession();
}

// Redirect to login page
header('Location: login.php');
exit();
?>
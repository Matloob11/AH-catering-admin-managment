<?php
/**
 * AH CATERING - Entry Point
 * Main entry point for the internal catering management system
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

// Check if user is logged in
if (isLoggedIn()) {
    // Redirect to dashboard if already logged in
    header('Location: dashboard.php');
    exit();
} else {
    // Redirect to login if not logged in
    header('Location: login.php');
    exit();
}
?>
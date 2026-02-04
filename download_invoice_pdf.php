<?php
/**
 * AH CATERING - Invoice PDF Download
 * One-click PDF download for billing invoices
 */

// Define system access constant
define('SYSTEM_ACCESS', true);

// Start session
session_start();

// Include required files
require_once 'includes/functions.php';

// Require login
requireLogin();

// Get parameters
$event_id = (int)($_GET['event_id'] ?? 0);

if ($event_id <= 0) {
    die('Invalid event ID');
}

// Redirect to TCPDF system
header('Location: tcpdf_download.php?type=invoice&id=' . $event_id);
exit();
?>
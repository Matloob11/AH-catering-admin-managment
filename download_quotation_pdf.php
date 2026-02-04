<?php
/**
 * AH CATERING - Quotation PDF Download
 * One-click PDF download for event quotations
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
$quote_id = (int)($_GET['quote_id'] ?? 0);

if ($quote_id <= 0) {
    die('Invalid quotation ID');
}

// Redirect to TCPDF system
header('Location: tcpdf_download.php?type=quotation&id=' . $quote_id);
exit();
?>
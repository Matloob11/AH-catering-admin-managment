<?php
/**
 * AH CATERING - TCPDF Download System
 * Beautiful PDF generation using TCPDF library
 * Creates PDFs that look exactly like professional documents
 */

// Define system access constant
define('SYSTEM_ACCESS', true);

// Start session
session_start();

// Include required files
require_once 'includes/functions.php';
require_once 'config/database.php';
require_once 'includes/tcpdf_generator.php';

// Require login
requireLogin();

// Clean any output buffer to prevent blank pages
while (ob_get_level()) {
    ob_end_clean();
}

// Get parameters
$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$inline = $_GET['inline'] ?? '0'; // For inline viewing
$debug = $_GET['debug'] ?? '0'; // For debugging

// Enable debug mode if requested
if ($debug === '1') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    echo "<h3>PDF Generation Debug Mode</h3>";
    echo "<p>Type: $type</p>";
    echo "<p>ID: $id</p>";
    echo "<p>Inline: $inline</p>";
}

if ($id <= 0) {
    die('Invalid ID provided');
}

if (!in_array($type, ['invoice', 'quotation'])) {
    die('Invalid PDF type');
}

// Get database connection
$db = new Database();
$conn = $db->getConnection();

try {
    // Enable error reporting for debugging
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    if ($type === 'invoice') {
        generateTCPDFInvoice($conn, $id, $inline);
    } elseif ($type === 'quotation') {
        generateTCPDFQuotation($conn, $id, $inline);
    }
} catch (Exception $e) {
    error_log("TCPDF generation error: " . $e->getMessage());
    
    // Show detailed error for debugging
    echo "PDF Generation Error: " . $e->getMessage();
    echo "\nFile: " . $e->getFile();
    echo "\nLine: " . $e->getLine();
    echo "\nTrace: " . $e->getTraceAsString();
    exit();
} finally {
    $db->closeConnection();
}

/**
 * Generate TCPDF Invoice
 */
function generateTCPDFInvoice($conn, $event_id, $inline = '0') {
    // Get event details
    $event_stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ? LIMIT 1");
    $event_stmt->execute([$event_id]);
    $event_data = $event_stmt->fetch();
    
    if (!$event_data) {
        die('Event not found');
    }
    
    // Get billing items
    $billing_stmt = $conn->prepare("
        SELECT ei.*, ii.item_name, ii.category
        FROM event_inventory ei 
        JOIN inventory_items ii ON ei.item_id = ii.item_id 
        WHERE ei.event_id = ? 
        ORDER BY ii.item_name
    ");
    $billing_stmt->execute([$event_id]);
    $billing_items = $billing_stmt->fetchAll();
    
    // Create PDF
    $pdf = new TCPDFGenerator();
    $pdf->generateInvoicePDF($event_data, $billing_items);
    
    // Generate filename
    $filename = 'AH_Catering_Invoice_' . str_pad($event_data['event_id'], 6, '0', STR_PAD_LEFT) . '_' . date('Y-m-d') . '.pdf';
    
    // Output HIGH QUALITY PDF
    $output_mode = ($inline === '1') ? 'I' : 'D'; // I = inline, D = download
    $pdf->optimizeOutput($filename, $output_mode);
}

/**
 * Generate TCPDF Quotation
 */
function generateTCPDFQuotation($conn, $quotation_id, $inline = '0') {
    // Get quotation details
    $quote_stmt = $conn->prepare("SELECT * FROM quotations WHERE quotation_id = ? LIMIT 1");
    $quote_stmt->execute([$quotation_id]);
    $quote_data = $quote_stmt->fetch();
    
    if (!$quote_data) {
        die('Quotation not found');
    }
    
    // Decode items data
    $items = json_decode($quote_data['items_data'], true) ?: [];
    
    try {
        // Create PDF
        $pdf = new TCPDFGenerator();
        $pdf->generateQuotationPDF($quote_data, $items);
        
        // Generate filename
        $filename = 'AH_Catering_Quote_' . $quote_data['quote_number'] . '_' . date('Y-m-d') . '.pdf';
        
        // Output HIGH QUALITY PDF
        $output_mode = ($inline === '1') ? 'I' : 'D'; // I = inline, D = download
        $pdf->optimizeOutput($filename, $output_mode);
        
    } catch (Exception $e) {
        die('PDF Generation Failed: ' . $e->getMessage());
    }
}
?>
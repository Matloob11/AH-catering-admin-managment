<?php
/**
 * AH CATERING - Optimized PDF Download System
 * One-click PDF generation using Dompdf with proper logo sizing
 * Fixes blank page issues and ensures clean PDF output
 */

// Define system access constant
define('SYSTEM_ACCESS', true);

// Start session
session_start();

// Include required files
require_once 'includes/functions.php';
require_once 'config/database.php';
require_once 'includes/dompdf_generator.php';

// Require login
requireLogin();

// Clean any output buffer to prevent blank pages
while (ob_get_level()) {
    ob_end_clean();
}

// Ensure no BOM or whitespace at start
if (headers_sent($file, $line)) {
    die("Headers already sent in $file on line $line");
}

// Get parameters
$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);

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
    if ($type === 'invoice') {
        generateInvoicePDF($conn, $id);
    } elseif ($type === 'quotation') {
        generateQuotationPDF($conn, $id);
    }
} catch (Exception $e) {
    error_log("PDF generation error: " . $e->getMessage());
    
    // Show detailed error for debugging
    echo "<div style='padding: 20px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px;'>";
    echo "<h4>PDF Generation Error</h4>";
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . htmlspecialchars($e->getFile()) . "</p>";
    echo "<p><strong>Line:</strong> " . $e->getLine() . "</p>";
    echo "<p><strong>Type:</strong> " . htmlspecialchars($type) . "</p>";
    echo "<p><strong>ID:</strong> " . $id . "</p>";
    echo "<hr>";
    echo "<p><strong>Troubleshooting:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure the database tables are created properly</li>";
    echo "<li>Check if the quotation ID exists in the database</li>";
    echo "<li>Verify that all required files are present</li>";
    echo "</ul>";
    echo "<p><a href='create_tables.php' style='color: #721c24;'>Run Database Setup</a> | ";
    echo "<a href='quotations.php' style='color: #721c24;'>View All Quotations</a></p>";
    echo "</div>";
    exit();
} finally {
    $db->closeConnection();
}

/**
 * Generate Invoice PDF with Dompdf
 */
function generateInvoicePDF($conn, $event_id) {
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
    
    // Generate PDF using Dompdf
    $pdf_generator = new DompdfGenerator();
    $pdf = $pdf_generator->generateInvoicePDF($event_data, $billing_items);
    
    // Generate filename
    $filename = 'AH_Catering_Invoice_' . str_pad($event_data['event_id'], 6, '0', STR_PAD_LEFT) . '_' . date('Y-m-d') . '.pdf';
    
    // Output PDF with proper headers
    $pdf_generator->output($filename, 'D');
}

/**
 * Generate Quotation PDF with Dompdf
 */
function generateQuotationPDF($conn, $quotation_id) {
    // Get quotation details
    $quote_stmt = $conn->prepare("SELECT * FROM quotations WHERE quotation_id = ? LIMIT 1");
    $quote_stmt->execute([$quotation_id]);
    $quote_data = $quote_stmt->fetch();
    
    if (!$quote_data) {
        die('Quotation not found');
    }
    
    // Decode items data
    $items = json_decode($quote_data['items_data'], true) ?: [];
    
    // Try TCPDF first, fallback to DomPDF
    try {
        // Use TCPDF for better reliability with JPG signature
        require_once 'includes/tcpdf_generator.php';
        $tcpdf_generator = new TCPDFGenerator();
        $tcpdf_generator->generateQuotationPDF($quote_data, $items);
        
        // Generate filename
        $filename = 'AH_Catering_Quote_' . $quote_data['quote_number'] . '_' . date('Y-m-d') . '.pdf';
        
        // Output PDF with proper headers
        $tcpdf_generator->optimizeOutput($filename, 'D');
        
    } catch (Exception $e) {
        // Fallback to DomPDF if TCPDF fails
        error_log("TCPDF failed, using DomPDF: " . $e->getMessage());
        
        try {
            // Generate PDF using Dompdf
            $pdf_generator = new DompdfGenerator();
            $pdf = $pdf_generator->generateQuotationPDF($quote_data, $items);
            
            // Generate filename
            $filename = 'AH_Catering_Quote_' . $quote_data['quote_number'] . '_' . date('Y-m-d') . '.pdf';
            
            // Output PDF with proper headers
            $pdf_generator->output($filename, 'D');
            
        } catch (Exception $e2) {
            // If both fail, show detailed error
            throw new Exception("Both PDF generators failed. TCPDF: " . $e->getMessage() . " | DomPDF: " . $e2->getMessage());
        }
    }
}
?>
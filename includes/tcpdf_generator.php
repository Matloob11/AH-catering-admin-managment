<?php
/**
 * AH CATERING - TCPDF PDF Generator
 * Professional PDF generation using TCPDF library
 * Creates beautiful PDFs that match webpage design
 */

// Prevent direct access
if (!defined('SYSTEM_ACCESS')) {
    die('Direct access not permitted');
}

// Include TCPDF library
require_once __DIR__ . '/../TCPDF-main/tcpdf.php';

class TCPDFGenerator extends TCPDF {
    
    public function __construct() {
        // Initialize TCPDF with high-quality settings
        parent::__construct('P', 'mm', 'A4', true, 'UTF-8', false);
        
        // Set document information
        $this->SetCreator('AH Catering Management System');
        $this->SetAuthor('AH Catering');
        $this->SetTitle('AH Catering Document');
        $this->SetSubject('Invoice/Quotation');
        
        // MAXIMUM QUALITY SETTINGS FOR LARGE FILE SIZE
        // Set very high DPI for maximum quality
        $this->setImageScale(0.5); // Lower scale = higher resolution = larger file
        
        // Disable font subsetting to increase file size
        $this->setFontSubsetting(false);
        
        // Reduce compression for larger file size
        $this->SetCompression(false);
        
        // Set JPEG quality to maximum (100 = best quality, larger file)
        $this->setJPEGQuality(100);
        
        // Disable default header and footer
        $this->setPrintHeader(false);
        $this->setPrintFooter(false);
        
        // Set margins - more space for custom header/footer
        $this->SetMargins(15, 20, 15);
        $this->SetAutoPageBreak(TRUE, 40);
        
        // Set high-quality font rendering
        $this->SetFont('helvetica', '', 10);
        
        // Enable anti-aliasing for smoother text
        $this->setRasterizeVectorImages(false);
        
        // Set PDF version for better compatibility and quality
        $this->setPDFVersion('1.7');
    }
    
    /**
     * Optimize PDF output for maximum quality and larger file size
     */
    public function optimizeOutput($filename, $mode = 'D') {
        // Clean all output buffers
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Set high-quality output headers
        if ($mode === 'D') {
            // Download mode
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Transfer-Encoding: binary');
            header('Accept-Ranges: bytes');
            header('Cache-Control: private, no-transform, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            // Output high-quality PDF
            echo $this->Output('', 'S');
            exit();
        } elseif ($mode === 'I') {
            // Inline mode for viewing in browser
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            
            // Output PDF for inline viewing
            echo $this->Output('', 'S');
            exit();
        }
        
        return $this->Output($filename, $mode);
    }
    

    
    /**
     * Generate Invoice PDF
     */
    public function generateInvoicePDF($event_data, $billing_items = []) {
        // Add a page
        $this->AddPage();
        
        // Custom Header - HIGH QUALITY
        $this->SetY(15);
        
        // Logo on the left - HIGH QUALITY RENDERING
        $current_dir = getcwd();
        $logo_path = $current_dir . '/assets/css/logo.jpg';
        
        // Fallback paths if first doesn't work
        if (!file_exists($logo_path)) {
            $logo_path = __DIR__ . '/../assets/css/logo.jpg';
        }
        if (!file_exists($logo_path)) {
            $logo_path = realpath(__DIR__ . '/../assets/css/logo.jpg');
        }
        
        if (file_exists($logo_path)) {
            // Use maximum DPI (300) and high quality settings for crisp logo
            $this->Image($logo_path, 15, 15, 25, 20, 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        }
        
        // Company name and tagline in center
        $this->SetFont('helvetica', 'B', 24);
        $this->SetY(18);
        $this->Cell(0, 12, 'AH CATERING', 0, 1, 'C');
        
        $this->SetFont('helvetica', '', 12);
        $this->Cell(0, 8, 'EVENT & FORM HOUSE', 0, 1, 'C');
        
        $this->Ln(5);
        
        // Document title
        $this->SetFont('helvetica', 'B', 16);
        $this->Cell(0, 10, 'INVOICE', 0, 1, 'C');
        $this->Ln(5);
        
        // Invoice details
        $this->SetFont('helvetica', '', 10);
        $invoice_number = str_pad($event_data['event_id'], 6, '0', STR_PAD_LEFT);
        $this->Cell(0, 8, 'Invoice #: ' . $invoice_number . '     Date: ' . date('M j, Y'), 0, 1, 'C');
        $this->Ln(10);
        
        // Event and Client Details
        $this->SetFont('helvetica', 'B', 12);
        $this->Cell(95, 8, 'Event Details', 1, 0, 'C', true);
        $this->Cell(95, 8, 'Client Information', 1, 1, 'C', true);
        
        $this->SetFont('helvetica', '', 10);
        
        // Event details column
        $event_details = [
            'Event Name: ' . $event_data['event_name'],
            'Event Date: ' . date('M j, Y', strtotime($event_data['event_date'])),
            'Location: ' . $event_data['location']
        ];
        
        // Client details column
        $client_details = [
            'Client Name: ' . $event_data['client_name'],
            'Phone: ' . $event_data['client_phone'],
            'Invoice Date: ' . date('M j, Y')
        ];
        
        for ($i = 0; $i < 3; $i++) {
            $this->Cell(95, 8, isset($event_details[$i]) ? $event_details[$i] : '', 1, 0, 'L');
            $this->Cell(95, 8, isset($client_details[$i]) ? $client_details[$i] : '', 1, 1, 'L');
        }
        
        $this->Ln(10);
        
        // Items table
        if (!empty($billing_items)) {
            $this->SetFont('helvetica', 'B', 9);
            $this->Cell(50, 8, 'Item Description', 1, 0, 'C', true);
            $this->Cell(20, 8, 'Sent', 1, 0, 'C', true);
            $this->Cell(20, 8, 'Returned', 1, 0, 'C', true);
            $this->Cell(20, 8, 'Broken', 1, 0, 'C', true);
            $this->Cell(20, 8, 'Missing', 1, 0, 'C', true);
            $this->Cell(25, 8, 'Unit Price', 1, 0, 'C', true);
            $this->Cell(25, 8, 'Damage Cost', 1, 1, 'C', true);
            
            $this->SetFont('helvetica', '', 8);
            foreach ($billing_items as $item) {
                $damage_cost = $item['total_broken_cost'] + $item['total_missing_cost'];
                
                $this->Cell(50, 8, $item['item_name'] . ' (' . $item['category'] . ')', 1, 0, 'L');
                $this->Cell(20, 8, $item['quantity_sent'], 1, 0, 'C');
                $this->Cell(20, 8, $item['quantity_returned'], 1, 0, 'C');
                $this->Cell(20, 8, $item['quantity_broken'], 1, 0, 'C');
                $this->Cell(20, 8, $item['quantity_missing'], 1, 0, 'C');
                $this->Cell(25, 8, 'PKR ' . number_format($item['item_cost_per_unit'], 0), 1, 0, 'R');
                $this->Cell(25, 8, 'PKR ' . number_format($damage_cost, 0), 1, 1, 'R');
            }
        }
        
        $this->Ln(10);
        
        // Summary
        $this->SetFont('helvetica', 'B', 10);
        $summary_x = $this->GetPageWidth() - 80;
        $this->SetX($summary_x);
        $this->Cell(35, 8, 'Event Service Amount:', 1, 0, 'L', true);
        $this->Cell(35, 8, 'PKR ' . number_format($event_data['event_amount'], 0), 1, 1, 'R');
        
        if ($event_data['broken_items_cost'] > 0) {
            $this->SetX($summary_x);
            $this->Cell(35, 8, 'Broken Items Cost:', 1, 0, 'L', true);
            $this->Cell(35, 8, 'PKR ' . number_format($event_data['broken_items_cost'], 0), 1, 1, 'R');
        }
        
        if ($event_data['missing_items_cost'] > 0) {
            $this->SetX($summary_x);
            $this->Cell(35, 8, 'Missing Items Cost:', 1, 0, 'L', true);
            $this->Cell(35, 8, 'PKR ' . number_format($event_data['missing_items_cost'], 0), 1, 1, 'R');
        }
        
        // Grand total
        $this->SetFont('helvetica', 'B', 12);
        $this->SetFillColor(0, 0, 0);
        $this->SetTextColor(255, 255, 255);
        $this->SetX($summary_x);
        $this->Cell(35, 10, 'GRAND TOTAL:', 1, 0, 'L', true);
        $this->Cell(35, 10, 'PKR ' . number_format($event_data['grand_total'], 0), 1, 1, 'R', true);
        
        // Reset colors
        $this->SetFillColor(224, 235, 255);
        $this->SetTextColor(0, 0, 0);
        
        $this->Ln(15);
        
        // Check if we need a new page for footer
        if ($this->GetY() > ($this->GetPageHeight() - 50)) {
            $this->AddPage();
        }
        
        // Custom Footer with Signature
        $this->Ln(5);
        
        // Add signature section for invoice
        $this->SetFont('helvetica', 'B', 10);
        $this->SetTextColor(0, 0, 0);
        
        // Signature boxes
        $signature_width = 70;
        $left_x = 30;
        $right_x = $this->GetPageWidth() - $signature_width - 30;
        
        // Left signature box
        $this->SetXY($left_x, $this->GetY());
        $this->Cell($signature_width, 8, 'FOR AH CATERING', 1, 0, 'C', false);
        
        // Right signature box  
        $this->SetXY($right_x, $this->GetY());
        $this->Cell($signature_width, 8, 'CUSTOMER SIGNATURE', 1, 1, 'C', false);
        
        // Add signature image if available
        $current_dir = getcwd();
        $signature_path = $current_dir . '/assets/css/ah-catering-signature.jpg';
        
        // Fallback paths if first doesn't work
        if (!file_exists($signature_path)) {
            $signature_path = __DIR__ . '/../assets/css/ah-catering-signature.jpg';
        }
        if (!file_exists($signature_path)) {
            $signature_path = realpath(__DIR__ . '/../assets/css/ah-catering-signature.jpg');
        }
        
        if (file_exists($signature_path)) {
            $this->SetXY($left_x + 5, $this->GetY() + 2);
            $this->Image($signature_path, $left_x + 5, $this->GetY(), 60, 15, 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);
            $this->Ln(20);
        } else {
            $this->Ln(15);
        }
        
        // Date lines
        $line_y = $this->GetY();
        $this->SetDrawColor(0, 0, 0);
        $this->Line($left_x + 5, $line_y, $left_x + $signature_width - 5, $line_y);
        $this->Line($right_x + 5, $line_y, $right_x + $signature_width - 5, $line_y);
        
        $this->SetFont('helvetica', '', 8);
        $this->SetXY($left_x, $line_y + 2);
        $this->Cell($signature_width, 5, 'Date: _______________', 0, 0, 'C');
        $this->SetXY($right_x, $line_y + 2);
        $this->Cell($signature_width, 5, 'Date: _______________', 0, 1, 'C');
        
        $this->Ln(10);
        
        // Add border line
        $this->Line(15, $this->GetY(), $this->GetPageWidth()-15, $this->GetY());
        $this->Ln(3);
        
        // Thank you message
        $this->SetFont('helvetica', 'B', 12);
        $this->Cell(0, 6, 'Thank you for choosing AH Catering Services!', 0, 1, 'C');
        
        // Contact info
        $this->SetFont('helvetica', '', 10);
        $this->Cell(0, 5, 'For any queries, please contact us:', 0, 1, 'C');
        
        $this->SetFont('helvetica', 'B', 11);
        $this->Cell(0, 5, '📞 03044756594 | 03354641489', 0, 1, 'C');
        
        return $this;
    }
    
    /**
     * Generate Enhanced Professional Quotation PDF
     * Modern design with improved layout, colors, and typography
     */
    public function generateQuotationPDF($quotation_data, $items = []) {
        // Add a page
        $this->AddPage();
        
        // ENHANCED HEADER DESIGN
        $this->SetY(10);
        
        // Background gradient effect for header
        $this->SetFillColor(245, 248, 252); // Light blue background
        $this->Rect(10, 10, $this->GetPageWidth()-20, 45, 'F');
        
        // Logo positioning - left side with better spacing
        $current_dir = getcwd();
        $logo_path = $current_dir . '/assets/css/logo.jpg';
        
        // Fallback paths if first doesn't work
        if (!file_exists($logo_path)) {
            $logo_path = __DIR__ . '/../assets/css/logo.jpg';
        }
        if (!file_exists($logo_path)) {
            $logo_path = realpath(__DIR__ . '/../assets/css/logo.jpg');
        }
        
        if (file_exists($logo_path)) {
            $this->Image($logo_path, 15, 15, 25, 20, 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        }
        
        // Company branding - center positioned
        $this->SetFont('helvetica', 'B', 28);
        $this->SetTextColor(25, 35, 45); // Dark blue
        $this->SetY(18);
        $this->Cell(0, 12, 'AH CATERING', 0, 1, 'C');
        
        $this->SetFont('helvetica', '', 11);
        $this->SetTextColor(100, 116, 139); // Medium gray
        $this->Cell(0, 6, 'EVENT & FARM HOUSE', 0, 1, 'C');
        
        // Quote number and date - right side
        $this->SetFont('helvetica', 'B', 10);
        $this->SetTextColor(0, 0, 0);
        $this->SetXY($this->GetPageWidth()-70, 15);
        $this->Cell(55, 6, 'QUOTATION', 0, 1, 'R');
        $this->SetXY($this->GetPageWidth()-70, 22);
        $this->SetFont('helvetica', '', 9);
        $this->Cell(55, 5, 'Quote #: ' . $quotation_data['quote_number'], 0, 1, 'R');
        $this->SetXY($this->GetPageWidth()-70, 28);
        $this->Cell(55, 5, 'Date: ' . date('d-M-Y', strtotime($quotation_data['created_at'])), 0, 1, 'R');
        
        $this->Ln(15);
        
        // ENHANCED CUSTOMER BOX with modern styling
        $this->SetFont('helvetica', 'B', 16);
        $this->SetFillColor(59, 130, 246); // Blue background
        $this->SetTextColor(255, 255, 255); // White text
        $box_width = 120;
        $box_x = ($this->GetPageWidth() - $box_width) / 2;
        $this->SetX($box_x);
        $this->Cell($box_width, 12, $quotation_data['event_name'], 1, 1, 'C', true);
        
        // Add decorative line under customer box
        $this->SetDrawColor(59, 130, 246);
        $this->Line($box_x + 10, $this->GetY() + 2, $box_x + $box_width - 10, $this->GetY() + 2);
        $this->SetDrawColor(0, 0, 0); // Reset to black
        
        $this->Ln(10);
        
        // ENHANCED EVENT DETAILS TABLE with better styling
        $this->SetFont('helvetica', 'B', 10);
        $this->SetFillColor(248, 250, 252); // Very light blue
        $this->SetTextColor(0, 0, 0);
        
        // Modern table with rounded corners effect
        $this->SetDrawColor(203, 213, 225); // Light gray border
        
        // Row 1: Event and Date
        $this->Cell(47.5, 10, 'Event:', 1, 0, 'L', true);
        $this->SetFont('helvetica', '', 10);
        $this->Cell(47.5, 10, $quotation_data['event_name'], 1, 0, 'L');
        $this->SetFont('helvetica', 'B', 10);
        $this->Cell(47.5, 10, 'Quote Date:', 1, 0, 'L', true);
        $this->SetFont('helvetica', '', 10);
        $this->Cell(47.5, 10, date('d-M-Y', strtotime($quotation_data['created_at'])), 1, 1, 'L');
        
        // Row 2: Event Date and Event Type
        $this->SetFont('helvetica', 'B', 10);
        $this->Cell(47.5, 10, 'Event Date:', 1, 0, 'L', true);
        $this->SetFont('helvetica', '', 10);
        $this->Cell(47.5, 10, date('d-M-Y', strtotime($quotation_data['event_date'])), 1, 0, 'L');
        $this->SetFont('helvetica', 'B', 10);
        $this->Cell(47.5, 10, 'Event Type:', 1, 0, 'L', true);
        $this->SetFont('helvetica', '', 10);
        $this->Cell(47.5, 10, $quotation_data['event_type'], 1, 1, 'L');
        
        // Row 3: Venue and Number of Guests
        $this->SetFont('helvetica', 'B', 10);
        $this->Cell(47.5, 10, 'Venue:', 1, 0, 'L', true);
        $this->SetFont('helvetica', '', 10);
        $this->Cell(47.5, 10, $quotation_data['venue'], 1, 0, 'L');
        $this->SetFont('helvetica', 'B', 10);
        $this->Cell(47.5, 10, 'Number of Guests:', 1, 0, 'L', true);
        $this->SetFont('helvetica', '', 10);
        $this->Cell(47.5, 10, number_format($quotation_data['number_of_guests']) . ' Guests', 1, 1, 'L');
        
        // Row 4: Client and Phone
        $this->SetFont('helvetica', 'B', 10);
        $this->Cell(47.5, 10, 'Client:', 1, 0, 'L', true);
        $this->SetFont('helvetica', '', 10);
        $this->Cell(47.5, 10, $quotation_data['client_name'], 1, 0, 'L');
        $this->SetFont('helvetica', 'B', 10);
        $this->Cell(47.5, 10, 'Phone:', 1, 0, 'L', true);
        $this->SetFont('helvetica', '', 10);
        $this->Cell(47.5, 10, $quotation_data['client_phone'], 1, 1, 'L');
        
        $this->Ln(12);
        
        // ENHANCED ITEMS TABLE with modern design
        $this->SetFont('helvetica', 'B', 10);
        $this->SetFillColor(30, 41, 59); // Dark blue header
        $this->SetTextColor(255, 255, 255); // White text
        $this->SetDrawColor(30, 41, 59);
        
        // Table header with icons (using text symbols)
        $this->Cell(15, 12, '#', 1, 0, 'C', true);
        $this->Cell(85, 12, 'ARRANGEMENTS DETAIL', 1, 0, 'C', true);
        $this->Cell(20, 12, 'QTY', 1, 0, 'C', true);
        $this->Cell(30, 12, 'RATE (PKR)', 1, 0, 'C', true);
        $this->Cell(40, 12, 'AMOUNT (PKR)', 1, 1, 'C', true);
        
        // Reset colors for table body
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('helvetica', '', 9);
        $this->SetDrawColor(203, 213, 225); // Light border
        
        // Items rows with alternating colors
        $row_count = 0;
        foreach ($items as $item) {
            $row_count++;
            // Alternating row colors
            if ($row_count % 2 == 0) {
                $this->SetFillColor(249, 250, 251); // Very light gray
            } else {
                $this->SetFillColor(255, 255, 255); // White
            }
            
            $this->Cell(15, 10, $item['sno'], 1, 0, 'C', true);
            $this->Cell(85, 10, $item['description'], 1, 0, 'L', true);
            $this->Cell(20, 10, $item['quantity'] !== '' ? $item['quantity'] : '-', 1, 0, 'C', true);
            $this->Cell(30, 10, $item['rate'] !== '' ? number_format($item['rate'], 0) : '-', 1, 0, 'R', true);
            $this->Cell(40, 10, $item['total'] > 0 ? number_format($item['total'], 0) : '-', 1, 1, 'R', true);
        }
        
        $this->Ln(5);
        
        // ENHANCED SUMMARY SECTION with modern styling
        $this->SetFont('helvetica', 'B', 11);
        $this->SetFillColor(248, 250, 252); // Light background
        $this->SetTextColor(0, 0, 0);
        
        // Summary table positioned on right
        $summary_width = 80;
        $summary_x = $this->GetPageWidth() - $summary_width - 15;
        
        // Sub Total
        $this->SetX($summary_x);
        $this->Cell(40, 10, 'Sub Total:', 1, 0, 'L', true);
        $this->Cell(40, 10, 'PKR ' . number_format($quotation_data['sub_total'], 0), 1, 1, 'R', true);
        
        // Discount (if any) with enhanced styling
        if (!empty($quotation_data['discount_type']) && $quotation_data['discount_type'] !== 'none' && $quotation_data['discount_amount'] > 0) {
            $this->SetFillColor(254, 242, 242); // Light red background for discount
            $discount_text = 'Discount';
            if ($quotation_data['discount_type'] === 'percentage') {
                $discount_text .= ' (' . $quotation_data['discount_value'] . '%)';
            }
            
            $this->SetX($summary_x);
            $this->Cell(40, 10, $discount_text, 1, 0, 'L', true);
            $this->Cell(40, 10, '- PKR ' . number_format($quotation_data['discount_amount'], 0), 1, 1, 'R', true);
            
            // Discount reason (if provided)
            if (!empty($quotation_data['discount_reason'])) {
                $this->SetFont('helvetica', '', 8);
                $this->SetX($summary_x);
                $this->Cell(80, 6, 'Reason: ' . $quotation_data['discount_reason'], 1, 1, 'C', true);
                $this->SetFont('helvetica', 'B', 11);
            }
        }
        
        // Total Amount with enhanced styling
        $this->SetFillColor(34, 197, 94); // Green background
        $this->SetTextColor(255, 255, 255); // White text
        $this->SetX($summary_x);
        $this->Cell(40, 12, 'TOTAL AMOUNT:', 1, 0, 'L', true);
        $this->Cell(40, 12, 'PKR ' . number_format($quotation_data['total_amount'], 0), 1, 1, 'R', true);
        
        // Payment tracking
        $this->SetFillColor(245, 245, 245); // Light gray
        $this->SetTextColor(0, 0, 0);
        
        $this->SetX($summary_x);
        $this->Cell(40, 10, 'Advance Paid:', 1, 0, 'L', true);
        $this->Cell(40, 10, 'PKR ' . number_format($quotation_data['advance_paid'], 0), 1, 1, 'R', true);
        
        $this->SetX($summary_x);
        $this->Cell(40, 10, 'Remaining:', 1, 0, 'L', true);
        $this->Cell(40, 10, 'PKR ' . number_format($quotation_data['remaining_amount'], 0), 1, 1, 'R', true);
        
        $this->Ln(15);
        
        // ENHANCED TERMS SECTION with better formatting
        $this->SetFont('helvetica', 'B', 12);
        $this->SetTextColor(30, 41, 59); // Dark blue
        $this->Cell(0, 8, 'TERMS & CONDITIONS:', 0, 1, 'L');
        
        // Add decorative line under heading
        $this->SetDrawColor(59, 130, 246);
        $this->Line(15, $this->GetY(), 85, $this->GetY());
        $this->SetDrawColor(0, 0, 0);
        $this->Ln(3);
        
        $this->SetFont('helvetica', '', 10);
        $this->SetTextColor(0, 0, 0);
        
        $terms = [
            '• 50% Advance payment required at the time of booking',
            '• Event date changes allowed up to ONE week before event',
            '• Cancellation charges: 30% of total event cost',
            '• Remaining balance due before event commencement',
            '• All prices exclusive of applicable taxes'
        ];
        
        foreach ($terms as $term) {
            $this->Cell(0, 7, $term, 0, 1, 'L');
        }
        
        $this->Ln(15);
        
        // ENHANCED SIGNATURES SECTION with optional signature
        $this->SetFont('helvetica', 'B', 11);
        $this->SetTextColor(30, 41, 59);
        
        // Signature boxes with modern styling
        $signature_width = 80;
        $signature_spacing = 20;
        $left_x = 25;
        $right_x = $left_x + $signature_width + $signature_spacing;
        
        // Left signature box
        $this->SetXY($left_x, $this->GetY());
        $this->SetFillColor(248, 250, 252);
        $this->Cell($signature_width, 8, 'FOR AH CATERING', 1, 0, 'C', true);
        
        // Right signature box
        $this->SetXY($right_x, $this->GetY());
        $this->Cell($signature_width, 8, 'CUSTOMER SIGNATURE', 1, 1, 'C', true);
        
        // Add signature image if available
        $current_dir = getcwd();
        $signature_path = $current_dir . '/assets/css/ah-catering-signature.jpg';
        
        // Fallback paths if first doesn't work
        if (!file_exists($signature_path)) {
            $signature_path = __DIR__ . '/../assets/css/ah-catering-signature.jpg';
        }
        if (!file_exists($signature_path)) {
            $signature_path = realpath(__DIR__ . '/../assets/css/ah-catering-signature.jpg');
        }
        
        if (file_exists($signature_path)) {
            $this->SetXY($left_x + 10, $this->GetY() + 5);
            $this->Image($signature_path, $left_x + 10, $this->GetY(), 60, 20, 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);
            $this->Ln(25);
        } else {
            // Add space for manual signature
            $this->Ln(25);
        }
        
        // Date lines under signatures
        $line_y = $this->GetY();
        
        // Enhanced signature lines
        $this->SetDrawColor(100, 116, 139);
        $this->Line($left_x + 5, $line_y, $left_x + $signature_width - 5, $line_y);
        $this->Line($right_x + 5, $line_y, $right_x + $signature_width - 5, $line_y);
        
        // Date lines under signatures
        $this->SetFont('helvetica', '', 8);
        $this->SetXY($left_x, $line_y + 3);
        $this->Cell($signature_width, 5, 'Date: _______________', 0, 0, 'C');
        $this->SetXY($right_x, $line_y + 3);
        $this->Cell($signature_width, 5, 'Date: _______________', 0, 1, 'C');
        
        $this->Ln(20);
        
        // Check if we need a new page for footer
        if ($this->GetY() > ($this->GetPageHeight() - 60)) {
            $this->AddPage();
        }
        
        // ENHANCED FOOTER with modern design
        $footer_y = $this->GetY();
        
        // Footer background
        $this->SetFillColor(245, 248, 252);
        $this->Rect(10, $footer_y, $this->GetPageWidth()-20, 35, 'F');
        
        // Decorative top line
        $this->SetDrawColor(59, 130, 246);
        $this->Line(15, $footer_y + 2, $this->GetPageWidth()-15, $footer_y + 2);
        $this->SetDrawColor(0, 0, 0);
        
        $this->SetY($footer_y + 8);
        
        // Thank you message with enhanced styling
        $this->SetFont('helvetica', 'B', 14);
        $this->SetTextColor(30, 41, 59);
        $this->Cell(0, 8, 'Thank you for choosing AH Catering Services!', 0, 1, 'C');
        
        // Contact information with icons
        $this->SetFont('helvetica', '', 10);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(0, 6, 'We look forward to making your event memorable', 0, 1, 'C');
        
        $this->SetFont('helvetica', 'B', 11);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 6, '📞 03044756594 | 03354641489', 0, 1, 'C');
        
        // Website/email placeholder
        $this->SetFont('helvetica', '', 9);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(0, 5, 'Professional Catering Services | Lahore, Pakistan', 0, 1, 'C');
        
        return $this;
    }
}
?>
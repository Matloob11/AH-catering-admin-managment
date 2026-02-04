<?php
/**
 * AH CATERING - Dompdf PDF Generator
 * Professional PDF generation using Dompdf library
 * Fixes logo sizing and blank page issues
 */

// Prevent direct access
if (!defined('SYSTEM_ACCESS')) {
    die('Direct access not permitted');
}

class DompdfGenerator {
    private $pdf_generator;
    
    public function __construct() {
        // Use simple PDF generator
        require_once __DIR__ . '/simple_pdf_generator.php';
        $this->pdf_generator = new SimplePDFGenerator();
    }
    
    /**
     * Generate Invoice PDF
     */
    public function generateInvoicePDF($event_data, $billing_items = []) {
        // Generate HTML content with proper logo sizing
        $html = $this->generateInvoiceHTML($event_data, $billing_items);
        
        // Load HTML into simple PDF generator
        $this->pdf_generator->WriteHTML($html);
        
        return $this->pdf_generator;
    }
    
    /**
     * Generate Quotation PDF
     */
    public function generateQuotationPDF($quotation_data, $items = []) {
        // Generate HTML content with proper logo sizing
        $html = $this->generateQuotationHTML($quotation_data, $items);
        
        // Load HTML into simple PDF generator
        $this->pdf_generator->WriteHTML($html);
        
        return $this->pdf_generator;
    }
    
    /**
     * Generate Invoice HTML with proper logo sizing
     */
    private function generateInvoiceHTML($event_data, $billing_items) {
        // Clean any output buffer first
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Get logo path and check if it exists
        $current_dir = getcwd();
        $logo_path = $current_dir . '/assets/css/logo.jpg';
        
        // Fallback paths if first doesn't work
        if (!file_exists($logo_path)) {
            $logo_path = __DIR__ . '/../assets/css/logo.jpg';
        }
        if (!file_exists($logo_path)) {
            $logo_path = realpath(__DIR__ . '/../assets/css/logo.jpg');
        }
        
        $logo_exists = file_exists($logo_path);
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Invoice - <?php echo htmlspecialchars($event_data['event_name']); ?></title>
            <style>
                <?php echo $this->getInvoiceCSS(); ?>
            </style>
        </head>
        <body>
            <!-- Header with properly sized logo -->
            <div class="header">
                <?php if ($logo_exists): ?>
                <div class="logo-container">
                    <img src="<?php echo $logo_path; ?>" alt="AH Catering Logo" style="max-width:80px; max-height:60px; width:auto; height:auto; object-fit:contain;">
                </div>
                <?php endif; ?>
                <div class="company-info">
                    <h1 class="company-name">AH CATERING</h1>
                    <div class="company-tagline">EVENT & FARM HOUSE</div>
                </div>
                <div class="document-info">
                    <div class="document-title">INVOICE</div>
                    <div class="document-meta">
                        <strong>Invoice #:</strong> <?php echo str_pad($event_data['event_id'], 6, '0', STR_PAD_LEFT); ?>
                        <br>
                        <strong>Date:</strong> <?php echo date('M j, Y'); ?>
                    </div>
                </div>
            </div>
            
            <!-- Event & Client Details -->
            <div class="details-section">
                <div class="details-left">
                    <h3>Event Details</h3>
                    <div class="detail-line"><strong>Event Name:</strong> <?php echo htmlspecialchars($event_data['event_name']); ?></div>
                    <div class="detail-line"><strong>Event Date:</strong> <?php echo date('M j, Y', strtotime($event_data['event_date'])); ?></div>
                    <div class="detail-line"><strong>Location:</strong> <?php echo htmlspecialchars($event_data['location']); ?></div>
                </div>
                <div class="details-right">
                    <h3>Client Information</h3>
                    <div class="detail-line"><strong>Client Name:</strong> <?php echo htmlspecialchars($event_data['client_name']); ?></div>
                    <div class="detail-line"><strong>Phone:</strong> <?php echo htmlspecialchars($event_data['client_phone']); ?></div>
                    <div class="detail-line"><strong>Invoice Date:</strong> <?php echo date('M j, Y'); ?></div>
                </div>
            </div>
            
            <!-- Items Table -->
            <?php if (!empty($billing_items)): ?>
            <table class="items-table">
                <thead>
                    <tr>
                        <th width="35%">Item Description</th>
                        <th width="10%">Sent</th>
                        <th width="10%">Returned</th>
                        <th width="10%">Broken</th>
                        <th width="10%">Missing</th>
                        <th width="12%">Unit Price</th>
                        <th width="13%">Damage Cost</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($billing_items as $item): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($item['item_name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($item['category']); ?></small>
                        </td>
                        <td class="text-center"><?php echo $item['quantity_sent']; ?></td>
                        <td class="text-center"><?php echo $item['quantity_returned']; ?></td>
                        <td class="text-center"><?php echo $item['quantity_broken']; ?></td>
                        <td class="text-center"><?php echo $item['quantity_missing']; ?></td>
                        <td class="text-right">PKR <?php echo number_format($item['item_cost_per_unit'], 0); ?></td>
                        <td class="text-right">
                            <?php 
                            $damage_cost = $item['total_broken_cost'] + $item['total_missing_cost'];
                            echo 'PKR ' . number_format($damage_cost, 0);
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
            
            <!-- Summary -->
            <div class="summary-section">
                <table class="summary-table">
                    <tr>
                        <td class="summary-label">Event Service Amount</td>
                        <td class="summary-amount">PKR <?php echo number_format($event_data['event_amount'], 0); ?></td>
                    </tr>
                    <?php if ($event_data['broken_items_cost'] > 0): ?>
                    <tr>
                        <td class="summary-label">Broken Items Cost</td>
                        <td class="summary-amount">PKR <?php echo number_format($event_data['broken_items_cost'], 0); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($event_data['missing_items_cost'] > 0): ?>
                    <tr>
                        <td class="summary-label">Missing Items Cost</td>
                        <td class="summary-amount">PKR <?php echo number_format($event_data['missing_items_cost'], 0); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="total-row">
                        <td class="summary-label"><strong>GRAND TOTAL</strong></td>
                        <td class="summary-amount"><strong>PKR <?php echo number_format($event_data['grand_total'], 0); ?></strong></td>
                    </tr>
                </table>
            </div>
            
            <!-- Footer with Signature -->
            <div class="footer">
                <!-- Signature Section -->
                <div style="display: flex; justify-content: space-between; margin: 20px 0; page-break-inside: avoid;">
                    <div style="width: 45%; text-align: center; border: 1px solid #000; padding: 10px;">
                        <div style="font-weight: bold; margin-bottom: 10px;">FOR AH CATERING</div>
                        <?php 
                        $current_dir = getcwd();
                        $signature_path = $current_dir . '/assets/css/ah-catering-signature.jpg';
                        
                        // Fallback paths if first doesn't work
                        if (!file_exists($signature_path)) {
                            $signature_path = __DIR__ . '/../assets/css/ah-catering-signature.jpg';
                        }
                        if (!file_exists($signature_path)) {
                            $signature_path = realpath(__DIR__ . '/../assets/css/ah-catering-signature.jpg');
                        }
                        
                        if (file_exists($signature_path)): 
                        ?>
                        <div style="margin: 10px 0;">
                            <img src="<?php echo $signature_path; ?>" alt="AH Catering Signature" style="max-width:100px; max-height:30px; width:auto; height:auto; object-fit:contain;">
                        </div>
                        <?php else: ?>
                        <div style="height: 30px; border-bottom: 2px solid #000; margin: 10px 0;"></div>
                        <?php endif; ?>
                        <div style="font-size: 10px;">Date: _______________</div>
                    </div>
                    <div style="width: 45%; text-align: center; border: 1px solid #000; padding: 10px;">
                        <div style="font-weight: bold; margin-bottom: 10px;">CUSTOMER SIGNATURE</div>
                        <div style="height: 30px; border-bottom: 2px solid #000; margin: 10px 0;"></div>
                        <div style="font-size: 10px;">Date: _______________</div>
                    </div>
                </div>
                
                <p class="thank-you">Thank you for choosing AH Catering Services!</p>
                <p>Generated on <?php echo date('M j, Y \a\t g:i A'); ?></p>
                <p>For any queries, please contact us: <strong>📞 03044756594 | 03354641489</strong></p>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Generate Enhanced Quotation HTML with modern professional design
     */
    private function generateQuotationHTML($quotation_data, $items) {
        // Clean any output buffer first
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Get logo path and check if it exists
        $current_dir = getcwd();
        $logo_path = $current_dir . '/assets/css/logo.jpg';
        
        // Fallback paths if first doesn't work
        if (!file_exists($logo_path)) {
            $logo_path = __DIR__ . '/../assets/css/logo.jpg';
        }
        if (!file_exists($logo_path)) {
            $logo_path = realpath(__DIR__ . '/../assets/css/logo.jpg');
        }
        
        $logo_exists = file_exists($logo_path);
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Professional Quotation - <?php echo htmlspecialchars($quotation_data['event_name']); ?></title>
            <style>
                <?php echo $this->getEnhancedQuotationCSS(); ?>
            </style>
        </head>
        <body>
            <!-- Enhanced Header with modern design -->
            <div class="header-container">
                <div class="header-background"></div>
                <div class="header-content">
                    <?php if ($logo_exists): ?>
                    <div class="logo-section">
                        <img src="<?php echo $logo_path; ?>" alt="AH Catering Logo" class="company-logo">
                    </div>
                    <?php endif; ?>
                    <div class="company-branding">
                        <h1 class="company-name">AH CATERING</h1>
                        <div class="company-tagline">EVENT & FARM HOUSE</div>
                    </div>
                    <div class="quote-info">
                        <div class="quote-title">QUOTATION</div>
                        <div class="quote-meta">
                            <div><strong>Quote #:</strong> <?php echo htmlspecialchars($quotation_data['quote_number']); ?></div>
                            <div><strong>Date:</strong> <?php echo date('d-M-Y', strtotime($quotation_data['created_at'])); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Enhanced Customer Box -->
            <div class="customer-section">
                <div class="customer-box">
                    <div class="customer-label">EVENT</div>
                    <div class="customer-name"><?php echo htmlspecialchars($quotation_data['event_name']); ?></div>
                </div>
                <div class="decorative-line"></div>
            </div>
            
            <!-- Enhanced Event Details -->
            <div class="details-section">
                <h3 class="section-title">Event Information</h3>
                <table class="details-table">
                    <tr>
                        <td class="label-cell">Event:</td>
                        <td class="value-cell"><?php echo htmlspecialchars($quotation_data['event_name']); ?></td>
                        <td class="label-cell">Quote Date:</td>
                        <td class="value-cell"><?php echo date('d-M-Y', strtotime($quotation_data['created_at'])); ?></td>
                    </tr>
                    <tr>
                        <td class="label-cell">Event Date:</td>
                        <td class="value-cell"><?php echo date('d-M-Y', strtotime($quotation_data['event_date'])); ?></td>
                        <td class="label-cell">Event Type:</td>
                        <td class="value-cell"><?php echo htmlspecialchars($quotation_data['event_type']); ?></td>
                    </tr>
                    <tr>
                        <td class="label-cell">Venue:</td>
                        <td class="value-cell"><?php echo htmlspecialchars($quotation_data['venue']); ?></td>
                        <td class="label-cell">Number of Guests:</td>
                        <td class="value-cell"><strong><?php echo number_format($quotation_data['number_of_guests']); ?> Guests</strong></td>
                    </tr>
                    <tr>
                        <td class="label-cell">Client:</td>
                        <td class="value-cell"><?php echo htmlspecialchars($quotation_data['client_name']); ?></td>
                        <td class="label-cell">Phone:</td>
                        <td class="value-cell"><?php echo htmlspecialchars($quotation_data['client_phone']); ?></td>
                    </tr>
                </table>
            </div>
            
            <!-- Enhanced Items Table -->
            <div class="items-section">
                <h3 class="section-title">Service Details</h3>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th class="col-sno">#</th>
                            <th class="col-description">ARRANGEMENTS DETAIL</th>
                            <th class="col-qty">QTY</th>
                            <th class="col-rate">RATE (PKR)</th>
                            <th class="col-amount">AMOUNT (PKR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $row_count = 0; ?>
                        <?php foreach ($items as $item): ?>
                        <tr class="<?php echo ($row_count % 2 == 0) ? 'row-even' : 'row-odd'; ?>">
                            <td class="text-center"><?php echo $item['sno']; ?></td>
                            <td class="item-description"><?php echo htmlspecialchars($item['description']); ?></td>
                            <td class="text-center"><?php echo $item['quantity'] !== '' ? $item['quantity'] : '-'; ?></td>
                            <td class="text-right"><?php echo $item['rate'] !== '' ? number_format($item['rate'], 0) : '-'; ?></td>
                            <td class="text-right amount-cell"><?php echo $item['total'] > 0 ? number_format($item['total'], 0) : '-'; ?></td>
                        </tr>
                        <?php $row_count++; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Enhanced Summary Section -->
            <div class="summary-section">
                <div class="summary-container">
                    <table class="summary-table">
                        <tr class="summary-row">
                            <td class="summary-label">Sub Total:</td>
                            <td class="summary-amount">PKR <?php echo number_format($quotation_data['sub_total'], 0); ?></td>
                        </tr>
                        <?php if (!empty($quotation_data['discount_type']) && $quotation_data['discount_type'] !== 'none' && $quotation_data['discount_amount'] > 0): ?>
                        <tr class="discount-row">
                            <td class="summary-label">
                                Discount
                                <?php if ($quotation_data['discount_type'] === 'percentage'): ?>
                                    (<?php echo $quotation_data['discount_value']; ?>%)
                                <?php else: ?>
                                    (Fixed)
                                <?php endif; ?>
                            </td>
                            <td class="summary-amount discount-amount">- PKR <?php echo number_format($quotation_data['discount_amount'], 0); ?></td>
                        </tr>
                        <?php if (!empty($quotation_data['discount_reason'])): ?>
                        <tr class="discount-reason-row">
                            <td colspan="2" class="discount-reason">Reason: <?php echo htmlspecialchars($quotation_data['discount_reason']); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php endif; ?>
                        <tr class="total-row">
                            <td class="summary-label total-label">TOTAL AMOUNT:</td>
                            <td class="summary-amount total-amount">PKR <?php echo number_format($quotation_data['total_amount'], 0); ?></td>
                        </tr>
                        <tr class="payment-row">
                            <td class="summary-label">Advance Paid:</td>
                            <td class="summary-amount">PKR <?php echo number_format($quotation_data['advance_paid'], 0); ?></td>
                        </tr>
                        <tr class="payment-row">
                            <td class="summary-label">Remaining Balance:</td>
                            <td class="summary-amount remaining-amount">PKR <?php echo number_format($quotation_data['remaining_amount'], 0); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Enhanced Terms Section -->
            <div class="terms-section">
                <h3 class="section-title">Terms & Conditions</h3>
                <div class="terms-content">
                    <ul class="terms-list">
                        <li><span class="term-icon">•</span> 50% Advance payment required at the time of booking</li>
                        <li><span class="term-icon">•</span> Event date changes allowed up to ONE week before event</li>
                        <li><span class="term-icon">•</span> Cancellation charges: 30% of total event cost</li>
                        <li><span class="term-icon">•</span> Remaining balance due before event commencement</li>
                        <li><span class="term-icon">•</span> All prices exclusive of applicable taxes</li>
                    </ul>
                </div>
            </div>
            
            <!-- Enhanced Signatures Section -->
            <div class="signatures-section">
                <div class="signature-container">
                    <div class="signature-box">
                        <div class="signature-title">FOR AH CATERING</div>
                        <?php 
                        $current_dir = getcwd();
                        $signature_path = $current_dir . '/assets/css/ah-catering-signature.jpg';
                        
                        // Fallback paths if first doesn't work
                        if (!file_exists($signature_path)) {
                            $signature_path = __DIR__ . '/../assets/css/ah-catering-signature.jpg';
                        }
                        if (!file_exists($signature_path)) {
                            $signature_path = realpath(__DIR__ . '/../assets/css/ah-catering-signature.jpg');
                        }
                        
                        if (file_exists($signature_path)): 
                        ?>
                        <div class="signature-image-container">
                            <img src="<?php echo $signature_path; ?>" alt="AH Catering Signature" style="max-width:120px; max-height:40px; width:auto; height:auto; object-fit:contain;">
                        </div>
                        <?php else: ?>
                        <div class="signature-line"></div>
                        <?php endif; ?>
                        <div class="signature-date">Date: _______________</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-title">CUSTOMER SIGNATURE</div>
                        <div class="signature-line"></div>
                        <div class="signature-date">Date: _______________</div>
                    </div>
                </div>
            </div>
            
            <!-- Enhanced Footer -->
            <div class="footer-section">
                <div class="footer-background"></div>
                <div class="footer-content">
                    <div class="thank-you">Thank you for choosing AH Catering Services!</div>
                    <div class="footer-tagline">We look forward to making your event memorable</div>
                    <div class="contact-info">📞 03044756594 | 03354641489</div>
                    <div class="company-info">Professional Catering Services | Lahore, Pakistan</div>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Get Invoice CSS with proper logo sizing
     */
    private function getInvoiceCSS() {
        return '
        @page { margin: 0.75in; size: A4; }
        body { 
            font-family: Arial, sans-serif; 
            font-size: 12px; 
            color: #000; 
            margin: 0; 
            padding: 0;
            line-height: 1.4;
        }
        .header { 
            text-align: center; 
            margin-bottom: 25px; 
            border-bottom: 2px solid #000; 
            padding-bottom: 15px;
            page-break-inside: avoid;
        }
        .logo-container {
            margin-bottom: 10px;
        }
        .company-logo { 
            max-width: 80px !important; 
            max-height: 60px !important; 
            width: auto !important; 
            height: auto !important;
            object-fit: contain !important;
        }
        .company-name { 
            font-size: 24px; 
            font-weight: 900; 
            letter-spacing: 2px; 
            margin: 8px 0; 
            color: #000;
        }
        .company-tagline { 
            font-size: 11px; 
            color: #666; 
            letter-spacing: 1px; 
            text-transform: uppercase; 
            margin-bottom: 10px;
        }
        .document-title { 
            font-size: 18px; 
            font-weight: 700; 
            margin: 10px 0; 
            color: #000;
        }
        .document-meta { 
            font-size: 10px; 
            color: #666; 
            line-height: 1.6;
        }
        .details-section { 
            width: 100%; 
            margin: 20px 0;
            page-break-inside: avoid;
        }
        .details-left, .details-right { 
            width: 48%; 
            display: inline-block; 
            vertical-align: top; 
            padding: 10px;
        }
        .details-right { 
            margin-left: 4%; 
        }
        .details-section h3 { 
            font-size: 12px; 
            font-weight: 700; 
            margin-bottom: 8px; 
            border-bottom: 1px solid #000; 
            padding-bottom: 3px; 
        }
        .detail-line { 
            margin-bottom: 4px; 
            font-size: 10px; 
            line-height: 1.4;
        }
        .items-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0; 
            border: 2px solid #000;
            page-break-inside: avoid;
        }
        .items-table th, .items-table td { 
            padding: 6px; 
            border: 1px solid #000; 
            font-size: 9px; 
            vertical-align: top;
        }
        .items-table th { 
            background: #f5f5f5; 
            font-weight: 700; 
            text-align: center; 
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .summary-section { 
            margin-top: 25px;
            page-break-inside: avoid;
        }
        .summary-table { 
            float: right; 
            width: 300px; 
            border-collapse: collapse; 
            border: 2px solid #000; 
        }
        .summary-table td { 
            padding: 8px; 
            font-size: 10px; 
            border-bottom: 1px solid #000; 
        }
        .summary-label { 
            font-weight: 600; 
            width: 65%; 
        }
        .summary-amount { 
            font-weight: 700; 
            text-align: right; 
            width: 35%; 
        }
        .total-row { 
            background: #000; 
            color: #fff; 
        }
        .total-row td { 
            font-weight: 900; 
            font-size: 11px; 
        }
        .footer { 
            clear: both; 
            text-align: center; 
            margin-top: 30px; 
            padding-top: 15px; 
            border-top: 1px solid #000;
            page-break-inside: avoid;
        }
        .footer p { 
            margin: 3px 0; 
            font-size: 10px; 
        }
        .thank-you { 
            font-weight: 700; 
            font-size: 12px; 
        }';
    }
    
    /**
     * Get Enhanced Quotation CSS with modern professional design
     */
    private function getEnhancedQuotationCSS() {
        return '
        @page { 
            margin: 0.6in; 
            size: A4; 
        }
        
        body { 
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; 
            font-size: 11px; 
            color: #1e293b; 
            margin: 0; 
            padding: 0;
            line-height: 1.5;
            background: #ffffff;
        }
        
        /* Enhanced Header Design */
        .header-container {
            position: relative;
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        
        .header-background {
            position: absolute;
            top: 0;
            left: -20px;
            right: -20px;
            height: 60px;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: 8px;
        }
        
        .header-content {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 10px;
            z-index: 2;
        }
        
        .logo-section {
            flex: 0 0 auto;
            margin-right: 20px;
        }
        
        .company-logo { 
            max-width: 70px !important; 
            max-height: 55px !important; 
            width: auto !important; 
            height: auto !important;
            object-fit: contain !important;
            border-radius: 4px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .company-branding {
            flex: 1;
            text-align: center;
        }
        
        .company-name { 
            font-size: 26px; 
            font-weight: 900; 
            letter-spacing: 3px; 
            margin: 0; 
            color: #1e293b;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
        }
        
        .company-tagline { 
            font-size: 10px; 
            color: #64748b; 
            letter-spacing: 2px; 
            text-transform: uppercase; 
            margin-top: 2px;
            font-weight: 600;
        }
        
        .quote-info {
            flex: 0 0 auto;
            text-align: right;
            margin-left: 20px;
        }
        
        .quote-title {
            font-size: 14px;
            font-weight: 700;
            color: #3b82f6;
            margin-bottom: 5px;
            letter-spacing: 1px;
        }
        
        .quote-meta {
            font-size: 9px;
            color: #64748b;
            line-height: 1.4;
        }
        
        /* Enhanced Customer Section */
        .customer-section {
            text-align: center;
            margin: 20px 0;
            page-break-inside: avoid;
        }
        
        .customer-box {
            display: inline-block;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
            margin-bottom: 8px;
        }
        
        .customer-label {
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 1px;
            opacity: 0.9;
            margin-bottom: 2px;
        }
        
        .customer-name {
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        
        .decorative-line {
            width: 100px;
            height: 3px;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            margin: 0 auto;
            border-radius: 2px;
        }
        
        /* Enhanced Sections */
        .section-title {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
            margin: 20px 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid #3b82f6;
            display: inline-block;
            letter-spacing: 0.5px;
        }
        
        /* Enhanced Details Table */
        .details-section {
            margin: 20px 0;
            page-break-inside: avoid;
        }
        
        .details-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 10px 0; 
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .details-table td { 
            padding: 10px 12px; 
            font-size: 10px; 
            vertical-align: top;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .label-cell {
            background: #f8fafc;
            font-weight: 700;
            width: 20%;
            color: #475569;
            border-right: 1px solid #e2e8f0;
        }
        
        .value-cell {
            color: #1e293b;
            font-weight: 500;
        }
        
        /* Enhanced Items Table */
        .items-section {
            margin: 25px 0;
            page-break-inside: avoid;
        }
        
        .items-table { 
            width: 100%; 
            border-collapse: collapse; 
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .items-table th { 
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
            padding: 12px 8px; 
            font-size: 10px; 
            font-weight: 700;
            text-align: center;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        
        .items-table td {
            padding: 10px 8px;
            font-size: 9px;
            vertical-align: top;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .col-sno { width: 8%; }
        .col-description { width: 52%; text-align: left; }
        .col-qty { width: 10%; }
        .col-rate { width: 15%; }
        .col-amount { width: 15%; }
        
        .row-even {
            background: #ffffff;
        }
        
        .row-odd {
            background: #f8fafc;
        }
        
        .item-description {
            font-weight: 500;
            color: #1e293b;
            line-height: 1.4;
        }
        
        .amount-cell {
            font-weight: 600;
            color: #059669;
        }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        
        /* Enhanced Summary Section */
        .summary-section {
            margin: 25px 0;
            page-break-inside: avoid;
        }
        
        .summary-container {
            float: right;
            width: 350px;
        }
        
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .summary-row td {
            padding: 10px 15px;
            font-size: 11px;
            border-bottom: 1px solid #f1f5f9;
            background: #f8fafc;
        }
        
        .discount-row td {
            padding: 10px 15px;
            font-size: 11px;
            border-bottom: 1px solid #f1f5f9;
            background: #fef2f2;
        }
        
        .discount-reason-row td {
            padding: 6px 15px;
            font-size: 9px;
            font-style: italic;
            color: #64748b;
            background: #fef2f2;
            text-align: center;
        }
        
        .total-row td {
            padding: 12px 15px;
            font-size: 12px;
            font-weight: 700;
            background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .payment-row td {
            padding: 10px 15px;
            font-size: 11px;
            border-bottom: 1px solid #f1f5f9;
            background: #f1f5f9;
        }
        
        .summary-label {
            font-weight: 600;
            width: 60%;
        }
        
        .summary-amount {
            font-weight: 700;
            text-align: right;
            width: 40%;
        }
        
        .discount-amount {
            color: #dc2626;
        }
        
        .remaining-amount {
            color: #ea580c;
            font-weight: 700;
        }
        
        /* Enhanced Terms Section */
        .terms-section { 
            margin: 25px 0; 
            page-break-inside: avoid;
            clear: both;
        }
        
        .terms-content {
            background: #f8fafc;
            padding: 15px;
            border-radius: 6px;
            border-left: 4px solid #3b82f6;
        }
        
        .terms-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        
        .terms-list li {
            margin-bottom: 8px;
            font-size: 10px;
            line-height: 1.4;
            display: flex;
            align-items: flex-start;
        }
        
        .term-icon {
            color: #3b82f6;
            font-weight: 700;
            margin-right: 8px;
            font-size: 12px;
        }
        
        /* Enhanced Signatures Section */
        .signatures-section { 
            margin: 30px 0;
            page-break-inside: avoid;
        }
        
        .signature-container {
            display: flex;
            justify-content: space-between;
            gap: 30px;
        }
        
        .signature-box {
            flex: 1;
            text-align: center;
            background: #f8fafc;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
        
        .signature-title {
            font-size: 11px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 20px;
            letter-spacing: 0.5px;
        }
        
        .signature-line { 
            border-bottom: 3px solid #64748b; 
            height: 40px; 
            margin: 15px 0;
        }
        
        .signature-image-container {
            margin: 10px 0 15px 0;
            text-align: center;
            padding: 10px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }
        
        .signature-date {
            font-size: 9px;
            color: #64748b;
            margin-top: 8px;
        }
        
        /* Enhanced Footer */
        .footer-section { 
            margin-top: 30px; 
            page-break-inside: avoid;
            position: relative;
        }
        
        .footer-background {
            position: absolute;
            top: 0;
            left: -20px;
            right: -20px;
            bottom: 0;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-radius: 8px;
        }
        
        .footer-content {
            position: relative;
            text-align: center;
            padding: 20px 10px;
            z-index: 2;
        }
        
        .thank-you { 
            font-weight: 700; 
            font-size: 14px;
            color: #1e293b;
            margin-bottom: 8px;
        }
        
        .footer-tagline {
            font-size: 10px;
            color: #64748b;
            margin-bottom: 10px;
            font-style: italic;
        }
        
        .contact-info {
            font-size: 12px;
            font-weight: 700;
            color: #3b82f6;
            margin-bottom: 5px;
        }
        
        .company-info {
            font-size: 9px;
            color: #64748b;
            font-weight: 500;
        }';
    }
    
    /**
     * Output PDF with proper headers to prevent blank pages
     */
    public function output($filename, $mode = 'D') {
        // Clean ALL output buffers to prevent blank pages
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        // Force proper headers for download
        if ($mode === 'D') {
            // Set proper headers for PDF download
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Transfer-Encoding: binary');
            header('Accept-Ranges: bytes');
            header('Cache-Control: private, no-transform, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            // Output PDF using simple generator
            $this->pdf_generator->Output($filename, $mode);
            exit();
        }
        
        // Output PDF using simple generator
        return $this->pdf_generator->Output($filename, $mode);
    }
}
?>
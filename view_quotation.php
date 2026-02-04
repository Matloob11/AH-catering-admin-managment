<?php
/**
 * AH CATERING - View Quotation
 * Professional quotation viewing with print functionality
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
require_once 'config/database.php';

// Require login to access this page
requireLogin();

// Initialize variables
$quotation = null;
$quotation_items = [];
$error_message = '';
$print_mode = false;

// Check for print mode
if (isset($_GET['print']) && $_GET['print'] === '1') {
    $print_mode = true;
}

// Get quotation ID
$quotation_id = (int)($_GET['id'] ?? 0);

if ($quotation_id <= 0) {
    $error_message = 'Invalid quotation ID.';
} else {
    // Get database connection
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Fetch quotation details
        $quotation_stmt = $conn->prepare("
            SELECT * FROM quotations 
            WHERE quotation_id = ? 
            LIMIT 1
        ");
        $quotation_stmt->execute([$quotation_id]);
        $quotation = $quotation_stmt->fetch();
        
        if (!$quotation) {
            $error_message = 'Quotation not found.';
        } else {
            // Parse items data
            if (!empty($quotation['items_data'])) {
                $quotation_items = json_decode($quotation['items_data'], true) ?: [];
            }
        }
        
    } catch (Exception $e) {
        error_log("Quotation fetch error: " . $e->getMessage());
        $error_message = 'Failed to load quotation details.';
    }
    
    // Close database connection
    $db->closeConnection();
}

// Set page title
$page_title = $quotation ? 'View Quotation - ' . htmlspecialchars($quotation['quote_number']) : 'View Quotation';
$page_title .= ' - AH Catering';

// Include header
include 'includes/header.php';
?>

<div class="container-fluid">
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <div class="text-center">
            <a href="quotations.php" class="btn btn-primary">
                <i class="bi bi-arrow-left me-1"></i>Back to Quotations
            </a>
        </div>
    <?php elseif ($quotation): ?>
        
        <!-- Action Buttons -->
        <?php if (!$print_mode): ?>
        <div class="card mb-3 no-print">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Quotation Actions</h6>
                        <small class="text-muted">Manage this quotation</small>
                    </div>
                    <div class="btn-group" role="group">
                        <a href="quotations.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i>Back to List
                        </a>
                        <a href="edit_quotation.php?id=<?php echo $quotation['quotation_id']; ?>" class="btn btn-outline-primary">
                            <i class="bi bi-pencil me-1"></i>Edit
                        </a>
                        <a href="view_quotation.php?id=<?php echo $quotation['quotation_id']; ?>&print=1" 
                           class="btn btn-success" target="_blank">
                            <i class="bi bi-printer me-1"></i>Print
                        </a>
                        <a href="pdf_download_unified.php?type=quotation&id=<?php echo $quotation['quotation_id']; ?>" 
                           class="btn btn-info" target="_blank" onclick="showPDFDownloadMessage()">
                            <i class="bi bi-file-earmark-pdf me-1"></i>Download PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Quotation Display -->
        <div class="card" id="quotationContent">
            <div class="card-body">
                <!-- Professional Quotation Layout -->
                <div class="quotation-container">
                    <!-- Header -->
                    <div class="quotation-header mb-4">
                        <div class="company-header">
                            <div class="header-top">
                                <div class="logo-section">
                                    <img src="assets/css/logo.jpg" alt="AH Catering Logo" style="max-width:80px; max-height:60px; width:auto; height:auto; object-fit:contain;" onerror="this.style.display='none'">
                                </div>
                                <div class="company-info">
                                    <h1 class="company-name">AH CATERING</h1>
                                    <div class="company-tagline">EVENT & FORM HOUSE</div>
                                </div>
                            </div>
                            <div class="customer-box">
                                <div class="customer-name"><?php echo htmlspecialchars($quotation['event_name']); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Event Details Table -->
                    <div class="event-details-table mb-4">
                        <table class="table table-bordered">
                            <tr>
                                <td><strong>Event:</strong></td>
                                <td><?php echo htmlspecialchars($quotation['event_name']); ?></td>
                                <td><strong>Date:</strong></td>
                                <td><?php echo date('d-M-y', strtotime($quotation['created_at'])); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Event Dated:</strong></td>
                                <td><?php echo date('d-M-y', strtotime($quotation['event_date'])); ?></td>
                                <td><strong>Event type:</strong></td>
                                <td><?php echo htmlspecialchars($quotation['event_type']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Venue:</strong></td>
                                <td><?php echo htmlspecialchars($quotation['venue']); ?></td>
                                <td><strong>Number of Guests:</strong></td>
                                <td><span class="badge bg-primary"><?php echo isset($quotation['number_of_guests']) ? number_format($quotation['number_of_guests']) . ' Guests' : 'Not specified'; ?></span></td>
                            </tr>
                            <tr>
                                <td><strong>Client:</strong></td>
                                <td><?php echo htmlspecialchars($quotation['client_name']); ?></td>
                                <td><strong>Phone:</strong></td>
                                <td><?php echo htmlspecialchars($quotation['client_phone']); ?></td>
                            </tr>
                        </table>
                    </div>

                    <!-- Items Table -->
                    <div class="items-table mb-4">
                        <table class="table table-bordered">
                            <thead class="table-dark">
                                <tr>
                                    <th width="8%">S/No.</th>
                                    <th width="52%">Arrangements Detail</th>
                                    <th width="10%">QTY</th>
                                    <th width="15%">Rate</th>
                                    <th width="15%">Total Amount Rs.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($quotation_items)): ?>
                                    <?php foreach ($quotation_items as $item): ?>
                                    <tr>
                                        <td class="text-center"><?php echo $item['sno']; ?></td>
                                        <td><?php echo htmlspecialchars($item['description']); ?></td>
                                        <td class="text-center">
                                            <?php echo $item['quantity'] !== '' ? $item['quantity'] : ''; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php echo $item['rate'] !== '' ? number_format($item['rate'], 0) : ''; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php echo $item['total'] > 0 ? number_format($item['total'], 0) : ''; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">No items found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-center"><strong>Sub Total</strong></td>
                                    <td class="text-end"><strong><?php echo number_format($quotation['sub_total'], 0); ?></strong></td>
                                </tr>
                                <?php if (!empty($quotation['discount_type']) && $quotation['discount_type'] !== 'none' && $quotation['discount_amount'] > 0): ?>
                                <tr>
                                    <td colspan="4" class="text-center">
                                        <strong>Discount 
                                        <?php if ($quotation['discount_type'] === 'percentage'): ?>
                                            (<?php echo $quotation['discount_value']; ?>%)
                                        <?php else: ?>
                                            (Fixed)
                                        <?php endif; ?>
                                        <?php if (!empty($quotation['discount_reason'])): ?>
                                            - <?php echo htmlspecialchars($quotation['discount_reason']); ?>
                                        <?php endif; ?>
                                        </strong>
                                    </td>
                                    <td class="text-end"><strong>-<?php echo number_format($quotation['discount_amount'], 0); ?></strong></td>
                                </tr>
                                <?php endif; ?>
                                <tr style="background: #f0f0f0;">
                                    <td colspan="4" class="text-center"><strong>Total Amount</strong></td>
                                    <td class="text-end"><strong><?php echo number_format($quotation['total_amount'], 0); ?></strong></td>
                                </tr>
                                <tr style="background: #f0f0f0;">
                                    <td colspan="4" class="text-center"><strong>Advance Paid</strong></td>
                                    <td class="text-end"><strong><?php echo number_format($quotation['advance_paid'], 0); ?></strong></td>
                                </tr>
                                <tr style="background: #f0f0f0;">
                                    <td colspan="4" class="text-center"><strong>Remaining Amount</strong></td>
                                    <td class="text-end"><strong><?php echo number_format($quotation['remaining_amount'], 0); ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Status Information -->
                    <?php if (!$print_mode): ?>
                    <div class="status-info mb-4">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Quotation Status</h6>
                                        <span class="badge bg-<?php 
                                            echo $quotation['quotation_status'] === 'Draft' ? 'secondary' : 
                                                ($quotation['quotation_status'] === 'Sent' ? 'primary' : 
                                                ($quotation['quotation_status'] === 'Approved' ? 'success' : 'danger')); 
                                        ?> fs-6">
                                            <?php echo $quotation['quotation_status']; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Payment Status</h6>
                                        <span class="badge bg-<?php 
                                            echo $quotation['payment_status'] === 'Paid' ? 'success' : 
                                                ($quotation['payment_status'] === 'Partial' ? 'warning' : 'danger'); 
                                        ?> fs-6">
                                            <?php echo $quotation['payment_status']; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Terms and Conditions -->
                    <div class="terms-section">
                        <h6><strong>Mode of Payment:</strong></h6>
                        <ol>
                            <li>50% Advance can be made at the time of booking of event.</li>
                            <li>Changing in date of event can be made before ONE Week.</li>
                            <li>Cancellation of Event can be charged 30% of total cost of EVENT.</li>
                            <li>Remaining amount can be made before event.</li>
                            <li>Exclusive of all taxes.</li>
                        </ol>
                    </div>

                    <!-- Signatures -->
                    <div class="signatures-section mt-4">
                        <div class="row">
                            <div class="col-6">
                                <div class="signature-line">
                                    <strong>For AH Catering</strong>
                                    <div class="signature-space" style="height: 60px; border-bottom: 2px solid #000; margin: 20px 0 10px 0;"></div>
                                    <div style="margin-top: 10px; font-size: 12px; color: #666;">Date: _______________</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="signature-line">
                                    <strong>Customer Signatures</strong>
                                    <div class="signature-space" style="height: 60px; border-bottom: 2px solid #000; margin: 20px 0 10px 0;"></div>
                                    <div style="margin-top: 10px; font-size: 12px; color: #666;">Date: _______________</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="quotation-footer mt-4 pt-3 border-top text-center">
                        <p class="mb-2 text-dark" style="font-weight: 600;">Thank you for choosing AH Catering Services!</p>
                        <p class="mb-1 text-muted">Generated on <?php echo date('M j, Y \a\t g:i A', strtotime($quotation['created_at'])); ?></p>
                        <p class="mb-1 text-muted">For any queries, please contact us:</p>
                        <p class="mb-0 text-dark" style="font-weight: 600;">📞 03044756594 | 03354641489</p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($print_mode): ?>
<script>
    // Auto print when page loads in print mode
    window.onload = function() {
        window.print();
    }
</script>
<?php else: ?>
<script>
function showPDFDownloadMessage() {
    // Show success message after PDF download
    setTimeout(() => {
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-success alert-dismissible fade show';
        alertDiv.innerHTML = `
            <i class="bi bi-check-circle-fill me-2"></i>
            Enhanced PDF generated successfully! Check your downloads folder for the professional quotation.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.querySelector('.container-fluid').insertBefore(alertDiv, document.querySelector('.card:last-child'));
        
        // Auto dismiss after 5 seconds
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 5000);
    }, 1000);
}
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
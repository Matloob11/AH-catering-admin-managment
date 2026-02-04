<?php
/**
 * AH CATERING - Billing System
 * Complete billing and invoice generation for events
 */

// Start output buffering to prevent premature output
ob_start();

// Control error reporting to prevent output
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);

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
$success_message = '';
$error_message = '';
$current_event = null;
$billing_items = [];
$billing_summary = [];
$show_invoice = false;
$print_mode = false;

// Get database connection
$db = new Database();
$conn = $db->getConnection();

// Check for print mode
if (isset($_GET['print']) && $_GET['print'] === '1') {
    $print_mode = true;
}

// Handle invoice generation
if (isset($_GET['event_id']) && is_numeric($_GET['event_id'])) {
    try {
        $event_id = (int)$_GET['event_id'];
        
        // Get event details
        $event_stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ? LIMIT 1");
        $event_stmt->execute([$event_id]);
        $current_event = $event_stmt->fetch();
        
        if ($current_event) {
            $show_invoice = true;
            
            // Get billing items with detailed breakdown
            $billing_stmt = $conn->prepare("
                SELECT 
                    ei.*,
                    ii.item_name,
                    ii.category,
                    ii.per_item_price,
                    (ei.quantity_broken * ei.item_cost_per_unit) as calculated_broken_cost,
                    (ei.quantity_missing * ei.item_cost_per_unit) as calculated_missing_cost
                FROM event_inventory ei 
                JOIN inventory_items ii ON ei.item_id = ii.item_id 
                WHERE ei.event_id = ? 
                ORDER BY ii.item_name
            ");
            $billing_stmt->execute([$event_id]);
            $billing_items = $billing_stmt->fetchAll();
            
            // Calculate billing summary
            $billing_summary = calculateEventBilling($conn, $event_id);
            
            // Update event totals if needed
            updateEventBillingTotals($conn, $event_id, $billing_summary);
            
        } else {
            $error_message = 'Event not found.';
        }
    } catch (Exception $e) {
        error_log("Billing fetch error: " . $e->getMessage());
        $error_message = 'Failed to load billing information.';
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error_message = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_billing') {
            // Update billing calculations (if needed for manual adjustments)
            $event_id = (int)($_POST['event_id'] ?? 0);
            
            if ($event_id > 0) {
                try {
                    // Recalculate and update billing totals
                    $billing_summary = calculateEventBilling($conn, $event_id);
                    updateEventBillingTotals($conn, $event_id, $billing_summary);
                    
                    $success_message = 'Billing calculations updated successfully.';
                    
                    // Redirect to avoid form resubmission
                    header("Location: billing.php?event_id={$event_id}");
                    exit();
                    
                } catch (Exception $e) {
                    error_log("Billing update error: " . $e->getMessage());
                    $error_message = 'Failed to update billing calculations.';
                }
            }
        }
    }
}

// Fetch all events for billing list
$events = [];
if (!$show_invoice) {
    try {
        $events_stmt = $conn->prepare("
            SELECT 
                e.*,
                COUNT(ei.tracking_id) as items_count,
                SUM(ei.quantity_sent) as total_items_sent,
                SUM(ei.quantity_broken + ei.quantity_missing) as total_damage_items
            FROM events e
            LEFT JOIN event_inventory ei ON e.event_id = ei.event_id
            GROUP BY e.event_id
            ORDER BY e.created_at DESC
        ");
        $events_stmt->execute();
        $events = $events_stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Events billing list error: " . $e->getMessage());
        $events = [];
    }
}

// Close database connection
$db->closeConnection();

// Set page title
$page_title = $show_invoice ? 'Invoice - ' . htmlspecialchars($current_event['event_name']) : 'Billing Management';
$page_title .= ' - AH Catering';

// Clean any output buffer and include header
ob_clean();
include 'includes/header.php';
?>
    
    <div class="container-fluid">
        <!-- Messages -->
        <?php if (!empty($success_message) && !$print_mode): ?>
            <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message) && !$print_mode): ?>
            <div class="alert alert-danger alert-dismissible fade show no-print" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($show_invoice && $current_event): ?>
        <!-- Invoice Display -->
        <div class="card">
            <div class="card-body" style="padding: 40px;">
                <!-- Invoice Header - Centered -->
                <div class="text-center mb-4 pb-4" style="border-bottom: 2px solid #000;">
                    <div class="mb-3">
                        <img src="assets/css/logo.jpg" alt="AH Catering Logo" style="max-width:80px; max-height:60px; width:auto; height:auto; object-fit:contain;" onerror="this.style.display='none'">
                    </div>
                    <h1 class="fw-black mb-1" style="font-size: 32px; letter-spacing: 4px; color: #000; font-family: 'Arial Black', Arial, sans-serif;">AH CATERING</h1>
                    <p class="mb-3" style="font-size: 13px; font-weight: 600; letter-spacing: 2px; color: #333; text-transform: uppercase;">EVENT & FARM HOUSE</p>
                    <h2 class="fw-bold mb-2" style="font-size: 22px; letter-spacing: 3px; color: #000;">INVOICE</h2>
                    <p class="mb-0" style="font-size: 11px; color: #555;">
                        <span class="me-3"><strong>Invoice #:</strong> <?php echo str_pad($current_event['event_id'], 6, '0', STR_PAD_LEFT); ?></span>
                        <span><strong>Date:</strong> <?php echo date('M j, Y'); ?></span>
                    </p>
                </div>
                
                <!-- Event Details & Client Information - Two Columns -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5 style="font-size: 13px; font-weight: 700; color: #000; text-transform: uppercase; letter-spacing: 1px; border-bottom: 2px solid #000; padding-bottom: 5px; margin-bottom: 12px;">Event Details</h5>
                        <p class="mb-2" style="font-size: 12px; color: #000; line-height: 1.6;">
                            <strong style="display: inline-block; min-width: 120px;">Event Name:</strong> 
                            <?php echo htmlspecialchars($current_event['event_name']); ?>
                        </p>
                        <p class="mb-2" style="font-size: 12px; color: #000; line-height: 1.6;">
                            <strong style="display: inline-block; min-width: 120px;">Event Date:</strong> 
                            <?php echo date('M j, Y', strtotime($current_event['event_date'])); ?>
                        </p>
                        <p class="mb-2" style="font-size: 12px; color: #000; line-height: 1.6;">
                            <strong style="display: inline-block; min-width: 120px;">Location:</strong> 
                            <?php echo htmlspecialchars($current_event['location']); ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <h5 style="font-size: 13px; font-weight: 700; color: #000; text-transform: uppercase; letter-spacing: 1px; border-bottom: 2px solid #000; padding-bottom: 5px; margin-bottom: 12px;">Client Information</h5>
                        <p class="mb-2" style="font-size: 12px; color: #000; line-height: 1.6;">
                            <strong style="display: inline-block; min-width: 120px;">Client Name:</strong> 
                            <?php echo htmlspecialchars($current_event['client_name']); ?>
                        </p>
                        <p class="mb-2" style="font-size: 12px; color: #000; line-height: 1.6;">
                            <strong style="display: inline-block; min-width: 120px;">Phone:</strong> 
                            <?php echo htmlspecialchars($current_event['client_phone']); ?>
                        </p>
                        <p class="mb-2" style="font-size: 12px; color: #000; line-height: 1.6;">
                            <strong style="display: inline-block; min-width: 120px;">Status:</strong> 
                            <span class="badge bg-<?php 
                                echo $current_event['event_status'] === 'Planned' ? 'primary' : 
                                    ($current_event['event_status'] === 'Active' ? 'warning' : 
                                    ($current_event['event_status'] === 'Completed' ? 'success' : 'danger')); 
                            ?>">
                                <?php echo htmlspecialchars($current_event['event_status']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                
                <!-- Itemized Billing -->
                <?php if (!empty($billing_items)): ?>
                <div class="table-responsive mb-4">
                    <table class="table" style="border: 2px solid #000; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f5f5f5;">
                                <th style="border: 1px solid #000; padding: 12px 8px; font-size: 11px; font-weight: 700; color: #000; text-transform: uppercase; letter-spacing: 0.5px;">Item Description</th>
                                <th class="text-center" style="border: 1px solid #000; padding: 12px 8px; font-size: 11px; font-weight: 700; color: #000; text-transform: uppercase; letter-spacing: 0.5px;">Sent</th>
                                <th class="text-center" style="border: 1px solid #000; padding: 12px 8px; font-size: 11px; font-weight: 700; color: #000; text-transform: uppercase; letter-spacing: 0.5px;">Returned</th>
                                <th class="text-center" style="border: 1px solid #000; padding: 12px 8px; font-size: 11px; font-weight: 700; color: #000; text-transform: uppercase; letter-spacing: 0.5px;">Broken</th>
                                <th class="text-center" style="border: 1px solid #000; padding: 12px 8px; font-size: 11px; font-weight: 700; color: #000; text-transform: uppercase; letter-spacing: 0.5px;">Missing</th>
                                <th class="text-end" style="border: 1px solid #000; padding: 12px 8px; font-size: 11px; font-weight: 700; color: #000; text-transform: uppercase; letter-spacing: 0.5px;">Unit Price</th>
                                <th class="text-end" style="border: 1px solid #000; padding: 12px 8px; font-size: 11px; font-weight: 700; color: #000; text-transform: uppercase; letter-spacing: 0.5px;">Damage Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($billing_items as $item): ?>
                                <tr>
                                    <td style="border: 1px solid #000; padding: 10px 8px; font-size: 11px; color: #000;">
                                        <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                        <br><small style="color: #666;"><?php echo htmlspecialchars($item['category']); ?></small>
                                    </td>
                                    <td class="text-center" style="border: 1px solid #000; padding: 10px 8px; font-size: 11px; color: #000;">
                                        <span class="badge bg-primary"><?php echo $item['quantity_sent']; ?></span>
                                    </td>
                                    <td class="text-center" style="border: 1px solid #000; padding: 10px 8px; font-size: 11px; color: #000;">
                                        <span class="badge bg-success"><?php echo $item['quantity_returned']; ?></span>
                                    </td>
                                    <td class="text-center" style="border: 1px solid #000; padding: 10px 8px; font-size: 11px; color: #000;">
                                        <?php if ($item['quantity_broken'] > 0): ?>
                                            <span class="badge bg-danger"><?php echo $item['quantity_broken']; ?></span>
                                        <?php else: ?>
                                            <span style="color: #999;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center" style="border: 1px solid #000; padding: 10px 8px; font-size: 11px; color: #000;">
                                        <?php if ($item['quantity_missing'] > 0): ?>
                                            <span class="badge bg-warning"><?php echo $item['quantity_missing']; ?></span>
                                        <?php else: ?>
                                            <span style="color: #999;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end" style="border: 1px solid #000; padding: 10px 8px; font-size: 11px; color: #000;">
                                        <?php echo formatCurrency($item['item_cost_per_unit']); ?>
                                    </td>
                                    <td class="text-end" style="border: 1px solid #000; padding: 10px 8px; font-size: 11px; color: #000;">
                                        <?php 
                                        $damage_cost = $item['total_broken_cost'] + $item['total_missing_cost'];
                                        if ($damage_cost > 0): 
                                        ?>
                                            <strong style="color: #d32f2f;"><?php echo formatCurrency($damage_cost); ?></strong>
                                        <?php else: ?>
                                            <span style="color: #4CAF50;"><?php echo formatCurrency(0); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
                
                <!-- Billing Summary -->
                <div class="row">
                    <div class="col-md-6">
                        <?php if (!$print_mode): ?>
                        <div class="no-print">
                            <a href="billing.php" class="btn btn-secondary me-2 no-print">
                                <i class="bi bi-arrow-left me-1"></i>Back to Billing
                            </a>
                            <button onclick="printInvoice()" class="btn btn-primary me-2 no-print">
                                <i class="bi bi-printer me-1"></i>Print Invoice
                            </button>
                            <button onclick="downloadInvoicePDF()" class="btn btn-success no-print">
                                <i class="bi bi-download me-1"></i>Download PDF
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <div style="float: right; width: 400px;">
                            <table style="width: 100%; border-collapse: collapse; border: 2px solid #000;">
                                <tr style="border-bottom: 1px solid #000;">
                                    <td style="padding: 10px 12px; font-size: 12px; font-weight: 600; color: #000; width: 60%; text-align: left;">Event Service Amount</td>
                                    <td style="padding: 10px 12px; font-size: 12px; font-weight: 700; text-align: right; width: 40%; color: #000;">PKR <?php echo number_format($current_event['event_amount'], 2); ?></td>
                                </tr>
                                <?php if ($current_event['broken_items_cost'] > 0): ?>
                                <tr style="border-bottom: 1px solid #000; background: #fff5f5;">
                                    <td style="padding: 10px 12px; font-size: 12px; font-weight: 600; color: #000; width: 60%; text-align: left;">Broken Items Cost</td>
                                    <td style="padding: 10px 12px; font-size: 12px; font-weight: 700; text-align: right; width: 40%; color: #d32f2f;">PKR <?php echo number_format($current_event['broken_items_cost'], 2); ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if ($current_event['missing_items_cost'] > 0): ?>
                                <tr style="border-bottom: 1px solid #000; background: #fff5f5;">
                                    <td style="padding: 10px 12px; font-size: 12px; font-weight: 600; color: #000; width: 60%; text-align: left;">Missing Items Cost</td>
                                    <td style="padding: 10px 12px; font-size: 12px; font-weight: 700; text-align: right; width: 40%; color: #d32f2f;">PKR <?php echo number_format($current_event['missing_items_cost'], 2); ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr style="background: #000;">
                                    <td style="padding: 14px 12px; font-size: 14px; font-weight: 900; color: #fff; width: 60%; text-align: left; letter-spacing: 1px;">GRAND TOTAL</td>
                                    <td style="padding: 14px 12px; font-size: 14px; font-weight: 900; text-align: right; width: 40%; color: #fff; letter-spacing: 1px;">PKR <?php echo number_format($current_event['grand_total'], 2); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Footer -->
                <div style="clear: both; text-align: center; margin-top: 50px; padding-top: 20px; border-top: 2px solid #000; color: #555;">
                    <p style="font-size: 14px; font-weight: 700; color: #000; margin-bottom: 8px;">Thank you for choosing AH Catering Services!</p>
                    <p style="margin: 4px 0; font-size: 11px;">Generated on <?php echo date('M j, Y \a\t g:i A'); ?></p>
                    <p style="font-size: 11px; margin-top: 8px;">For any queries, please contact us:</p>
                    <p style="font-size: 11px; font-weight: 600; color: #000; margin-top: 4px;">📞 03044756594 | 03354641489</p>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Billing List -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-receipt me-2"></i>
                    Event Billing Management (<?php echo count($events); ?> events)
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($events)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-receipt display-1 text-muted"></i>
                        <p class="mt-3 text-muted">No events found for billing.</p>
                        <a href="events.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i>Create New Event
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th><i class="bi bi-calendar-event me-1"></i>Event</th>
                                    <th><i class="bi bi-person me-1"></i>Client</th>
                                    <th class="text-center"><i class="bi bi-calendar me-1"></i>Date</th>
                                    <th class="text-center"><i class="bi bi-boxes me-1"></i>Items</th>
                                    <th class="text-end"><i class="bi bi-cash me-1"></i>Event Amount (PKR)</th>
                                    <th class="text-end"><i class="bi bi-exclamation-triangle me-1"></i>Damage Cost</th>
                                    <th class="text-end"><i class="bi bi-receipt me-1"></i>Grand Total</th>
                                    <th class="text-center"><i class="bi bi-gear me-1"></i>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($events as $event): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($event['event_name']); ?>
                                            <br><small class="text-muted">ID: #<?php echo str_pad($event['event_id'], 6, '0', STR_PAD_LEFT); ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($event['client_name']); ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($event['client_phone']); ?></small>
                                        </td>
                                        <td class="text-center">
                                            <?php echo date('M j, Y', strtotime($event['event_date'])); ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary"><?php echo $event['total_items_sent'] ?: 0; ?> sent</span>
                                            <?php if ($event['total_damage_items'] > 0): ?>
                                                <br><span class="badge bg-danger"><?php echo $event['total_damage_items']; ?> damaged</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php echo formatCurrency($event['event_amount']); ?>
                                        </td>
                                        <td class="text-end">
                                            <?php 
                                            $damage_cost = $event['broken_items_cost'] + $event['missing_items_cost'];
                                            if ($damage_cost > 0): 
                                            ?>
                                                <span class="text-danger fw-bold"><?php echo formatCurrency($damage_cost); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted"><?php echo formatCurrency(0); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end fw-bold">
                                            <?php echo formatCurrency($event['grand_total']); ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <a href="billing.php?event_id=<?php echo $event['event_id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm" title="View Invoice">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <button onclick="downloadEventInvoicePDF(<?php echo $event['event_id']; ?>)" 
                                                        class="btn btn-outline-success btn-sm" title="Download PDF">
                                                    <i class="bi bi-download"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

<?php if (!$show_invoice): ?>
<script>
function downloadEventInvoicePDF(eventId) {
    // Direct PDF download using unified system
    window.location.href = 'pdf_download_unified.php?type=invoice&id=' + eventId;
}
</script>
<?php endif; ?>

<?php if ($show_invoice && !$print_mode): ?>
<script>
function printInvoice() {
    // Get the invoice content
    const invoiceContent = document.querySelector('.card-body').innerHTML;
    const originalContent = document.body.innerHTML;
    
    // Create print-friendly content
    const printContent = `
        <html>
        <head>
            <title>Invoice - <?php echo htmlspecialchars($current_event['event_name']); ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                @media print {
                    body { font-size: 12px; }
                    .no-print { display: none !important; }
                    .card { border: none !important; box-shadow: none !important; }
                    .table { font-size: 11px; }
                    .invoice-header { border-bottom: 2px solid #000; margin-bottom: 20px; }
                    @page { margin: 1in; size: A4; }
                }
                .logo-img-invoice { max-height: 60px; }
            </style>
        </head>
        <body>
            <div class="container-fluid">
                ${invoiceContent}
            </div>
        </body>
        </html>
    `;
    
    // Open new window and print
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
}

function downloadInvoicePDF() {
    // Direct PDF download using unified system
    const eventId = <?php echo $current_event['event_id']; ?>;
    window.location.href = 'pdf_download_unified.php?type=invoice&id=' + eventId;
}
</script>
<?php endif; ?>
    
<?php include 'includes/footer.php'; ?>
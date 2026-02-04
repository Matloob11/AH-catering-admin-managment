<?php
/**
 * AH CATERING - Event Generator
 * Professional event quotation and arrangement generator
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
$success_message = '';
$error_message = '';
$generated_quote = null;
$show_preview = false;

// Get database connection
$db = new Database();
$conn = $db->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error_message = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'generate_quote') {
            // Generate event quotation
            $event_name = sanitizeInput($_POST['event_name'] ?? '');
            $event_date = sanitizeInput($_POST['event_date'] ?? '');
            $venue = sanitizeInput($_POST['venue'] ?? '');
            $event_type = sanitizeInput($_POST['event_type'] ?? '');
            $custom_event_type = sanitizeInput($_POST['custom_event_type'] ?? '');
            $number_of_guests = (int)($_POST['number_of_guests'] ?? 0);
            $client_name = sanitizeInput($_POST['client_name'] ?? '');
            $client_phone = sanitizeInput($_POST['client_phone'] ?? '');
            $discount_type = sanitizeInput($_POST['discount_type'] ?? '');
            $discount_value = (float)($_POST['discount_value'] ?? 0);
            $discount_reason = sanitizeInput($_POST['discount_reason'] ?? '');
            
            // Use custom event type if "Other" is selected and custom type is provided
            if ($event_type === 'Other' && !empty($custom_event_type)) {
                $event_type = $custom_event_type;
            }
            
            $items = $_POST['items'] ?? [];
            
            // Validate input
            if (empty($event_name) || empty($event_date) || empty($venue) || empty($client_name) || $number_of_guests <= 0) {
                $error_message = 'Please fill all required fields including number of guests.';
            } elseif (empty($items)) {
                $error_message = 'Please add at least one item to the quotation.';
            } else {
                // Process items and calculate total (allow partial items)
                $processed_items = [];
                $total_amount = 0;
                
                foreach ($items as $index => $item) {
                    // Only require description, quantity and rate are optional
                    if (!empty($item['description'])) {
                        $quantity = !empty($item['quantity']) ? (int)$item['quantity'] : '';
                        $rate = !empty($item['rate']) ? (float)$item['rate'] : '';
                        
                        // Calculate total only if both quantity and rate are provided
                        $total = 0;
                        if ($quantity !== '' && $rate !== '' && $quantity > 0 && $rate > 0) {
                            $total = $quantity * $rate;
                            $total_amount += $total;
                        }
                        
                        $processed_items[] = [
                            'sno' => count($processed_items) + 1,
                            'description' => $item['description'],
                            'quantity' => $quantity,
                            'rate' => $rate,
                            'total' => $total
                        ];
                    }
                }
                
                if (!empty($processed_items)) {
                    // Calculate discount
                    $discount_amount = 0;
                    $final_amount = $total_amount;
                    
                    if (!empty($discount_type) && $discount_type !== 'none' && $discount_value > 0) {
                        if ($discount_type === 'percentage') {
                            $discount_amount = ($total_amount * $discount_value) / 100;
                        } elseif ($discount_type === 'fixed') {
                            $discount_amount = $discount_value;
                        }
                        $final_amount = $total_amount - $discount_amount;
                    }
                    
                    // Set discount_type to 'none' if empty
                    if (empty($discount_type)) {
                        $discount_type = 'none';
                    }
                    
                    // Generate quote number
                    $quote_number = 'EE-' . date('Ymd') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
                    
                    // Save quotation to database
                    $quotation_id = null;
                    try {
                        // Always try to save, create table if needed
                        $save_stmt = $conn->prepare("
                            INSERT INTO quotations (
                                quote_number, event_name, event_date, venue, event_type, 
                                number_of_guests, client_name, client_phone, sub_total, discount_type, 
                                discount_value, discount_amount, discount_reason, total_amount,
                                remaining_amount, items_data, quotation_status
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Draft')
                        ");
                        
                        $save_stmt->execute([
                            $quote_number, $event_name, $event_date, $venue, $event_type,
                            $number_of_guests, $client_name, $client_phone, $total_amount, $discount_type,
                            $discount_value, $discount_amount, $discount_reason, $final_amount,
                            $final_amount, json_encode($processed_items)
                        ]);
                        
                        $quotation_id = $conn->lastInsertId();
                        
                        if ($quotation_id) {
                            $success_message = 'Event quotation generated and saved successfully! (ID: ' . $quotation_id . ')';
                        } else {
                            $success_message = 'Event quotation generated successfully!';
                        }
                        
                    } catch (Exception $e) {
                        error_log("Quotation save error: " . $e->getMessage());
                        $success_message = 'Event quotation generated successfully! (Note: Database save failed - ' . $e->getMessage() . ')';
                        // Continue even if save fails
                    }
                    
                    $generated_quote = [
                        'quotation_id' => $quotation_id ?? null,
                        'event_name' => $event_name,
                        'event_date' => $event_date,
                        'venue' => $venue,
                        'event_type' => $event_type,
                        'number_of_guests' => $number_of_guests,
                        'client_name' => $client_name,
                        'client_phone' => $client_phone,
                        'items' => $processed_items,
                        'total_amount' => $total_amount,
                        'discount_type' => $discount_type,
                        'discount_value' => $discount_value,
                        'discount_amount' => $discount_amount,
                        'discount_reason' => $discount_reason,
                        'final_amount' => $final_amount,
                        'advance_paid' => 0,
                        'remaining_amount' => $final_amount,
                        'generated_date' => date('d-M-y'),
                        'quote_id' => $quote_number
                    ];
                    
                    $show_preview = true;
                    // Success message already set above based on save result
                } else {
                    $error_message = 'Please add valid items with quantity and rate.';
                }
            }

        }
    }
}

// Close database connection
$db->closeConnection();

// Set page title
$page_title = 'Event Generator - AH Catering';

// Clean any errors from output
cleanAllErrors();

// Include header
include 'includes/header.php';
?>

<style>
@media print {
    .no-print { display: none !important; }
    body { font-size: 12px; }
    .card { border: none !important; box-shadow: none !important; }
    .btn { display: none !important; }
    button { display: none !important; }
    .alert { display: none !important; }
    @page { margin: 0.5in; size: A4; }
}

/* Enhanced quotation styling */
.quotation-container {
    font-family: Arial, sans-serif;
}

.items-table table {
    width: 100%;
    border-collapse: collapse;
}

.items-table table tfoot tr {
    background-color: #f8f9fa !important;
    font-weight: bold;
}

.items-table table tfoot td {
    padding: 10px 8px;
    border: 1px solid #dee2e6;
    font-weight: bold;
}

.table-summary {
    background-color: #f0f0f0 !important;
}

.signature-space {
    height: 60px;
    border-bottom: 2px solid #000;
    margin: 20px 0 10px 0;
}

.signatures-section {
    margin-top: 30px;
    page-break-inside: avoid;
}

.signature-line {
    min-height: 80px;
    text-align: center;
}
</style>

<div class="container-fluid">
    <!-- Messages -->
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!$show_preview): ?>
    <!-- Event Generator Form -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-magic me-2"></i>Professional Event Quotation Generator
            </h5>
        </div>
        <div class="card-body">
            <form method="POST" action="" id="eventGeneratorForm">
                <input type="hidden" name="action" value="generate_quote">
                
                <!-- Event Details -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h6 class="text-primary mb-3">
                            <i class="bi bi-info-circle me-2"></i>Event Information
                        </h6>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="event_name" class="form-label">
                            <i class="bi bi-calendar-event me-1"></i>Event Name *
                        </label>
                        <input type="text" class="form-control" id="event_name" name="event_name" 
                               placeholder="e.g., Khwaja Tanveer sahab" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="event_date" class="form-label">
                            <i class="bi bi-calendar me-1"></i>Event Date *
                        </label>
                        <input type="date" class="form-control" id="event_date" name="event_date" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="venue" class="form-label">
                            <i class="bi bi-geo-alt me-1"></i>Venue *
                        </label>
                        <input type="text" class="form-control" id="venue" name="venue" 
                               placeholder="e.g., Zubaida lodges" required>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="event_type" class="form-label">
                            <i class="bi bi-tag me-1"></i>Event Type
                        </label>
                        <select class="form-select" id="event_type" name="event_type" onchange="toggleCustomEventType()">
                            <option value="Barat">Barat</option>
                            <option value="Walima">Walima</option>
                            <option value="Mehndi">Mehndi</option>
                            <option value="Engagement">Engagement</option>
                            <option value="Birthday">Birthday</option>
                            <option value="Corporate">Corporate Event</option>
                            <option value="Anniversary">Anniversary</option>
                            <option value="Conference">Conference</option>
                            <option value="Seminar">Seminar</option>
                            <option value="Other">Other (Custom)</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 mb-3" id="custom_event_type_field" style="display: none;">
                        <label for="custom_event_type" class="form-label">
                            <i class="bi bi-pencil me-1"></i>Custom Type
                        </label>
                        <input type="text" class="form-control" id="custom_event_type" name="custom_event_type" 
                               placeholder="Enter event type">
                    </div>
                </div>

                <!-- Event Details Row 2 -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <label for="number_of_guests" class="form-label">
                            <i class="bi bi-people me-1"></i>Number of Guests *
                        </label>
                        <input type="number" class="form-control" id="number_of_guests" name="number_of_guests" 
                               min="1" placeholder="e.g., 150" required>
                        <div class="form-text">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                This helps us recommend appropriate arrangements
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Client Details -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h6 class="text-primary mb-3">
                            <i class="bi bi-person me-2"></i>Client Information
                        </h6>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="client_name" class="form-label">
                            <i class="bi bi-person me-1"></i>Client Name *
                        </label>
                        <input type="text" class="form-control" id="client_name" name="client_name" 
                               placeholder="Enter client name" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="client_phone" class="form-label">
                            <i class="bi bi-telephone me-1"></i>Client Phone
                        </label>
                        <input type="tel" class="form-control" id="client_phone" name="client_phone" 
                               placeholder="Enter phone number">
                    </div>
                </div>

                <!-- Discount Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h6 class="text-primary mb-3">
                            <i class="bi bi-percent me-2"></i>Optional Settings
                        </h6>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label for="discount_type" class="form-label">
                            <i class="bi bi-tag me-1"></i>Discount Type
                        </label>
                        <select class="form-select" id="discount_type" name="discount_type" onchange="toggleDiscountFields()">
                            <option value="none">No Discount</option>
                            <option value="percentage">Percentage (%)</option>
                            <option value="fixed">Fixed Amount (PKR)</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3 mb-3" id="discount_value_field" style="display: none;">
                        <label for="discount_value" class="form-label">
                            <i class="bi bi-calculator me-1"></i>Discount Value
                        </label>
                        <input type="number" class="form-control" id="discount_value" name="discount_value" 
                               min="0" step="0.01" placeholder="Enter discount value">
                    </div>
                    
                    <div class="col-md-3 mb-3" id="discount_reason_field" style="display: none;">
                        <label for="discount_reason" class="form-label">
                            <i class="bi bi-chat-text me-1"></i>Discount Reason
                        </label>
                        <input type="text" class="form-control" id="discount_reason" name="discount_reason" 
                               placeholder="e.g., Early booking, Loyal customer">
                    </div>
                </div>

                <!-- Items Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="text-primary mb-0">
                                <i class="bi bi-list-ul me-2"></i>Event Arrangements
                            </h6>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="addItem()">
                                <i class="bi bi-plus-circle me-1"></i>Add Item
                            </button>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="itemsTable">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="10%">
                                            <i class="bi bi-arrows-move me-1"></i>S/No.
                                        </th>
                                        <th width="45%">Arrangements Detail</th>
                                        <th width="15%">QTY</th>
                                        <th width="15%">Rate</th>
                                        <th width="15%">Total Amount Rs.</th>
                                        <th width="10%">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTableBody" class="sortable-tbody">
                                    <tr class="sortable-row" data-index="0">
                                        <td class="drag-handle">
                                            <i class="bi bi-grip-vertical text-muted me-2" style="cursor: grab;"></i>
                                            <span class="serial-number">1</span>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control" name="items[0][description]" 
                                                   placeholder="Enter item description" required>
                                        </td>
                                        <td>
                                            <input type="number" class="form-control quantity-input" name="items[0][quantity]" 
                                                   min="1" placeholder="1" onchange="calculateRowTotal(this)">
                                        </td>
                                        <td>
                                            <input type="number" class="form-control rate-input" name="items[0][rate]" 
                                                   min="0" step="0.01" placeholder="0.00" onchange="calculateRowTotal(this)">
                                        </td>
                                        <td>
                                            <input type="text" class="form-control total-display" readonly placeholder="0.00">
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="moveItemUp(this)" title="Move Up">
                                                    <i class="bi bi-arrow-up"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="moveItemDown(this)" title="Move Down">
                                                    <i class="bi bi-arrow-down"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeItem(this)" title="Remove">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-magic me-2"></i>Generate Professional Quotation
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <?php else: ?>
    <!-- Generated Quote Preview -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="bi bi-file-earmark-text me-2"></i>Generated Quotation Preview
            </h5>
            <div>
                <button onclick="printQuote()" class="btn btn-outline-primary me-2 no-print">
                    <i class="bi bi-printer me-1"></i>Print
                </button>
                <button onclick="downloadPDF()" class="btn btn-success me-2 no-print">
                    <i class="bi bi-download me-1"></i>Download PDF
                </button>
                <a href="event_generator.php" class="btn btn-secondary no-print">
                    <i class="bi bi-arrow-left me-1"></i>New Quote
                </a>
            </div>
        </div>
        <div class="card-body" id="quotationContent">
            <!-- Professional Quotation Layout -->
            <div class="quotation-container">
                <!-- Header -->
                <div class="quotation-header mb-4">
                    <div class="company-header">
                        <div class="header-top">
                            <div class="logo-section">
                                <img src="assets/css/logo.jpg" alt="AH Catering Logo" class="company-logo" style="max-width:80px; max-height:60px; width:auto; height:auto; object-fit:contain;" onerror="this.style.display='none'">
                            </div>
                            <div class="company-info">
                                <h1 class="company-name">AH CATERING</h1>
                                <div class="company-tagline">EVENT & FORM HOUSE</div>
                            </div>
                        </div>
                        <div class="customer-box">
                            <div class="customer-name"><?php echo htmlspecialchars($generated_quote['event_name']); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Event Details Table -->
                <div class="event-details-table mb-4">
                    <table class="table table-bordered">
                        <tr>
                            <td><strong>Event:</strong></td>
                            <td><?php echo htmlspecialchars($generated_quote['event_name']); ?></td>
                            <td><strong>Date:</strong></td>
                            <td><?php echo $generated_quote['generated_date']; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Event Dated:</strong></td>
                            <td><?php echo date('d-M-y', strtotime($generated_quote['event_date'])); ?></td>
                            <td><strong>Event type:</strong></td>
                            <td><?php echo htmlspecialchars($generated_quote['event_type']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Venue:</strong></td>
                            <td><?php echo htmlspecialchars($generated_quote['venue']); ?></td>
                            <td><strong>Number of Guests:</strong></td>
                            <td><span class="badge bg-primary"><?php echo number_format($generated_quote['number_of_guests']); ?> Guests</span></td>
                        </tr>
                        <tr>
                            <td><strong>Client:</strong></td>
                            <td><?php echo htmlspecialchars($generated_quote['client_name']); ?></td>
                            <td><strong>Phone:</strong></td>
                            <td><?php echo htmlspecialchars($generated_quote['client_phone']); ?></td>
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
                            <?php foreach ($generated_quote['items'] as $item): ?>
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
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-center"><strong>Sub Total</strong></td>
                                <td class="text-end"><strong><?php echo number_format($generated_quote['total_amount'], 0); ?></strong></td>
                            </tr>
                            <?php if (!empty($generated_quote['discount_type']) && $generated_quote['discount_type'] !== 'none' && $generated_quote['discount_amount'] > 0): ?>
                            <tr>
                                <td colspan="4" class="text-center">
                                    <strong>Discount 
                                    <?php if ($generated_quote['discount_type'] === 'percentage'): ?>
                                        (<?php echo $generated_quote['discount_value']; ?>%)
                                    <?php else: ?>
                                        (Fixed)
                                    <?php endif; ?>
                                    <?php if (!empty($generated_quote['discount_reason'])): ?>
                                        - <?php echo htmlspecialchars($generated_quote['discount_reason']); ?>
                                    <?php endif; ?>
                                    </strong>
                                </td>
                                <td class="text-end"><strong>-<?php echo number_format($generated_quote['discount_amount'], 0); ?></strong></td>
                            </tr>
                            <?php endif; ?>
                            <tr style="background-color: #f0f0f0;">
                                <td colspan="4" class="text-center"><strong>Total Amount</strong></td>
                                <td class="text-end"><strong><?php echo number_format($generated_quote['final_amount'], 0); ?></strong></td>
                            </tr>
                            <tr style="background-color: #f0f0f0;">
                                <td colspan="4" class="text-center"><strong>Advance Paid</strong></td>
                                <td class="text-end"><strong><?php echo number_format($generated_quote['advance_paid'], 0); ?></strong></td>
                            </tr>
                            <tr style="background-color: #f0f0f0;">
                                <td colspan="4" class="text-center"><strong>Remaining Amount</strong></td>
                                <td class="text-end"><strong><?php echo number_format($generated_quote['remaining_amount'], 0); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Terms and Conditions -->
                <div class="terms-section mb-4">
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
                <div class="signatures-section">
                    <div class="row">
                        <div class="col-6">
                            <div class="signature-line">
                                <strong>For AH Catering</strong>
                                <div class="signature-space"></div>
                                <div style="margin-top: 10px; font-size: 12px; color: #666;">Date: _______________</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="signature-line">
                                <strong>Customer Signatures</strong>
                                <div class="signature-space"></div>
                                <div style="margin-top: 10px; font-size: 12px; color: #666;">Date: _______________</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="contact-section mt-4 text-center" style="border-top: 1px solid #ddd; padding-top: 15px;">
                    <p class="mb-2" style="font-size: 14px; font-weight: 600; color: #000;">Thank you for choosing AH Catering Services!</p>
                    <p class="mb-1" style="font-size: 12px; color: #666;">For any queries, please contact us:</p>
                    <p class="mb-0" style="font-size: 13px; font-weight: 600; color: #000;">📞 03044756594 | 03354641489</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
let itemCounter = 1;

function addItem() {
    const tableBody = document.getElementById('itemsTableBody');
    const newRow = document.createElement('tr');
    newRow.className = 'sortable-row';
    newRow.setAttribute('data-index', itemCounter);
    
    newRow.innerHTML = `
        <td class="drag-handle">
            <i class="bi bi-grip-vertical text-muted me-2" style="cursor: grab;"></i>
            <span class="serial-number">${itemCounter + 1}</span>
        </td>
        <td>
            <input type="text" class="form-control" name="items[${itemCounter}][description]" 
                   placeholder="Enter item description" required>
        </td>
        <td>
            <input type="number" class="form-control quantity-input" name="items[${itemCounter}][quantity]" 
                   min="1" placeholder="1" onchange="calculateRowTotal(this)">
        </td>
        <td>
            <input type="number" class="form-control rate-input" name="items[${itemCounter}][rate]" 
                   min="0" step="0.01" placeholder="0.00" onchange="calculateRowTotal(this)">
        </td>
        <td>
            <input type="text" class="form-control total-display" readonly placeholder="0.00">
        </td>
        <td>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="moveItemUp(this)" title="Move Up">
                    <i class="bi bi-arrow-up"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="moveItemDown(this)" title="Move Down">
                    <i class="bi bi-arrow-down"></i>
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeItem(this)" title="Remove">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </td>
    `;
    
    tableBody.appendChild(newRow);
    itemCounter++;
    updateSerialNumbers();
}

function removeItem(button) {
    const row = button.closest('tr');
    const tableBody = document.getElementById('itemsTableBody');
    
    if (tableBody.children.length > 1) {
        row.remove();
        updateSerialNumbers();
        updateInputNames();
    } else {
        alert('At least one item is required.');
    }
}

function moveItemUp(button) {
    const row = button.closest('tr');
    const previousRow = row.previousElementSibling;
    
    if (previousRow) {
        row.parentNode.insertBefore(row, previousRow);
        updateSerialNumbers();
        updateInputNames();
        
        // Add visual feedback
        row.style.backgroundColor = '#e3f2fd';
        setTimeout(() => {
            row.style.backgroundColor = '';
        }, 500);
    }
}

function moveItemDown(button) {
    const row = button.closest('tr');
    const nextRow = row.nextElementSibling;
    
    if (nextRow) {
        row.parentNode.insertBefore(nextRow, row);
        updateSerialNumbers();
        updateInputNames();
        
        // Add visual feedback
        row.style.backgroundColor = '#e3f2fd';
        setTimeout(() => {
            row.style.backgroundColor = '';
        }, 500);
    }
}

function updateSerialNumbers() {
    const rows = document.querySelectorAll('#itemsTableBody tr');
    rows.forEach((row, index) => {
        const serialSpan = row.querySelector('.serial-number');
        if (serialSpan) {
            serialSpan.textContent = index + 1;
        }
    });
}

function updateInputNames() {
    const rows = document.querySelectorAll('#itemsTableBody tr');
    rows.forEach((row, index) => {
        const inputs = row.querySelectorAll('input[name*="items["]');
        inputs.forEach(input => {
            const name = input.getAttribute('name');
            const fieldName = name.match(/\[([^\]]+)\]$/)[1]; // Extract field name (description, quantity, rate)
            input.setAttribute('name', `items[${index}][${fieldName}]`);
        });
        row.setAttribute('data-index', index);
    });
}

function calculateRowTotal(input) {
    const row = input.closest('tr');
    const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
    const rate = parseFloat(row.querySelector('.rate-input').value) || 0;
    const total = quantity * rate;
    
    row.querySelector('.total-display').value = total.toFixed(2);
}

function printQuote() {
    // Get the quotation content element
    const element = document.getElementById('quotationContent');
    
    // Get clean content for printing
    const printContent = element.innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = `
        <div style="font-family: Arial, sans-serif;">
            ${printContent}
        </div>
    `;
    
    window.print();
    document.body.innerHTML = originalContent;
    location.reload();
}

function downloadPDF() {
    // Enhanced PDF download with direct download method
    const quotationId = <?php echo $generated_quote['quotation_id'] ?? 'null'; ?>;
    
    if (quotationId && quotationId !== null) {
        // Show loading indicator
        const downloadBtn = document.querySelector('button[onclick="downloadPDF()"]');
        if (downloadBtn) {
            const originalText = downloadBtn.innerHTML;
            downloadBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Downloading PDF...';
            downloadBtn.disabled = true;
            
            // Direct download using window.location
            const downloadUrl = 'pdf_download_unified.php?type=quotation&id=' + quotationId;
            
            // Trigger direct download
            window.location.href = downloadUrl;
            
            // Reset button after delay
            setTimeout(() => {
                downloadBtn.innerHTML = originalText;
                downloadBtn.disabled = false;
            }, 2000);
            
            // Show success message after download starts
            setTimeout(() => {
                const alertDiv = document.createElement('div');
                alertDiv.className = 'alert alert-success alert-dismissible fade show';
                alertDiv.innerHTML = `
                    <i class="bi bi-check-circle-fill me-2"></i>
                    PDF download started! Check your downloads folder.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                document.querySelector('.container-fluid').insertBefore(alertDiv, document.querySelector('.card'));
                
                // Auto dismiss after 4 seconds
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, 4000);
            }, 500);
        }
        
    } else {
        // Show error message with better explanation
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-warning alert-dismissible fade show';
        alertDiv.innerHTML = `
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>PDF Download Not Available:</strong> The quotation was generated but not saved to database. 
            You can still print this quotation using the Print button above.
            <br><small class="mt-2 d-block">
                <strong>Tip:</strong> Make sure your database is properly set up by visiting 
                <a href="create_tables.php" class="alert-link">Database Setup</a>
            </small>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.querySelector('.container-fluid').insertBefore(alertDiv, document.querySelector('.card'));
        
        // Auto dismiss after 8 seconds
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 8000);
    }
}

// Removed complex PDF helper functions - using simple browser print instead

// Removed complex PDF generation - using simple browser print instead

function toggleDiscountFields() {
    const discountType = document.getElementById('discount_type').value;
    const discountValueField = document.getElementById('discount_value_field');
    const discountReasonField = document.getElementById('discount_reason_field');
    const discountValueInput = document.getElementById('discount_value');
    
    if (discountType === 'none' || discountType === '') {
        discountValueField.style.display = 'none';
        discountReasonField.style.display = 'none';
        discountValueInput.required = false;
    } else {
        discountValueField.style.display = 'block';
        discountReasonField.style.display = 'block';
        discountValueInput.required = true;
        
        // Update placeholder based on discount type
        if (discountType === 'percentage') {
            discountValueInput.placeholder = 'Enter percentage (e.g., 10)';
            discountValueInput.max = '100';
        } else {
            discountValueInput.placeholder = 'Enter amount (e.g., 5000)';
            discountValueInput.removeAttribute('max');
        }
    }
}

function toggleCustomEventType() {
    const eventType = document.getElementById('event_type').value;
    const customEventTypeField = document.getElementById('custom_event_type_field');
    const customEventTypeInput = document.getElementById('custom_event_type');
    
    if (eventType === 'Other') {
        customEventTypeField.style.display = 'block';
        customEventTypeInput.required = true;
        customEventTypeInput.focus();
    } else {
        customEventTypeField.style.display = 'none';
        customEventTypeInput.required = false;
        customEventTypeInput.value = '';
    }
}





// Initialize drag & drop functionality
document.addEventListener('DOMContentLoaded', function() {
    initializeSortable();
    
    const quantityInputs = document.querySelectorAll('.quantity-input');
    const rateInputs = document.querySelectorAll('.rate-input');
    
    [...quantityInputs, ...rateInputs].forEach(input => {
        input.addEventListener('input', function() {
            calculateRowTotal(this);
        });
    });
});

function initializeSortable() {
    const tbody = document.getElementById('itemsTableBody');
    if (tbody) {
        // Load SortableJS dynamically
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js';
        script.onload = function() {
            new Sortable(tbody, {
                handle: '.drag-handle',
                animation: 150,
                ghostClass: 'sortable-ghost',
                chosenClass: 'sortable-chosen',
                dragClass: 'sortable-drag',
                onEnd: function(evt) {
                    updateSerialNumbers();
                    updateInputNames();
                }
            });
        };
        document.head.appendChild(script);
    }
}

// Add keyboard shortcuts for better UX
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'Enter') {
        e.preventDefault();
        addItem();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
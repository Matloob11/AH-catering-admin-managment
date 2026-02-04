<?php
/**
 * AH CATERING - Edit Quotation
 * Professional quotation editing interface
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
$success_message = '';
$error_message = '';

// Get quotation ID
$quotation_id = (int)($_GET['id'] ?? 0);

if ($quotation_id <= 0) {
    $error_message = 'Invalid quotation ID.';
} else {
    // Get database connection
    $db = new Database();
    $conn = $db->getConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
            $error_message = 'Invalid request. Please try again.';
        } else {
            $action = $_POST['action'] ?? '';
            
            if ($action === 'update_quotation') {
                // Update quotation
                $event_name = sanitizeInput($_POST['event_name'] ?? '');
                $event_date = sanitizeInput($_POST['event_date'] ?? '');
                $venue = sanitizeInput($_POST['venue'] ?? '');
                $event_type = sanitizeInput($_POST['event_type'] ?? '');
                $client_name = sanitizeInput($_POST['client_name'] ?? '');
                $client_phone = sanitizeInput($_POST['client_phone'] ?? '');
                $discount_type = sanitizeInput($_POST['discount_type'] ?? '');
                $discount_value = (float)($_POST['discount_value'] ?? 0);
                $discount_reason = sanitizeInput($_POST['discount_reason'] ?? '');
                $advance_paid = (float)($_POST['advance_paid'] ?? 0);
                
                $items = $_POST['items'] ?? [];
                
                // Validate input
                if (empty($event_name) || empty($event_date) || empty($venue) || empty($client_name)) {
                    $error_message = 'Please fill all required fields.';
                } elseif (empty($items)) {
                    $error_message = 'Please add at least one item to the quotation.';
                } else {
                    // Process items and calculate total
                    $processed_items = [];
                    $total_amount = 0;
                    
                    foreach ($items as $index => $item) {
                        if (!empty($item['description'])) {
                            $quantity = !empty($item['quantity']) ? (int)$item['quantity'] : '';
                            $rate = !empty($item['rate']) ? (float)$item['rate'] : '';
                            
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
                        
                        // Validate advance payment
                        if ($advance_paid > $final_amount) {
                            $error_message = 'Advance amount cannot exceed total amount.';
                        } else {
                            // Calculate remaining amount and payment status
                            $remaining_amount = $final_amount - $advance_paid;
                            $payment_status = 'Pending';
                            if ($advance_paid > 0 && $remaining_amount > 0) {
                                $payment_status = 'Partial';
                            } elseif ($remaining_amount <= 0) {
                                $payment_status = 'Paid';
                            }
                            
                            try {
                                // Update quotation
                                $update_stmt = $conn->prepare("
                                    UPDATE quotations SET
                                        event_name = ?, event_date = ?, venue = ?, event_type = ?,
                                        client_name = ?, client_phone = ?, sub_total = ?,
                                        discount_type = ?, discount_value = ?, discount_amount = ?,
                                        discount_reason = ?, total_amount = ?, advance_paid = ?,
                                        remaining_amount = ?, payment_status = ?, items_data = ?,
                                        updated_at = NOW()
                                    WHERE quotation_id = ?
                                ");
                                
                                $update_stmt->execute([
                                    $event_name, $event_date, $venue, $event_type,
                                    $client_name, $client_phone, $total_amount,
                                    $discount_type, $discount_value, $discount_amount,
                                    $discount_reason, $final_amount, $advance_paid,
                                    $remaining_amount, $payment_status, json_encode($processed_items),
                                    $quotation_id
                                ]);
                                
                                $success_message = 'Quotation updated successfully!';
                                
                                // Redirect to view page
                                header("Location: view_quotation.php?id={$quotation_id}");
                                exit();
                                
                            } catch (Exception $e) {
                                error_log("Quotation update error: " . $e->getMessage());
                                $error_message = 'Failed to update quotation. Please try again.';
                            }
                        }
                    } else {
                        $error_message = 'Please add valid items with quantity and rate.';
                    }
                }
            }
        }
    }
    
    // Fetch quotation details
    try {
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
$page_title = $quotation ? 'Edit Quotation - ' . htmlspecialchars($quotation['quote_number']) : 'Edit Quotation';
$page_title .= ' - AH Catering';

// Include header
include 'includes/header.php';
?>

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

    <?php if (!$quotation): ?>
        <div class="text-center">
            <a href="quotations.php" class="btn btn-primary">
                <i class="bi bi-arrow-left me-1"></i>Back to Quotations
            </a>
        </div>
    <?php else: ?>

    <!-- Edit Quotation Form -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="bi bi-pencil-square me-2"></i>Edit Quotation - <?php echo htmlspecialchars($quotation['quote_number']); ?>
            </h5>
            <div>
                <a href="view_quotation.php?id=<?php echo $quotation['quotation_id']; ?>" class="btn btn-outline-primary me-2">
                    <i class="bi bi-eye me-1"></i>View
                </a>
                <a href="quotations.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to List
                </a>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="" id="editQuotationForm">
                <input type="hidden" name="action" value="update_quotation">
                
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
                               value="<?php echo htmlspecialchars($quotation['event_name']); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="event_date" class="form-label">
                            <i class="bi bi-calendar me-1"></i>Event Date *
                        </label>
                        <input type="date" class="form-control" id="event_date" name="event_date" 
                               value="<?php echo $quotation['event_date']; ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="venue" class="form-label">
                            <i class="bi bi-geo-alt me-1"></i>Venue *
                        </label>
                        <input type="text" class="form-control" id="venue" name="venue" 
                               value="<?php echo htmlspecialchars($quotation['venue']); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="event_type" class="form-label">
                            <i class="bi bi-tag me-1"></i>Event Type
                        </label>
                        <select class="form-select" id="event_type" name="event_type">
                            <option value="Barat" <?php echo $quotation['event_type'] === 'Barat' ? 'selected' : ''; ?>>Barat</option>
                            <option value="Walima" <?php echo $quotation['event_type'] === 'Walima' ? 'selected' : ''; ?>>Walima</option>
                            <option value="Mehndi" <?php echo $quotation['event_type'] === 'Mehndi' ? 'selected' : ''; ?>>Mehndi</option>
                            <option value="Engagement" <?php echo $quotation['event_type'] === 'Engagement' ? 'selected' : ''; ?>>Engagement</option>
                            <option value="Birthday" <?php echo $quotation['event_type'] === 'Birthday' ? 'selected' : ''; ?>>Birthday</option>
                            <option value="Corporate" <?php echo $quotation['event_type'] === 'Corporate' ? 'selected' : ''; ?>>Corporate Event</option>
                            <option value="Other" <?php echo $quotation['event_type'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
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
                               value="<?php echo htmlspecialchars($quotation['client_name']); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="client_phone" class="form-label">
                            <i class="bi bi-telephone me-1"></i>Client Phone
                        </label>
                        <input type="tel" class="form-control" id="client_phone" name="client_phone" 
                               value="<?php echo htmlspecialchars($quotation['client_phone']); ?>">
                    </div>
                </div>

                <!-- Payment Information -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h6 class="text-primary mb-3">
                            <i class="bi bi-cash me-2"></i>Payment Information
                        </h6>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="advance_paid" class="form-label">
                            <i class="bi bi-cash-stack me-1"></i>Advance Paid (PKR)
                        </label>
                        <input type="number" class="form-control" id="advance_paid" name="advance_paid" 
                               value="<?php echo $quotation['advance_paid']; ?>" min="0" step="0.01">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">Current Status</h6>
                                <p class="mb-1">
                                    <strong>Payment Status:</strong> 
                                    <span class="badge bg-<?php 
                                        echo $quotation['payment_status'] === 'Paid' ? 'success' : 
                                            ($quotation['payment_status'] === 'Partial' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo $quotation['payment_status']; ?>
                                    </span>
                                </p>
                                <p class="mb-0">
                                    <strong>Remaining:</strong> <?php echo formatCurrency($quotation['remaining_amount']); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Discount Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <h6 class="text-primary mb-3">
                            <i class="bi bi-percent me-2"></i>Discount (Optional)
                        </h6>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label for="discount_type" class="form-label">
                            <i class="bi bi-tag me-1"></i>Discount Type
                        </label>
                        <select class="form-select" id="discount_type" name="discount_type" onchange="toggleDiscountFields()">
                            <option value="none" <?php echo $quotation['discount_type'] === 'none' ? 'selected' : ''; ?>>No Discount</option>
                            <option value="percentage" <?php echo $quotation['discount_type'] === 'percentage' ? 'selected' : ''; ?>>Percentage (%)</option>
                            <option value="fixed" <?php echo $quotation['discount_type'] === 'fixed' ? 'selected' : ''; ?>>Fixed Amount (PKR)</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3" id="discount_value_field" style="display: <?php echo $quotation['discount_type'] !== 'none' ? 'block' : 'none'; ?>;">
                        <label for="discount_value" class="form-label">
                            <i class="bi bi-calculator me-1"></i>Discount Value
                        </label>
                        <input type="number" class="form-control" id="discount_value" name="discount_value" 
                               value="<?php echo $quotation['discount_value']; ?>" min="0" step="0.01">
                    </div>
                    
                    <div class="col-md-4 mb-3" id="discount_reason_field" style="display: <?php echo $quotation['discount_type'] !== 'none' ? 'block' : 'none'; ?>;">
                        <label for="discount_reason" class="form-label">
                            <i class="bi bi-chat-text me-1"></i>Discount Reason
                        </label>
                        <input type="text" class="form-control" id="discount_reason" name="discount_reason" 
                               value="<?php echo htmlspecialchars($quotation['discount_reason']); ?>">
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
                                    <?php if (!empty($quotation_items)): ?>
                                        <?php foreach ($quotation_items as $index => $item): ?>
                                        <tr class="sortable-row" data-index="<?php echo $index; ?>">
                                            <td class="drag-handle">
                                                <i class="bi bi-grip-vertical text-muted me-2" style="cursor: grab;"></i>
                                                <span class="serial-number"><?php echo $item['sno']; ?></span>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control" name="items[<?php echo $index; ?>][description]" 
                                                       value="<?php echo htmlspecialchars($item['description']); ?>" required>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control quantity-input" name="items[<?php echo $index; ?>][quantity]" 
                                                       value="<?php echo $item['quantity']; ?>" min="1" onchange="calculateRowTotal(this)">
                                            </td>
                                            <td>
                                                <input type="number" class="form-control rate-input" name="items[<?php echo $index; ?>][rate]" 
                                                       value="<?php echo $item['rate']; ?>" min="0" step="0.01" onchange="calculateRowTotal(this)">
                                            </td>
                                            <td>
                                                <input type="text" class="form-control total-display" readonly 
                                                       value="<?php echo $item['total'] > 0 ? number_format($item['total'], 2) : ''; ?>">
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
                                        <?php endforeach; ?>
                                    <?php else: ?>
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
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg me-2">
                        <i class="bi bi-check-lg me-2"></i>Update Quotation
                    </button>
                    <a href="view_quotation.php?id=<?php echo $quotation['quotation_id']; ?>" class="btn btn-secondary btn-lg">
                        <i class="bi bi-x-lg me-2"></i>Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
    let itemCounter = <?php echo !empty($quotation_items) ? count($quotation_items) : 1; ?>;

    // Initialize drag & drop functionality
    document.addEventListener('DOMContentLoaded', function() {
        initializeSortable();
    });

    function initializeSortable() {
        const tbody = document.getElementById('itemsTableBody');
        if (tbody) {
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
        }
    }

    function toggleDiscountFields() {
        const discountType = document.getElementById('discount_type').value;
        const discountValueField = document.getElementById('discount_value_field');
        const discountReasonField = document.getElementById('discount_reason_field');
        
        if (discountType === 'none') {
            discountValueField.style.display = 'none';
            discountReasonField.style.display = 'none';
        } else {
            discountValueField.style.display = 'block';
            discountReasonField.style.display = 'block';
        }
    }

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
        const quantityInput = row.querySelector('.quantity-input');
        const rateInput = row.querySelector('.rate-input');
        const totalDisplay = row.querySelector('.total-display');
        
        const quantity = parseFloat(quantityInput.value) || 0;
        const rate = parseFloat(rateInput.value) || 0;
        const total = quantity * rate;
        
        if (total > 0) {
            totalDisplay.value = total.toFixed(2);
        } else {
            totalDisplay.value = '';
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

<style>
    /* Drag & Drop Styles */
    .sortable-ghost {
        opacity: 0.4;
        background-color: #f8f9fa;
    }
    
    .sortable-chosen {
        background-color: #e3f2fd;
    }
    
    .sortable-drag {
        background-color: #ffffff;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .drag-handle {
        cursor: grab;
        user-select: none;
    }
    
    .drag-handle:active {
        cursor: grabbing;
    }
    
    .sortable-row:hover {
        background-color: #f8f9fa;
    }
    
    .btn-group-vertical .btn {
        border-radius: 0;
    }
    
    .btn-group-vertical .btn:first-child {
        border-top-left-radius: 0.375rem;
        border-top-right-radius: 0.375rem;
    }
    
    .btn-group-vertical .btn:last-child {
        border-bottom-left-radius: 0.375rem;
        border-bottom-right-radius: 0.375rem;
    }
    
    /* Animation for row movements */
    .sortable-row {
        transition: background-color 0.3s ease;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .d-flex.gap-1 {
            flex-direction: column;
            gap: 0.25rem !important;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
    }
</style>

<?php include 'includes/footer.php'; ?>
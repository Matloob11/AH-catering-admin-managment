<?php
/**
 * AH CATERING - Events Management
 * Complete event creation and inventory dispatch system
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
$show_dispatch_form = false;
$show_return_form = false;
$current_event = null;
$dispatched_items = [];

// Get database connection
$db = new Database();
$conn = $db->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error_message = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'create_event') {
            // Create new event
            $event_name = sanitizeInput($_POST['event_name'] ?? '');
            $client_name = sanitizeInput($_POST['client_name'] ?? '');
            $client_phone = sanitizeInput($_POST['client_phone'] ?? '');
            $event_date = sanitizeInput($_POST['event_date'] ?? '');
            $expected_return_date = sanitizeInput($_POST['expected_return_date'] ?? '');
            $location = sanitizeInput($_POST['location'] ?? '');
            $event_amount = (float)($_POST['event_amount'] ?? 0);
            
            // Validate input
            if (empty($event_name) || empty($client_name) || empty($client_phone) || 
                empty($event_date) || empty($expected_return_date) || empty($location) || $event_amount < 0) {
                $error_message = 'Please fill all fields with valid values.';
            } elseif (strtotime($expected_return_date) < strtotime($event_date)) {
                $error_message = 'Expected return date must be on or after the event date.';
            } else {
                try {
                    // Insert new event
                    $insert_stmt = $conn->prepare("
                        INSERT INTO events (event_name, client_name, client_phone, event_date, 
                                          expected_return_date, location, event_amount) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $insert_stmt->execute([
                        $event_name, $client_name, $client_phone, $event_date, 
                        $expected_return_date, $location, $event_amount
                    ]);
                    
                    $success_message = 'Event created successfully. You can now dispatch inventory items.';
                    
                    // Get the created event for dispatch
                    $event_id = $conn->lastInsertId();
                    $show_dispatch_form = true;
                    
                    $event_stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ?");
                    $event_stmt->execute([$event_id]);
                    $current_event = $event_stmt->fetch();
                    
                } catch (Exception $e) {
                    error_log("Event creation error: " . $e->getMessage());
                    $error_message = 'Failed to create event. Please try again.';
                }
            }
        } elseif ($action === 'dispatch_items') {
            // Dispatch inventory items to event
            $event_id = (int)($_POST['event_id'] ?? 0);
            $items = $_POST['items'] ?? [];
            
            if ($event_id <= 0 || empty($items)) {
                $error_message = 'Please select at least one item to dispatch.';
            } else {
                try {
                    // Start transaction
                    $conn->beginTransaction();
                    
                    $dispatch_success = true;
                    $dispatched_items = [];
                    
                    foreach ($items as $item_data) {
                        $item_id = (int)($item_data['item_id'] ?? 0);
                        $quantity_sent = (int)($item_data['quantity_sent'] ?? 0);
                        
                        if ($item_id > 0 && $quantity_sent > 0) {
                            // Check available inventory
                            $check_stmt = $conn->prepare("
                                SELECT item_name, total_quantity, per_item_price 
                                FROM inventory_items 
                                WHERE item_id = ?
                            ");
                            $check_stmt->execute([$item_id]);
                            $inventory_item = $check_stmt->fetch();
                            
                            if (!$inventory_item) {
                                $error_message = 'Invalid inventory item selected.';
                                $dispatch_success = false;
                                break;
                            }
                            
                            if ($inventory_item['total_quantity'] < $quantity_sent) {
                                $error_message = "Insufficient stock for {$inventory_item['item_name']}. Available: {$inventory_item['total_quantity']}, Requested: {$quantity_sent}";
                                $dispatch_success = false;
                                break;
                            }
                            
                            // Insert event inventory record
                            $dispatch_stmt = $conn->prepare("
                                INSERT INTO event_inventory (event_id, item_id, quantity_sent, item_cost_per_unit) 
                                VALUES (?, ?, ?, ?)
                            ");
                            $dispatch_stmt->execute([
                                $event_id, $item_id, $quantity_sent, $inventory_item['per_item_price']
                            ]);
                            
                            // Update inventory quantity
                            $update_stmt = $conn->prepare("
                                UPDATE inventory_items 
                                SET total_quantity = total_quantity - ? 
                                WHERE item_id = ?
                            ");
                            $update_stmt->execute([$quantity_sent, $item_id]);
                            
                            $dispatched_items[] = [
                                'name' => $inventory_item['item_name'],
                                'quantity' => $quantity_sent
                            ];
                        }
                    }
                    
                    if ($dispatch_success) {
                        // Commit transaction
                        $conn->commit();
                        $success_message = 'Items dispatched successfully: ' . 
                            implode(', ', array_map(function($item) {
                                return $item['name'] . ' (' . $item['quantity'] . ')';
                            }, $dispatched_items));
                    } else {
                        // Rollback transaction
                        $conn->rollback();
                    }
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollback();
                    error_log("Item dispatch error: " . $e->getMessage());
                    $error_message = 'Failed to dispatch items. Please try again.';
                }
            }
        } elseif ($action === 'return_items') {
            // Process item returns for an event
            $event_id = (int)($_POST['event_id'] ?? 0);
            $returns = $_POST['returns'] ?? [];
            
            if ($event_id <= 0 || empty($returns)) {
                $error_message = 'Please enter return quantities for at least one item.';
            } else {
                try {
                    // Start transaction
                    $conn->beginTransaction();
                    
                    $return_success = true;
                    $processed_items = [];
                    
                    foreach ($returns as $tracking_id => $return_data) {
                        $quantity_returned = (int)($return_data['quantity_returned'] ?? 0);
                        $quantity_broken = (int)($return_data['quantity_broken'] ?? 0);
                        $quantity_missing = (int)($return_data['quantity_missing'] ?? 0);
                        
                        if ($quantity_returned < 0 || $quantity_broken < 0 || $quantity_missing < 0) {
                            $error_message = 'Return quantities cannot be negative.';
                            $return_success = false;
                            break;
                        }
                        
                        // Get current dispatch record
                        $dispatch_stmt = $conn->prepare("
                            SELECT ei.*, ii.item_name, ii.per_item_price 
                            FROM event_inventory ei 
                            JOIN inventory_items ii ON ei.item_id = ii.item_id 
                            WHERE ei.tracking_id = ? AND ei.event_id = ?
                        ");
                        $dispatch_stmt->execute([$tracking_id, $event_id]);
                        $dispatch_record = $dispatch_stmt->fetch();
                        
                        if (!$dispatch_record) {
                            $error_message = 'Invalid dispatch record.';
                            $return_success = false;
                            break;
                        }
                        
                        // Validate return quantities
                        $total_accounted = $quantity_returned + $quantity_broken + $quantity_missing;
                        $already_processed = $dispatch_record['quantity_returned'] + 
                                           $dispatch_record['quantity_broken'] + 
                                           $dispatch_record['quantity_missing'];
                        $remaining_to_process = $dispatch_record['quantity_sent'] - $already_processed;
                        
                        if ($total_accounted > $remaining_to_process) {
                            $error_message = "Cannot process more items than remaining for {$dispatch_record['item_name']}. Remaining: {$remaining_to_process}";
                            $return_success = false;
                            break;
                        }
                        
                        if ($total_accounted > 0) {
                            // Calculate costs for broken and missing items
                            $broken_cost = $quantity_broken * $dispatch_record['per_item_price'];
                            $missing_cost = $quantity_missing * $dispatch_record['per_item_price'];
                            
                            // Update event_inventory record
                            $update_stmt = $conn->prepare("
                                UPDATE event_inventory 
                                SET quantity_returned = quantity_returned + ?, 
                                    quantity_broken = quantity_broken + ?, 
                                    quantity_missing = quantity_missing + ?,
                                    total_broken_cost = total_broken_cost + ?,
                                    total_missing_cost = total_missing_cost + ?
                                WHERE tracking_id = ?
                            ");
                            $update_stmt->execute([
                                $quantity_returned, $quantity_broken, $quantity_missing,
                                $broken_cost, $missing_cost, $tracking_id
                            ]);
                            
                            // Update inventory stock (add back returned items only)
                            if ($quantity_returned > 0) {
                                $inventory_update_stmt = $conn->prepare("
                                    UPDATE inventory_items 
                                    SET total_quantity = total_quantity + ? 
                                    WHERE item_id = ?
                                ");
                                $inventory_update_stmt->execute([$quantity_returned, $dispatch_record['item_id']]);
                            }
                            
                            $processed_items[] = [
                                'name' => $dispatch_record['item_name'],
                                'returned' => $quantity_returned,
                                'broken' => $quantity_broken,
                                'missing' => $quantity_missing
                            ];
                        }
                    }
                    
                    if ($return_success) {
                        // Update event totals
                        updateEventTotals($conn, $event_id);
                        
                        // Commit transaction
                        $conn->commit();
                        
                        // Create success message
                        $item_summaries = array_map(function($item) {
                            $parts = [];
                            if ($item['returned'] > 0) $parts[] = "Returned: {$item['returned']}";
                            if ($item['broken'] > 0) $parts[] = "Broken: {$item['broken']}";
                            if ($item['missing'] > 0) $parts[] = "Missing: {$item['missing']}";
                            return $item['name'] . ' (' . implode(', ', $parts) . ')';
                        }, $processed_items);
                        
                        $success_message = 'Items processed successfully: ' . implode('; ', $item_summaries);
                    } else {
                        // Rollback transaction
                        $conn->rollback();
                    }
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $conn->rollback();
                    error_log("Item return error: " . $e->getMessage());
                    $error_message = 'Failed to process returns. Please try again.';
                }
            }
        }
    }
}

// Handle dispatch form display
if (isset($_GET['dispatch']) && is_numeric($_GET['dispatch'])) {
    try {
        $event_stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ? LIMIT 1");
        $event_stmt->execute([(int)$_GET['dispatch']]);
        $current_event = $event_stmt->fetch();
        
        if ($current_event) {
            $show_dispatch_form = true;
        } else {
            $error_message = 'Event not found.';
        }
    } catch (Exception $e) {
        error_log("Event fetch error: " . $e->getMessage());
        $error_message = 'Failed to load event for dispatch.';
    }
}

// Handle return form display
if (isset($_GET['return']) && is_numeric($_GET['return'])) {
    try {
        $event_stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ? LIMIT 1");
        $event_stmt->execute([(int)$_GET['return']]);
        $current_event = $event_stmt->fetch();
        
        if ($current_event) {
            $show_return_form = true;
            
            // Get dispatched items for this event
            $dispatched_stmt = $conn->prepare("
                SELECT ei.*, ii.item_name, ii.category 
                FROM event_inventory ei 
                JOIN inventory_items ii ON ei.item_id = ii.item_id 
                WHERE ei.event_id = ? 
                ORDER BY ii.item_name
            ");
            $dispatched_stmt->execute([$current_event['event_id']]);
            $dispatched_items = $dispatched_stmt->fetchAll();
        } else {
            $error_message = 'Event not found.';
        }
    } catch (Exception $e) {
        error_log("Event fetch for return error: " . $e->getMessage());
        $error_message = 'Failed to load event for returns.';
    }
}

// Fetch all events
try {
    $events_stmt = $conn->prepare("
        SELECT event_id, event_name, client_name, client_phone, event_date, 
               expected_return_date, location, event_amount, event_status, created_at 
        FROM events 
        ORDER BY created_at DESC
    ");
    $events_stmt->execute();
    $events = $events_stmt->fetchAll();
} catch (Exception $e) {
    error_log("Events fetch error: " . $e->getMessage());
    $events = [];
    $error_message = 'Failed to load events.';
}

// Fetch available inventory items for dispatch
$inventory_items = [];
if ($show_dispatch_form) {
    try {
        $inventory_stmt = $conn->prepare("
            SELECT item_id, item_name, category, total_quantity, per_item_price, condition_status 
            FROM inventory_items 
            WHERE total_quantity > 0 AND condition_status = 'Good'
            ORDER BY item_name
        ");
        $inventory_stmt->execute();
        $inventory_items = $inventory_stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Inventory fetch error: " . $e->getMessage());
        $inventory_items = [];
    }
}

// Close database connection
$db->closeConnection();

// Set page title
$page_title = 'Events Management - AH Catering';

// Clean any output buffer and include header
ob_clean();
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
        
        <?php if (!$show_dispatch_form && !$show_return_form): ?>
        <!-- Create Event Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-plus-circle me-2"></i>Create New Event
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="create_event">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="event_name" class="form-label">
                                <i class="bi bi-calendar-event me-1"></i>Event Name
                            </label>
                            <input type="text" class="form-control" id="event_name" name="event_name" 
                                   required maxlength="150">
                        </div>
                        
                        <div class="col-md-6">
                            <label for="client_name" class="form-label">
                                <i class="bi bi-person me-1"></i>Client Name
                            </label>
                            <input type="text" class="form-control" id="client_name" name="client_name" 
                                   required maxlength="100">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="client_phone" class="form-label">
                                <i class="bi bi-telephone me-1"></i>Client Phone
                            </label>
                            <input type="tel" class="form-control" id="client_phone" name="client_phone" 
                                   required maxlength="20">
                        </div>
                        
                        <div class="col-md-4">
                            <label for="event_date" class="form-label">
                                <i class="bi bi-calendar me-1"></i>Event Date
                            </label>
                            <input type="date" class="form-control" id="event_date" name="event_date" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="expected_return_date" class="form-label">
                                <i class="bi bi-calendar-check me-1"></i>Expected Return Date
                            </label>
                            <input type="date" class="form-control" id="expected_return_date" name="expected_return_date" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label for="location" class="form-label">
                                <i class="bi bi-geo-alt me-1"></i>Location
                            </label>
                            <textarea class="form-control" id="location" name="location" rows="2" required></textarea>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="event_amount" class="form-label">
                                <i class="bi bi-cash me-1"></i>Event Amount (PKR)
                            </label>
                            <input type="number" class="form-control" id="event_amount" name="event_amount" 
                                   min="0" step="0.01" required>
                        </div>
                    </div>
                    
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Create Event
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($show_dispatch_form && $current_event): ?>
        <!-- Dispatch Items Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-truck me-2"></i>Dispatch Items to Event: <?php echo htmlspecialchars($current_event['event_name']); ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Client:</strong> <?php echo htmlspecialchars($current_event['client_name']); ?><br>
                        <strong>Phone:</strong> <?php echo htmlspecialchars($current_event['client_phone']); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Event Date:</strong> <?php echo date('M j, Y', strtotime($current_event['event_date'])); ?><br>
                        <strong>Return Date:</strong> <?php echo date('M j, Y', strtotime($current_event['expected_return_date'])); ?>
                    </div>
                </div>
                
                <?php if (empty($inventory_items)): ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        No inventory items available for dispatch. Please add inventory items first.
                    </div>
                    <a href="inventory.php" class="btn btn-primary">
                        <i class="bi bi-boxes me-1"></i>Manage Inventory
                    </a>
                <?php else: ?>
                    <form method="POST" action="" id="dispatchForm">
                        <input type="hidden" name="action" value="dispatch_items">
                        <input type="hidden" name="event_id" value="<?php echo $current_event['event_id']; ?>">
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Select</th>
                                        <th><i class="bi bi-tag me-1"></i>Item Name</th>
                                        <th><i class="bi bi-collection me-1"></i>Category</th>
                                        <th class="text-center"><i class="bi bi-123 me-1"></i>Available</th>
                                        <th class="text-end"><i class="bi bi-cash me-1"></i>Price (PKR)</th>
                                        <th class="text-center"><i class="bi bi-truck me-1"></i>Quantity to Send</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($inventory_items as $item): ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" class="form-check-input item-checkbox" 
                                                       onchange="toggleQuantityInput(this, <?php echo $item['item_id']; ?>)">
                                            </td>
                                            <td class="fw-semibold">
                                                <?php echo htmlspecialchars($item['item_name']); ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($item['category']); ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-secondary">
                                                    <?php echo number_format($item['total_quantity']); ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <?php echo formatCurrency($item['per_item_price']); ?>
                                            </td>
                                            <td class="text-center">
                                                <input type="number" class="form-control form-control-sm quantity-input" 
                                                       name="items[<?php echo $item['item_id']; ?>][quantity_sent]" 
                                                       min="1" max="<?php echo $item['total_quantity']; ?>" 
                                                       style="width: 100px; display: none;" disabled>
                                                <input type="hidden" name="items[<?php echo $item['item_id']; ?>][item_id]" 
                                                       value="<?php echo $item['item_id']; ?>">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-truck me-1"></i>Dispatch Selected Items
                            </button>
                            <a href="events.php" class="btn btn-secondary">
                                <i class="bi bi-x-lg me-1"></i>Cancel
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($show_return_form && $current_event): ?>
        <!-- Return Items Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-arrow-return-left me-2"></i>Process Returns for Event: <?php echo htmlspecialchars($current_event['event_name']); ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Client:</strong> <?php echo htmlspecialchars($current_event['client_name']); ?><br>
                        <strong>Phone:</strong> <?php echo htmlspecialchars($current_event['client_phone']); ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Event Date:</strong> <?php echo date('M j, Y', strtotime($current_event['event_date'])); ?><br>
                        <strong>Return Date:</strong> <?php echo date('M j, Y', strtotime($current_event['expected_return_date'])); ?>
                    </div>
                </div>
                
                <?php if (empty($dispatched_items)): ?>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        No items have been dispatched for this event yet.
                    </div>
                    <a href="events.php?dispatch=<?php echo $current_event['event_id']; ?>" class="btn btn-primary">
                        <i class="bi bi-truck me-1"></i>Dispatch Items
                    </a>
                <?php else: ?>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="return_items">
                        <input type="hidden" name="event_id" value="<?php echo $current_event['event_id']; ?>">
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th><i class="bi bi-tag me-1"></i>Item Name</th>
                                        <th class="text-center"><i class="bi bi-truck me-1"></i>Sent</th>
                                        <th class="text-center"><i class="bi bi-check-circle me-1"></i>Already Returned</th>
                                        <th class="text-center"><i class="bi bi-x-circle me-1"></i>Already Broken</th>
                                        <th class="text-center"><i class="bi bi-question-circle me-1"></i>Already Missing</th>
                                        <th class="text-center"><i class="bi bi-arrow-return-left me-1"></i>Return Now</th>
                                        <th class="text-center"><i class="bi bi-exclamation-triangle me-1"></i>Broken Now</th>
                                        <th class="text-center"><i class="bi bi-search me-1"></i>Missing Now</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dispatched_items as $item): ?>
                                        <?php 
                                        $remaining = $item['quantity_sent'] - $item['quantity_returned'] - $item['quantity_broken'] - $item['quantity_missing'];
                                        ?>
                                        <tr <?php echo $remaining <= 0 ? 'class="table-success"' : ''; ?>>
                                            <td class="fw-semibold">
                                                <?php echo htmlspecialchars($item['item_name']); ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($item['category']); ?></small>
                                                <?php if ($remaining > 0): ?>
                                                    <br><small class="text-warning"><strong>Remaining: <?php echo $remaining; ?></strong></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary"><?php echo $item['quantity_sent']; ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-success"><?php echo $item['quantity_returned']; ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-danger"><?php echo $item['quantity_broken']; ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-warning"><?php echo $item['quantity_missing']; ?></span>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($remaining > 0): ?>
                                                    <input type="number" class="form-control form-control-sm return-input" 
                                                           name="returns[<?php echo $item['tracking_id']; ?>][quantity_returned]" 
                                                           min="0" max="<?php echo $remaining; ?>" 
                                                           data-remaining="<?php echo $remaining; ?>"
                                                           data-tracking-id="<?php echo $item['tracking_id']; ?>"
                                                           style="width: 80px;" placeholder="0"
                                                           onchange="validateReturnQuantities(<?php echo $item['tracking_id']; ?>, <?php echo $remaining; ?>)">
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($remaining > 0): ?>
                                                    <input type="number" class="form-control form-control-sm broken-input" 
                                                           name="returns[<?php echo $item['tracking_id']; ?>][quantity_broken]" 
                                                           min="0" max="<?php echo $remaining; ?>" 
                                                           data-remaining="<?php echo $remaining; ?>"
                                                           data-tracking-id="<?php echo $item['tracking_id']; ?>"
                                                           style="width: 80px;" placeholder="0"
                                                           onchange="validateReturnQuantities(<?php echo $item['tracking_id']; ?>, <?php echo $remaining; ?>)">
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($remaining > 0): ?>
                                                    <input type="number" class="form-control form-control-sm missing-input" 
                                                           name="returns[<?php echo $item['tracking_id']; ?>][quantity_missing]" 
                                                           min="0" max="<?php echo $remaining; ?>" 
                                                           data-remaining="<?php echo $remaining; ?>"
                                                           data-tracking-id="<?php echo $item['tracking_id']; ?>"
                                                           style="width: 80px;" placeholder="0"
                                                           onchange="validateReturnQuantities(<?php echo $item['tracking_id']; ?>, <?php echo $remaining; ?>)">
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php if ($remaining <= 0): ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-success">
                                                    <small><i class="bi bi-check-circle me-1"></i>All items accounted for</small>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Instructions:</strong>
                            <ul class="mb-2 mt-2">
                                <li><strong>Return Now:</strong> Items returned in good condition (will be added back to inventory)</li>
                                <li><strong>Broken Now:</strong> Items returned damaged (will not be added back to inventory, cost will be calculated)</li>
                                <li><strong>Missing Now:</strong> Items not returned (cost will be calculated for billing)</li>
                            </ul>
                            <div class="alert alert-warning mb-0">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <strong>Important:</strong> The total of Return + Broken + Missing cannot exceed the remaining quantity for each item.
                            </div>
                        </div>
                        
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check-lg me-1"></i>Process Returns
                            </button>
                            <a href="events.php" class="btn btn-secondary">
                                <i class="bi bi-x-lg me-1"></i>Cancel
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Events List -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-list-ul me-2"></i>
                    Events (<?php echo count($events); ?> events)
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($events)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-calendar-x display-1 text-muted"></i>
                        <p class="mt-3 text-muted">No events found. Create your first event using the form above.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th><i class="bi bi-calendar-event me-1"></i>Event Name</th>
                                    <th><i class="bi bi-person me-1"></i>Client</th>
                                    <th class="text-center"><i class="bi bi-calendar me-1"></i>Event Date</th>
                                    <th class="text-center"><i class="bi bi-calendar-check me-1"></i>Return Date</th>
                                    <th class="text-end"><i class="bi bi-currency-dollar me-1"></i>Amount</th>
                                    <th class="text-center"><i class="bi bi-info-circle me-1"></i>Status</th>
                                    <th class="text-center"><i class="bi bi-gear me-1"></i>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($events as $event): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <?php echo htmlspecialchars($event['event_name']); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($event['client_name']); ?><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($event['client_phone']); ?></small>
                                        </td>
                                        <td class="text-center">
                                            <?php echo date('M j, Y', strtotime($event['event_date'])); ?>
                                        </td>
                                        <td class="text-center">
                                            <?php echo date('M j, Y', strtotime($event['expected_return_date'])); ?>
                                        </td>
                                        <td class="text-end">
                                            <?php echo formatCurrency($event['event_amount']); ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-<?php 
                                                echo $event['event_status'] === 'Planned' ? 'primary' : 
                                                    ($event['event_status'] === 'Active' ? 'warning' : 
                                                    ($event['event_status'] === 'Completed' ? 'success' : 'danger')); 
                                            ?>">
                                                <?php echo htmlspecialchars($event['event_status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <a href="events.php?dispatch=<?php echo $event['event_id']; ?>" 
                                                   class="btn btn-outline-primary btn-sm">
                                                    <i class="bi bi-truck me-1"></i>Dispatch
                                                </a>
                                                <a href="events.php?return=<?php echo $event['event_id']; ?>" 
                                                   class="btn btn-outline-success btn-sm">
                                                    <i class="bi bi-arrow-return-left me-1"></i>Returns
                                                </a>
                                                <a href="billing.php?event_id=<?php echo $event['event_id']; ?>" 
                                                   class="btn btn-outline-info btn-sm">
                                                    <i class="bi bi-receipt me-1"></i>Invoice
                                                </a>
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
    </div>
    
    <script>
        function toggleQuantityInput(checkbox, itemId) {
            const quantityInput = checkbox.closest("tr").querySelector(".quantity-input");
            if (checkbox.checked) {
                quantityInput.style.display = "block";
                quantityInput.disabled = false;
                quantityInput.required = true;
            } else {
                quantityInput.style.display = "none";
                quantityInput.disabled = true;
                quantityInput.required = false;
                quantityInput.value = "";
            }
        }

        function validateReturnQuantities(trackingId, maxRemaining) {
            // Get all inputs for this tracking ID
            const returnInput = document.querySelector(`input[name="returns[${trackingId}][quantity_returned]"]`);
            const brokenInput = document.querySelector(`input[name="returns[${trackingId}][quantity_broken]"]`);
            const missingInput = document.querySelector(`input[name="returns[${trackingId}][quantity_missing]"]`);
            
            if (!returnInput || !brokenInput || !missingInput) return;
            
            // Get current values
            const returnQty = parseInt(returnInput.value) || 0;
            const brokenQty = parseInt(brokenInput.value) || 0;
            const missingQty = parseInt(missingInput.value) || 0;
            
            const totalQty = returnQty + brokenQty + missingQty;
            
            // Remove previous error styling
            [returnInput, brokenInput, missingInput].forEach(input => {
                input.classList.remove('is-invalid');
                input.style.borderColor = '';
            });
            
            // Check if total exceeds remaining
            if (totalQty > maxRemaining) {
                // Add error styling
                [returnInput, brokenInput, missingInput].forEach(input => {
                    if (parseInt(input.value) > 0) {
                        input.classList.add('is-invalid');
                        input.style.borderColor = '#dc3545';
                    }
                });
                
                // Show error message
                showValidationError(`Total quantity (${totalQty}) cannot exceed remaining items (${maxRemaining})`);
                return false;
            } else {
                // Clear any error messages
                clearValidationError();
                return true;
            }
        }
        
        function showValidationError(message) {
            // Remove existing error
            clearValidationError();
            
            // Create error alert
            const errorDiv = document.createElement('div');
            errorDiv.id = 'validation-error';
            errorDiv.className = 'alert alert-danger mt-3';
            errorDiv.innerHTML = `<i class="bi bi-exclamation-triangle me-2"></i>${message}`;
            
            // Insert before the submit button
            const submitButton = document.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.parentNode.insertBefore(errorDiv, submitButton);
            }
        }
        
        function clearValidationError() {
            const existingError = document.getElementById('validation-error');
            if (existingError) {
                existingError.remove();
            }
        }
        
        // Validate form before submission
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form[method="POST"]');
            if (form) {
                form.addEventListener('submit', function(e) {
                    let isValid = true;
                    
                    // Get all tracking IDs
                    const trackingIds = [];
                    document.querySelectorAll('input[data-tracking-id]').forEach(input => {
                        const trackingId = input.getAttribute('data-tracking-id');
                        if (!trackingIds.includes(trackingId)) {
                            trackingIds.push(trackingId);
                        }
                    });
                    
                    // Validate each tracking ID
                    trackingIds.forEach(trackingId => {
                        const remainingInput = document.querySelector(`input[data-tracking-id="${trackingId}"]`);
                        if (remainingInput) {
                            const maxRemaining = parseInt(remainingInput.getAttribute('data-remaining'));
                            if (!validateReturnQuantities(trackingId, maxRemaining)) {
                                isValid = false;
                            }
                        }
                    });
                    
                    if (!isValid) {
                        e.preventDefault();
                        return false;
                    }
                });
            }
        });
    </script>
    
<?php include 'includes/footer.php'; ?>
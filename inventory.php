<?php
/**
 * AH CATERING - Inventory Management
 * Complete inventory management system for warehouse items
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
$edit_item = null;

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
        
        if ($action === 'add') {
            // Add new inventory item
            $item_name = sanitizeInput($_POST['item_name'] ?? '');
            $category = sanitizeInput($_POST['category'] ?? '');
            $total_quantity = (int)($_POST['total_quantity'] ?? 0);
            $per_item_price = (float)($_POST['per_item_price'] ?? 0);
            $condition_status = sanitizeInput($_POST['condition_status'] ?? 'Good');
            
            // Validate input
            if (empty($item_name) || empty($category) || $total_quantity < 0 || $per_item_price < 0) {
                $error_message = 'Please fill all fields with valid values.';
            } else {
                try {
                    // Check for duplicate item name
                    $check_stmt = $conn->prepare("SELECT item_id FROM inventory_items WHERE item_name = ? LIMIT 1");
                    $check_stmt->execute([$item_name]);
                    
                    if ($check_stmt->fetch()) {
                        $error_message = 'Item name already exists. Please use a different name.';
                    } else {
                        // Insert new item
                        $insert_stmt = $conn->prepare("
                            INSERT INTO inventory_items (item_name, category, total_quantity, per_item_price, condition_status) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $insert_stmt->execute([$item_name, $category, $total_quantity, $per_item_price, $condition_status]);
                        
                        $success_message = 'Inventory item added successfully.';
                    }
                } catch (Exception $e) {
                    error_log("Inventory add error: " . $e->getMessage());
                    $error_message = 'Failed to add item. Please try again.';
                }
            }
        } elseif ($action === 'edit') {
            // Edit existing inventory item
            $item_id = (int)($_POST['item_id'] ?? 0);
            $item_name = sanitizeInput($_POST['item_name'] ?? '');
            $category = sanitizeInput($_POST['category'] ?? '');
            $total_quantity = (int)($_POST['total_quantity'] ?? 0);
            $per_item_price = (float)($_POST['per_item_price'] ?? 0);
            $condition_status = sanitizeInput($_POST['condition_status'] ?? 'Good');
            
            // Validate input
            if ($item_id <= 0 || empty($item_name) || empty($category) || $total_quantity < 0 || $per_item_price < 0) {
                $error_message = 'Please fill all fields with valid values.';
            } else {
                try {
                    // Check for duplicate item name (excluding current item)
                    $check_stmt = $conn->prepare("SELECT item_id FROM inventory_items WHERE item_name = ? AND item_id != ? LIMIT 1");
                    $check_stmt->execute([$item_name, $item_id]);
                    
                    if ($check_stmt->fetch()) {
                        $error_message = 'Item name already exists. Please use a different name.';
                    } else {
                        // Update item
                        $update_stmt = $conn->prepare("
                            UPDATE inventory_items 
                            SET item_name = ?, category = ?, total_quantity = ?, per_item_price = ?, condition_status = ?
                            WHERE item_id = ?
                        ");
                        $update_stmt->execute([$item_name, $category, $total_quantity, $per_item_price, $condition_status, $item_id]);
                        
                        $success_message = 'Inventory item updated successfully.';
                    }
                } catch (Exception $e) {
                    error_log("Inventory edit error: " . $e->getMessage());
                    $error_message = 'Failed to update item. Please try again.';
                }
            }
        }
    }
}

// Handle edit request
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    try {
        $edit_stmt = $conn->prepare("SELECT * FROM inventory_items WHERE item_id = ? LIMIT 1");
        $edit_stmt->execute([(int)$_GET['edit']]);
        $edit_item = $edit_stmt->fetch();
        
        if (!$edit_item) {
            $error_message = 'Item not found.';
        }
    } catch (Exception $e) {
        error_log("Inventory edit fetch error: " . $e->getMessage());
        $error_message = 'Failed to load item for editing.';
    }
}

// Fetch all inventory items
try {
    $items_stmt = $conn->prepare("
        SELECT item_id, item_name, category, total_quantity, per_item_price, condition_status, created_at 
        FROM inventory_items 
        ORDER BY created_at DESC
    ");
    $items_stmt->execute();
    $inventory_items = $items_stmt->fetchAll();
} catch (Exception $e) {
    error_log("Inventory fetch error: " . $e->getMessage());
    $inventory_items = [];
    $error_message = 'Failed to load inventory items.';
}

// Close database connection
$db->closeConnection();

// Set page title
$page_title = 'Inventory Management - AH Catering';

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
        
        <!-- Add/Edit Item Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-<?php echo $edit_item ? 'pencil-square' : 'plus-circle'; ?> me-2"></i>
                    <?php echo $edit_item ? 'Edit Inventory Item' : 'Add New Inventory Item'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="<?php echo $edit_item ? 'edit' : 'add'; ?>">
                    <?php if ($edit_item): ?>
                        <input type="hidden" name="item_id" value="<?php echo $edit_item['item_id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="item_name" class="form-label">
                                <i class="bi bi-tag me-1"></i>Item Name
                            </label>
                            <input type="text" class="form-control" id="item_name" name="item_name" 
                                   value="<?php echo $edit_item ? htmlspecialchars($edit_item['item_name']) : ''; ?>" 
                                   required maxlength="100">
                        </div>
                        
                        <div class="col-md-6">
                            <label for="category" class="form-label">
                                <i class="bi bi-collection me-1"></i>Category
                            </label>
                            <input type="text" class="form-control" id="category" name="category" 
                                   value="<?php echo $edit_item ? htmlspecialchars($edit_item['category']) : ''; ?>" 
                                   required maxlength="50">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="total_quantity" class="form-label">
                                <i class="bi bi-123 me-1"></i>Total Quantity
                            </label>
                            <input type="number" class="form-control" id="total_quantity" name="total_quantity" 
                                   value="<?php echo $edit_item ? $edit_item['total_quantity'] : '0'; ?>" 
                                   min="0" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="per_item_price" class="form-label">
                                <i class="bi bi-cash me-1"></i>Price per Item (PKR)
                            </label>
                            <input type="number" class="form-control" id="per_item_price" name="per_item_price" 
                                   value="<?php echo $edit_item ? $edit_item['per_item_price'] : '0.00'; ?>" 
                                   min="0" step="0.01" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="condition_status" class="form-label">
                                <i class="bi bi-shield-check me-1"></i>Condition
                            </label>
                            <select class="form-select" id="condition_status" name="condition_status" required>
                                <option value="Good" <?php echo ($edit_item && $edit_item['condition_status'] === 'Good') ? 'selected' : ''; ?>>Good</option>
                                <option value="Damaged" <?php echo ($edit_item && $edit_item['condition_status'] === 'Damaged') ? 'selected' : ''; ?>>Damaged</option>
                            </select>
                        </div>
                    </div>
                    
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-<?php echo $edit_item ? 'check-lg' : 'plus-lg'; ?> me-1"></i>
                            <?php echo $edit_item ? 'Update Item' : 'Add Item'; ?>
                        </button>
                        <?php if ($edit_item): ?>
                            <a href="inventory.php" class="btn btn-secondary">
                                <i class="bi bi-x-lg me-1"></i>Cancel
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Inventory Items List -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-list-ul me-2"></i>
                    Inventory Items (<?php echo count($inventory_items); ?> items)
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($inventory_items)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox display-1 text-muted"></i>
                        <p class="mt-3 text-muted">No inventory items found. Add your first item using the form above.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th><i class="bi bi-tag me-1"></i>Item Name</th>
                                    <th><i class="bi bi-collection me-1"></i>Category</th>
                                    <th class="text-center"><i class="bi bi-123 me-1"></i>Quantity</th>
                                    <th class="text-end"><i class="bi bi-cash me-1"></i>Price (PKR)</th>
                                    <th class="text-center"><i class="bi bi-shield-check me-1"></i>Condition</th>
                                    <th class="text-center"><i class="bi bi-calendar me-1"></i>Added</th>
                                    <th class="text-center"><i class="bi bi-gear me-1"></i>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($inventory_items as $item): ?>
                                    <tr>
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
                                            <span class="badge bg-<?php echo $item['condition_status'] === 'Good' ? 'success' : 'danger'; ?>">
                                                <i class="bi bi-<?php echo $item['condition_status'] === 'Good' ? 'check-circle' : 'exclamation-triangle'; ?> me-1"></i>
                                                <?php echo htmlspecialchars($item['condition_status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <small class="text-muted">
                                                <?php echo date('M j, Y', strtotime($item['created_at'])); ?>
                                            </small>
                                        </td>
                                        <td class="text-center">
                                            <a href="inventory.php?edit=<?php echo $item['item_id']; ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-pencil me-1"></i>Edit
                                            </a>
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
    
<?php include 'includes/footer.php'; ?>
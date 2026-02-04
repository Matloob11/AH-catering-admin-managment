<?php
/**
 * AH CATERING - Quotations Management
 * View, edit, and manage all generated quotations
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

// Get database connection
$db = new Database();
$conn = $db->getConnection();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error_message = 'Invalid request. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_status') {
            $quotation_id = (int)($_POST['quotation_id'] ?? 0);
            $new_status = sanitizeInput($_POST['quotation_status'] ?? '');
            
            if ($quotation_id > 0 && in_array($new_status, ['Draft', 'Sent', 'Approved', 'Cancelled'])) {
                try {
                    $update_stmt = $conn->prepare("
                        UPDATE quotations 
                        SET quotation_status = ?, updated_at = NOW() 
                        WHERE quotation_id = ?
                    ");
                    $update_stmt->execute([$new_status, $quotation_id]);
                    $success_message = 'Quotation status updated successfully!';
                } catch (Exception $e) {
                    error_log("Status update error: " . $e->getMessage());
                    $error_message = 'Failed to update status.';
                }
            }
        }
    }
}

// Fetch all quotations
try {
    $quotations_stmt = $conn->prepare("
        SELECT 
            quotation_id, quote_number, event_name, client_name, client_phone,
            event_date, total_amount, advance_paid, remaining_amount,
            payment_status, quotation_status, created_at, updated_at
        FROM quotations 
        ORDER BY created_at DESC
    ");
    $quotations_stmt->execute();
    $quotations = $quotations_stmt->fetchAll();
} catch (Exception $e) {
    error_log("Quotations fetch error: " . $e->getMessage());
    $quotations = [];
    $error_message = 'Failed to load quotations.';
}

// Close database connection
$db->closeConnection();

// Set page title
$page_title = 'Quotations Management - AH Catering';

// Clean any errors from output
cleanAllErrors();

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

    <!-- Quotations List -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">
                <i class="bi bi-file-earmark-text me-2"></i>
                All Quotations (<?php echo count($quotations); ?> total)
            </h5>
            <a href="event_generator.php" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>New Quotation
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($quotations)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-file-earmark-x display-1 text-muted"></i>
                    <p class="mt-3 text-muted">No quotations found.</p>
                    <a href="event_generator.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Create First Quotation
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Quote #</th>
                                <th>Event Details</th>
                                <th>Client</th>
                                <th class="text-center">Event Date</th>
                                <th class="text-end">Amount</th>
                                <th class="text-center">Payment</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quotations as $quote): ?>
                                <tr>
                                    <td class="fw-semibold">
                                        <?php echo htmlspecialchars($quote['quote_number']); ?>
                                        <br><small class="text-muted">
                                            <?php echo date('M j, Y', strtotime($quote['created_at'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($quote['event_name']); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($quote['client_name']); ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($quote['client_phone']); ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?php echo date('M j, Y', strtotime($quote['event_date'])); ?>
                                    </td>
                                    <td class="text-end">
                                        <strong><?php echo formatCurrency($quote['total_amount']); ?></strong>
                                        <?php if ($quote['advance_paid'] > 0): ?>
                                            <br><small class="text-success">
                                                Advance: <?php echo formatCurrency($quote['advance_paid']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?php 
                                            echo $quote['payment_status'] === 'Paid' ? 'success' : 
                                                ($quote['payment_status'] === 'Partial' ? 'warning' : 'danger'); 
                                        ?>">
                                            <?php echo $quote['payment_status']; ?>
                                        </span>
                                        <?php if ($quote['remaining_amount'] > 0): ?>
                                            <br><small class="text-muted">
                                                Remaining: <?php echo formatCurrency($quote['remaining_amount']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="quotation_id" value="<?php echo $quote['quotation_id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <select name="quotation_status" class="form-select form-select-sm" 
                                                    onchange="this.form.submit()" style="width: 100px;">
                                                <option value="Draft" <?php echo $quote['quotation_status'] === 'Draft' ? 'selected' : ''; ?>>Draft</option>
                                                <option value="Sent" <?php echo $quote['quotation_status'] === 'Sent' ? 'selected' : ''; ?>>Sent</option>
                                                <option value="Approved" <?php echo $quote['quotation_status'] === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="Cancelled" <?php echo $quote['quotation_status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group" role="group">
                                            <a href="view_quotation.php?id=<?php echo $quote['quotation_id']; ?>" 
                                               class="btn btn-outline-primary btn-sm" title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="edit_quotation.php?id=<?php echo $quote['quotation_id']; ?>" 
                                               class="btn btn-outline-secondary btn-sm" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="pdf_download_unified.php?type=quotation&id=<?php echo $quote['quotation_id']; ?>" 
                                               class="btn btn-outline-success btn-sm" title="Download Enhanced PDF">
                                                <i class="bi bi-download"></i>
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

<?php include 'includes/footer.php'; ?>
<?php
/**
 * AH CATERING - Reporting System
 * Complete reporting and analytics for events, inventory, and billing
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
require_once 'includes/report_functions.php';

// Require login to access this page
requireLogin();

// Initialize variables
$success_message = '';
$error_message = '';
$active_report = 'daily_events';
$report_data = [];
$date_from = date('Y-m-01'); // First day of current month
$date_to = date('Y-m-d'); // Today
$selected_month = date('Y-m'); // Current month

// Get database connection
try {
    $db = new Database();
    $conn = $db->getConnection();
} catch (Exception $e) {
    error_log("Database connection error: " . $e->getMessage());
    $error_message = 'Database connection failed. Please try again later.';
    $conn = null;
}

// Handle form submissions and report selection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error_message = 'Invalid request. Please try again.';
    } else {
        $active_report = sanitizeInput($_POST['report_type'] ?? 'daily_events');
        
        // Handle date filters
        if (isset($_POST['date_from']) && !empty($_POST['date_from'])) {
            $date_from = sanitizeInput($_POST['date_from']);
        }
        if (isset($_POST['date_to']) && !empty($_POST['date_to'])) {
            $date_to = sanitizeInput($_POST['date_to']);
        }
        if (isset($_POST['selected_month']) && !empty($_POST['selected_month'])) {
            $selected_month = sanitizeInput($_POST['selected_month']);
        }
    }
} else {
    // Handle GET parameters for direct report access
    if (isset($_GET['report'])) {
        $active_report = sanitizeInput($_GET['report']);
    }
    if (isset($_GET['from'])) {
        $date_from = sanitizeInput($_GET['from']);
    }
    if (isset($_GET['to'])) {
        $date_to = sanitizeInput($_GET['to']);
    }
    if (isset($_GET['month'])) {
        $selected_month = sanitizeInput($_GET['month']);
    }
}

// Generate report data based on active report
$report_data = [];
if ($conn) {
    try {
        switch ($active_report) {
            case 'daily_events':
                $report_data = generateDailyEventsReport($conn, $date_from, $date_to);
                break;
            case 'monthly_inventory_loss':
                $report_data = generateMonthlyInventoryLossReport($conn, $selected_month);
                break;
            case 'broken_items_history':
                $report_data = generateBrokenItemsHistoryReport($conn, $date_from, $date_to);
                break;
            case 'pending_returns':
                $report_data = generatePendingReturnsReport($conn);
                break;
            default:
                $report_data = generateDailyEventsReport($conn, $date_from, $date_to);
                break;
        }
    } catch (Exception $e) {
        error_log("Report generation error: " . $e->getMessage());
        $error_message = 'Failed to generate report. Please try again.';
        $report_data = [];
    }
}

// Close database connection
if ($db) {
    $db->closeConnection();
}

// Set page title
$page_title = 'Reports - AH Catering Management';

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
        
        <!-- Report Selection and Filters -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-funnel me-2"></i>Report Selection & Filters
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="report_type" class="form-label">
                                <i class="bi bi-graph-up me-1"></i>Report Type
                            </label>
                            <select class="form-select" id="report_type" name="report_type" onchange="toggleFilters()">
                                <option value="daily_events" <?php echo $active_report === 'daily_events' ? 'selected' : ''; ?>>Daily Events Report</option>
                                <option value="monthly_inventory_loss" <?php echo $active_report === 'monthly_inventory_loss' ? 'selected' : ''; ?>>Monthly Inventory Loss</option>
                                <option value="broken_items_history" <?php echo $active_report === 'broken_items_history' ? 'selected' : ''; ?>>Broken Items History</option>
                                <option value="pending_returns" <?php echo $active_report === 'pending_returns' ? 'selected' : ''; ?>>Pending Returns</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3" id="date_range_filter">
                            <label for="date_from" class="form-label">
                                <i class="bi bi-calendar me-1"></i>From Date
                            </label>
                            <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        
                        <div class="col-md-3" id="date_to_filter">
                            <label for="date_to" class="form-label">
                                <i class="bi bi-calendar-check me-1"></i>To Date
                            </label>
                            <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        
                        <div class="col-md-3" id="month_filter" style="display: none;">
                            <label for="selected_month" class="form-label">
                                <i class="bi bi-calendar-month me-1"></i>Month
                            </label>
                            <input type="month" class="form-control" id="selected_month" name="selected_month" value="<?php echo htmlspecialchars($selected_month); ?>">
                        </div>
                        
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search me-1"></i>Generate Report
                            </button>
                        </div>
                    </div>
                    
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                </form>
            </div>
        </div>
        
        <!-- Report Content -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="bi bi-file-earmark-text me-2"></i>
                    <?php echo getReportTitle($active_report); ?>
                </h5>
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-printer me-1"></i>Print Report
                </button>
            </div>
            <div class="card-body">
                <?php if (empty($report_data)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-file-earmark-x display-1 text-muted"></i>
                        <p class="mt-3 text-muted">No data found for the selected criteria.</p>
                    </div>
                <?php else: ?>
                    <?php renderReportContent($active_report, $report_data, $date_from, $date_to, $selected_month); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function toggleFilters() {
            const reportType = document.getElementById('report_type').value;
            const dateRangeFilter = document.getElementById('date_range_filter');
            const dateToFilter = document.getElementById('date_to_filter');
            const monthFilter = document.getElementById('month_filter');
            
            // Hide all filters first
            dateRangeFilter.style.display = 'none';
            dateToFilter.style.display = 'none';
            monthFilter.style.display = 'none';
            
            // Show appropriate filters based on report type
            if (reportType === 'monthly_inventory_loss') {
                monthFilter.style.display = 'block';
            } else if (reportType === 'pending_returns') {
                // No date filters needed for pending returns
            } else {
                dateRangeFilter.style.display = 'block';
                dateToFilter.style.display = 'block';
            }
        }
        
        // Initialize filters on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleFilters();
        });
    </script>
    
<?php include 'includes/footer.php'; ?>
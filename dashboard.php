<?php
/**
 * AH CATERING - Professional Dashboard
 * Real-time dashboard with comprehensive statistics and modern UI
 */

// Define system access constant
define('SYSTEM_ACCESS', true);

// Start session with secure settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);
session_start();

// Include required files
require_once 'includes/functions.php';
require_once 'config/database.php';

// Require login to access this page
requireLogin();

// Get database connection
try {
    $db = new Database();
    $conn = $db->getConnection();
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get real-time statistics
$stats = [
    'total_items' => 0,
    'total_quantity' => 0,
    'total_value' => 0,
    'total_events' => 0,
    'planned_events' => 0,
    'active_events' => 0,
    'completed_events' => 0,
    'cancelled_events' => 0,
    'total_revenue' => 0,
    'total_quotations' => 0,
    'pending_quotations' => 0,
    'approved_quotations' => 0
];

// Get inventory statistics
try {
    if (tableExists($conn, 'inventory_items')) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total_items, SUM(total_quantity) as total_quantity, SUM(total_quantity * per_item_price) as total_value FROM inventory_items");
        $stmt->execute();
        $inventory_data = $stmt->fetch();
        $stats['total_items'] = $inventory_data['total_items'] ?: 0;
        $stats['total_quantity'] = $inventory_data['total_quantity'] ?: 0;
        $stats['total_value'] = $inventory_data['total_value'] ?: 0;
    }
} catch (Exception $e) {
    error_log("Inventory stats error: " . $e->getMessage());
}

// Get events statistics
try {
    if (tableExists($conn, 'events')) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total_events, SUM(event_amount) as total_revenue FROM events");
        $stmt->execute();
        $events_data = $stmt->fetch();
        $stats['total_events'] = $events_data['total_events'] ?: 0;
        $stats['total_revenue'] = $events_data['total_revenue'] ?: 0;
        
        // Get events by status
        $stmt = $conn->prepare("SELECT event_status, COUNT(*) as count FROM events GROUP BY event_status");
        $stmt->execute();
        $status_data = $stmt->fetchAll();
        
        foreach ($status_data as $status) {
            switch ($status['event_status']) {
                case 'Planned':
                    $stats['planned_events'] = $status['count'];
                    break;
                case 'Active':
                    $stats['active_events'] = $status['count'];
                    break;
                case 'Completed':
                    $stats['completed_events'] = $status['count'];
                    break;
                case 'Cancelled':
                    $stats['cancelled_events'] = $status['count'];
                    break;
            }
        }
    }
} catch (Exception $e) {
    error_log("Events stats error: " . $e->getMessage());
}

// Get quotations statistics
try {
    if (tableExists($conn, 'quotations')) {
        $stmt = $conn->prepare("SELECT COUNT(*) as total_quotations FROM quotations");
        $stmt->execute();
        $stats['total_quotations'] = $stmt->fetchColumn() ?: 0;
        
        $stmt = $conn->prepare("SELECT quotation_status, COUNT(*) as count FROM quotations GROUP BY quotation_status");
        $stmt->execute();
        $quotation_status = $stmt->fetchAll();
        
        foreach ($quotation_status as $status) {
            if ($status['quotation_status'] === 'Draft' || $status['quotation_status'] === 'Sent') {
                $stats['pending_quotations'] += $status['count'];
            } elseif ($status['quotation_status'] === 'Approved') {
                $stats['approved_quotations'] = $status['count'];
            }
        }
    }
} catch (Exception $e) {
    error_log("Quotations stats error: " . $e->getMessage());
}

// Get recent activities
$recent_events = [];
$recent_quotations = [];
$overdue_returns = [];

try {
    // Recent events
    if (tableExists($conn, 'events')) {
        $stmt = $conn->prepare("SELECT event_name, client_name, event_date, event_status, created_at FROM events ORDER BY created_at DESC LIMIT 5");
        $stmt->execute();
        $recent_events = $stmt->fetchAll() ?: [];
    }
    
    // Recent quotations
    if (tableExists($conn, 'quotations')) {
        $stmt = $conn->prepare("SELECT quote_number, event_name, client_name, total_amount, quotation_status, created_at FROM quotations ORDER BY created_at DESC LIMIT 5");
        $stmt->execute();
        $recent_quotations = $stmt->fetchAll() ?: [];
    }
    
    // Overdue returns (if event_inventory table exists)
    if (tableExists($conn, 'events') && tableExists($conn, 'event_inventory')) {
        $stmt = $conn->prepare("
            SELECT e.event_name, e.client_name, e.expected_return_date, COUNT(*) as overdue_items
            FROM events e 
            JOIN event_inventory ei ON e.event_id = ei.event_id 
            WHERE e.expected_return_date < CURDATE() 
            AND (ei.quantity_sent - ei.quantity_returned - ei.quantity_broken - ei.quantity_missing) > 0
            AND e.event_status IN ('Planned', 'Active')
            GROUP BY e.event_id 
            ORDER BY e.expected_return_date ASC 
            LIMIT 3
        ");
        $stmt->execute();
        $overdue_returns = $stmt->fetchAll() ?: [];
    }
} catch (Exception $e) {
    error_log("Recent activities error: " . $e->getMessage());
}

// Set page title
$page_title = 'Dashboard - AH Catering Management';

// Include header
include 'includes/header.php';
?>

<div class="container-fluid">
    <!-- Welcome Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card dashboard-welcome">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="card-title mb-2">
                                <i class="bi bi-speedometer2 me-2 text-primary"></i>
                                Welcome back, <?php echo getCurrentAdminUsername(); ?>!
                            </h2>
                            <p class="card-text text-muted mb-0">
                                Here's what's happening with your catering business today.
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="dashboard-time">
                                <div class="current-date"><?php echo date('l, F j, Y'); ?></div>
                                <div class="current-time" id="dashboardTime"><?php echo date('g:i A'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <!-- Inventory Stats -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card stat-inventory">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon">
                            <i class="bi bi-boxes"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo number_format($stats['total_items']); ?></div>
                            <div class="stat-label">Total Items</div>
                            <div class="stat-sublabel"><?php echo number_format($stats['total_quantity']); ?> pieces</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Events Stats -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card stat-events">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo number_format($stats['total_events']); ?></div>
                            <div class="stat-label">Total Events</div>
                            <div class="stat-sublabel"><?php echo $stats['active_events']; ?> active</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue Stats -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card stat-revenue">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon">
                            <i class="bi bi-currency-dollar"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo formatCurrency($stats['total_revenue']); ?></div>
                            <div class="stat-label">Total Revenue</div>
                            <div class="stat-sublabel"><?php echo $stats['completed_events']; ?> completed</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quotations Stats -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card stat-quotations">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="stat-icon">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number"><?php echo number_format($stats['total_quotations']); ?></div>
                            <div class="stat-label">Quotations</div>
                            <div class="stat-sublabel"><?php echo $stats['pending_quotations']; ?> pending</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Event Status Overview & Quick Actions -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-pie-chart me-2"></i>Event Status Overview
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-3">
                            <div class="status-item status-planned">
                                <div class="status-number"><?php echo $stats['planned_events']; ?></div>
                                <div class="status-label">Planned</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="status-item status-active">
                                <div class="status-number"><?php echo $stats['active_events']; ?></div>
                                <div class="status-label">Active</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="status-item status-completed">
                                <div class="status-number"><?php echo $stats['completed_events']; ?></div>
                                <div class="status-label">Completed</div>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="status-item status-cancelled">
                                <div class="status-number"><?php echo $stats['cancelled_events']; ?></div>
                                <div class="status-label">Cancelled</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-lightning me-2"></i>Quick Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="events.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Create New Event
                        </a>
                        <a href="event_generator.php" class="btn btn-warning">
                            <i class="bi bi-magic me-2"></i>Generate Quote
                        </a>
                        <a href="inventory.php" class="btn btn-success">
                            <i class="bi bi-box-seam me-2"></i>Add Inventory Item
                        </a>
                        <a href="reports.php" class="btn btn-info">
                            <i class="bi bi-graph-up me-2"></i>View Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alerts Section -->
    <?php if (!empty($overdue_returns)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-danger">
                <h6 class="alert-heading">
                    <i class="bi bi-exclamation-triangle me-2"></i>Overdue Returns Alert!
                </h6>
                <p class="mb-2">You have <?php echo count($overdue_returns); ?> event(s) with overdue returns:</p>
                <ul class="mb-0">
                    <?php foreach ($overdue_returns as $overdue): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($overdue['event_name']); ?></strong> 
                            (<?php echo htmlspecialchars($overdue['client_name']); ?>) - 
                            Due: <?php echo date('M j, Y', strtotime($overdue['expected_return_date'])); ?> - 
                            <span class="badge bg-danger"><?php echo $overdue['overdue_items']; ?> items overdue</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Recent Activity -->
    <div class="row">
        <!-- Recent Events -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-activity me-2"></i>Recent Events
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_events)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-calendar-x text-muted" style="font-size: 2rem;"></i>
                            <p class="text-muted mt-2">No recent events</p>
                            <a href="events.php" class="btn btn-primary btn-sm">Create First Event</a>
                        </div>
                    <?php else: ?>
                        <div class="activity-list">
                            <?php foreach ($recent_events as $event): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="bi bi-calendar-event text-primary"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title">
                                            <?php echo htmlspecialchars($event['event_name']); ?>
                                        </div>
                                        <div class="activity-subtitle">
                                            <?php echo htmlspecialchars($event['client_name']); ?> • 
                                            <?php echo date('M j, Y', strtotime($event['event_date'])); ?>
                                        </div>
                                        <div class="activity-time">
                                            <?php echo date('M j, g:i A', strtotime($event['created_at'])); ?>
                                        </div>
                                    </div>
                                    <div class="activity-status">
                                        <span class="badge bg-<?php 
                                            echo $event['event_status'] === 'Planned' ? 'primary' : 
                                                ($event['event_status'] === 'Active' ? 'warning' : 
                                                ($event['event_status'] === 'Completed' ? 'success' : 'danger')); 
                                        ?>">
                                            <?php echo $event['event_status']; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Quotations -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-file-earmark-text me-2"></i>Recent Quotations
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_quotations)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-file-earmark-x text-muted" style="font-size: 2rem;"></i>
                            <p class="text-muted mt-2">No recent quotations</p>
                            <a href="event_generator.php" class="btn btn-warning btn-sm">Generate First Quote</a>
                        </div>
                    <?php else: ?>
                        <div class="quotation-list">
                            <?php foreach ($recent_quotations as $quote): ?>
                                <div class="quotation-item">
                                    <div class="quotation-content">
                                        <div class="quotation-title">
                                            <?php echo htmlspecialchars($quote['event_name']); ?>
                                        </div>
                                        <div class="quotation-subtitle">
                                            <?php echo htmlspecialchars($quote['client_name']); ?> • 
                                            <?php echo formatCurrency($quote['total_amount']); ?>
                                        </div>
                                        <div class="quotation-time">
                                            <?php echo date('M j, g:i A', strtotime($quote['created_at'])); ?>
                                        </div>
                                    </div>
                                    <div class="quotation-status">
                                        <span class="badge bg-<?php 
                                            echo $quote['quotation_status'] === 'Approved' ? 'success' : 
                                                ($quote['quotation_status'] === 'Sent' ? 'primary' : 
                                                ($quote['quotation_status'] === 'Draft' ? 'secondary' : 'danger')); 
                                        ?>">
                                            <?php echo $quote['quotation_status']; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Getting Started Guide (if no data) -->
    <?php if ($stats['total_items'] == 0 && $stats['total_events'] == 0): ?>
    <div class="row">
        <div class="col-12">
            <div class="alert alert-info">
                <h5 class="alert-heading">
                    <i class="bi bi-info-circle me-2"></i>Getting Started with AH Catering
                </h5>
                <p>Welcome to your catering management system! To get started:</p>
                <ol>
                    <li><strong>Setup Database:</strong> <a href="create_tables.php" class="alert-link">Run Database Setup</a> to create tables and add sample data</li>
                    <li><strong>Add Inventory:</strong> <a href="inventory.php" class="alert-link">Go to Inventory</a> and add your catering items</li>
                    <li><strong>Create Events:</strong> <a href="events.php" class="alert-link">Go to Events</a> and create your first event</li>
                    <li><strong>Generate Quotes:</strong> <a href="event_generator.php" class="alert-link">Use Quote Generator</a> for professional quotations</li>
                </ol>
                <hr>
                <p class="mb-0">Once you add data, this dashboard will show comprehensive statistics and recent activity.</p>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php 
// Close database connection
if (isset($db)) {
    $db->closeConnection();
}
include 'includes/footer.php'; 
?>
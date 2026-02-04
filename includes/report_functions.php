<?php
/**
 * AH CATERING - Report Functions
 * Helper functions for generating various reports
 */

// Prevent direct access
if (!defined('SYSTEM_ACCESS')) {
    die('Direct access not permitted');
}

/**
 * Generate daily events report
 */
function generateDailyEventsReport($conn, $date_from, $date_to) {
    try {
        $stmt = $conn->prepare("
            SELECT 
                event_id, event_name, client_name, client_phone, event_date, 
                expected_return_date, event_amount, event_status, created_at
            FROM events 
            WHERE event_date BETWEEN ? AND ?
            ORDER BY event_date DESC
        ");
        $stmt->execute([$date_from, $date_to]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Daily events report error: " . $e->getMessage());
        return [];
    }
}

/**
 * Generate monthly inventory loss report
 */
function generateMonthlyInventoryLossReport($conn, $selected_month) {
    try {
        $month_start = $selected_month . '-01';
        $month_end = date('Y-m-t', strtotime($month_start));
        
        $stmt = $conn->prepare("
            SELECT 
                ii.item_name, ii.category,
                SUM(ei.quantity_broken) as total_broken,
                SUM(ei.quantity_missing) as total_missing,
                SUM(ei.total_broken_cost + ei.total_missing_cost) as total_loss_cost
            FROM event_inventory ei
            JOIN inventory_items ii ON ei.item_id = ii.item_id
            JOIN events e ON ei.event_id = e.event_id
            WHERE e.event_date BETWEEN ? AND ?
            AND (ei.quantity_broken > 0 OR ei.quantity_missing > 0)
            GROUP BY ii.item_id
            ORDER BY total_loss_cost DESC
        ");
        $stmt->execute([$month_start, $month_end]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Monthly inventory loss report error: " . $e->getMessage());
        return [];
    }
}

/**
 * Generate broken items history report
 */
function generateBrokenItemsHistoryReport($conn, $date_from, $date_to) {
    try {
        $stmt = $conn->prepare("
            SELECT 
                e.event_name, e.client_name, e.event_date,
                ii.item_name, ii.category,
                ei.quantity_sent, ei.quantity_broken, ei.quantity_missing,
                ei.total_broken_cost, ei.total_missing_cost
            FROM event_inventory ei
            JOIN inventory_items ii ON ei.item_id = ii.item_id
            JOIN events e ON ei.event_id = e.event_id
            WHERE e.event_date BETWEEN ? AND ?
            AND (ei.quantity_broken > 0 OR ei.quantity_missing > 0)
            ORDER BY e.event_date DESC
        ");
        $stmt->execute([$date_from, $date_to]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Broken items history report error: " . $e->getMessage());
        return [];
    }
}

/**
 * Generate pending returns report
 */
function generatePendingReturnsReport($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT 
                e.event_name, e.client_name, e.client_phone,
                e.event_date, e.expected_return_date,
                COUNT(ei.tracking_id) as total_items,
                SUM(ei.quantity_sent) as total_sent,
                SUM(ei.quantity_returned) as total_returned,
                SUM(ei.quantity_sent - ei.quantity_returned - ei.quantity_broken - ei.quantity_missing) as pending_items
            FROM events e
            JOIN event_inventory ei ON e.event_id = ei.event_id
            WHERE (ei.quantity_sent - ei.quantity_returned - ei.quantity_broken - ei.quantity_missing) > 0
            AND e.event_status IN ('Planned', 'Active')
            GROUP BY e.event_id
            ORDER BY e.expected_return_date ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Pending returns report error: " . $e->getMessage());
        return [];
    }
}

/**
 * Get report title based on report type
 */
function getReportTitle($report_type) {
    switch ($report_type) {
        case 'daily_events':
            return 'Daily Events Report';
        case 'monthly_inventory_loss':
            return 'Monthly Inventory Loss Report';
        case 'broken_items_history':
            return 'Broken Items History Report';
        case 'pending_returns':
            return 'Pending Returns Report';
        default:
            return 'Report';
    }
}

/**
 * Render report content based on report type
 */
function renderReportContent($report_type, $report_data, $date_from, $date_to, $selected_month) {
    switch ($report_type) {
        case 'daily_events':
            renderDailyEventsReport($report_data, $date_from, $date_to);
            break;
        case 'monthly_inventory_loss':
            renderMonthlyInventoryLossReport($report_data, $selected_month);
            break;
        case 'broken_items_history':
            renderBrokenItemsHistoryReport($report_data, $date_from, $date_to);
            break;
        case 'pending_returns':
            renderPendingReturnsReport($report_data);
            break;
    }
}

/**
 * Render daily events report
 */
function renderDailyEventsReport($data, $date_from, $date_to) {
    ?>
    <div class="mb-3">
        <h6>Report Period: <?php echo date('M j, Y', strtotime($date_from)); ?> to <?php echo date('M j, Y', strtotime($date_to)); ?></h6>
    </div>
    
    <div class="table-responsive">
        <table class="table table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Event Name</th>
                    <th>Client</th>
                    <th>Event Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $event): ?>
                <tr>
                    <td><?php echo htmlspecialchars($event['event_name']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($event['client_name']); ?>
                        <br><small class="text-muted"><?php echo htmlspecialchars($event['client_phone']); ?></small>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($event['event_date'])); ?></td>
                    <td><?php echo formatCurrency($event['event_amount']); ?></td>
                    <td>
                        <span class="badge bg-<?php 
                            echo $event['event_status'] === 'Planned' ? 'primary' : 
                                ($event['event_status'] === 'Active' ? 'warning' : 
                                ($event['event_status'] === 'Completed' ? 'success' : 'danger')); 
                        ?>">
                            <?php echo $event['event_status']; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * Render monthly inventory loss report
 */
function renderMonthlyInventoryLossReport($data, $selected_month) {
    ?>
    <div class="mb-3">
        <h6>Report Period: <?php echo date('F Y', strtotime($selected_month . '-01')); ?></h6>
    </div>
    
    <div class="table-responsive">
        <table class="table table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th class="text-center">Broken</th>
                    <th class="text-center">Missing</th>
                    <th class="text-end">Total Loss Cost</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['category']); ?></td>
                    <td class="text-center">
                        <span class="badge bg-danger"><?php echo $item['total_broken']; ?></span>
                    </td>
                    <td class="text-center">
                        <span class="badge bg-warning"><?php echo $item['total_missing']; ?></span>
                    </td>
                    <td class="text-end"><?php echo formatCurrency($item['total_loss_cost']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * Render broken items history report
 */
function renderBrokenItemsHistoryReport($data, $date_from, $date_to) {
    ?>
    <div class="mb-3">
        <h6>Report Period: <?php echo date('M j, Y', strtotime($date_from)); ?> to <?php echo date('M j, Y', strtotime($date_to)); ?></h6>
    </div>
    
    <div class="table-responsive">
        <table class="table table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Event</th>
                    <th>Item</th>
                    <th class="text-center">Sent</th>
                    <th class="text-center">Broken</th>
                    <th class="text-center">Missing</th>
                    <th class="text-end">Damage Cost</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $item): ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($item['event_name']); ?>
                        <br><small class="text-muted"><?php echo date('M j, Y', strtotime($item['event_date'])); ?></small>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($item['item_name']); ?>
                        <br><small class="text-muted"><?php echo htmlspecialchars($item['category']); ?></small>
                    </td>
                    <td class="text-center"><?php echo $item['quantity_sent']; ?></td>
                    <td class="text-center">
                        <?php if ($item['quantity_broken'] > 0): ?>
                            <span class="badge bg-danger"><?php echo $item['quantity_broken']; ?></span>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php if ($item['quantity_missing'] > 0): ?>
                            <span class="badge bg-warning"><?php echo $item['quantity_missing']; ?></span>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <?php echo formatCurrency($item['total_broken_cost'] + $item['total_missing_cost']); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * Render pending returns report
 */
function renderPendingReturnsReport($data) {
    ?>
    <div class="mb-3">
        <h6>Current Pending Returns</h6>
    </div>
    
    <div class="table-responsive">
        <table class="table table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Event</th>
                    <th>Client</th>
                    <th>Event Date</th>
                    <th>Expected Return</th>
                    <th class="text-center">Items Sent</th>
                    <th class="text-center">Items Returned</th>
                    <th class="text-center">Pending Items</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $event): ?>
                <tr class="<?php echo strtotime($event['expected_return_date']) < time() ? 'table-danger' : ''; ?>">
                    <td><?php echo htmlspecialchars($event['event_name']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($event['client_name']); ?>
                        <br><small class="text-muted"><?php echo htmlspecialchars($event['client_phone']); ?></small>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($event['event_date'])); ?></td>
                    <td>
                        <?php echo date('M j, Y', strtotime($event['expected_return_date'])); ?>
                        <?php if (strtotime($event['expected_return_date']) < time()): ?>
                            <br><small class="text-danger">OVERDUE</small>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?php echo $event['total_sent']; ?></td>
                    <td class="text-center"><?php echo $event['total_returned']; ?></td>
                    <td class="text-center">
                        <span class="badge bg-warning"><?php echo $event['pending_items']; ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>
<?php
/**
 * AH CATERING - Common Functions
 * Shared utility functions for the catering management system
 */

// Prevent direct access
if (!defined('SYSTEM_ACCESS')) {
    die('Direct access not permitted');
}

// Completely suppress all errors and warnings
error_reporting(0);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);

// Set error handler to prevent display of errors
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    // Silently ignore all errors
    return true;
});

// Set exception handler
set_exception_handler(function($exception) {
    // Silently ignore all exceptions
    return;
});

/**
 * Clean output buffer from any error messages
 */
function cleanErrorBuffer() {
    $output = ob_get_contents();
    if ($output) {
        // Remove any PHP error messages
        $output = preg_replace('/^(Warning|Notice|Fatal error|Parse error).*$/m', '', $output);
        $output = preg_replace('/^\s*$/m', '', $output); // Remove empty lines
        ob_clean();
        echo $output;
    }
}

/**
 * Clean all errors from output
 */
function cleanAllErrors() {
    if (ob_get_level()) {
        ob_clean();
    }
}

/**
 * Force clean output before header
 */
function forceCleanOutput() {
    if (ob_get_level()) {
        ob_clean();
    }
    // Start fresh output buffer
    ob_start();
}

/**
 * Safe database operation wrapper
 */
function safeDbOperation($callback) {
    try {
        return $callback();
    } catch (Exception $e) {
        error_log("Database operation error: " . $e->getMessage());
        return null;
    } catch (Error $e) {
        error_log("Database operation error: " . $e->getMessage());
        return null;
    }
}

/**
 * Safe admin username function
 */
function safeGetAdminUsername() {
    try {
        if (isset($_SESSION['admin_username'])) {
            return $_SESSION['admin_username'];
        }
        return 'admin';
    } catch (Exception $e) {
        return 'admin';
    }
}

/**
 * Sanitize input data
 * @param string $data
 * @return string
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    // Check if session variables are set
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        return false;
    }
    
    // Check if admin_id is set
    if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
        return false;
    }
    
    // Optional: Check session timeout (24 hours)
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 86400) {
        // Session expired, destroy it
        session_unset();
        session_destroy();
        return false;
    }
    
    return true;
}

/**
 * Redirect to login if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get current admin username (completely error-safe version)
 * @return string
 */
function getCurrentAdminUsername() {
    return safeGetAdminUsername();
}

/**
 * Destroy admin session securely
 */
function destroyAdminSession() {
    // Unset all session variables
    $_SESSION = array();
    
    // Delete session cookie if it exists
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
}

/**
 * Format currency for display
 * @param float $amount
 * @return string
 */
function formatCurrency($amount) {
    return 'PKR ' . number_format($amount, 2);
}

/**
 * Get inventory statistics
 * @param PDO $conn
 * @return array
 */
function getInventoryStats($conn) {
    return safeDbOperation(function() use ($conn) {
        // Check if inventory_items table exists
        if (!tableExists($conn, 'inventory_items')) {
            return [
                'total_items' => 0,
                'total_quantity' => 0,
                'total_value' => 0,
                'good_items' => 0,
                'damaged_items' => 0
            ];
        }
        
        $stats = [];
        
        // Total items
        $stmt = $conn->prepare("SELECT COUNT(*) as total_items FROM inventory_items");
        $stmt->execute();
        $stats['total_items'] = $stmt->fetchColumn();
        
        // Total quantity
        $stmt = $conn->prepare("SELECT SUM(total_quantity) as total_quantity FROM inventory_items");
        $stmt->execute();
        $stats['total_quantity'] = $stmt->fetchColumn() ?: 0;
        
        // Total value
        $stmt = $conn->prepare("SELECT SUM(total_quantity * per_item_price) as total_value FROM inventory_items");
        $stmt->execute();
        $stats['total_value'] = $stmt->fetchColumn() ?: 0;
        
        // Items by condition
        $stmt = $conn->prepare("SELECT condition_status, COUNT(*) as count FROM inventory_items GROUP BY condition_status");
        $stmt->execute();
        $conditions = $stmt->fetchAll();
        
        $stats['good_items'] = 0;
        $stats['damaged_items'] = 0;
        
        foreach ($conditions as $condition) {
            if ($condition['condition_status'] === 'Good') {
                $stats['good_items'] = $condition['count'];
            } elseif ($condition['condition_status'] === 'Damaged') {
                $stats['damaged_items'] = $condition['count'];
            }
        }
        
        return $stats;
    }) ?: [
        'total_items' => 0,
        'total_quantity' => 0,
        'total_value' => 0,
        'good_items' => 0,
        'damaged_items' => 0
    ];
}

/**
 * Get event statistics
 * @param PDO $conn
 * @return array
 */
function getEventStats($conn) {
    return safeDbOperation(function() use ($conn) {
        // Check if events table exists
        if (!tableExists($conn, 'events')) {
            return [
                'total_events' => 0,
                'planned_events' => 0,
                'active_events' => 0,
                'completed_events' => 0,
                'cancelled_events' => 0,
                'total_revenue' => 0
            ];
        }
        
        $stats = [];
        
        // Total events
        $stmt = $conn->prepare("SELECT COUNT(*) as total_events FROM events");
        $stmt->execute();
        $stats['total_events'] = $stmt->fetchColumn();
        
        // Events by status
        $stmt = $conn->prepare("SELECT event_status, COUNT(*) as count FROM events GROUP BY event_status");
        $stmt->execute();
        $statuses = $stmt->fetchAll();
        
        $stats['planned_events'] = 0;
        $stats['active_events'] = 0;
        $stats['completed_events'] = 0;
        $stats['cancelled_events'] = 0;
        
        foreach ($statuses as $status) {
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
        
        // Total revenue
        $stmt = $conn->prepare("SELECT SUM(event_amount) as total_revenue FROM events WHERE event_status != 'Cancelled'");
        $stmt->execute();
        $stats['total_revenue'] = $stmt->fetchColumn() ?: 0;
        
        return $stats;
    }) ?: [
        'total_events' => 0,
        'planned_events' => 0,
        'active_events' => 0,
        'completed_events' => 0,
        'cancelled_events' => 0,
        'total_revenue' => 0
    ];
}

/**
 * Check if inventory item has sufficient stock
 * @param PDO $conn
 * @param int $item_id
 * @param int $required_quantity
 * @return bool
 */
function checkInventoryStock($conn, $item_id, $required_quantity) {
    try {
        $stmt = $conn->prepare("SELECT total_quantity FROM inventory_items WHERE item_id = ?");
        $stmt->execute([$item_id]);
        $available = $stmt->fetchColumn();
        
        return $available !== false && $available >= $required_quantity;
    } catch (Exception $e) {
        error_log("Stock check error: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if database table exists
 * @param PDO $conn
 * @param string $table_name
 * @return bool
 */
function tableExists($conn, $table_name) {
    try {
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table_name]);
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        error_log("Table check error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update event totals after item returns
 */
function updateEventTotals($conn, $event_id) {
    return safeDbOperation(function() use ($conn, $event_id) {
        // Check if tables exist first
        $tables_check = $conn->prepare("SHOW TABLES LIKE 'event_inventory'");
        $tables_check->execute();
        if ($tables_check->rowCount() == 0) {
            return; // Table doesn't exist, skip
        }
        
        // Calculate totals from event_inventory
        $totals_stmt = $conn->prepare("
            SELECT 
                SUM(total_broken_cost) as total_broken_cost,
                SUM(total_missing_cost) as total_missing_cost
            FROM event_inventory 
            WHERE event_id = ?
        ");
        $totals_stmt->execute([$event_id]);
        $totals = $totals_stmt->fetch();
        
        // Get event amount
        $event_stmt = $conn->prepare("SELECT event_amount FROM events WHERE event_id = ?");
        $event_stmt->execute([$event_id]);
        $event = $event_stmt->fetch();
        
        if ($event && $totals) {
            $broken_cost = $totals['total_broken_cost'] ?: 0;
            $missing_cost = $totals['total_missing_cost'] ?: 0;
            $grand_total = $event['event_amount'] + $broken_cost + $missing_cost;
            
            // Update event record
            $update_stmt = $conn->prepare("
                UPDATE events 
                SET broken_items_cost = ?, 
                    missing_items_cost = ?, 
                    grand_total = ? 
                WHERE event_id = ?
            ");
            $update_stmt->execute([$broken_cost, $missing_cost, $grand_total, $event_id]);
        }
        return true;
    }) ?: false;
}

/**
 * Calculate event billing summary
 */
function calculateEventBilling($conn, $event_id) {
    return safeDbOperation(function() use ($conn, $event_id) {
        $stmt = $conn->prepare("
            SELECT 
                SUM(total_broken_cost) as total_broken_cost,
                SUM(total_missing_cost) as total_missing_cost
            FROM event_inventory 
            WHERE event_id = ?
        ");
        $stmt->execute([$event_id]);
        $result = $stmt->fetch();
        
        return [
            'broken_cost' => $result['total_broken_cost'] ?: 0,
            'missing_cost' => $result['total_missing_cost'] ?: 0,
            'total_damage_cost' => ($result['total_broken_cost'] ?: 0) + ($result['total_missing_cost'] ?: 0)
        ];
    }) ?: ['broken_cost' => 0, 'missing_cost' => 0, 'total_damage_cost' => 0];
}

/**
 * Update event billing totals
 */
function updateEventBillingTotals($conn, $event_id, $billing_summary) {
    return safeDbOperation(function() use ($conn, $event_id, $billing_summary) {
        // Get event amount
        $event_stmt = $conn->prepare("SELECT event_amount FROM events WHERE event_id = ?");
        $event_stmt->execute([$event_id]);
        $event = $event_stmt->fetch();
        
        if ($event) {
            $grand_total = $event['event_amount'] + $billing_summary['total_damage_cost'];
            
            // Update event record
            $update_stmt = $conn->prepare("
                UPDATE events 
                SET broken_items_cost = ?, 
                    missing_items_cost = ?, 
                    grand_total = ? 
                WHERE event_id = ?
            ");
            $update_stmt->execute([
                $billing_summary['broken_cost'], 
                $billing_summary['missing_cost'], 
                $grand_total, 
                $event_id
            ]);
        }
        return true;
    }) ?: false;
}
?>
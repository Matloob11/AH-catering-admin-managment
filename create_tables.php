<?php
/**
 * AH CATERING - Create Required Tables
 * Creates all missing tables for dashboard to work
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define system access
define('SYSTEM_ACCESS', true);

echo "<h1>🔧 Creating Required Tables</h1>";

try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<p>✅ Database connection successful</p>";
    
    // Create admin table if not exists
    $admin_sql = "
    CREATE TABLE IF NOT EXISTS admin (
        admin_id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($admin_sql);
    echo "<p>✅ Admin table created/verified</p>";
    
    // Create inventory_items table
    $inventory_sql = "
    CREATE TABLE IF NOT EXISTS inventory_items (
        item_id INT AUTO_INCREMENT PRIMARY KEY,
        item_name VARCHAR(100) NOT NULL,
        category VARCHAR(50) NOT NULL,
        total_quantity INT NOT NULL DEFAULT 0,
        per_item_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        condition_status VARCHAR(20) NOT NULL DEFAULT 'Good',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($inventory_sql);
    echo "<p>✅ Inventory items table created</p>";
    
    // Create events table
    $events_sql = "
    CREATE TABLE IF NOT EXISTS events (
        event_id INT AUTO_INCREMENT PRIMARY KEY,
        event_name VARCHAR(150) NOT NULL,
        client_name VARCHAR(100) NOT NULL,
        client_phone VARCHAR(20) NOT NULL,
        event_date DATE NOT NULL,
        expected_return_date DATE NOT NULL,
        location TEXT NOT NULL,
        event_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        broken_items_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        missing_items_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        grand_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        event_status VARCHAR(20) NOT NULL DEFAULT 'Planned',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($events_sql);
    echo "<p>✅ Events table created</p>";
    
    // Create event_inventory table
    $event_inventory_sql = "
    CREATE TABLE IF NOT EXISTS event_inventory (
        tracking_id INT AUTO_INCREMENT PRIMARY KEY,
        event_id INT NOT NULL,
        item_id INT NOT NULL,
        quantity_sent INT NOT NULL DEFAULT 0,
        quantity_returned INT NOT NULL DEFAULT 0,
        quantity_broken INT NOT NULL DEFAULT 0,
        quantity_missing INT NOT NULL DEFAULT 0,
        item_cost_per_unit DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_broken_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_missing_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($event_inventory_sql);
    echo "<p>✅ Event inventory table created</p>";
    
    // Create quotations table
    $quotations_sql = "
    CREATE TABLE IF NOT EXISTS quotations (
        quotation_id INT AUTO_INCREMENT PRIMARY KEY,
        quote_number VARCHAR(50) NOT NULL UNIQUE,
        event_name VARCHAR(150) NOT NULL,
        event_date DATE NOT NULL,
        venue TEXT NOT NULL,
        event_type VARCHAR(100) NOT NULL DEFAULT 'Other',
        number_of_guests INT NOT NULL DEFAULT 0,
        client_name VARCHAR(100) NOT NULL,
        client_phone VARCHAR(20),
        sub_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        discount_type VARCHAR(20) NOT NULL DEFAULT 'none',
        discount_value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        discount_reason VARCHAR(255),
        total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        advance_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        remaining_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        payment_status VARCHAR(20) NOT NULL DEFAULT 'Pending',
        quotation_status VARCHAR(20) NOT NULL DEFAULT 'Draft',
        items_data TEXT,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($quotations_sql);
    echo "<p>✅ Quotations table created</p>";
    
    // Update existing quotations table to add new fields if they don't exist
    try {
        // Check if number_of_guests column exists
        $check_column = $conn->prepare("SHOW COLUMNS FROM quotations LIKE 'number_of_guests'");
        $check_column->execute();
        if ($check_column->rowCount() == 0) {
            $conn->exec("ALTER TABLE quotations ADD COLUMN number_of_guests INT NOT NULL DEFAULT 0 AFTER event_type");
            echo "<p>✅ Added number_of_guests column to quotations table</p>";
        }
        
        // Check if event_type column needs to be expanded
        $check_event_type = $conn->prepare("DESCRIBE quotations event_type");
        $check_event_type->execute();
        $event_type_info = $check_event_type->fetch();
        if (strpos($event_type_info['Type'], 'varchar(50)') !== false) {
            $conn->exec("ALTER TABLE quotations MODIFY COLUMN event_type VARCHAR(100) NOT NULL DEFAULT 'Other'");
            echo "<p>✅ Expanded event_type column size in quotations table</p>";
        }
        
        // Remove include_signature column if it exists (cleanup)
        $check_signature = $conn->prepare("SHOW COLUMNS FROM quotations LIKE 'include_signature'");
        $check_signature->execute();
        if ($check_signature->rowCount() > 0) {
            $conn->exec("ALTER TABLE quotations DROP COLUMN include_signature");
            echo "<p>✅ Removed include_signature column from quotations table</p>";
        }
    } catch (Exception $e) {
        echo "<p>⚠️ Table update note: " . $e->getMessage() . "</p>";
    }
    
    // Insert sample data for testing
    echo "<h2>📊 Adding Sample Data</h2>";
    
    // Sample inventory items
    $sample_inventory = [
        ['Dinner Plates', 'Crockery', 100, 50.00, 'Good'],
        ['Chairs', 'Furniture', 50, 200.00, 'Good'],
        ['Tables', 'Furniture', 20, 500.00, 'Good'],
        ['Glasses', 'Crockery', 200, 25.00, 'Good'],
        ['Tablecloths', 'Linen', 30, 150.00, 'Good']
    ];
    
    $inventory_insert = $conn->prepare("
        INSERT IGNORE INTO inventory_items (item_name, category, total_quantity, per_item_price, condition_status) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    foreach ($sample_inventory as $item) {
        $inventory_insert->execute($item);
    }
    echo "<p>✅ Sample inventory items added</p>";
    
    // Sample events
    $sample_events = [
        ['Ahmed Wedding', 'Ahmed Khan', '03001234567', date('Y-m-d', strtotime('+7 days')), date('Y-m-d', strtotime('+10 days')), 'Grand Banquet Hall', 75000.00, 'Planned'],
        ['Corporate Meeting', 'ABC Company', '03009876543', date('Y-m-d', strtotime('+14 days')), date('Y-m-d', strtotime('+15 days')), 'Hotel Conference Room', 25000.00, 'Planned'],
        ['Birthday Party', 'Sara Ali', '03005555555', date('Y-m-d', strtotime('-3 days')), date('Y-m-d', strtotime('-1 days')), 'Home Garden', 15000.00, 'Completed']
    ];
    
    $events_insert = $conn->prepare("
        INSERT IGNORE INTO events (event_name, client_name, client_phone, event_date, expected_return_date, location, event_amount, event_status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($sample_events as $event) {
        $events_insert->execute($event);
    }
    echo "<p>✅ Sample events added</p>";
    
    // Sample quotations (update existing table)
    $sample_quotations = [
        ['EE-20241217-001', 'New Year Party', date('Y-m-d', strtotime('+20 days')), 'City Club', 'Party', 150, 'John Doe', '03001111111', 45000.00, 'none', 0.00, 0.00, '', 45000.00, 0.00, 45000.00, 'Pending', 'Draft'],
        ['EE-20241217-002', 'Wedding Reception', date('Y-m-d', strtotime('+30 days')), 'Marriage Hall', 'Wedding', 300, 'Ali Hassan', '03002222222', 85000.00, 'percentage', 10.00, 8500.00, 'Early booking discount', 76500.00, 20000.00, 56500.00, 'Partial', 'Sent']
    ];
    
    $quotations_insert = $conn->prepare("
        INSERT IGNORE INTO quotations (quote_number, event_name, event_date, venue, event_type, number_of_guests, client_name, client_phone, sub_total, discount_type, discount_value, discount_amount, discount_reason, total_amount, advance_paid, remaining_amount, payment_status, quotation_status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($sample_quotations as $quote) {
        $quotations_insert->execute($quote);
    }
    echo "<p>✅ Sample quotations added</p>";
    
    // Verify data
    echo "<h2>📈 Data Verification</h2>";
    
    $tables = ['admin', 'inventory_items', 'events', 'event_inventory', 'quotations'];
    foreach ($tables as $table) {
        $count_stmt = $conn->prepare("SELECT COUNT(*) FROM {$table}");
        $count_stmt->execute();
        $count = $count_stmt->fetchColumn();
        echo "<p>✅ {$table}: {$count} records</p>";
    }
    
    echo "<div style='background: #d4edda; padding: 20px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 20px 0;'>";
    echo "<h3>🎉 All Tables Created Successfully!</h3>";
    echo "<p>Your dashboard should now show data. The system is ready to use!</p>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li><a href='dashboard.php' style='color: #155724; font-weight: bold;'>Go to Dashboard</a></li>";
    echo "<li><a href='inventory.php' style='color: #155724; font-weight: bold;'>Manage Inventory</a></li>";
    echo "<li><a href='events.php' style='color: #155724; font-weight: bold;'>Manage Events</a></li>";
    echo "<li><a href='quotations.php' style='color: #155724; font-weight: bold;'>View Quotations</a></li>";
    echo "</ol>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 20px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>❌ Error Creating Tables</h4>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Solution:</strong> Try importing database/schema.sql in phpMyAdmin</p>";
    echo "</div>";
}
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    padding: 20px; 
    max-width: 800px; 
    margin: 0 auto; 
    background: #f8f9fa;
}
h1, h2, h3 { color: #2c3e50; }
h1 { border-bottom: 2px solid #007bff; padding-bottom: 10px; }
h2 { border-left: 4px solid #28a745; padding-left: 15px; margin-top: 25px; }
p { margin: 8px 0; }
a { color: #007bff; text-decoration: none; font-weight: bold; }
a:hover { text-decoration: underline; }
ol { margin-left: 20px; }
li { margin: 5px 0; }
</style>
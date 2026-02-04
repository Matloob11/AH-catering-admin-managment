-- AH CATERING DATABASE SCHEMA
-- Complete MySQL database structure for internal catering management system
-- Character Set: utf8mb4, Engine: InnoDB

-- Create database (uncomment if needed)
-- CREATE DATABASE ah_cateringkiro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE ah_cateringkiro;

-- =====================================================
-- 1. ADMIN TABLE
-- Stores admin user credentials for system access
-- =====================================================
CREATE TABLE admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_username (username)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- =====================================================
-- 2. INVENTORY ITEMS TABLE
-- Master inventory list with pricing and condition tracking
-- =====================================================
CREATE TABLE inventory_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    total_quantity INT NOT NULL DEFAULT 0,
    per_item_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    condition_status ENUM('Good', 'Damaged') NOT NULL DEFAULT 'Good',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_item_name (item_name),
    INDEX idx_category (category),
    INDEX idx_condition (condition_status)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- =====================================================
-- 3. EVENTS TABLE
-- Event bookings with client information and financial tracking
-- =====================================================
CREATE TABLE events (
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
    event_status ENUM('Planned', 'Active', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Planned',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_event_date (event_date),
    INDEX idx_client_name (client_name),
    INDEX idx_event_status (event_status),
    INDEX idx_expected_return (expected_return_date),
    
    CONSTRAINT chk_event_dates CHECK (expected_return_date >= event_date),
    CONSTRAINT chk_event_amount CHECK (event_amount >= 0),
    CONSTRAINT chk_broken_cost CHECK (broken_items_cost >= 0),
    CONSTRAINT chk_missing_cost CHECK (missing_items_cost >= 0),
    CONSTRAINT chk_grand_total CHECK (grand_total >= 0)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- =====================================================
-- 4. EVENT INVENTORY TRACKING TABLE
-- Detailed tracking of items per event with return status
-- =====================================================
CREATE TABLE event_inventory (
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
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign Key Constraints
    CONSTRAINT fk_event_inventory_event 
        FOREIGN KEY (event_id) REFERENCES events(event_id) 
        ON DELETE CASCADE ON UPDATE CASCADE,
    
    CONSTRAINT fk_event_inventory_item 
        FOREIGN KEY (item_id) REFERENCES inventory_items(item_id) 
        ON DELETE RESTRICT ON UPDATE CASCADE,
    
    -- Unique constraint to prevent duplicate item entries per event
    UNIQUE KEY uk_event_item (event_id, item_id),
    
    -- Indexes for performance
    INDEX idx_event_id (event_id),
    INDEX idx_item_id (item_id),
    INDEX idx_quantities (quantity_sent, quantity_returned),
    
    -- Data integrity constraints
    CONSTRAINT chk_quantity_sent CHECK (quantity_sent >= 0),
    CONSTRAINT chk_quantity_returned CHECK (quantity_returned >= 0),
    CONSTRAINT chk_quantity_broken CHECK (quantity_broken >= 0),
    CONSTRAINT chk_quantity_missing CHECK (quantity_missing >= 0),
    CONSTRAINT chk_return_logic CHECK (
        (quantity_returned + quantity_broken + quantity_missing) <= quantity_sent
    ),
    CONSTRAINT chk_item_cost CHECK (item_cost_per_unit >= 0),
    CONSTRAINT chk_broken_cost_calc CHECK (total_broken_cost >= 0),
    CONSTRAINT chk_missing_cost_calc CHECK (total_missing_cost >= 0)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- =====================================================
-- ADDITIONAL INDEXES FOR PERFORMANCE OPTIMIZATION
-- =====================================================

-- Composite indexes for common query patterns
CREATE INDEX idx_events_date_status ON events(event_date, event_status);
CREATE INDEX idx_events_client_date ON events(client_name, event_date);
CREATE INDEX idx_inventory_category_condition ON inventory_items(category, condition_status);

-- =====================================================
-- DATABASE VIEWS FOR COMMON QUERIES
-- =====================================================

-- View: Event Summary with Total Items
CREATE VIEW event_summary AS
SELECT 
    e.event_id,
    e.event_name,
    e.client_name,
    e.event_date,
    e.expected_return_date,
    e.event_amount,
    e.broken_items_cost,
    e.missing_items_cost,
    e.grand_total,
    e.event_status,
    COUNT(ei.item_id) as total_items,
    SUM(ei.quantity_sent) as total_quantity_sent,
    SUM(ei.quantity_returned) as total_quantity_returned,
    SUM(ei.quantity_broken) as total_quantity_broken,
    SUM(ei.quantity_missing) as total_quantity_missing
FROM events e
LEFT JOIN event_inventory ei ON e.event_id = ei.event_id
GROUP BY e.event_id;

-- View: Inventory Status with Available Quantities
CREATE VIEW inventory_status AS
SELECT 
    i.item_id,
    i.item_name,
    i.category,
    i.total_quantity,
    i.per_item_price,
    i.condition_status,
    COALESCE(SUM(CASE 
        WHEN e.event_status IN ('Planned', 'Active') 
        THEN ei.quantity_sent - ei.quantity_returned 
        ELSE 0 
    END), 0) as quantity_out,
    (i.total_quantity - COALESCE(SUM(CASE 
        WHEN e.event_status IN ('Planned', 'Active') 
        THEN ei.quantity_sent - ei.quantity_returned 
        ELSE 0 
    END), 0)) as available_quantity
FROM inventory_items i
LEFT JOIN event_inventory ei ON i.item_id = ei.item_id
LEFT JOIN events e ON ei.event_id = e.event_id
GROUP BY i.item_id;

-- =====================================================
-- TRIGGERS FOR AUTOMATIC CALCULATIONS
-- =====================================================

-- Trigger: Update event totals when event_inventory changes
DELIMITER //
CREATE TRIGGER tr_update_event_totals
AFTER INSERT ON event_inventory
FOR EACH ROW
BEGIN
    UPDATE events 
    SET 
        broken_items_cost = (
            SELECT COALESCE(SUM(total_broken_cost), 0) 
            FROM event_inventory 
            WHERE event_id = NEW.event_id
        ),
        missing_items_cost = (
            SELECT COALESCE(SUM(total_missing_cost), 0) 
            FROM event_inventory 
            WHERE event_id = NEW.event_id
        )
    WHERE event_id = NEW.event_id;
    
    UPDATE events 
    SET grand_total = event_amount + broken_items_cost + missing_items_cost
    WHERE event_id = NEW.event_id;
END//

CREATE TRIGGER tr_update_event_totals_update
AFTER UPDATE ON event_inventory
FOR EACH ROW
BEGIN
    UPDATE events 
    SET 
        broken_items_cost = (
            SELECT COALESCE(SUM(total_broken_cost), 0) 
            FROM event_inventory 
            WHERE event_id = NEW.event_id
        ),
        missing_items_cost = (
            SELECT COALESCE(SUM(total_missing_cost), 0) 
            FROM event_inventory 
            WHERE event_id = NEW.event_id
        )
    WHERE event_id = NEW.event_id;
    
    UPDATE events 
    SET grand_total = event_amount + broken_items_cost + missing_items_cost
    WHERE event_id = NEW.event_id;
END//
DELIMITER ;

-- =====================================================
-- 5. QUOTATIONS TABLE
-- Professional quotation management with detailed tracking
-- =====================================================
CREATE TABLE quotations (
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
    discount_type ENUM('none', 'percentage', 'fixed') NOT NULL DEFAULT 'none',
    discount_value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_reason VARCHAR(255),
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    advance_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    remaining_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    payment_status ENUM('Pending', 'Partial', 'Paid') NOT NULL DEFAULT 'Pending',
    quotation_status ENUM('Draft', 'Sent', 'Approved', 'Cancelled') NOT NULL DEFAULT 'Draft',
    items_data JSON,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_quote_number (quote_number),
    INDEX idx_client_name (client_name),
    INDEX idx_event_date (event_date),
    INDEX idx_quotation_status (quotation_status),
    INDEX idx_payment_status (payment_status),
    INDEX idx_number_of_guests (number_of_guests),
    
    CONSTRAINT chk_quotation_amounts CHECK (
        sub_total >= 0 AND 
        discount_amount >= 0 AND 
        total_amount >= 0 AND 
        advance_paid >= 0 AND 
        remaining_amount >= 0 AND
        advance_paid <= total_amount
    ),
    CONSTRAINT chk_number_of_guests CHECK (number_of_guests >= 0)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- =====================================================
-- SCHEMA VALIDATION COMPLETE
-- Database ready for AH CATERING system implementation
-- =====================================================
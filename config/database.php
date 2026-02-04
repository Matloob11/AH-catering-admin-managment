<?php
/**
 * AH CATERING - Database Configuration
 * Secure database connection for internal catering management system
 */

// Prevent direct access
if (!defined('SYSTEM_ACCESS')) {
    die('Direct access not permitted');
}

class Database {
    private $host = '127.0.0.1';  // Use IP instead of localhost
    private $port = '3306';       // Default MySQL port
    private $dbname = 'ah_cateringkiro';
    private $username = 'root';
    private $password = '';
    private $connection = null;
    
    /**
     * Get database connection using PDO
     * @return PDO|null
     */
    public function getConnection() {
        if ($this->connection === null) {
            // Try multiple connection methods
            $connection_attempts = [
                ['host' => '127.0.0.1', 'port' => '3306'],
                ['host' => 'localhost', 'port' => '3306'],
                ['host' => '127.0.0.1', 'port' => '3307'],
                ['host' => 'localhost', 'port' => '3307'],
            ];
            
            $connected = false;
            $last_error = '';
            
            foreach ($connection_attempts as $attempt) {
                try {
                    // Try to connect without specifying database first
                    $dsn_test = "mysql:host={$attempt['host']};port={$attempt['port']};charset=utf8mb4";
                    $test_connection = new PDO($dsn_test, $this->username, $this->password, [
                        PDO::ATTR_TIMEOUT => 5,
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
                    ]);
                    
                    // If we get here, connection worked
                    $this->host = $attempt['host'];
                    $this->port = $attempt['port'];
                    
                    // Check if database exists, if not create it
                    $stmt = $test_connection->prepare("CREATE DATABASE IF NOT EXISTS `{$this->dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $stmt->execute();
                    
                    // Now connect to the specific database
                    $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
                    $options = [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
                        PDO::ATTR_TIMEOUT => 10
                    ];
                    
                    $this->connection = new PDO($dsn, $this->username, $this->password, $options);
                    $connected = true;
                    break;
                    
                } catch (PDOException $e) {
                    $last_error = $e->getMessage();
                    continue; // Try next connection method
                }
            }
            
            if (!$connected) {
                // Show detailed error information
                $error_msg = "Database connection failed after trying multiple methods.<br>";
                $error_msg .= "Last error: " . $last_error . "<br><br>";
                $error_msg .= "<strong>Please check:</strong><br>";
                $error_msg .= "1. XAMPP MySQL service is running (should show 'Running' in green)<br>";
                $error_msg .= "2. MySQL port in XAMPP (usually 3306 or 3307)<br>";
                $error_msg .= "3. No other applications using MySQL ports<br>";
                $error_msg .= "4. Windows Firewall is not blocking MySQL<br><br>";
                $error_msg .= "<strong>Connection attempts tried:</strong><br>";
                foreach ($connection_attempts as $attempt) {
                    $error_msg .= "- {$attempt['host']}:{$attempt['port']}<br>";
                }
                
                error_log("Database connection failed: " . $last_error);
                die($error_msg);
            }
        }
        
        return $this->connection;
    }
    
    /**
     * Close database connection
     */
    public function closeConnection() {
        $this->connection = null;
    }
}
?>
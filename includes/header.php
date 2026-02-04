<?php
/**
 * AH CATERING - Professional Sidebar Header
 * Modern admin dashboard with sidebar navigation
 */

// Force clean output before header
if (function_exists('forceCleanOutput')) {
    forceCleanOutput();
}

// Completely suppress all errors for clean header display
error_reporting(0);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 0);

// Ensure this file is included properly
if (!defined('SYSTEM_ACCESS')) {
    die('Direct access not permitted');
}

// Get current page name for active navigation
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'AH Catering Management'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/unified_styles.css" rel="stylesheet">
    
    <?php if (isset($print_mode) && $print_mode): ?>
    <style>
        @media print {
            .no-print { display: none !important; }
            .sidebar, .topbar { display: none !important; }
            body { background: white !important; }
            .main-content { margin-left: 0 !important; }
            .card { border: none !important; box-shadow: none !important; }
            .table { font-size: 12px; }
            .invoice-header { border-bottom: 2px solid #000; margin-bottom: 20px; }
        }
        @page {
            margin: 1in;
            size: A4;
        }
    </style>
    <?php endif; ?>
</head>
<body class="<?php echo (isset($print_mode) && $print_mode) ? 'bg-white' : 'bg-light'; ?>">
    <?php if (!isset($print_mode) || !$print_mode): ?>
    
    <?php if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in']): ?>
    <!-- Professional Sidebar -->
    <div class="sidebar no-print" id="sidebar">
        <div class="sidebar-header">
            <div class="d-flex align-items-center p-3">
                <img src="assets/css/logo.jpg" alt="AH Catering Logo" style="max-width:60px; max-height:40px; width:auto; height:auto; object-fit:contain;" class="me-2" onerror="this.style.display='none'">
                <div class="sidebar-brand">
                    <h5 class="mb-0 text-white fw-bold">AH CATERING</h5>
                    <small class="text-light opacity-75">Management System</small>
                </div>
            </div>
        </div>
        
        <div class="sidebar-menu">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">
                        <i class="bi bi-speedometer2 me-2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'events' ? 'active' : ''; ?>" href="events.php">
                        <i class="bi bi-calendar-event me-2"></i>
                        <span>Events</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'event_generator' ? 'active' : ''; ?>" href="event_generator.php">
                        <i class="bi bi-magic me-2"></i>
                        <span>Event Generator</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'quotations' ? 'active' : ''; ?>" href="quotations.php">
                        <i class="bi bi-file-earmark-text me-2"></i>
                        <span>Quotations</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'inventory' ? 'active' : ''; ?>" href="inventory.php">
                        <i class="bi bi-boxes me-2"></i>
                        <span>Inventory</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'billing' ? 'active' : ''; ?>" href="billing.php">
                        <i class="bi bi-receipt me-2"></i>
                        <span>Billing</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'reports' ? 'active' : ''; ?>" href="reports.php">
                        <i class="bi bi-graph-up me-2"></i>
                        <span>Reports</span>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="sidebar-footer">
            <div class="p-3">
                <div class="user-info text-center">
                    <div class="user-avatar mb-2">
                        <i class="bi bi-person-circle text-light" style="font-size: 2rem;"></i>
                    </div>
                    <div class="user-details">
                        <small class="text-light opacity-75 d-block">Welcome back,</small>
                        <span class="text-white fw-semibold">
                            <?php 
                            try {
                                echo htmlspecialchars(function_exists('getCurrentAdminUsername') ? getCurrentAdminUsername() : 'admin');
                            } catch (Exception $e) {
                                echo 'admin';
                            }
                            ?>
                        </span>
                    </div>
                    <a href="logout.php" class="btn btn-outline-light btn-sm mt-2 w-100">
                        <i class="bi bi-box-arrow-right me-1"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Bar -->
    <div class="topbar no-print">
        <div class="d-flex align-items-center justify-content-between">
            <button class="btn btn-link text-dark sidebar-toggle" id="sidebarToggle">
                <i class="bi bi-list fs-4"></i>
            </button>
            
            <div class="topbar-right d-flex align-items-center">
                <span class="text-muted me-3">
                    <i class="bi bi-calendar3 me-1"></i>
                    <?php echo date('M j, Y'); ?>
                </span>
                <span class="text-muted">
                    <i class="bi bi-clock me-1"></i>
                    <span id="currentTime"></span>
                </span>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="main-content" id="mainContent">
    <?php else: ?>
    <!-- Login Page Layout -->
    <div class="login-layout">
    <?php endif; ?>
    
    <?php endif; ?>
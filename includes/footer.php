<?php
/**
 * AH CATERING - Professional Footer
 * Footer for sidebar layout
 */

// Ensure this file is included properly
if (!defined('SYSTEM_ACCESS')) {
    die('Direct access not permitted');
}
?>
    
    <?php if (!isset($print_mode) || !$print_mode): ?>
    <?php if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in']): ?>
    </div> <!-- End main-content -->
    
    <footer class="main-footer no-print">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0 text-muted">&copy; <?php echo date('Y'); ?> AH Catering Management System</p>
                </div>
                <div class="col-md-6 text-end">
                    <p class="mb-0 text-muted">Version 1.0 | Professional Edition</p>
                </div>
            </div>
        </div>
    </footer>
    <?php else: ?>
    </div> <!-- End login-layout -->
    <?php endif; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- PDF Generation Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    
    <!-- Sidebar Toggle Script -->
    <script>
        // Sidebar toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            if (sidebarToggle && sidebar && mainContent) {
                sidebarToggle.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        // Mobile: Show/hide sidebar
                        sidebar.classList.toggle('show');
                    } else {
                        // Desktop: Collapse/expand sidebar
                        sidebar.classList.toggle('collapsed');
                        mainContent.classList.toggle('expanded');
                    }
                });
            }
            
            // Close sidebar on mobile when clicking outside
            document.addEventListener('click', function(e) {
                if (window.innerWidth <= 768) {
                    if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                        sidebar.classList.remove('show');
                    }
                }
            });
            
            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    sidebar.classList.remove('show');
                }
            });
            
            // Update current time
            function updateTime() {
                const now = new Date();
                const timeString = now.toLocaleTimeString('en-US', { 
                    hour12: true, 
                    hour: '2-digit', 
                    minute: '2-digit' 
                });
                const timeElement = document.getElementById('currentTime');
                const dashboardTimeElement = document.getElementById('dashboardTime');
                
                if (timeElement) {
                    timeElement.textContent = timeString;
                }
                if (dashboardTimeElement) {
                    dashboardTimeElement.textContent = timeString;
                }
            }
            
            updateTime();
            setInterval(updateTime, 1000);
            
            // Dashboard specific functions
            function refreshDashboardStats() {
                // This function can be used to refresh dashboard statistics via AJAX
                // For now, we'll just update the time and add a subtle animation
                const statCards = document.querySelectorAll('.stat-card');
                statCards.forEach((card, index) => {
                    setTimeout(() => {
                        card.style.transform = 'scale(1.02)';
                        setTimeout(() => {
                            card.style.transform = 'scale(1)';
                        }, 200);
                    }, index * 100);
                });
            }
            
            // Auto-refresh dashboard every 5 minutes
            if (window.location.pathname.includes('dashboard.php')) {
                setInterval(() => {
                    refreshDashboardStats();
                }, 300000); // 5 minutes
            }
            
            // Add loading animation to quick action buttons
            const quickActionBtns = document.querySelectorAll('.btn');
            quickActionBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    if (!this.classList.contains('loading')) {
                        this.classList.add('loading');
                        const originalText = this.innerHTML;
                        this.innerHTML = '<i class="bi bi-arrow-clockwise spin me-2"></i>Loading...';
                        
                        setTimeout(() => {
                            this.innerHTML = originalText;
                            this.classList.remove('loading');
                        }, 1000);
                    }
                });
            });
            
            // Add smooth scrolling to sidebar links
            const sidebarLinks = document.querySelectorAll('.sidebar .nav-link');
            sidebarLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 768) {
                        sidebar.classList.remove('show');
                    }
                });
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
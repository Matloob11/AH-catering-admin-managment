<?php
/**
 * AH CATERING - PDF Viewer
 * Shows PDF in browser with download option
 */

// Define system access constant
define('SYSTEM_ACCESS', true);

// Start session
session_start();

// Include required files
require_once 'includes/functions.php';

// Require login
requireLogin();

// Get parameters
$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? 'view'; // 'view' or 'download'

if ($id <= 0) {
    die('Invalid ID provided');
}

if (!in_array($type, ['invoice', 'quotation'])) {
    die('Invalid PDF type');
}

// If action is download, redirect to download
if ($action === 'download') {
    header("Location: tcpdf_download.php?type=$type&id=$id");
    exit();
}

$page_title = ucfirst($type) . ' PDF Viewer - AH Catering';
include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- PDF Viewer Header -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">
                                <i class="bi bi-file-earmark-pdf text-danger me-2"></i>
                                <?php echo ucfirst($type); ?> PDF Preview
                            </h5>
                            <small class="text-muted">Preview and download your PDF document</small>
                        </div>
                        <div class="btn-group" role="group">
                            <a href="<?php echo $type === 'quotation' ? 'quotations.php' : 'events.php'; ?>" 
                               class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i>Back
                            </a>
                            <button onclick="downloadPDF()" class="btn btn-success">
                                <i class="bi bi-download me-1"></i>Download PDF
                            </button>
                            <button onclick="openPDFNewTab()" class="btn btn-info">
                                <i class="bi bi-box-arrow-up-right me-1"></i>Open in New Tab
                            </button>
                            <a href="tcpdf_download.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>" 
                               class="btn btn-warning">
                                <i class="bi bi-download me-1"></i>Direct Download
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PDF Embed Container -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="pdf-container" style="height: 80vh;">
                        <embed src="tcpdf_download.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>&inline=1" 
                               type="application/pdf" 
                               width="100%" 
                               height="100%"
                               style="border: none;">
                        
                        <!-- Fallback for browsers that don't support embed -->
                        <div class="text-center p-5" style="display: none;" id="pdfFallback">
                            <i class="bi bi-file-earmark-pdf text-danger" style="font-size: 4rem;"></i>
                            <h4 class="mt-3">PDF Preview Not Available</h4>
                            <p class="text-muted">Your browser doesn't support PDF preview or there was an error loading the PDF.</p>
                            <div class="btn-group" role="group">
                                <button onclick="downloadPDF()" class="btn btn-success btn-lg">
                                    <i class="bi bi-download me-2"></i>Download PDF
                                </button>
                                <a href="tcpdf_download.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>" 
                                   class="btn btn-warning btn-lg">
                                    <i class="bi bi-download me-2"></i>Direct Download
                                </a>
                            </div>
                            <div class="mt-3">
                                <a href="tcpdf_download.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>&debug=1" 
                                   class="btn btn-outline-info btn-sm" target="_blank">
                                    <i class="bi bi-bug me-1"></i>Debug PDF Generation
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function downloadPDF() {
    // Create download link
    const downloadUrl = 'tcpdf_download.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>';
    
    // Create temporary link and trigger download
    const link = document.createElement('a');
    link.href = downloadUrl;
    link.download = '';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    // Show success message
    setTimeout(() => {
        alert('PDF downloaded successfully! The file will open automatically.');
    }, 500);
}

function openPDFNewTab() {
    const pdfUrl = 'tcpdf_download.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>&inline=1';
    window.open(pdfUrl, '_blank');
}

// Check if PDF embed is working
document.addEventListener('DOMContentLoaded', function() {
    const embed = document.querySelector('embed');
    const fallback = document.getElementById('pdfFallback');
    
    // Show fallback immediately if embed fails to load
    embed.addEventListener('error', function() {
        embed.style.display = 'none';
        fallback.style.display = 'block';
    });
    
    // Also check after 2 seconds if PDF doesn't load
    setTimeout(() => {
        if (embed.offsetHeight === 0 || embed.clientHeight === 0) {
            embed.style.display = 'none';
            fallback.style.display = 'block';
        }
    }, 2000);
    
    // Test PDF URL directly
    fetch('tcpdf_download.php?type=<?php echo $type; ?>&id=<?php echo $id; ?>&inline=1')
        .then(response => {
            if (!response.ok) {
                throw new Error('PDF generation failed');
            }
            return response.blob();
        })
        .catch(error => {
            console.error('PDF Error:', error);
            embed.style.display = 'none';
            fallback.style.display = 'block';
        });
});
</script>

<?php include 'includes/footer.php'; ?>
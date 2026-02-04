<?php
/**
 * Simple Logo Test for PDF
 */

define('SYSTEM_ACCESS', true);
session_start();

// Include required files
require_once 'includes/functions.php';
require_once 'config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    die('Please login first');
}

// Test logo paths
$logo_paths = [
    'assets/css/logo.jpg',
    './assets/css/logo.jpg',
    __DIR__ . '/assets/css/logo.jpg',
    realpath('assets/css/logo.jpg')
];

echo "<h2>Logo Path Test Results</h2>";
echo "<table border='1'>";
echo "<tr><th>Path</th><th>Exists</th><th>Size</th></tr>";

$working_path = null;
foreach ($logo_paths as $path) {
    if ($path === false) continue;
    
    $exists = file_exists($path);
    $size = $exists ? filesize($path) : 0;
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($path) . "</td>";
    echo "<td>" . ($exists ? 'YES' : 'NO') . "</td>";
    echo "<td>" . $size . "</td>";
    echo "</tr>";
    
    if ($exists && !$working_path) {
        $working_path = $path;
    }
}
echo "</table>";

if (!$working_path) {
    die('<p style="color: red;">No working logo path found!</p>');
}

echo "<p style='color: green;'>Working logo path: " . htmlspecialchars($working_path) . "</p>";

// Test TCPDF with logo
try {
    require_once __DIR__ . '/TCPDF-main/tcpdf.php';
    
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('AH Catering Test');
    $pdf->SetTitle('Logo Test PDF');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 20, 15);
    $pdf->AddPage();
    
    // Test logo insertion
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'Logo Test PDF', 0, 1, 'C');
    $pdf->Ln(10);
    
    // Try to add logo
    if (file_exists($working_path)) {
        $pdf->Cell(0, 10, 'Adding logo from: ' . $working_path, 0, 1, 'L');
        $pdf->Ln(5);
        
        try {
            $pdf->Image($working_path, 15, 50, 30, 25, 'JPG', '', 'T', false, 300);
            $pdf->SetXY(50, 55);
            $pdf->Cell(0, 10, 'Logo added successfully!', 0, 1, 'L');
        } catch (Exception $e) {
            $pdf->SetXY(15, 55);
            $pdf->Cell(0, 10, 'Error adding logo: ' . $e->getMessage(), 0, 1, 'L');
        }
    } else {
        $pdf->Cell(0, 10, 'Logo file not found!', 0, 1, 'L');
    }
    
    // Output PDF
    $pdf->Output('logo_test.pdf', 'I');
    
} catch (Exception $e) {
    echo "<p style='color: red;'>TCPDF Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
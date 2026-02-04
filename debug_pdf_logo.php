<?php
/**
 * Debug PDF Logo Issues
 * Check logo file paths and existence
 */

define('SYSTEM_ACCESS', true);

echo "<h2>PDF Logo Debug Information</h2>";

// Check current working directory
echo "<h3>Current Working Directory:</h3>";
echo "<p>" . getcwd() . "</p>";

// Check logo file paths
$paths_to_check = [
    'assets/css/logo.jpg',
    __DIR__ . '/assets/css/logo.jpg',
    __DIR__ . '/../assets/css/logo.jpg',
    realpath('assets/css/logo.jpg'),
    realpath(__DIR__ . '/assets/css/logo.jpg'),
    realpath(__DIR__ . '/../assets/css/logo.jpg')
];

echo "<h3>Logo File Path Tests:</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Path</th><th>Exists</th><th>Readable</th><th>Size</th></tr>";

foreach ($paths_to_check as $path) {
    if ($path === false || $path === null) {
        continue;
    }
    
    $exists = file_exists($path) ? 'YES' : 'NO';
    $readable = is_readable($path) ? 'YES' : 'NO';
    $size = file_exists($path) ? filesize($path) . ' bytes' : 'N/A';
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($path) . "</td>";
    echo "<td style='color: " . ($exists === 'YES' ? 'green' : 'red') . ";'>" . $exists . "</td>";
    echo "<td style='color: " . ($readable === 'YES' ? 'green' : 'red') . ";'>" . $readable . "</td>";
    echo "<td>" . $size . "</td>";
    echo "</tr>";
}

echo "</table>";

// Check signature file paths
$signature_paths = [
    'assets/css/ah-catering-signature.jpg',
    __DIR__ . '/assets/css/ah-catering-signature.jpg',
    __DIR__ . '/../assets/css/ah-catering-signature.jpg',
    realpath('assets/css/ah-catering-signature.jpg'),
    realpath(__DIR__ . '/assets/css/ah-catering-signature.jpg'),
    realpath(__DIR__ . '/../assets/css/ah-catering-signature.jpg')
];

echo "<h3>Signature File Path Tests:</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Path</th><th>Exists</th><th>Readable</th><th>Size</th></tr>";

foreach ($signature_paths as $path) {
    if ($path === false || $path === null) {
        continue;
    }
    
    $exists = file_exists($path) ? 'YES' : 'NO';
    $readable = is_readable($path) ? 'YES' : 'NO';
    $size = file_exists($path) ? filesize($path) . ' bytes' : 'N/A';
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($path) . "</td>";
    echo "<td style='color: " . ($exists === 'YES' ? 'green' : 'red') . ";'>" . $exists . "</td>";
    echo "<td style='color: " . ($readable === 'YES' ? 'green' : 'red') . ";'>" . $readable . "</td>";
    echo "<td>" . $size . "</td>";
    echo "</tr>";
}

echo "</table>";

// Check directory structure
echo "<h3>Directory Structure:</h3>";
echo "<pre>";
function listDirectory($dir, $prefix = '') {
    if (!is_dir($dir)) {
        return;
    }
    
    $files = scandir($dir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        
        $path = $dir . '/' . $file;
        echo $prefix . $file;
        
        if (is_dir($path)) {
            echo " (DIR)\n";
            if ($prefix === '' || $prefix === '  ') { // Only go 2 levels deep
                listDirectory($path, $prefix . '  ');
            }
        } else {
            echo " (" . filesize($path) . " bytes)\n";
        }
    }
}

listDirectory('.');
echo "</pre>";

// Test TCPDF path resolution
echo "<h3>TCPDF Path Resolution Test:</h3>";
$tcpdf_logo_path = __DIR__ . '/../assets/css/logo.jpg';
echo "<p>TCPDF Logo Path: " . htmlspecialchars($tcpdf_logo_path) . "</p>";
echo "<p>Resolved Path: " . htmlspecialchars(realpath($tcpdf_logo_path)) . "</p>";
echo "<p>File Exists: " . (file_exists($tcpdf_logo_path) ? 'YES' : 'NO') . "</p>";

// Test from includes directory perspective
echo "<h3>From includes/ Directory Perspective:</h3>";
$includes_logo_path = __DIR__ . '/includes/../assets/css/logo.jpg';
echo "<p>Includes Logo Path: " . htmlspecialchars($includes_logo_path) . "</p>";
echo "<p>Resolved Path: " . htmlspecialchars(realpath($includes_logo_path)) . "</p>";
echo "<p>File Exists: " . (file_exists($includes_logo_path) ? 'YES' : 'NO') . "</p>";

echo "<h3>Recommendations:</h3>";
echo "<ul>";
echo "<li>Use the path that shows 'YES' for both Exists and Readable</li>";
echo "<li>Make sure the web server has read permissions on the assets directory</li>";
echo "<li>Check if the logo file is not corrupted</li>";
echo "<li>Verify the file format is supported (JPG/JPEG)</li>";
echo "</ul>";
?>
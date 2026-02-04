<?php
/**
 * AH CATERING - Simple PDF Generator
 * Fallback PDF generator when mPDF is not available
 * Creates basic PDF files without external dependencies
 */

// Prevent direct access
if (!defined('SYSTEM_ACCESS')) {
    die('Direct access not permitted');
}

class SimplePDFGenerator {
    private $html = '';
    private $filename = 'document.pdf';
    
    public function WriteHTML($html) {
        $this->html = $html;
    }
    
    public function Output($filename = '', $mode = 'D') {
        if (!empty($filename)) {
            $this->filename = $filename;
        }
        
        // Convert HTML to structured text for PDF
        $pdf_content = $this->generatePDF($this->html);
        
        if ($mode === 'D') {
            // Clean any output buffer first
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            // Force download with proper headers
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $this->filename . '"');
            header('Content-Length: ' . strlen($pdf_content));
            header('Content-Transfer-Encoding: binary');
            header('Accept-Ranges: bytes');
            header('Cache-Control: private, no-transform, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            // Output the PDF content
            echo $pdf_content;
            exit();
        }
        
        return $pdf_content;
    }
    
    private function generatePDF($html) {
        // Extract structured data from HTML
        $data = $this->extractDataFromHTML($html);
        
        // Generate PDF structure
        $pdf = "%PDF-1.4\n";
        
        // Create content stream
        $content_stream = $this->createContentStream($data);
        
        // Build PDF objects
        $objects = [];
        
        // Object 1: Catalog
        $objects[1] = "1 0 obj\n<<\n/Type /Catalog\n/Pages 2 0 R\n>>\nendobj\n";
        
        // Object 2: Pages
        $objects[2] = "2 0 obj\n<<\n/Type /Pages\n/Kids [3 0 R]\n/Count 1\n>>\nendobj\n";
        
        // Object 3: Page
        $objects[3] = "3 0 obj\n<<\n/Type /Page\n/Parent 2 0 R\n/MediaBox [0 0 612 792]\n/Contents 4 0 R\n/Resources <<\n/Font <<\n/F1 5 0 R\n/F2 6 0 R\n>>\n>>\n>>\nendobj\n";
        
        // Object 4: Content Stream
        $objects[4] = "4 0 obj\n<<\n/Length " . strlen($content_stream) . "\n>>\nstream\n" . $content_stream . "endstream\nendobj\n";
        
        // Object 5: Regular Font
        $objects[5] = "5 0 obj\n<<\n/Type /Font\n/Subtype /Type1\n/BaseFont /Helvetica\n>>\nendobj\n";
        
        // Object 6: Bold Font
        $objects[6] = "6 0 obj\n<<\n/Type /Font\n/Subtype /Type1\n/BaseFont /Helvetica-Bold\n>>\nendobj\n";
        
        // Calculate positions and build PDF
        $positions = [];
        $current_pos = 9; // After %PDF-1.4\n
        
        for ($i = 1; $i <= 6; $i++) {
            $positions[$i] = $current_pos;
            $pdf .= $objects[$i];
            $current_pos += strlen($objects[$i]);
        }
        
        // Cross-reference table
        $xref_pos = strlen($pdf);
        $pdf .= "xref\n0 7\n";
        $pdf .= "0000000000 65535 f \n";
        
        for ($i = 1; $i <= 6; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $positions[$i]);
        }
        
        // Trailer
        $pdf .= "trailer\n<<\n/Size 7\n/Root 1 0 R\n>>\nstartxref\n" . $xref_pos . "\n%%EOF\n";
        
        return $pdf;
    }
    
    private function extractDataFromHTML($html) {
        $data = [
            'title' => 'AH CATERING',
            'subtitle' => 'EVENT & FARM HOUSE',
            'document_type' => 'DOCUMENT',
            'content_lines' => []
        ];
        
        // Extract title
        if (preg_match('/<h1[^>]*class="company-name"[^>]*>(.*?)<\/h1>/is', $html, $matches)) {
            $data['title'] = strip_tags($matches[1]);
        }
        
        // Extract subtitle
        if (preg_match('/<div[^>]*class="company-tagline"[^>]*>(.*?)<\/div>/is', $html, $matches)) {
            $data['subtitle'] = strip_tags($matches[1]);
        }
        
        // Extract document type
        if (preg_match('/<div[^>]*class="document-title"[^>]*>(.*?)<\/div>/is', $html, $matches)) {
            $data['document_type'] = strip_tags($matches[1]);
        } elseif (strpos($html, 'INVOICE') !== false) {
            $data['document_type'] = 'INVOICE';
        } elseif (strpos($html, 'QUOTATION') !== false) {
            $data['document_type'] = 'QUOTATION';
        }
        
        // Extract content lines
        $content_lines = [];
        
        // Extract details
        if (preg_match('/<div[^>]*class="details-section"[^>]*>(.*?)<\/div>/is', $html, $matches)) {
            preg_match_all('/<div[^>]*class="detail-line"[^>]*>(.*?)<\/div>/is', $matches[1], $detail_matches);
            foreach ($detail_matches[1] as $detail) {
                $content_lines[] = strip_tags($detail);
            }
        }
        
        // Extract table data
        if (preg_match('/<table[^>]*class="[^"]*table[^"]*"[^>]*>(.*?)<\/table>/is', $html, $matches)) {
            $table_content = $matches[1];
            
            // Extract headers
            if (preg_match('/<thead[^>]*>(.*?)<\/thead>/is', $table_content, $thead_matches)) {
                preg_match_all('/<th[^>]*>(.*?)<\/th>/is', $thead_matches[1], $th_matches);
                $headers = [];
                foreach ($th_matches[1] as $th) {
                    $headers[] = strip_tags($th);
                }
                $content_lines[] = implode(' | ', $headers);
                $content_lines[] = str_repeat('-', 60);
            }
            
            // Extract rows
            if (preg_match('/<tbody[^>]*>(.*?)<\/tbody>/is', $table_content, $tbody_matches)) {
                preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $tbody_matches[1], $tr_matches);
                foreach ($tr_matches[1] as $tr) {
                    preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $tr, $td_matches);
                    $row = [];
                    foreach ($td_matches[1] as $td) {
                        $cell_text = strip_tags($td);
                        $cell_text = preg_replace('/\s+/', ' ', $cell_text);
                        $row[] = trim($cell_text);
                    }
                    if (!empty(array_filter($row))) {
                        $content_lines[] = implode(' | ', $row);
                    }
                }
            }
        }
        
        // Extract summary
        if (preg_match('/<table[^>]*class="[^"]*summary-table[^"]*"[^>]*>(.*?)<\/table>/is', $html, $matches)) {
            $content_lines[] = '';
            $content_lines[] = 'BILLING SUMMARY';
            $content_lines[] = str_repeat('-', 40);
            
            preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $matches[1], $tr_matches);
            foreach ($tr_matches[1] as $tr) {
                preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $tr, $td_matches);
                if (count($td_matches[1]) >= 2) {
                    $label = strip_tags($td_matches[1][0]);
                    $amount = strip_tags($td_matches[1][1]);
                    $content_lines[] = $label . ': ' . $amount;
                }
            }
        }
        
        // Extract footer
        if (preg_match('/<div[^>]*class="footer"[^>]*>(.*?)<\/div>/is', $html, $matches)) {
            $content_lines[] = '';
            preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $matches[1], $p_matches);
            foreach ($p_matches[1] as $p) {
                $line = strip_tags($p);
                $line = preg_replace('/\s+/', ' ', trim($line));
                if (!empty($line)) {
                    $content_lines[] = $line;
                }
            }
        }
        
        $data['content_lines'] = $content_lines;
        return $data;
    }
    
    private function createContentStream($data) {
        $stream = "BT\n";
        $y_pos = 750;
        
        // Title
        $stream .= "/F2 24 Tf\n";
        $stream .= "50 " . $y_pos . " Td\n";
        $stream .= "(" . $this->escapePDFString($data['title']) . ") Tj\n";
        $y_pos -= 30;
        
        // Subtitle
        $stream .= "/F1 12 Tf\n";
        $stream .= "0 -30 Td\n";
        $stream .= "(" . $this->escapePDFString($data['subtitle']) . ") Tj\n";
        $y_pos -= 25;
        
        // Document type
        $stream .= "/F2 18 Tf\n";
        $stream .= "0 -25 Td\n";
        $stream .= "(" . $this->escapePDFString($data['document_type']) . ") Tj\n";
        $y_pos -= 35;
        
        // Separator
        $stream .= "/F1 10 Tf\n";
        $stream .= "0 -35 Td\n";
        $stream .= "(" . str_repeat('-', 70) . ") Tj\n";
        $y_pos -= 25;
        
        // Content lines
        foreach ($data['content_lines'] as $line) {
            if ($y_pos < 100) break; // Prevent overflow
            
            $stream .= "0 -15 Td\n";
            
            // Use bold for headers and totals
            if (strpos(strtoupper($line), 'TOTAL') !== false || 
                strpos($line, '|') === false && !empty(trim($line)) && 
                strpos($line, ':') === false) {
                $stream .= "/F2 10 Tf\n";
            } else {
                $stream .= "/F1 9 Tf\n";
            }
            
            $stream .= "(" . $this->escapePDFString($line) . ") Tj\n";
            $y_pos -= 15;
        }
        
        $stream .= "ET\n";
        return $stream;
    }
    
    private function escapePDFString($string) {
        $string = strip_tags($string);
        $string = html_entity_decode($string, ENT_QUOTES, 'UTF-8');
        $string = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $string);
        $string = preg_replace('/[^\x20-\x7E]/', '', $string);
        return $string;
    }
}
?>
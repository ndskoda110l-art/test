<?php
/**
 * PDF Generation Endpoint - Label Factory PWA
 * Generates 68×38 mm product labels with Slovak diacritics support
 * Uses FPDF library
 */

header('Content-Type: application/pdf');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once(__DIR__ . '/../lib/fpdf.php');

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['labelData']) || !isset($input['mode'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'Missing required parameters'
    ]);
    exit;
}

$labelData = $input['labelData'];
$mode = $input['mode']; // 'single' or 'batch'

// Generate PDF
try {
    if ($mode === 'batch') {
        $pdf = generateBatchPDF($labelData);
    } else {
        $pdf = generateSinglePDF($labelData);
    }

    // Output PDF
    $filename = generateFilename($labelData);
    $pdf->Output('D', $filename);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Generate single 68×38 mm label
 */
function generateSinglePDF($data) {
    // Create PDF with exact label dimensions (68mm × 38mm)
    $pdf = new FPDF('L', 'mm', array(68, 38));
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    // Margins
    $pdf->SetMargins(2, 2, 2);

    // Title: Brand + Product Name
    $pdf->SetFont('Helvetica', 'B', 9);
    $brandProduct = trim($data['brand'] . ' ' . $data['productName']);
    $pdf->Cell(64, 5, utf8_decode($brandProduct), 0, 1, 'L');

    // Purpose/Usage
    if (!empty($data['purpose'])) {
        $pdf->SetFont('Helvetica', '', 7);
        $pdf->MultiCell(64, 3, utf8_decode(truncateText($data['purpose'], 150)), 0, 'L');
        $pdf->Ln(1);
    }

    // Instructions
    if (!empty($data['instructions'])) {
        $pdf->SetFont('Helvetica', '', 6);
        $pdf->MultiCell(64, 3, utf8_decode(truncateText($data['instructions'], 180)), 0, 'L');
        $pdf->Ln(1);
    }

    // Warning
    if (!empty($data['warning'])) {
        $pdf->SetFont('Helvetica', 'B', 6);
        $pdf->Cell(2, 3, utf8_decode('⚠'), 0, 0, 'L');
        $pdf->MultiCell(62, 3, utf8_decode(truncateText($data['warning'], 100)), 0, 'L');
        $pdf->Ln(1);
    }

    // Separator line
    $pdf->SetY($pdf->GetY() + 1);
    $pdf->SetLineWidth(0.2);
    $pdf->Line(2, $pdf->GetY(), 66, $pdf->GetY());
    $pdf->SetY($pdf->GetY() + 1);

    // Importer (mandatory)
    $pdf->SetFont('Helvetica', '', 5);
    $importerLines = explode(', ', $data['importer']);
    foreach ($importerLines as $line) {
        $pdf->Cell(64, 2, utf8_decode($line), 0, 1, 'L');
    }

    return $pdf;
}

/**
 * Generate A4 batch with multiple labels (grid layout)
 */
function generateBatchPDF($data) {
    // A4 page in portrait
    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();

    // Label dimensions
    $labelWidth = 68;
    $labelHeight = 38;

    // Calculate grid (3 columns × 7 rows on A4)
    $cols = 3;
    $rows = 7;
    $marginX = 5;
    $marginY = 5;
    $spacingX = 2;
    $spacingY = 2;

    $startX = $marginX;
    $startY = $marginY;

    for ($row = 0; $row < $rows; $row++) {
        for ($col = 0; $col < $cols; $col++) {
            $x = $startX + ($col * ($labelWidth + $spacingX));
            $y = $startY + ($row * ($labelHeight + $spacingY));

            // Draw label border
            $pdf->Rect($x, $y, $labelWidth, $labelHeight);

            // Position cursor
            $pdf->SetXY($x + 2, $y + 2);

            // Render label content
            renderLabelContent($pdf, $data, $labelWidth - 4);
        }
    }

    return $pdf;
}

/**
 * Render label content (reusable for batch mode)
 */
function renderLabelContent(&$pdf, $data, $width) {
    $currentY = $pdf->GetY();

    // Title
    $pdf->SetFont('Helvetica', 'B', 9);
    $brandProduct = trim($data['brand'] . ' ' . $data['productName']);
    $pdf->Cell($width, 5, utf8_decode(substr($brandProduct, 0, 50)), 0, 1, 'L');

    // Purpose
    if (!empty($data['purpose'])) {
        $pdf->SetFont('Helvetica', '', 7);
        $pdf->MultiCell($width, 3, utf8_decode(substr($data['purpose'], 0, 100)), 0, 'L');
    }

    // Instructions
    if (!empty($data['instructions'])) {
        $pdf->SetFont('Helvetica', '', 6);
        $pdf->MultiCell($width, 2.5, utf8_decode(substr($data['instructions'], 0, 120)), 0, 'L');
    }

    // Warning
    if (!empty($data['warning'])) {
        $pdf->SetFont('Helvetica', 'B', 6);
        $pdf->Cell($width, 2.5, utf8_decode('⚠ ' . substr($data['warning'], 0, 60)), 0, 1, 'L');
    }

    // Importer (compact)
    $pdf->SetFont('Helvetica', '', 4.5);
    $pdf->Cell($width, 2, utf8_decode($data['importer']), 0, 1, 'L');
}

/**
 * Truncate text to fit label
 */
function truncateText($text, $maxLength) {
    if (strlen($text) > $maxLength) {
        return substr($text, 0, $maxLength - 3) . '...';
    }
    return $text;
}

/**
 * Generate filename
 */
function generateFilename($data) {
    $date = date('Y-m-d');
    $brand = preg_replace('/[^A-Za-z0-9]/', '_', $data['brand']);
    $sku = preg_replace('/[^A-Za-z0-9]/', '_', $data['sku']);
    $lang = strtoupper($data['language']);

    return "{$brand}_{$sku}_{$lang}_{$date}.pdf";
}

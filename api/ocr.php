<?php
/**
 * OCR Endpoint - Label Factory PWA
 * Uses OCR.space API (free tier: 25,000 requests/month)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

// Configuration
define('OCR_API_KEY', 'K87899142388957'); // Free API key - replace with your own
define('OCR_API_URL', 'https://api.ocr.space/parse/image');

// Check if images were uploaded
if (!isset($_FILES['images']) || empty($_FILES['images']['tmp_name'])) {
    echo json_encode([
        'success' => false,
        'error' => 'No images uploaded'
    ]);
    exit;
}

$combinedText = '';
$totalConfidence = 0;
$imageCount = 0;

// Process each uploaded image
$files = $_FILES['images'];
$fileCount = is_array($files['tmp_name']) ? count($files['tmp_name']) : 1;

for ($i = 0; $i < $fileCount; $i++) {
    $tmpName = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
    $fileName = is_array($files['name']) ? $files['name'][$i] : $files['name'];
    $fileSize = is_array($files['size']) ? $files['size'][$i] : $files['size'];

    // Validate file
    if (!file_exists($tmpName) || $fileSize === 0) {
        continue;
    }

    // Preprocess image (grayscale, contrast enhancement)
    $processedImage = preprocessImage($tmpName);

    // Call OCR.space API
    $ocrResult = performOCR($processedImage);

    if ($ocrResult['success']) {
        $combinedText .= $ocrResult['text'] . "\n\n";
        $totalConfidence += $ocrResult['confidence'];
        $imageCount++;
    }

    // Clean up processed image
    if (file_exists($processedImage)) {
        unlink($processedImage);
    }
}

// Calculate average confidence
$avgConfidence = $imageCount > 0 ? $totalConfidence / $imageCount : 0;

// Return results
if ($imageCount > 0) {
    echo json_encode([
        'success' => true,
        'text' => trim($combinedText),
        'confidence' => round($avgConfidence, 2),
        'imagesProcessed' => $imageCount
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'OCR processing failed for all images'
    ]);
}

/**
 * Preprocess image for better OCR accuracy
 */
function preprocessImage($imagePath) {
    $outputPath = sys_get_temp_dir() . '/' . uniqid('ocr_') . '.jpg';

    // Load image
    $imageInfo = getimagesize($imagePath);
    $mimeType = $imageInfo['mime'];

    switch ($mimeType) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($imagePath);
            break;
        case 'image/png':
            $image = imagecreatefrompng($imagePath);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($imagePath);
            break;
        default:
            return $imagePath; // Return original if unknown type
    }

    if (!$image) {
        return $imagePath;
    }

    // Convert to grayscale
    imagefilter($image, IMG_FILTER_GRAYSCALE);

    // Increase contrast
    imagefilter($image, IMG_FILTER_CONTRAST, -30);

    // Sharpen
    imagefilter($image, IMG_FILTER_MEAN_REMOVAL);

    // Save processed image
    imagejpeg($image, $outputPath, 95);
    imagedestroy($image);

    return $outputPath;
}

/**
 * Perform OCR using OCR.space API
 */
function performOCR($imagePath) {
    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => OCR_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'apikey' => OCR_API_KEY,
            'language' => 'eng', // Auto-detect language
            'isOverlayRequired' => false,
            'detectOrientation' => true,
            'scale' => true,
            'OCREngine' => 2, // Engine 2 is more accurate
            'file' => new CURLFile($imagePath)
        ],
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($httpCode !== 200) {
        return [
            'success' => false,
            'error' => 'OCR API request failed'
        ];
    }

    $result = json_decode($response, true);

    if (!isset($result['ParsedResults'][0]['ParsedText'])) {
        return [
            'success' => false,
            'error' => 'No text found in image'
        ];
    }

    $parsedText = $result['ParsedResults'][0]['ParsedText'];
    $confidence = floatval($result['ParsedResults'][0]['TextOrientation'] ?? 0);

    return [
        'success' => true,
        'text' => $parsedText,
        'confidence' => $confidence
    ];
}

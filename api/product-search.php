<?php
/**
 * Product Search Endpoint - Label Factory PWA
 * Integrates with PrestaShop API
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Configuration - UPDATE THESE WITH YOUR PRESTASHOP CREDENTIALS
define('PS_API_URL', 'https://your-shop.com/api'); // Your PrestaShop API URL
define('PS_API_KEY', 'YOUR_PRESTASHOP_API_KEY'); // Your PrestaShop API key

// Get EAN from query string
$ean = isset($_GET['ean']) ? trim($_GET['ean']) : '';

if (empty($ean)) {
    echo json_encode([
        'success' => false,
        'error' => 'EAN parameter is required'
    ]);
    exit;
}

// Search product in PrestaShop
$product = searchProductByEAN($ean);

if ($product) {
    echo json_encode([
        'success' => true,
        'product' => $product
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Product not found'
    ]);
}

/**
 * Search product by EAN in PrestaShop
 */
function searchProductByEAN($ean) {
    // Note: This is a mock implementation
    // In production, implement actual PrestaShop API call

    // Example PrestaShop API call (uncomment and configure):
    /*
    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => PS_API_URL . '/products?filter[ean13]=' . urlencode($ean) . '&display=full&output_format=JSON',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . base64_encode(PS_API_KEY . ':')
        ],
        CURLOPT_TIMEOUT => 10
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        return null;
    }

    $result = json_decode($response, true);

    if (!isset($result['products'][0])) {
        return null;
    }

    $psProduct = $result['products'][0];

    return [
        'brand' => $psProduct['manufacturer_name'] ?? 'Unknown',
        'name' => $psProduct['name'] ?? 'Unknown Product',
        'sku' => $psProduct['reference'] ?? $ean,
        'ean' => $ean,
        'category' => $psProduct['category_name'] ?? ''
    ];
    */

    // Mock response for testing (remove in production)
    if (strlen($ean) >= 8) {
        return [
            'brand' => 'Test Brand',
            'name' => 'Test Product - ' . $ean,
            'sku' => 'SKU-' . substr($ean, 0, 6),
            'ean' => $ean,
            'category' => 'Auto Parts'
        ];
    }

    return null;
}

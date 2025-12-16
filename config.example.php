<?php
/**
 * Configuration File for Label Factory PWA
 * Copy this file to config.php and update with your credentials
 */

// OCR.space API Configuration
define('OCR_API_KEY', 'K87899142388957'); // Replace with your API key from https://ocr.space/ocrapi
define('OCR_API_URL', 'https://api.ocr.space/parse/image');

// LibreTranslate API Configuration
define('TRANSLATE_API_URL', 'https://libretranslate.com/translate'); // Free public instance
// For self-hosted: define('TRANSLATE_API_URL', 'https://your-libretranslate.com/translate');

// PrestaShop API Configuration (Optional)
define('PS_ENABLED', false); // Set to true to enable PrestaShop integration
define('PS_API_URL', 'https://your-shop.com/api'); // Your PrestaShop API URL
define('PS_API_KEY', 'YOUR_PRESTASHOP_API_KEY'); // Your PrestaShop API key

// PDF Configuration
define('PDF_LABEL_WIDTH', 68); // mm
define('PDF_LABEL_HEIGHT', 38); // mm
define('PDF_BATCH_COLS', 3); // Labels per row in batch mode
define('PDF_BATCH_ROWS', 7); // Rows per A4 page

// Company Information (Mandatory on all labels)
define('COMPANY_NAME', '4 CARS s.r.o.');
define('COMPANY_ADDRESS', 'Dobronivská cesta 1642/6');
define('COMPANY_CITY', '96001 Zvolen');
define('COMPANY_EMAIL', 'info@4cars.sk');

// Image Processing Limits
define('MAX_IMAGE_SIZE', 2097152); // 2MB in bytes
define('MAX_IMAGE_WIDTH', 2000); // pixels
define('JPEG_QUALITY', 85); // 0-100

// History Settings
define('MAX_HISTORY_ITEMS', 50); // Maximum items in localStorage history

// Debug Mode
define('DEBUG_MODE', false); // Set to true for development

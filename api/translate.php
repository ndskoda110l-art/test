<?php
/**
 * Translation Endpoint - Label Factory PWA
 * Uses LibreTranslate API (free unlimited)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

// Configuration
define('TRANSLATE_API_URL', 'https://libretranslate.com/translate');

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['text']) || !isset($input['targetLang'])) {
    echo json_encode([
        'success' => false,
        'error' => 'Missing required parameters'
    ]);
    exit;
}

$text = $input['text'];
$targetLang = $input['targetLang'];

// Auto-detect source language
$sourceLanguage = 'auto';

// Translate text
$translatedText = translateText($text, $sourceLanguage, $targetLang);

if ($translatedText !== false) {
    echo json_encode([
        'success' => true,
        'translatedText' => $translatedText,
        'targetLang' => $targetLang
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Translation failed'
    ]);
}

/**
 * Translate text using LibreTranslate API
 */
function translateText($text, $sourceLang, $targetLang) {
    // Map language codes
    $langMap = [
        'sk' => 'sk',
        'cs' => 'cs',
        'en' => 'en',
        'hu' => 'hu',
        'ro' => 'ro',
        'de' => 'de'
    ];

    $targetLangCode = $langMap[$targetLang] ?? 'sk';

    // If source is auto, detect language first
    if ($sourceLang === 'auto') {
        $sourceLang = detectLanguage($text);
    }

    // Don't translate if source and target are the same
    if ($sourceLang === $targetLangCode) {
        return $text;
    }

    $ch = curl_init();

    $postData = json_encode([
        'q' => $text,
        'source' => $sourceLang,
        'target' => $targetLangCode,
        'format' => 'text'
    ]);

    curl_setopt_array($ch, [
        CURLOPT_URL => TRANSLATE_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($postData)
        ],
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($httpCode !== 200) {
        // Fallback: return original text if translation fails
        return $text;
    }

    $result = json_decode($response, true);

    return $result['translatedText'] ?? $text;
}

/**
 * Detect source language
 */
function detectLanguage($text) {
    $ch = curl_init();

    $postData = json_encode([
        'q' => substr($text, 0, 500) // Use first 500 chars for detection
    ]);

    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://libretranslate.com/detect',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json'
        ],
        CURLOPT_TIMEOUT => 10
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if (isset($result[0]['language'])) {
        return $result[0]['language'];
    }

    return 'en'; // Default to English
}

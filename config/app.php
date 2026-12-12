<?php
/**
 * Application Configuration
 * Crop-Specific Weather & Spray Advisory App
 */

declare(strict_types=1);

// Load optional local overrides (never commit config/local.php to VCS)
$localConfigPath = __DIR__ . '/local.php';
$localConfig = is_file($localConfigPath) ? (array) require $localConfigPath : [];

define('APP_NAME', $localConfig['app_name'] ?? 'AgriPulse — Crop Weather & Spray Advisory');
define('APP_SHORT_NAME', 'AgriPulse');
define('APP_ENV', $localConfig['app_env'] ?? (getenv('APP_ENV') ?: 'development'));
define('APP_DEBUG', (bool) ($localConfig['app_debug'] ?? (APP_ENV === 'development')));
define('APP_TIMEZONE', $localConfig['app_timezone'] ?? 'Asia/Kolkata');

date_default_timezone_set(APP_TIMEZONE);

// Base URL auto-detection (can be overridden in config/local.php or APP_URL env)
$envBaseUrl = $localConfig['base_url'] ?? (getenv('APP_URL') ?: '');
if (!empty($envBaseUrl)) {
    define('BASE_URL', rtrim((string) $envBaseUrl, '/'));
} else {
    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $isHttps = ($forwardedProto === 'https')
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
    $appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');
    $relativePath = '';
    if ($docRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
        $relativePath = substr($appRoot, strlen($docRoot));
    }
    $relativePath = '/' . trim((string) $relativePath, '/');
    if ($relativePath === '/') {
        $relativePath = '';
    }
    // Encode spaces for valid URLs (e.g. "Crop and spray Advisory")
    $encodedPath = implode('/', array_map('rawurlencode', array_filter(explode('/', $relativePath), static fn($seg) => $seg !== '')));
    define('BASE_URL', $scheme . '://' . $host . ($encodedPath !== '' ? '/' . $encodedPath : ''));
}

define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('LANG_PATH', ROOT_PATH . '/lang');

// Supported UI languages (ISO 639-1 codes)
define('SUPPORTED_LANGUAGES', [
    'en' => 'English',
    'hi' => 'हिन्दी (Hindi)',
    'or' => 'ଓଡ଼ିଆ (Odia)',
]);
define('DEFAULT_LANGUAGE', 'en');

// Session hardening defaults
define('SESSION_LIFETIME_SECONDS', 7200); // 2 hours
define('SESSION_NAME', 'agripulse_sid');

// Error reporting
if (APP_DEBUG) {
    ini_set('display_errors', '0'); // Never leak raw errors into JSON APIs; log instead
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}
ini_set('log_errors', '1');
ini_set('error_log', LOG_PATH . '/php_errors.log');

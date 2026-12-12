<?php
/**
 * Shared Core Functions: Sessions, CSRF, Escaping, JSON Responses, Audit Logging
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Starts a hardened PHP session once per request.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $isHttps = ($forwardedProto === 'https')
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }

    session_start();

    // Enforce idle session timeout
    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - (int) $_SESSION['last_activity']) > SESSION_LIFETIME_SECONDS) {
        destroySecureSession();
        session_start();
    }
    $_SESSION['last_activity'] = $now;

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Destroys the active session and clears its cookie.
 */
function destroySecureSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}

/**
 * HTML-escapes dynamic output to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Returns the active CSRF token for forms and meta tags.
 */
function csrfToken(): string
{
    startSecureSession();
    return (string) ($_SESSION['csrf_token'] ?? '');
}

/**
 * Renders a hidden CSRF input field.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Verifies the submitted CSRF token from POST body, JSON body, or X-CSRF-Token header.
 */
function verifyCsrfToken(?string $token = null): bool
{
    startSecureSession();
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '') {
        return false;
    }

    $candidate = $token;
    if ($candidate === null || $candidate === '') {
        $candidate = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    }

    return is_string($candidate) && $candidate !== '' && hash_equals($sessionToken, $candidate);
}

/**
 * Builds an application URL relative to BASE_URL.
 */
function appUrl(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '');
}

/**
 * Redirects safely to an internal path.
 */
function redirectTo(string $path): never
{
    header('Location: ' . appUrl($path));
    exit;
}

/**
 * Sends a structured JSON response and exits.
 */
function jsonResponse(array $data, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Sends a standardized JSON error response and exits.
 */
function jsonError(string $message, int $statusCode = 400, array $errors = []): never
{
    $payload = [
        'success' => false,
        'message' => $message,
    ];
    if (!empty($errors)) {
        $payload['errors'] = $errors;
    }
    jsonResponse($payload, $statusCode);
}

/**
 * Parses JSON request body safely.
 */
function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Returns the currently selected language code ('en', 'hi', 'or').
 */
function currentLanguage(): string
{
    startSecureSession();
    $lang = $_SESSION['preferred_lang'] ?? DEFAULT_LANGUAGE;
    return array_key_exists($lang, SUPPORTED_LANGUAGES) ? $lang : DEFAULT_LANGUAGE;
}

/**
 * Translation helper backed by organized lang/{code}.php files.
 */
function t(string $key, string $fallback = ''): string
{
    static $translationsByLang = [];
    $lang = currentLanguage();

    if (!isset($translationsByLang[$lang])) {
        $file = LANG_PATH . '/' . $lang . '.php';
        $translationsByLang[$lang] = is_file($file) ? (array) require $file : [];
    }

    if (isset($translationsByLang[$lang][$key]) && is_string($translationsByLang[$lang][$key])) {
        return $translationsByLang[$lang][$key];
    }

    if ($lang !== DEFAULT_LANGUAGE) {
        if (!isset($translationsByLang[DEFAULT_LANGUAGE])) {
            $enFile = LANG_PATH . '/' . DEFAULT_LANGUAGE . '.php';
            $translationsByLang[DEFAULT_LANGUAGE] = is_file($enFile) ? (array) require $enFile : [];
        }
        if (isset($translationsByLang[DEFAULT_LANGUAGE][$key]) && is_string($translationsByLang[DEFAULT_LANGUAGE][$key])) {
            return $translationsByLang[DEFAULT_LANGUAGE][$key];
        }
    }

    return $fallback !== '' ? $fallback : $key;
}

/**
 * Records a security or domain event in audit_logs without breaking the primary flow.
 */
function logAudit(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, array $details = []): void
{
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, user_agent)
             VALUES (:user_id, :action, :entity_type, :entity_id, :details, :ip_address, :user_agent)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => mb_substr($action, 0, 100),
            ':entity_type' => $entityType !== null ? mb_substr($entityType, 0, 60) : null,
            ':entity_id' => $entityId,
            ':details' => !empty($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            ':ip_address' => mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            ':user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);
    } catch (Throwable $e) {
        error_log('Audit log write failed: ' . $e->getMessage());
    }
}

/**
 * Validates common HTTP method requirements.
 */
function requireHttpMethod(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== strtoupper($method)) {
        jsonError('Method not allowed.', 405);
    }
}

<?php
/**
 * POST /api/farmer/language.php
 * Switches preferred UI language (en, hi, or) for current session and authenticated user.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

requireHttpMethod('POST');
startSecureSession();

$input = getJsonBody();
if (empty($input)) {
    $input = $_POST;
}

if (!verifyCsrfToken($input['csrf_token'] ?? null)) {
    jsonError('Invalid or expired security token.', 403);
}

$lang = trim((string) ($input['lang'] ?? ''));
if (!array_key_exists($lang, SUPPORTED_LANGUAGES)) {
    jsonError('Unsupported language selected.', 422);
}

$_SESSION['preferred_lang'] = $lang;

$user = currentUser();
if ($user !== null) {
    try {
        $pdo = getDBConnection();
        $pdo->prepare('UPDATE users SET preferred_lang = :lang WHERE id = :id')
            ->execute([':lang' => $lang, ':id' => (int) $user['id']]);
        $_SESSION['user']['preferred_lang'] = $lang;
        logAudit((int) $user['id'], 'language_changed', 'user', (int) $user['id'], ['lang' => $lang]);
    } catch (Throwable $e) {
        error_log('Language update DB error: ' . $e->getMessage());
    }
}

jsonResponse([
    'success' => true,
    'lang' => $lang,
    'message' => 'Language updated.',
]);

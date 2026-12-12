<?php
/**
 * POST /api/auth/logout.php
 * Terminates the active user session safely.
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
    jsonError('Invalid security token.', 403);
}

$user = currentUser();
if ($user !== null) {
    logAudit((int) $user['id'], 'logout', 'user', (int) $user['id']);
}

destroySecureSession();

jsonResponse([
    'success' => true,
    'message' => 'Signed out successfully.',
    'redirect' => appUrl('login.php'),
]);

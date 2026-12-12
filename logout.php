<?php
/**
 * Standard Form POST Logout Endpoint
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';

startSecureSession();

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $user = currentUser();
    if ($user !== null) {
        logAudit((int) $user['id'], 'logout', 'user', (int) $user['id']);
    }

    destroySecureSession();
    redirectTo('login.php?logged_out=1');
}

redirectTo('index.php');

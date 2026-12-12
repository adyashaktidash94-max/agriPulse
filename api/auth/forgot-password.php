<?php
/**
 * POST /api/auth/forgot-password.php
 * Generates a single-use SHA-256 hashed password reset token with 30-minute expiry.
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
    jsonError('Invalid or expired security token. Please refresh and try again.', 403);
}

$email = strtolower(trim((string) ($input['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonError('Please enter a valid registered email address.', 422, ['email' => 'Enter a valid email address.']);
}

try {
    $pdo = getDBConnection();

    // Ensure table exists if database was imported before migration 002
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `password_resets` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `token_hash` CHAR(64) NOT NULL,
            `expires_at` DATETIME NOT NULL,
            `used_at` DATETIME NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_password_resets_token` (`token_hash`),
            KEY `idx_password_resets_user` (`user_id`, `expires_at`),
            CONSTRAINT `fk_password_resets_user`
                FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $stmt = $pdo->prepare("SELECT id, email, status FROM users WHERE email = :email AND status = 'active' LIMIT 1");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    $devResetUrl = null;

    if ($user) {
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + 1800); // 30 minutes

        // Invalidate older unused tokens for this user
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE user_id = :uid AND used_at IS NULL')
            ->execute([':uid' => (int) $user['id']]);

        $pdo->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:uid, :thash, :exp)'
        )->execute([
            ':uid' => (int) $user['id'],
            ':thash' => $tokenHash,
            ':exp' => $expiresAt,
        ]);

        logAudit((int) $user['id'], 'password_reset_requested', 'user', (int) $user['id']);

        if (APP_DEBUG && APP_ENV === 'development') {
            $devResetUrl = appUrl('reset-password.php?token=' . urlencode($rawToken));
        }
    }

    $response = [
        'success' => true,
        'message' => 'If an active account exists for that email, password reset instructions have been prepared.',
    ];
    if ($devResetUrl !== null) {
        $response['dev_reset_url'] = $devResetUrl;
    }

    jsonResponse($response);
} catch (Throwable $e) {
    error_log('Forgot password error: ' . $e->getMessage());
    jsonError('Unable to process password reset request right now.', 500);
}

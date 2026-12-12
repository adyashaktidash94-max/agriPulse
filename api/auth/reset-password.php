<?php
/**
 * POST /api/auth/reset-password.php
 * Validates reset token, updates password_hash, and invalidates token.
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

$token = trim((string) ($input['token'] ?? ''));
$password = (string) ($input['password'] ?? '');
$confirmPassword = (string) ($input['confirm_password'] ?? '');

$errors = [];
if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) {
    $errors['token'] = 'Invalid or malformed reset token.';
}
if (strlen($password) < 8) {
    $errors['password'] = 'New password must be at least 8 characters long.';
}
if ($password !== $confirmPassword) {
    $errors['confirm_password'] = 'Passwords do not match.';
}

if (!empty($errors)) {
    jsonError('Please fix the highlighted fields.', 422, $errors);
}

try {
    $pdo = getDBConnection();
    $tokenHash = hash('sha256', $token);

    $stmt = $pdo->prepare(
        'SELECT pr.id AS reset_id, pr.user_id, pr.expires_at, pr.used_at, u.status
         FROM password_resets pr
         INNER JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = :thash
         LIMIT 1'
    );
    $stmt->execute([':thash' => $tokenHash]);
    $row = $stmt->fetch();

    if (!$row || $row['used_at'] !== null || strtotime((string) $row['expires_at']) < time() || $row['status'] !== 'active') {
        jsonError('This reset link is invalid or has expired. Please request a new one.', 400);
    }

    $pdo->beginTransaction();
    $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :uid')
        ->execute([':hash' => $newHash, ':uid' => (int) $row['user_id']]);

    $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :rid')
        ->execute([':rid' => (int) $row['reset_id']]);
    $pdo->commit();

    logAudit((int) $row['user_id'], 'password_reset_completed', 'user', (int) $row['user_id']);

    jsonResponse([
        'success' => true,
        'message' => 'Your password has been reset successfully. Redirecting to login...',
        'redirect' => appUrl('login.php'),
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Reset password error: ' . $e->getMessage());
    jsonError('Unable to reset password right now.', 500);
}

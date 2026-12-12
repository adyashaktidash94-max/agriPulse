<?php
/**
 * POST /api/auth/login.php
 * Authenticates farmer or admin user and starts a hardened session.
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

$identifier = trim((string) ($input['identifier'] ?? ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

$errors = [];
if ($identifier === '') {
    $errors['identifier'] = 'Email or phone number is required.';
}
if ($password === '') {
    $errors['password'] = 'Password is required.';
}
if (!empty($errors)) {
    jsonError('Please correct the highlighted fields.', 422, $errors);
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, phone, password_hash, role, preferred_lang, status
         FROM users
         WHERE email = :email_id OR phone = :phone_id
         LIMIT 1'
    );
    $stmt->execute([
        ':email_id' => $identifier,
        ':phone_id' => $identifier,
    ]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        logAudit($user ? (int) $user['id'] : null, 'login_failed', 'user', $user ? (int) $user['id'] : null, [
            'identifier' => $identifier,
        ]);
        jsonError('Invalid credentials. Please check your email/phone and password.', 401);
    }

    if ($user['status'] !== 'active') {
        logAudit((int) $user['id'], 'login_blocked_inactive', 'user', (int) $user['id']);
        jsonError('Your account is currently ' . $user['status'] . '. Contact an administrator.', 403);
    }

    // Rehash password transparently if PHP algorithm parameters upgrade
    if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
        $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
            ->execute([':hash' => $newHash, ':id' => (int) $user['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'preferred_lang' => $user['preferred_lang'],
    ];
    $_SESSION['preferred_lang'] = $user['preferred_lang'];
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')
        ->execute([':id' => (int) $user['id']]);

    logAudit((int) $user['id'], 'login_success', 'user', (int) $user['id'], [
        'role' => $user['role'],
    ]);

    $redirect = $user['role'] === 'admin' ? appUrl('admin/dashboard.php') : appUrl('farmer/dashboard.php');

    jsonResponse([
        'success' => true,
        'message' => 'Login successful.',
        'user' => $_SESSION['user'],
        'redirect' => $redirect,
    ]);
} catch (Throwable $e) {
    error_log('Login error: ' . $e->getMessage());
    jsonError('Unable to sign in right now. Please verify database connectivity and try again.', 500);
}

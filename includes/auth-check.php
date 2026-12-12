<?php
/**
 * Authentication & Role-Based Access Control (RBAC) Guards
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Returns the authenticated user array from session, or null.
 */
function currentUser(): ?array
{
    startSecureSession();
    if (empty($_SESSION['user']['id'])) {
        return null;
    }
    return $_SESSION['user'];
}

/**
 * Redirects already-authenticated users to their role dashboard.
 */
function redirectIfAuthenticated(): void
{
    $user = currentUser();
    if ($user === null) {
        return;
    }

    if ($user['role'] === 'admin') {
        redirectTo('admin/dashboard.php');
    }
    redirectTo('farmer/dashboard.php');
}

/**
 * Requires an authenticated active user for HTML pages or JSON APIs.
 */
function requireAuth(bool $isApi = false): array
{
    $user = currentUser();
    if ($user === null) {
        if ($isApi) {
            jsonError('Authentication required.', 401);
        }
        redirectTo('login.php?error=auth_required');
    }

    // Re-verify account status against DB to catch suspended/disabled accounts immediately
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT id, full_name, email, role, preferred_lang, status FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) $user['id']]);
        $freshUser = $stmt->fetch();

        if (!$freshUser || $freshUser['status'] !== 'active') {
            destroySecureSession();
            if ($isApi) {
                jsonError('Account is inactive or unavailable.', 403);
            }
            redirectTo('login.php?error=account_inactive');
        }

        $_SESSION['user'] = [
            'id' => (int) $freshUser['id'],
            'full_name' => $freshUser['full_name'],
            'email' => $freshUser['email'],
            'role' => $freshUser['role'],
            'preferred_lang' => $freshUser['preferred_lang'],
        ];
        $_SESSION['preferred_lang'] = $freshUser['preferred_lang'];

        return $_SESSION['user'];
    } catch (Throwable $e) {
        error_log('Auth status verification failed: ' . $e->getMessage());
        if ($isApi) {
            jsonError('Unable to verify session status.', 500);
        }
        redirectTo('login.php?error=server_error');
    }
}

/**
 * Enforces a specific user role ('farmer' or 'admin').
 */
function requireRole(string $requiredRole, bool $isApi = false): array
{
    $user = requireAuth($isApi);
    if ($user['role'] !== $requiredRole) {
        logAudit((int) $user['id'], 'unauthorized_role_access', 'route', null, [
            'required_role' => $requiredRole,
            'actual_role' => $user['role'],
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
        ]);

        if ($isApi) {
            jsonError('Forbidden: insufficient permissions.', 403);
        }
        http_response_code(403);
        $target = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'farmer/dashboard.php';
        redirectTo($target);
    }

    return $user;
}

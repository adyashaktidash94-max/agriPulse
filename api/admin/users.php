<?php
/**
 * GET / POST /api/admin/users.php
 * Manage registered farmers and user account statuses/roles.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$admin = requireRole('admin', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$adminId = (int) $admin['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $roleFilter = trim((string) ($_GET['role'] ?? ''));
        $statusFilter = trim((string) ($_GET['status'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));

        $sql = 'SELECT u.id, u.full_name, u.email, u.phone, u.role, u.preferred_lang, u.status, u.last_login_at, u.created_at,
                       l.state, l.district, l.block, l.village,
                       (SELECT COUNT(*) FROM farms f WHERE f.farmer_id = u.id AND f.is_active = 1) AS farms_count
                FROM users u
                LEFT JOIN farmer_profiles fp ON fp.user_id = u.id
                LEFT JOIN locations l ON l.id = fp.location_id
                WHERE 1=1';
        $params = [];

        if (in_array($roleFilter, ['farmer', 'admin'], true)) {
            $sql .= ' AND u.role = :role';
            $params[':role'] = $roleFilter;
        }
        if (in_array($statusFilter, ['active', 'inactive', 'suspended'], true)) {
            $sql .= ' AND u.status = :status';
            $params[':status'] = $statusFilter;
        }
        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE :q1 OR u.email LIKE :q2 OR u.phone LIKE :q3)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql .= ' ORDER BY u.created_at DESC LIMIT 200';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        jsonResponse(['success' => true, 'users' => $stmt->fetchAll()]);
    }

    if ($method !== 'POST') {
        jsonError('Method not allowed.', 405);
    }

    $input = getJsonBody();
    if (empty($input)) {
        $input = $_POST;
    }

    if (!verifyCsrfToken($input['csrf_token'] ?? null)) {
        jsonError('Invalid or expired security token.', 403);
    }

    $action = trim((string) ($input['action'] ?? ''));
    $targetUserId = (int) ($input['user_id'] ?? 0);

    if ($targetUserId <= 0) {
        jsonError('Valid user_id is required.', 422);
    }
    if ($targetUserId === $adminId) {
        jsonError('You cannot suspend or alter your own active administrator account.', 400);
    }

    $checkStmt = $pdo->prepare('SELECT id, full_name, role, status FROM users WHERE id = :id LIMIT 1');
    $checkStmt->execute([':id' => $targetUserId]);
    $targetUser = $checkStmt->fetch();
    if (!$targetUser) {
        jsonError('User account not found.', 404);
    }

    if ($action === 'update_status') {
        $status = trim((string) ($input['status'] ?? ''));
        if (!in_array($status, ['active', 'inactive', 'suspended'], true)) {
            jsonError('Invalid status value.', 422);
        }

        $pdo->prepare('UPDATE users SET status = :status WHERE id = :id')
            ->execute([':status' => $status, ':id' => $targetUserId]);

        logAudit($adminId, 'admin_user_status_changed', 'user', $targetUserId, [
            'new_status' => $status,
            'previous_status' => $targetUser['status'],
        ]);

        jsonResponse(['success' => true, 'message' => 'Account status updated to ' . $status . '.']);
    }

    if ($action === 'update_role') {
        $role = trim((string) ($input['role'] ?? ''));
        if (!in_array($role, ['farmer', 'admin'], true)) {
            jsonError('Invalid role value.', 422);
        }

        $pdo->prepare('UPDATE users SET role = :role WHERE id = :id')
            ->execute([':role' => $role, ':id' => $targetUserId]);

        logAudit($adminId, 'admin_user_role_changed', 'user', $targetUserId, [
            'new_role' => $role,
            'previous_role' => $targetUser['role'],
        ]);

        jsonResponse(['success' => true, 'message' => 'User role updated to ' . $role . '.']);
    }

    jsonError('Unsupported action.', 400);
} catch (Throwable $e) {
    error_log('Admin users API error: ' . $e->getMessage());
    jsonError('Unable to process user management request.', 500);
}

<?php
/**
 * GET / POST /api/notifications/index.php
 * Retrieves user notifications (with read/unread history filtering) and marks notifications as read.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../services/NotificationService.php';

$user = requireAuth(true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$userId = (int) $user['id'];

try {
    $pdo = getDBConnection();
    $service = new NotificationService($pdo);

    if ($method === 'GET') {
        $statusFilter = trim((string) ($_GET['status'] ?? 'all'));
        $typeFilter = trim((string) ($_GET['type'] ?? ''));

        $items = $service->getForUser($userId, $statusFilter, $typeFilter);
        $unreadCount = $service->getUnreadCount($userId);

        jsonResponse([
            'success' => true,
            'unread_count' => $unreadCount,
            'notifications' => $items,
        ]);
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

    if ($action === 'mark_read') {
        $notifId = (int) ($input['notification_id'] ?? 0);
        if ($notifId <= 0) {
            jsonError('Valid notification_id is required.', 422);
        }
        $service->markRead($userId, $notifId);
        jsonResponse([
            'success' => true,
            'message' => 'Notification marked as read.',
            'unread_count' => $service->getUnreadCount($userId),
        ]);
    }

    if ($action === 'mark_all_read') {
        $updated = $service->markAllRead($userId);
        jsonResponse([
            'success' => true,
            'message' => "Marked {$updated} notification(s) as read.",
            'unread_count' => 0,
        ]);
    }

    jsonError('Unsupported action.', 400);
} catch (Throwable $e) {
    error_log('Notifications API error: ' . $e->getMessage());
    jsonError('Unable to process notifications request.', 500);
}

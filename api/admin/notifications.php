<?php
/**
 * GET / POST /api/admin/notifications.php
 * Broadcast weather warnings or administrator announcements to farmers.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$admin = requireRole('admin', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$adminId = (int) $admin['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $notifs = $pdo->query(
            'SELECT n.id, n.user_id, n.notification_type, n.severity, n.title, n.message, n.is_read, n.created_at,
                    u.full_name AS recipient_name, u.email AS recipient_email
             FROM notifications n
             INNER JOIN users u ON u.id = n.user_id
             ORDER BY n.created_at DESC
             LIMIT 100'
        )->fetchAll();

        $farmers = $pdo->query(
            "SELECT id, full_name, email FROM users WHERE role = 'farmer' AND status = 'active' ORDER BY full_name ASC"
        )->fetchAll();

        jsonResponse([
            'success' => true,
            'notifications' => $notifs,
            'farmers' => $farmers,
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

    $target = trim((string) ($input['target'] ?? 'all_farmers'));
    $farmerId = isset($input['user_id']) && $input['user_id'] !== '' ? (int) $input['user_id'] : 0;
    $type = trim((string) ($input['notification_type'] ?? 'admin_announcement'));
    $severity = trim((string) ($input['severity'] ?? 'info'));
    $title = trim((string) ($input['title'] ?? ''));
    $message = trim((string) ($input['message'] ?? ''));

    $validTypes = ['weather_warning', 'crop_advisory', 'frost_warning', 'irrigation_alert', 'admin_announcement'];
    $errors = [];
    if (!in_array($type, $validTypes, true)) $errors['notification_type'] = 'Invalid notification type.';
    if (!in_array($severity, ['info', 'low', 'moderate', 'high', 'critical'], true)) $severity = 'info';
    if (mb_strlen($title) < 4 || mb_strlen($title) > 180) $errors['title'] = 'Title must be 4-180 characters.';
    if (mb_strlen($message) < 8) $errors['message'] = 'Message must be at least 8 characters.';
    if ($target === 'single_farmer' && $farmerId <= 0) $errors['user_id'] = 'Select a target farmer.';

    if (!empty($errors)) {
        jsonError('Please fix the highlighted notification fields.', 422, $errors);
    }

    if ($target === 'single_farmer') {
        $fStmt = $pdo->prepare("SELECT id FROM users WHERE id = :id AND role = 'farmer' AND status = 'active' LIMIT 1");
        $fStmt->execute([':id' => $farmerId]);
        if (!$fStmt->fetchColumn()) {
            jsonError('Selected farmer account not found or inactive.', 404);
        }
        $recipientIds = [$farmerId];
    } else {
        $recipientIds = $pdo->query("SELECT id FROM users WHERE role = 'farmer' AND status = 'active'")
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    if (empty($recipientIds)) {
        jsonError('No active farmers found to notify.', 400);
    }

    $dedupBase = 'admin_' . sha1($type . '|' . $title . '|' . $message . '|' . date('Y-m-d-H'));
    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO notifications (user_id, notification_type, severity, title, message, dedup_key)
         VALUES (:user_id, :type, :severity, :title, :message, :dedup_key)'
    );

    $sentCount = 0;
    $pdo->beginTransaction();
    foreach ($recipientIds as $uid) {
        $stmt->execute([
            ':user_id' => (int) $uid,
            ':type' => $type,
            ':severity' => $severity,
            ':title' => $title,
            ':message' => $message,
            ':dedup_key' => $dedupBase,
        ]);
        $sentCount += $stmt->rowCount();
    }
    $pdo->commit();

    logAudit($adminId, 'admin_notification_broadcast', 'notification', null, [
        'target' => $target,
        'recipients_attempted' => count($recipientIds),
        'sent_count' => $sentCount,
        'title' => $title,
    ]);

    jsonResponse([
        'success' => true,
        'message' => "Notification delivered to {$sentCount} farmer account(s).",
    ], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin notifications API error: ' . $e->getMessage());
    jsonError('Unable to dispatch notifications.', 500);
}

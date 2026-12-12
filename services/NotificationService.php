<?php
/**
 * In-App Notification Service
 * Handles deduplicated weather warnings, advisory alerts, read tracking, and history.
 */

declare(strict_types=1);

class NotificationService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Inserts a notification while preventing duplicates via dedup_key.
     */
    public function createNotification(
        int $userId,
        string $type,
        string $severity,
        string $title,
        string $message,
        ?int $farmId = null,
        ?int $advisoryId = null,
        ?string $dedupKey = null
    ): bool {
        $validTypes = ['weather_warning', 'crop_advisory', 'frost_warning', 'irrigation_alert', 'admin_announcement'];
        $validSev = ['info', 'low', 'moderate', 'high', 'critical'];

        if (!in_array($type, $validTypes, true)) {
            $type = 'crop_advisory';
        }
        if (!in_array($severity, $validSev, true)) {
            $severity = 'info';
        }

        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO notifications (
                user_id, farm_id, advisory_id, notification_type, severity, title, message, dedup_key
             ) VALUES (
                :user_id, :farm_id, :advisory_id, :type, :severity, :title, :message, :dedup_key
             )'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':farm_id' => $farmId,
            ':advisory_id' => $advisoryId,
            ':type' => $type,
            ':severity' => $severity,
            ':title' => mb_substr($title, 0, 180),
            ':message' => $message,
            ':dedup_key' => $dedupKey !== null ? mb_substr($dedupKey, 0, 128) : null,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Generates a deduplicated notification when a noteworthy advisory is triggered.
     */
    public function notifyFromAdvisory(array $advisory, int $farmerId, int $farmId): bool
    {
        $severity = (string) ($advisory['severity'] ?? 'info');
        $suitability = (string) ($advisory['suitability_status'] ?? 'info');
        $advType = (string) ($advisory['advisory_type'] ?? 'general');

        // Notify on actionable warnings/alerts, moderate+ advisories, or new crop-stage advisories
        $isActionable = in_array($severity, ['moderate', 'high', 'critical'], true)
            || in_array($suitability, ['unsuitable', 'alert', 'caution'], true)
            || $advType === 'crop_stage';

        if (!$isActionable) {
            return false;
        }

        $notifType = match ($advType) {
            'frost' => 'frost_warning',
            'irrigation' => 'irrigation_alert',
            'spray' => (in_array($suitability, ['unsuitable', 'caution'], true) ? 'weather_warning' : 'crop_advisory'),
            default => 'crop_advisory',
        };

        $dedupKey = 'adv_' . $farmId . '_' . sha1($advType . '|' . ($advisory['title'] ?? '') . '|' . date('Y-m-d'));

        return $this->createNotification(
            $farmerId,
            $notifType,
            $severity,
            (string) ($advisory['title'] ?? 'New Crop Advisory'),
            (string) ($advisory['summary'] ?? ''),
            $farmId,
            isset($advisory['id']) ? (int) $advisory['id'] : null,
            $dedupKey
        );
    }

    public function getForUser(int $userId, string $readFilter = 'all', string $typeFilter = '', int $limit = 100): array
    {
        $sql = 'SELECT n.*, f.farm_name
                FROM notifications n
                LEFT JOIN farms f ON f.id = n.farm_id
                WHERE n.user_id = :user_id';
        $params = [':user_id' => $userId];

        if ($readFilter === 'unread') {
            $sql .= ' AND n.is_read = 0';
        } elseif ($readFilter === 'read') {
            $sql .= ' AND n.is_read = 1';
        }

        if (in_array($typeFilter, ['weather_warning', 'crop_advisory', 'frost_warning', 'irrigation_alert', 'admin_announcement'], true)) {
            $sql .= ' AND n.notification_type = :ntype';
            $params[':ntype'] = $typeFilter;
        }

        $sql .= ' ORDER BY n.is_read ASC, n.created_at DESC LIMIT ' . max(1, min(200, $limit));

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function markRead(int $userId, int $notificationId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([':id' => $notificationId, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllRead(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = :uid AND is_read = 0'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->rowCount();
    }
}

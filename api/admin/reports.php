<?php
/**
 * GET /api/admin/reports.php
 * Application analytics and filterable audit logs.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

requireHttpMethod('GET');
$admin = requireRole('admin', true);

try {
    $pdo = getDBConnection();

    $cropDist = $pdo->query(
        "SELECT c.name AS crop_name, c.growing_season, COUNT(fc.id) AS active_plots
         FROM crops c
         LEFT JOIN farm_crops fc ON fc.crop_id = c.id AND fc.status = 'active'
         GROUP BY c.id, c.name, c.growing_season
         ORDER BY active_plots DESC, c.name ASC"
    )->fetchAll();

    $advisoryBreakdown = $pdo->query(
        'SELECT advisory_type, COUNT(*) AS total_count
         FROM advisories
         GROUP BY advisory_type
         ORDER BY total_count DESC'
    )->fetchAll();

    $weatherHealth = $pdo->query(
        'SELECT source, fetch_status, COUNT(*) AS total_count
         FROM weather_records
         GROUP BY source, fetch_status'
    )->fetchAll();

    $actionFilter = trim((string) ($_GET['action'] ?? ''));
    $sql = 'SELECT al.id, al.action, al.entity_type, al.entity_id, al.details, al.ip_address, al.created_at,
                   u.full_name, u.email, u.role
            FROM audit_logs al
            LEFT JOIN users u ON u.id = al.user_id
            WHERE 1=1';
    $params = [];
    if ($actionFilter !== '') {
        $sql .= ' AND al.action LIKE :act';
        $params[':act'] = '%' . $actionFilter . '%';
    }
    $sql .= ' ORDER BY al.created_at DESC LIMIT 150';

    $logStmt = $pdo->prepare($sql);
    $logStmt->execute($params);

    jsonResponse([
        'success' => true,
        'crop_distribution' => $cropDist,
        'advisory_breakdown' => $advisoryBreakdown,
        'weather_health' => $weatherHealth,
        'audit_logs' => $logStmt->fetchAll(),
    ]);
} catch (Throwable $e) {
    error_log('Admin reports API error: ' . $e->getMessage());
    jsonError('Unable to load analytics and system logs.', 500);
}

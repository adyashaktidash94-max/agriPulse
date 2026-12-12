<?php
/**
 * GET /api/admin/dashboard.php
 * Returns Admin KPI counts, crop distribution, weather API health, and recent audit activity.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

requireHttpMethod('GET');
$admin = requireRole('admin', true);

try {
    $pdo = getDBConnection();
    $apiConfig = require __DIR__ . '/../../config/api_config.php';

    $totalFarmers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn();
    $totalFarms = (int) $pdo->query('SELECT COUNT(*) FROM farms WHERE is_active = 1')->fetchColumn();
    $totalCatalogCrops = (int) $pdo->query('SELECT COUNT(*) FROM crops WHERE is_active = 1')->fetchColumn();
    $activeAdvisories = (int) $pdo->query(
        "SELECT COUNT(*) FROM advisories WHERE review_status IN ('approved', 'published') AND valid_until >= NOW()"
    )->fetchColumn();

    $pendingRules = (int) $pdo->query("SELECT COUNT(*) FROM advisory_rules WHERE approval_status = 'pending_review'")->fetchColumn();
    $pendingAdvisories = (int) $pdo->query("SELECT COUNT(*) FROM advisories WHERE review_status = 'pending'")->fetchColumn();

    // Crop distribution across active planted crops
    $distStmt = $pdo->query(
        "SELECT c.name AS crop_name, COUNT(fc.id) AS plot_count
         FROM crops c
         LEFT JOIN farm_crops fc ON fc.crop_id = c.id AND fc.status = 'active'
         WHERE c.is_active = 1
         GROUP BY c.id, c.name
         ORDER BY plot_count DESC, c.name ASC"
    );
    $cropDistribution = $distStmt->fetchAll();

    // Weather API status telemetry
    $wxStatsStmt = $pdo->query(
        "SELECT
            SUM(CASE WHEN fetch_status = 'success' THEN 1 ELSE 0 END) AS success_count,
            SUM(CASE WHEN fetch_status = 'error' THEN 1 ELSE 0 END) AS error_count,
            MAX(fetched_at) AS last_fetched_at
         FROM weather_records
         WHERE fetched_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"
    );
    $wxStats = $wxStatsStmt->fetch() ?: ['success_count' => 0, 'error_count' => 0, 'last_fetched_at' => null];

    // Recent audit logs
    $logsStmt = $pdo->query(
        'SELECT al.id, al.action, al.entity_type, al.entity_id, al.ip_address, al.created_at,
                u.full_name, u.role
         FROM audit_logs al
         LEFT JOIN users u ON u.id = al.user_id
         ORDER BY al.created_at DESC
         LIMIT 12'
    );
    $recentActivity = $logsStmt->fetchAll();

    jsonResponse([
        'success' => true,
        'kpis' => [
            'total_farmers' => $totalFarmers,
            'total_farms' => $totalFarms,
            'total_crops' => $totalCatalogCrops,
            'active_advisories' => $activeAdvisories,
            'pending_reviews' => $pendingRules + $pendingAdvisories,
            'pending_rules' => $pendingRules,
            'pending_advisories' => $pendingAdvisories,
        ],
        'weather_api' => [
            'primary_provider' => $apiConfig['primary_provider'],
            'open_meteo_enabled' => !empty($apiConfig['open_meteo']['enabled']),
            'imd_enabled' => !empty($apiConfig['imd']['enabled']) && !empty($apiConfig['imd']['api_key']),
            'success_24h' => (int) ($wxStats['success_count'] ?? 0),
            'errors_24h' => (int) ($wxStats['error_count'] ?? 0),
            'last_fetched_at' => $wxStats['last_fetched_at'] ?? null,
        ],
        'crop_distribution' => $cropDistribution,
        'recent_activity' => $recentActivity,
    ]);
} catch (Throwable $e) {
    error_log('Admin dashboard API error: ' . $e->getMessage());
    jsonError('Unable to load admin dashboard metrics.', 500);
}

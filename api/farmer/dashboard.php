<?php
/**
 * GET /api/farmer/dashboard.php
 * Returns aggregated summary data for the Farmer Dashboard.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

requireHttpMethod('GET');
$user = requireRole('farmer', true);

$requestedFarmId = isset($_GET['farm_id']) && $_GET['farm_id'] !== '' ? (int) $_GET['farm_id'] : null;

try {
    $pdo = getDBConnection();

    $farmsStmt = $pdo->prepare(
        'SELECT f.id, f.farm_name, f.latitude, f.longitude, f.area_hectares, f.soil_type, f.irrigation_source, f.is_primary,
                l.state, l.district, l.block, l.village
         FROM farms f
         LEFT JOIN locations l ON l.id = f.location_id
         WHERE f.farmer_id = :farmer_id AND f.is_active = 1
         ORDER BY f.is_primary DESC, f.created_at ASC'
    );
    $farmsStmt->execute([':farmer_id' => (int) $user['id']]);
    $farms = $farmsStmt->fetchAll();

    $selectedFarm = null;
    if (!empty($farms)) {
        if ($requestedFarmId !== null) {
            foreach ($farms as $farm) {
                if ((int) $farm['id'] === $requestedFarmId) {
                    $selectedFarm = $farm;
                    break;
                }
            }
        }
        if ($selectedFarm === null) {
            $selectedFarm = $farms[0];
        }
    }

    $activeCrops = [];
    $latestWeather = null;
    $recentAdvisories = [];

    if ($selectedFarm !== null) {
        $farmId = (int) $selectedFarm['id'];

        $cropsStmt = $pdo->prepare(
            'SELECT fc.id, fc.farm_id, fc.crop_id, fc.current_stage_id, fc.sowing_date, fc.expected_harvest_date,
                    fc.planted_area_hectares, fc.status,
                    DATEDIFF(CURDATE(), fc.sowing_date) AS days_after_sowing,
                    c.name AS crop_name, c.category, c.growing_season,
                    cs.stage_name, cs.stage_order, cs.irrigation_sensitivity, cs.spray_sensitivity, cs.frost_vulnerability
             FROM farm_crops fc
             INNER JOIN crops c ON c.id = fc.crop_id
             LEFT JOIN crop_stages cs ON cs.id = fc.current_stage_id
             WHERE fc.farm_id = :farm_id AND fc.status = "active"
             ORDER BY fc.created_at DESC'
        );
        $cropsStmt->execute([':farm_id' => $farmId]);
        $activeCrops = $cropsStmt->fetchAll();

        $wxStmt = $pdo->prepare(
            'SELECT source, temperature_c, relative_humidity, precipitation_mm, rain_probability,
                    wind_speed_kmh, wind_gusts_kmh, weather_condition, et0_mm, observed_at, fetched_at, expires_at, fetch_status
             FROM weather_records
             WHERE farm_id = :farm_id
             ORDER BY fetched_at DESC
             LIMIT 1'
        );
        $wxStmt->execute([':farm_id' => $farmId]);
        $latestWeather = $wxStmt->fetch() ?: null;

        $advStmt = $pdo->prepare(
            'SELECT id, advisory_type, title, summary, severity, suitability_status, source_name, valid_from, valid_until
             FROM advisories
             WHERE farm_id = :farm_id AND review_status IN ("approved", "published")
             ORDER BY created_at DESC
             LIMIT 5'
        );
        $advStmt->execute([':farm_id' => $farmId]);
        $recentAdvisories = $advStmt->fetchAll();
    }

    $totalCropsStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM farm_crops fc
         INNER JOIN farms f ON f.id = fc.farm_id
         WHERE f.farmer_id = :farmer_id AND f.is_active = 1 AND fc.status = "active"'
    );
    $totalCropsStmt->execute([':farmer_id' => (int) $user['id']]);
    $totalActiveCrops = (int) $totalCropsStmt->fetchColumn();

    $notifCountStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
    $notifCountStmt->execute([':user_id' => (int) $user['id']]);
    $unreadNotifications = (int) $notifCountStmt->fetchColumn();

    $notifStmt = $pdo->prepare(
        'SELECT id, notification_type, severity, title, message, is_read, created_at
         FROM notifications
         WHERE user_id = :user_id
         ORDER BY created_at DESC
         LIMIT 5'
    );
    $notifStmt->execute([':user_id' => (int) $user['id']]);
    $recentNotifications = $notifStmt->fetchAll();

    jsonResponse([
        'success' => true,
        'summary' => [
            'total_farms' => count($farms),
            'total_active_crops' => $totalActiveCrops,
            'unread_notifications' => $unreadNotifications,
        ],
        'farms' => $farms,
        'selected_farm' => $selectedFarm,
        'active_crops' => $activeCrops,
        'latest_weather' => $latestWeather,
        'recent_advisories' => $recentAdvisories,
        'recent_notifications' => $recentNotifications,
    ]);
} catch (Throwable $e) {
    error_log('Farmer dashboard API error: ' . $e->getMessage());
    jsonError('Unable to load dashboard summary.', 500);
}

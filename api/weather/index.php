<?php
/**
 * GET /api/weather/index.php
 * Retrieves real or cached weather for a farmer-owned farm using backend PHP services.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../services/WeatherService.php';

requireHttpMethod('GET');
$user = requireAuth(true);

$farmId = isset($_GET['farm_id']) && $_GET['farm_id'] !== '' ? (int) $_GET['farm_id'] : 0;
$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';

try {
    $pdo = getDBConnection();

    if ($farmId <= 0) {
        if ($user['role'] === 'farmer') {
            $stmt = $pdo->prepare(
                'SELECT id FROM farms WHERE farmer_id = :fid AND is_active = 1 ORDER BY is_primary DESC, id ASC LIMIT 1'
            );
            $stmt->execute([':fid' => (int) $user['id']]);
            $farmId = (int) $stmt->fetchColumn();
        }
    }

    if ($farmId <= 0) {
        jsonError('No active farm found. Please add a farm location first.', 404);
    }

    // Enforce farm ownership for farmers
    if ($user['role'] === 'farmer') {
        $ownStmt = $pdo->prepare('SELECT id FROM farms WHERE id = :id AND farmer_id = :fid AND is_active = 1 LIMIT 1');
        $ownStmt->execute([':id' => $farmId, ':fid' => (int) $user['id']]);
        if (!$ownStmt->fetchColumn()) {
            jsonError('Farm not found or access denied.', 404);
        }
    }

    $weatherService = new WeatherService($pdo);
    $result = $weatherService->getWeatherForFarm($farmId, $forceRefresh);

    if (empty($result['available'])) {
        jsonResponse(array_merge(['success' => false], $result), 503);
    }

    jsonResponse(array_merge(['success' => true], $result));
} catch (InvalidArgumentException $e) {
    jsonError($e->getMessage(), 404);
} catch (Throwable $e) {
    error_log('Weather API error: ' . $e->getMessage());
    jsonError('Unable to retrieve weather information right now.', 500);
}

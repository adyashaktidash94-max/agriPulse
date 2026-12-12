<?php
/**
 * GET / POST /api/advisories/index.php
 * Retrieves crop/weather advisories, runs rule evaluation, and serves advisory history logs.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../services/AdvisoryEngine.php';

$user = requireRole('farmer', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$farmerId = (int) $user['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $mode = trim((string) ($_GET['mode'] ?? 'active'));
        $farmId = isset($_GET['farm_id']) && $_GET['farm_id'] !== '' ? (int) $_GET['farm_id'] : 0;
        $typeFilter = trim((string) ($_GET['advisory_type'] ?? ''));

        if ($mode === 'history') {
            $sql = 'SELECT al.id AS log_id, al.generated_at, al.weather_snapshot, al.evaluation_notes,
                           a.id AS advisory_id, a.advisory_type, a.title, a.summary, a.severity,
                           a.suitability_status, a.source_name, a.valid_from, a.valid_until,
                           f.farm_name, c.name AS crop_name, cs.stage_name
                    FROM advisory_logs al
                    INNER JOIN advisories a ON a.id = al.advisory_id
                    LEFT JOIN farms f ON f.id = al.farm_id
                    LEFT JOIN crops c ON c.id = a.crop_id
                    LEFT JOIN crop_stages cs ON cs.id = a.crop_stage_id
                    WHERE al.farmer_id = :farmer_id';
            $params = [':farmer_id' => $farmerId];

            if ($farmId > 0) {
                $sql .= ' AND al.farm_id = :farm_id';
                $params[':farm_id'] = $farmId;
            }
            if (in_array($typeFilter, ['spray', 'irrigation', 'frost', 'crop_stage', 'general'], true)) {
                $sql .= ' AND a.advisory_type = :atype';
                $params[':atype'] = $typeFilter;
            }

            $sql .= ' ORDER BY al.generated_at DESC LIMIT 150';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            jsonResponse(['success' => true, 'history' => $stmt->fetchAll()]);
        }

        // Resolve default farm if omitted
        if ($farmId <= 0) {
            $fStmt = $pdo->prepare('SELECT id FROM farms WHERE farmer_id = :fid AND is_active = 1 ORDER BY is_primary DESC, id ASC LIMIT 1');
            $fStmt->execute([':fid' => $farmerId]);
            $farmId = (int) $fStmt->fetchColumn();
        }

        if ($farmId <= 0) {
            jsonError('No active farm found. Please register a farm first.', 404);
        }

        $ownStmt = $pdo->prepare('SELECT id FROM farms WHERE id = :id AND farmer_id = :fid AND is_active = 1 LIMIT 1');
        $ownStmt->execute([':id' => $farmId, ':fid' => $farmerId]);
        if (!$ownStmt->fetchColumn()) {
            jsonError('Farm not found or access denied.', 404);
        }

        $evaluateNow = isset($_GET['evaluate']) && $_GET['evaluate'] === '1';
        $engine = new AdvisoryEngine($pdo);

        $evalResult = null;
        if ($evaluateNow) {
            $evalResult = $engine->evaluateFarm($farmId, false, $farmerId);
        } else {
            // Ensure weather context is loaded cleanly
            $weatherService = new WeatherService($pdo);
            $weather = $weatherService->getWeatherForFarm($farmId, false);
            $metrics = !empty($weather['available']) ? $engine->computeWeatherMetrics($weather) : null;
            $evalResult = ['weather' => $weather, 'metrics' => $metrics];
        }

        // Fetch active advisories for this farm + matching global expert bulletins
        $sql = 'SELECT a.*, c.name AS crop_name, cs.stage_name
                FROM advisories a
                LEFT JOIN crops c ON c.id = a.crop_id
                LEFT JOIN crop_stages cs ON cs.id = a.crop_stage_id
                WHERE (
                    a.farm_id = :farm_id
                    OR (
                        a.farm_id IS NULL
                        AND (
                            a.crop_id IS NULL
                            OR a.crop_id IN (SELECT crop_id FROM farm_crops WHERE farm_id = :farm_id2 AND status = "active")
                        )
                    )
                )
                AND a.review_status IN ("approved", "published")
                AND a.valid_until >= NOW()';
        $params = [':farm_id' => $farmId, ':farm_id2' => $farmId];

        if (in_array($typeFilter, ['spray', 'irrigation', 'frost', 'crop_stage', 'general'], true)) {
            $sql .= ' AND a.advisory_type = :atype';
            $params[':atype'] = $typeFilter;
        }
        $sql .= ' ORDER BY FIELD(a.severity, "critical", "high", "moderate", "low", "info"), a.created_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $advisories = $stmt->fetchAll();

        // Auto-evaluate once on first load if no farm advisories exist and auto-generation is enabled
        $autoGenStmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'advisory_auto_generate' LIMIT 1");
        $autoGenStmt->execute();
        $autoGen = ($autoGenStmt->fetchColumn() ?? '1') === '1';

        if (!$evaluateNow && $autoGen && empty($advisories) && !empty($evalResult['weather']['available'])) {
            $evalResult = $engine->evaluateFarm($farmId, false, $farmerId);
            $stmt->execute($params);
            $advisories = $stmt->fetchAll();
        }

        jsonResponse([
            'success' => true,
            'farm_id' => $farmId,
            'weather' => $evalResult['weather'] ?? null,
            'metrics' => $evalResult['metrics'] ?? null,
            'advisories' => $advisories,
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

    $farmId = (int) ($input['farm_id'] ?? 0);
    $forceWeather = !empty($input['refresh_weather']);

    if ($farmId <= 0) {
        jsonError('Valid farm_id is required.', 422);
    }

    $ownStmt = $pdo->prepare('SELECT id FROM farms WHERE id = :id AND farmer_id = :fid AND is_active = 1 LIMIT 1');
    $ownStmt->execute([':id' => $farmId, ':fid' => $farmerId]);
    if (!$ownStmt->fetchColumn()) {
        jsonError('Farm not found or access denied.', 404);
    }

    $engine = new AdvisoryEngine($pdo);
    $result = $engine->evaluateFarm($farmId, $forceWeather, $farmerId);

    if (empty($result['evaluated'])) {
        jsonResponse([
            'success' => false,
            'message' => $result['message'] ?? 'Unable to evaluate advisories without weather data.',
            'weather' => $result['weather'] ?? null,
        ], 503);
    }

    logAudit($farmerId, 'advisories_evaluated', 'farm', $farmId, [
        'generated_count' => count($result['advisories']),
        'force_weather' => $forceWeather,
    ]);

    jsonResponse([
        'success' => true,
        'message' => 'Advisories evaluated using latest meteorological conditions and approved agronomic rules.',
        'weather' => $result['weather'],
        'metrics' => $result['metrics'],
        'advisories' => $result['advisories'],
    ]);
} catch (Throwable $e) {
    error_log('Advisories API error: ' . $e->getMessage());
    jsonError('Unable to process advisory request.', 500);
}

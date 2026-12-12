<?php
/**
 * GET / POST /api/crops/index.php
 * Crop catalog & growth-stage lookups + farmer farm_crops management.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$user = requireRole('farmer', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$farmerId = (int) $user['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $mode = trim((string) ($_GET['mode'] ?? ''));
        $cropId = isset($_GET['crop_id']) && $_GET['crop_id'] !== '' ? (int) $_GET['crop_id'] : 0;

        if ($mode === 'stages' || $cropId > 0) {
            if ($cropId <= 0) {
                jsonError('crop_id is required.', 422);
            }
            $cropStmt = $pdo->prepare(
                'SELECT id, crop_code, name, category, growing_season, description, agronomic_notes,
                        min_temp_c, max_temp_c, frost_sensitive, water_requirement_mm
                 FROM crops WHERE id = :id AND is_active = 1 LIMIT 1'
            );
            $cropStmt->execute([':id' => $cropId]);
            $crop = $cropStmt->fetch();
            if (!$crop) {
                jsonError('Crop not found.', 404);
            }

            $stageStmt = $pdo->prepare(
                'SELECT id, stage_order, stage_name, typical_days_start, typical_days_end,
                        stage_importance, irrigation_sensitivity, spray_sensitivity, frost_vulnerability, general_guidance
                 FROM crop_stages
                 WHERE crop_id = :crop_id AND is_active = 1
                 ORDER BY stage_order ASC'
            );
            $stageStmt->execute([':crop_id' => $cropId]);
            jsonResponse([
                'success' => true,
                'crop' => $crop,
                'stages' => $stageStmt->fetchAll(),
            ]);
        }

        if ($mode === 'catalog') {
            $crops = $pdo->query(
                'SELECT id, crop_code, name, category, growing_season, description, water_requirement_mm, frost_sensitive
                 FROM crops WHERE is_active = 1 ORDER BY name ASC'
            )->fetchAll();
            jsonResponse(['success' => true, 'crops' => $crops]);
        }

        // Default: farmer's planted crops across farms
        $farmFilter = isset($_GET['farm_id']) && $_GET['farm_id'] !== '' ? (int) $_GET['farm_id'] : null;
        $sql = 'SELECT fc.id, fc.farm_id, fc.crop_id, fc.current_stage_id, fc.sowing_date, fc.expected_harvest_date,
                       fc.planted_area_hectares, fc.status, fc.notes, fc.updated_at,
                       DATEDIFF(CURDATE(), fc.sowing_date) AS days_after_sowing,
                       f.farm_name, f.area_hectares AS farm_area_hectares,
                       c.name AS crop_name, c.category, c.growing_season,
                       cs.stage_name, cs.stage_order, cs.stage_importance, cs.general_guidance,
                       cs.irrigation_sensitivity, cs.spray_sensitivity, cs.frost_vulnerability
                FROM farm_crops fc
                INNER JOIN farms f ON f.id = fc.farm_id
                INNER JOIN crops c ON c.id = fc.crop_id
                LEFT JOIN crop_stages cs ON cs.id = fc.current_stage_id
                WHERE f.farmer_id = :farmer_id AND f.is_active = 1';
        $params = [':farmer_id' => $farmerId];
        if ($farmFilter !== null) {
            $sql .= ' AND f.id = :farm_id';
            $params[':farm_id'] = $farmFilter;
        }
        $sql .= ' ORDER BY FIELD(fc.status, "active", "harvested", "failed", "archived"), fc.sowing_date DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        jsonResponse(['success' => true, 'farm_crops' => $stmt->fetchAll()]);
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

    $action = trim((string) ($input['action'] ?? 'assign'));

    if ($action === 'assign') {
        $farmId = (int) ($input['farm_id'] ?? 0);
        $cropId = (int) ($input['crop_id'] ?? 0);
        $stageId = isset($input['current_stage_id']) && $input['current_stage_id'] !== '' ? (int) $input['current_stage_id'] : null;
        $sowingDate = trim((string) ($input['sowing_date'] ?? ''));
        $harvestDate = trim((string) ($input['expected_harvest_date'] ?? ''));
        $plantedArea = isset($input['planted_area_hectares']) && $input['planted_area_hectares'] !== '' ? (float) $input['planted_area_hectares'] : null;
        $notes = trim((string) ($input['notes'] ?? ''));

        $errors = [];
        if ($farmId <= 0) $errors['farm_id'] = 'Please select a farm.';
        if ($cropId <= 0) $errors['crop_id'] = 'Please select a crop.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sowingDate)) {
            $errors['sowing_date'] = 'Valid sowing date (YYYY-MM-DD) is required.';
        }
        if ($harvestDate !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $harvestDate) || $harvestDate < $sowingDate)) {
            $errors['expected_harvest_date'] = 'Expected harvest date must be on or after the sowing date.';
        }
        if ($plantedArea !== null && $plantedArea <= 0) {
            $errors['planted_area_hectares'] = 'Planted area must be greater than 0.';
        }

        if (!empty($errors)) {
            jsonError('Please fix the highlighted fields.', 422, $errors);
        }

        // Verify farm ownership
        $farmStmt = $pdo->prepare('SELECT id, area_hectares FROM farms WHERE id = :id AND farmer_id = :farmer_id AND is_active = 1 LIMIT 1');
        $farmStmt->execute([':id' => $farmId, ':farmer_id' => $farmerId]);
        $farm = $farmStmt->fetch();
        if (!$farm) {
            jsonError('Selected farm was not found.', 404);
        }

        if ($plantedArea !== null && $plantedArea > (float) $farm['area_hectares']) {
            jsonError('Planted area cannot exceed total farm area (' . $farm['area_hectares'] . ' ha).', 422, [
                'planted_area_hectares' => 'Exceeds farm area.',
            ]);
        }

        // Verify crop
        $cropStmt = $pdo->prepare('SELECT id FROM crops WHERE id = :id AND is_active = 1 LIMIT 1');
        $cropStmt->execute([':id' => $cropId]);
        if (!$cropStmt->fetchColumn()) {
            jsonError('Selected crop is invalid or inactive.', 404);
        }

        // Verify stage belongs to crop
        if ($stageId !== null) {
            $stageStmt = $pdo->prepare('SELECT id FROM crop_stages WHERE id = :id AND crop_id = :crop_id AND is_active = 1 LIMIT 1');
            $stageStmt->execute([':id' => $stageId, ':crop_id' => $cropId]);
            if (!$stageStmt->fetchColumn()) {
                jsonError('Selected growth stage does not belong to the chosen crop.', 422, ['current_stage_id' => 'Invalid growth stage.']);
            }
        }

        // Check duplicate (farm_id, crop_id, sowing_date)
        $dupStmt = $pdo->prepare('SELECT id FROM farm_crops WHERE farm_id = :farm_id AND crop_id = :crop_id AND sowing_date = :sowing_date LIMIT 1');
        $dupStmt->execute([':farm_id' => $farmId, ':crop_id' => $cropId, ':sowing_date' => $sowingDate]);
        if ($dupStmt->fetchColumn()) {
            jsonError('This crop with the same sowing date is already recorded on the selected farm.', 409);
        }

        $insert = $pdo->prepare(
            'INSERT INTO farm_crops (farm_id, crop_id, current_stage_id, sowing_date, expected_harvest_date, planted_area_hectares, status, notes)
             VALUES (:farm_id, :crop_id, :stage_id, :sowing_date, :harvest_date, :planted_area, "active", :notes)'
        );
        $insert->execute([
            ':farm_id' => $farmId,
            ':crop_id' => $cropId,
            ':stage_id' => $stageId,
            ':sowing_date' => $sowingDate,
            ':harvest_date' => $harvestDate !== '' ? $harvestDate : null,
            ':planted_area' => $plantedArea,
            ':notes' => $notes !== '' ? mb_substr($notes, 0, 255) : null,
        ]);
        $fcId = (int) $pdo->lastInsertId();

        logAudit($farmerId, 'farm_crop_assigned', 'farm_crop', $fcId, ['farm_id' => $farmId, 'crop_id' => $cropId]);
        jsonResponse(['success' => true, 'message' => 'Crop added to your farm successfully.', 'id' => $fcId], 201);
    }

    // Actions on existing farm_crop record
    $farmCropId = (int) ($input['farm_crop_id'] ?? 0);
    if ($farmCropId <= 0) {
        jsonError('Valid farm_crop_id is required.', 422);
    }

    $ownStmt = $pdo->prepare(
        'SELECT fc.id, fc.crop_id, fc.farm_id
         FROM farm_crops fc
         INNER JOIN farms f ON f.id = fc.farm_id
         WHERE fc.id = :id AND f.farmer_id = :farmer_id AND f.is_active = 1
         LIMIT 1'
    );
    $ownStmt->execute([':id' => $farmCropId, ':farmer_id' => $farmerId]);
    $fc = $ownStmt->fetch();
    if (!$fc) {
        jsonError('Crop record not found or access denied.', 404);
    }

    if ($action === 'update_stage') {
        $stageId = (int) ($input['current_stage_id'] ?? 0);
        $stageStmt = $pdo->prepare('SELECT id, stage_name FROM crop_stages WHERE id = :id AND crop_id = :crop_id AND is_active = 1 LIMIT 1');
        $stageStmt->execute([':id' => $stageId, ':crop_id' => (int) $fc['crop_id']]);
        $stage = $stageStmt->fetch();
        if (!$stage) {
            jsonError('Invalid growth stage for this crop.', 422);
        }

        $pdo->prepare('UPDATE farm_crops SET current_stage_id = :stage_id WHERE id = :id')
            ->execute([':stage_id' => $stageId, ':id' => $farmCropId]);

        logAudit($farmerId, 'farm_crop_stage_updated', 'farm_crop', $farmCropId, ['stage_id' => $stageId]);
        jsonResponse(['success' => true, 'message' => 'Growth stage updated to "' . $stage['stage_name'] . '".']);
    }

    if ($action === 'update_status') {
        $status = trim((string) ($input['status'] ?? ''));
        if (!in_array($status, ['active', 'harvested', 'failed', 'archived'], true)) {
            jsonError('Invalid crop status.', 422);
        }

        $pdo->prepare('UPDATE farm_crops SET status = :status WHERE id = :id')
            ->execute([':status' => $status, ':id' => $farmCropId]);

        logAudit($farmerId, 'farm_crop_status_updated', 'farm_crop', $farmCropId, ['status' => $status]);
        jsonResponse(['success' => true, 'message' => 'Crop status updated to ' . $status . '.']);
    }

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM farm_crops WHERE id = :id')->execute([':id' => $farmCropId]);
        logAudit($farmerId, 'farm_crop_deleted', 'farm_crop', $farmCropId);
        jsonResponse(['success' => true, 'message' => 'Crop record deleted.']);
    }

    jsonError('Unsupported action.', 400);
} catch (Throwable $e) {
    error_log('Crops API error: ' . $e->getMessage());
    jsonError('Unable to process crop request.', 500);
}

<?php
/**
 * GET / POST /api/farms/index.php
 * CRUD endpoints for farmer-owned farms with strict ownership verification.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$user = requireRole('farmer', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$farmerId = (int) $user['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT f.id, f.location_id, f.farm_name, f.latitude, f.longitude, f.area_hectares,
                    f.soil_type, f.irrigation_source, f.is_primary, f.created_at,
                    l.state, l.district, l.block, l.village, l.pincode,
                    (SELECT COUNT(*) FROM farm_crops fc WHERE fc.farm_id = f.id AND fc.status = "active") AS active_crops_count
             FROM farms f
             LEFT JOIN locations l ON l.id = f.location_id
             WHERE f.farmer_id = :farmer_id AND f.is_active = 1
             ORDER BY f.is_primary DESC, f.created_at DESC'
        );
        $stmt->execute([':farmer_id' => $farmerId]);
        jsonResponse(['success' => true, 'farms' => $stmt->fetchAll()]);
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

    $action = trim((string) ($input['action'] ?? 'create'));
    $farmId = isset($input['farm_id']) && $input['farm_id'] !== '' ? (int) $input['farm_id'] : 0;

    if (in_array($action, ['update', 'set_primary', 'delete'], true)) {
        if ($farmId <= 0) {
            jsonError('Valid farm_id is required.', 422);
        }
        $ownStmt = $pdo->prepare('SELECT id, is_primary FROM farms WHERE id = :id AND farmer_id = :farmer_id AND is_active = 1 LIMIT 1');
        $ownStmt->execute([':id' => $farmId, ':farmer_id' => $farmerId]);
        $existingFarm = $ownStmt->fetch();
        if (!$existingFarm) {
            jsonError('Farm not found or access denied.', 404);
        }
    }

    if ($action === 'set_primary') {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE farms SET is_primary = 0 WHERE farmer_id = :farmer_id')->execute([':farmer_id' => $farmerId]);
        $pdo->prepare('UPDATE farms SET is_primary = 1 WHERE id = :id AND farmer_id = :farmer_id')->execute([':id' => $farmId, ':farmer_id' => $farmerId]);
        $pdo->commit();

        logAudit($farmerId, 'farm_set_primary', 'farm', $farmId);
        jsonResponse(['success' => true, 'message' => 'Primary farm updated.']);
    }

    if ($action === 'delete') {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE farms SET is_active = 0, is_primary = 0 WHERE id = :id AND farmer_id = :farmer_id')
            ->execute([':id' => $farmId, ':farmer_id' => $farmerId]);

        // Ensure another active farm becomes primary if needed
        $hasPrimary = $pdo->prepare('SELECT id FROM farms WHERE farmer_id = :farmer_id AND is_active = 1 AND is_primary = 1 LIMIT 1');
        $hasPrimary->execute([':farmer_id' => $farmerId]);
        if (!$hasPrimary->fetchColumn()) {
            $nextFarm = $pdo->prepare('SELECT id FROM farms WHERE farmer_id = :farmer_id AND is_active = 1 ORDER BY id ASC LIMIT 1');
            $nextFarm->execute([':farmer_id' => $farmerId]);
            $nextId = $nextFarm->fetchColumn();
            if ($nextId) {
                $pdo->prepare('UPDATE farms SET is_primary = 1 WHERE id = :id')->execute([':id' => (int) $nextId]);
            }
        }
        $pdo->commit();

        logAudit($farmerId, 'farm_deactivated', 'farm', $farmId);
        jsonResponse(['success' => true, 'message' => 'Farm removed successfully.']);
    }

    // Create or Update
    $farmName = trim((string) ($input['farm_name'] ?? ''));
    $locationId = isset($input['location_id']) && $input['location_id'] !== '' ? (int) $input['location_id'] : null;
    $latitude = isset($input['latitude']) && $input['latitude'] !== '' ? (float) $input['latitude'] : null;
    $longitude = isset($input['longitude']) && $input['longitude'] !== '' ? (float) $input['longitude'] : null;
    $areaHectares = isset($input['area_hectares']) && $input['area_hectares'] !== '' ? (float) $input['area_hectares'] : 0.0;
    $soilType = trim((string) ($input['soil_type'] ?? ''));
    $irrigationSource = trim((string) ($input['irrigation_source'] ?? 'rainfed'));
    $isPrimary = !empty($input['is_primary']) ? 1 : 0;

    $validSources = ['canal', 'borewell', 'rainfed', 'drip', 'sprinkler', 'pond', 'other'];
    $errors = [];

    if (mb_strlen($farmName) < 2 || mb_strlen($farmName) > 120) {
        $errors['farm_name'] = 'Farm name must be between 2 and 120 characters.';
    }
    if ($latitude === null || $latitude < -90 || $latitude > 90) {
        $errors['latitude'] = 'Valid latitude (-90 to 90) is required for weather forecasting.';
    }
    if ($longitude === null || $longitude < -180 || $longitude > 180) {
        $errors['longitude'] = 'Valid longitude (-180 to 180) is required for weather forecasting.';
    }
    if ($areaHectares <= 0 || $areaHectares > 10000) {
        $errors['area_hectares'] = 'Area must be greater than 0 hectares.';
    }
    if (!in_array($irrigationSource, $validSources, true)) {
        $errors['irrigation_source'] = 'Select a valid irrigation source.';
    }

    if (!empty($errors)) {
        jsonError('Please fix the highlighted farm details.', 422, $errors);
    }

    if ($locationId !== null) {
        $locStmt = $pdo->prepare('SELECT id FROM locations WHERE id = :id AND is_active = 1 LIMIT 1');
        $locStmt->execute([':id' => $locationId]);
        if (!$locStmt->fetchColumn()) {
            $locationId = null;
        }
    }

    // Check duplicate farm name for this farmer
    $dupStmt = $pdo->prepare('SELECT id FROM farms WHERE farmer_id = :farmer_id AND farm_name = :farm_name AND id <> :exclude_id LIMIT 1');
    $dupStmt->execute([
        ':farmer_id' => $farmerId,
        ':farm_name' => $farmName,
        ':exclude_id' => $action === 'update' ? $farmId : 0,
    ]);
    if ($dupStmt->fetchColumn()) {
        jsonError('You already have a farm with this name.', 409, ['farm_name' => 'Duplicate farm name.']);
    }

    $pdo->beginTransaction();

    if ($action === 'create') {
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM farms WHERE farmer_id = :farmer_id AND is_active = 1');
        $countStmt->execute([':farmer_id' => $farmerId]);
        if ((int) $countStmt->fetchColumn() === 0) {
            $isPrimary = 1; // First active farm is automatically primary
        }
    }

    if ($isPrimary === 1) {
        $pdo->prepare('UPDATE farms SET is_primary = 0 WHERE farmer_id = :farmer_id')
            ->execute([':farmer_id' => $farmerId]);
    }

    if ($action === 'update') {
        $stmt = $pdo->prepare(
            'UPDATE farms
             SET location_id = :location_id, farm_name = :farm_name, latitude = :latitude, longitude = :longitude,
                 area_hectares = :area_hectares, soil_type = :soil_type, irrigation_source = :irrigation_source,
                 is_primary = :is_primary
             WHERE id = :id AND farmer_id = :farmer_id'
        );
        $stmt->execute([
            ':location_id' => $locationId,
            ':farm_name' => $farmName,
            ':latitude' => $latitude,
            ':longitude' => $longitude,
            ':area_hectares' => $areaHectares,
            ':soil_type' => $soilType !== '' ? mb_substr($soilType, 0, 80) : null,
            ':irrigation_source' => $irrigationSource,
            ':is_primary' => $isPrimary,
            ':id' => $farmId,
            ':farmer_id' => $farmerId,
        ]);
        $pdo->commit();

        logAudit($farmerId, 'farm_updated', 'farm', $farmId, ['farm_name' => $farmName]);
        jsonResponse(['success' => true, 'message' => 'Farm updated successfully.', 'farm_id' => $farmId]);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO farms (farmer_id, location_id, farm_name, latitude, longitude, area_hectares, soil_type, irrigation_source, is_primary)
         VALUES (:farmer_id, :location_id, :farm_name, :latitude, :longitude, :area_hectares, :soil_type, :irrigation_source, :is_primary)'
    );
    $stmt->execute([
        ':farmer_id' => $farmerId,
        ':location_id' => $locationId,
        ':farm_name' => $farmName,
        ':latitude' => $latitude,
        ':longitude' => $longitude,
        ':area_hectares' => $areaHectares,
        ':soil_type' => $soilType !== '' ? mb_substr($soilType, 0, 80) : null,
        ':irrigation_source' => $irrigationSource,
        ':is_primary' => $isPrimary,
    ]);
    $newId = (int) $pdo->lastInsertId();
    $pdo->commit();

    logAudit($farmerId, 'farm_created', 'farm', $newId, ['farm_name' => $farmName]);
    jsonResponse(['success' => true, 'message' => 'Farm added successfully.', 'farm_id' => $newId], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Farms API error: ' . $e->getMessage());
    jsonError('Unable to save farm data.', 500);
}

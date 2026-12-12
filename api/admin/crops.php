<?php
/**
 * GET / POST /api/admin/crops.php
 * Admin CRUD for master crop catalog and categories.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$admin = requireRole('admin', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$adminId = (int) $admin['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $stmt = $pdo->query(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM crop_stages cs WHERE cs.crop_id = c.id) AS stages_count,
                    (SELECT COUNT(*) FROM farm_crops fc WHERE fc.crop_id = c.id AND fc.status = "active") AS active_farms_count
             FROM crops c
             ORDER BY c.is_active DESC, c.name ASC'
        );
        jsonResponse(['success' => true, 'crops' => $stmt->fetchAll()]);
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

    if ($action === 'toggle_active') {
        $cropId = (int) ($input['crop_id'] ?? 0);
        $isActive = !empty($input['is_active']) ? 1 : 0;
        if ($cropId <= 0) {
            jsonError('Valid crop_id is required.', 422);
        }

        $pdo->prepare('UPDATE crops SET is_active = :active WHERE id = :id')
            ->execute([':active' => $isActive, ':id' => $cropId]);

        logAudit($adminId, 'admin_crop_toggled', 'crop', $cropId, ['is_active' => $isActive]);
        jsonResponse(['success' => true, 'message' => $isActive ? 'Crop activated.' : 'Crop deactivated.']);
    }

    $cropId = (int) ($input['crop_id'] ?? 0);
    $cropCode = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim((string) ($input['crop_code'] ?? ''))));
    $name = trim((string) ($input['name'] ?? ''));
    $category = trim((string) ($input['category'] ?? ''));
    $growingSeason = trim((string) ($input['growing_season'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $agronomicNotes = trim((string) ($input['agronomic_notes'] ?? ''));
    $minTemp = isset($input['min_temp_c']) && $input['min_temp_c'] !== '' ? (float) $input['min_temp_c'] : null;
    $maxTemp = isset($input['max_temp_c']) && $input['max_temp_c'] !== '' ? (float) $input['max_temp_c'] : null;
    $frostSensitive = !empty($input['frost_sensitive']) ? 1 : 0;
    $waterReq = trim((string) ($input['water_requirement_mm'] ?? ''));

    $validCategories = ['cereal', 'pulse', 'oilseed', 'cash_crop', 'vegetable', 'fruit', 'spice', 'other'];
    $validSeasons = ['kharif', 'rabi', 'zaid', 'perennial', 'all_season'];

    $errors = [];
    if (mb_strlen($cropCode) < 2 || mb_strlen($cropCode) > 40) {
        $errors['crop_code'] = 'Crop code must be 2 to 40 alphanumeric/underscore characters.';
    }
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors['name'] = 'Crop name must be 2 to 100 characters.';
    }
    if (!in_array($category, $validCategories, true)) {
        $errors['category'] = 'Select a valid crop category.';
    }
    if (!in_array($growingSeason, $validSeasons, true)) {
        $errors['growing_season'] = 'Select a valid growing season.';
    }
    if (mb_strlen($description) < 10) {
        $errors['description'] = 'Provide a clear crop description (at least 10 characters).';
    }
    if ($minTemp !== null && $maxTemp !== null && $minTemp >= $maxTemp) {
        $errors['max_temp_c'] = 'Max temperature must be greater than min temperature.';
    }

    if (!empty($errors)) {
        jsonError('Please fix the highlighted crop fields.', 422, $errors);
    }

    $excludeId = $action === 'update' ? $cropId : 0;
    $dupStmt = $pdo->prepare('SELECT id FROM crops WHERE (crop_code = :code OR name = :name) AND id <> :ex LIMIT 1');
    $dupStmt->execute([':code' => $cropCode, ':name' => $name, ':ex' => $excludeId]);
    if ($dupStmt->fetchColumn()) {
        jsonError('A crop with this code or name already exists.', 409);
    }

    if ($action === 'update') {
        if ($cropId <= 0) {
            jsonError('Valid crop_id is required.', 422);
        }
        $stmt = $pdo->prepare(
            'UPDATE crops
             SET crop_code = :crop_code, name = :name, category = :category, growing_season = :growing_season,
                 description = :description, agronomic_notes = :agronomic_notes, min_temp_c = :min_temp,
                 max_temp_c = :max_temp, frost_sensitive = :frost_sensitive, water_requirement_mm = :water_req
             WHERE id = :id'
        );
        $stmt->execute([
            ':crop_code' => $cropCode,
            ':name' => $name,
            ':category' => $category,
            ':growing_season' => $growingSeason,
            ':description' => $description,
            ':agronomic_notes' => $agronomicNotes !== '' ? $agronomicNotes : null,
            ':min_temp' => $minTemp,
            ':max_temp' => $maxTemp,
            ':frost_sensitive' => $frostSensitive,
            ':water_req' => $waterReq !== '' ? mb_substr($waterReq, 0, 60) : null,
            ':id' => $cropId,
        ]);

        logAudit($adminId, 'admin_crop_updated', 'crop', $cropId, ['name' => $name]);
        jsonResponse(['success' => true, 'message' => 'Crop updated successfully.']);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO crops (crop_code, name, category, growing_season, description, agronomic_notes, min_temp_c, max_temp_c, frost_sensitive, water_requirement_mm, is_active)
         VALUES (:crop_code, :name, :category, :growing_season, :description, :agronomic_notes, :min_temp, :max_temp, :frost_sensitive, :water_req, 1)'
    );
    $stmt->execute([
        ':crop_code' => $cropCode,
        ':name' => $name,
        ':category' => $category,
        ':growing_season' => $growingSeason,
        ':description' => $description,
        ':agronomic_notes' => $agronomicNotes !== '' ? $agronomicNotes : null,
        ':min_temp' => $minTemp,
        ':max_temp' => $maxTemp,
        ':frost_sensitive' => $frostSensitive,
        ':water_req' => $waterReq !== '' ? mb_substr($waterReq, 0, 60) : null,
    ]);
    $newId = (int) $pdo->lastInsertId();

    logAudit($adminId, 'admin_crop_created', 'crop', $newId, ['name' => $name]);
    jsonResponse(['success' => true, 'message' => 'Crop added to catalog.', 'id' => $newId], 201);
} catch (Throwable $e) {
    error_log('Admin crops API error: ' . $e->getMessage());
    jsonError('Unable to save crop data.', 500);
}

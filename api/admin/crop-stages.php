<?php
/**
 * GET / POST /api/admin/crop-stages.php
 * Admin CRUD for configurable crop growth stages per crop.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$admin = requireRole('admin', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$adminId = (int) $admin['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $cropFilter = isset($_GET['crop_id']) && $_GET['crop_id'] !== '' ? (int) $_GET['crop_id'] : null;
        $sql = 'SELECT cs.*, c.name AS crop_name
                FROM crop_stages cs
                INNER JOIN crops c ON c.id = cs.crop_id
                WHERE 1=1';
        $params = [];
        if ($cropFilter !== null) {
            $sql .= ' AND cs.crop_id = :crop_id';
            $params[':crop_id'] = $cropFilter;
        }
        $sql .= ' ORDER BY c.name ASC, cs.stage_order ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        jsonResponse(['success' => true, 'stages' => $stmt->fetchAll()]);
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
        $stageId = (int) ($input['stage_id'] ?? 0);
        $isActive = !empty($input['is_active']) ? 1 : 0;
        if ($stageId <= 0) {
            jsonError('Valid stage_id is required.', 422);
        }
        $pdo->prepare('UPDATE crop_stages SET is_active = :active WHERE id = :id')
            ->execute([':active' => $isActive, ':id' => $stageId]);
        logAudit($adminId, 'admin_stage_toggled', 'crop_stage', $stageId, ['is_active' => $isActive]);
        jsonResponse(['success' => true, 'message' => $isActive ? 'Growth stage activated.' : 'Growth stage deactivated.']);
    }

    $stageId = (int) ($input['stage_id'] ?? 0);
    $cropId = (int) ($input['crop_id'] ?? 0);
    $stageOrder = (int) ($input['stage_order'] ?? 0);
    $stageName = trim((string) ($input['stage_name'] ?? ''));
    $daysStart = (int) ($input['typical_days_start'] ?? 0);
    $daysEnd = (int) ($input['typical_days_end'] ?? 0);
    $importance = trim((string) ($input['stage_importance'] ?? ''));
    $irrigationSens = trim((string) ($input['irrigation_sensitivity'] ?? 'moderate'));
    $spraySens = trim((string) ($input['spray_sensitivity'] ?? 'moderate'));
    $frostVuln = trim((string) ($input['frost_vulnerability'] ?? 'moderate'));
    $guidance = trim((string) ($input['general_guidance'] ?? ''));

    $errors = [];
    if ($cropId <= 0) $errors['crop_id'] = 'Select a crop.';
    if ($stageOrder < 1 || $stageOrder > 30) $errors['stage_order'] = 'Stage order must be between 1 and 30.';
    if (mb_strlen($stageName) < 2 || mb_strlen($stageName) > 100) $errors['stage_name'] = 'Stage name must be 2 to 100 characters.';
    if ($daysStart < 0 || $daysEnd < $daysStart) $errors['typical_days_end'] = 'End day must be >= start day.';
    if (mb_strlen($importance) < 5) $errors['stage_importance'] = 'Explain why this growth stage matters.';
    if (mb_strlen($guidance) < 5) $errors['general_guidance'] = 'Provide verified stage guidance.';
    if (!in_array($irrigationSens, ['low', 'moderate', 'high', 'critical'], true)) $irrigationSens = 'moderate';
    if (!in_array($spraySens, ['low', 'moderate', 'high', 'avoid_flowering'], true)) $spraySens = 'moderate';
    if (!in_array($frostVuln, ['low', 'moderate', 'high', 'critical'], true)) $frostVuln = 'moderate';

    if (!empty($errors)) {
        jsonError('Please fix the highlighted stage fields.', 422, $errors);
    }

    $excludeId = $action === 'update' ? $stageId : 0;
    $dupStmt = $pdo->prepare(
        'SELECT id FROM crop_stages WHERE crop_id = :crop_id AND (stage_order = :ord OR stage_name = :sname) AND id <> :ex LIMIT 1'
    );
    $dupStmt->execute([
        ':crop_id' => $cropId,
        ':ord' => $stageOrder,
        ':sname' => $stageName,
        ':ex' => $excludeId,
    ]);
    if ($dupStmt->fetchColumn()) {
        jsonError('This crop already has a stage with the same order or name.', 409);
    }

    if ($action === 'update') {
        if ($stageId <= 0) jsonError('Valid stage_id is required.', 422);
        $stmt = $pdo->prepare(
            'UPDATE crop_stages
             SET crop_id = :crop_id, stage_order = :ord, stage_name = :sname,
                 typical_days_start = :dstart, typical_days_end = :dend,
                 stage_importance = :imp, irrigation_sensitivity = :irrig,
                 spray_sensitivity = :spray, frost_vulnerability = :frost, general_guidance = :guid
             WHERE id = :id'
        );
        $stmt->execute([
            ':crop_id' => $cropId,
            ':ord' => $stageOrder,
            ':sname' => $stageName,
            ':dstart' => $daysStart,
            ':dend' => $daysEnd,
            ':imp' => $importance,
            ':irrig' => $irrigationSens,
            ':spray' => $spraySens,
            ':frost' => $frostVuln,
            ':guid' => $guidance,
            ':id' => $stageId,
        ]);
        logAudit($adminId, 'admin_stage_updated', 'crop_stage', $stageId, ['stage_name' => $stageName]);
        jsonResponse(['success' => true, 'message' => 'Crop growth stage updated.']);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO crop_stages (crop_id, stage_order, stage_name, typical_days_start, typical_days_end, stage_importance, irrigation_sensitivity, spray_sensitivity, frost_vulnerability, general_guidance, is_active)
         VALUES (:crop_id, :ord, :sname, :dstart, :dend, :imp, :irrig, :spray, :frost, :guid, 1)'
    );
    $stmt->execute([
        ':crop_id' => $cropId,
        ':ord' => $stageOrder,
        ':sname' => $stageName,
        ':dstart' => $daysStart,
        ':dend' => $daysEnd,
        ':imp' => $importance,
        ':irrig' => $irrigationSens,
        ':spray' => $spraySens,
        ':frost' => $frostVuln,
        ':guid' => $guidance,
    ]);
    $newId = (int) $pdo->lastInsertId();
    logAudit($adminId, 'admin_stage_created', 'crop_stage', $newId, ['stage_name' => $stageName]);
    jsonResponse(['success' => true, 'message' => 'Crop growth stage added.', 'id' => $newId], 201);
} catch (Throwable $e) {
    error_log('Admin crop-stages API error: ' . $e->getMessage());
    jsonError('Unable to process crop stage request.', 500);
}

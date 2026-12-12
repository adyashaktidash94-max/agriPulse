<?php
/**
 * GET / POST /api/admin/advisory-rules.php
 * Manage agricultural advisory rules and expert approval workflow.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$admin = requireRole('admin', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$adminId = (int) $admin['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $typeFilter = trim((string) ($_GET['advisory_type'] ?? ''));
        $statusFilter = trim((string) ($_GET['approval_status'] ?? ''));

        $sql = 'SELECT ar.*, c.name AS crop_name, cs.stage_name, u.full_name AS approved_by_name
                FROM advisory_rules ar
                LEFT JOIN crops c ON c.id = ar.crop_id
                LEFT JOIN crop_stages cs ON cs.id = ar.crop_stage_id
                LEFT JOIN users u ON u.id = ar.approved_by
                WHERE 1=1';
        $params = [];

        if (in_array($typeFilter, ['spray', 'irrigation', 'frost', 'crop_stage', 'general'], true)) {
            $sql .= ' AND ar.advisory_type = :atype';
            $params[':atype'] = $typeFilter;
        }
        if (in_array($statusFilter, ['draft', 'pending_review', 'approved', 'rejected'], true)) {
            $sql .= ' AND ar.approval_status = :astatus';
            $params[':astatus'] = $statusFilter;
        }

        $sql .= ' ORDER BY FIELD(ar.approval_status, "pending_review", "approved", "draft", "rejected"), ar.updated_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        jsonResponse(['success' => true, 'rules' => $stmt->fetchAll()]);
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

    if (in_array($action, ['approve', 'reject', 'toggle_active'], true)) {
        $ruleId = (int) ($input['rule_id'] ?? 0);
        if ($ruleId <= 0) {
            jsonError('Valid rule_id is required.', 422);
        }

        if ($action === 'approve' || $action === 'reject') {
            $newStatus = $action === 'approve' ? 'approved' : 'rejected';
            $pdo->prepare(
                'UPDATE advisory_rules
                 SET approval_status = :status, approved_by = :admin_id, approved_at = NOW()
                 WHERE id = :id'
            )->execute([
                ':status' => $newStatus,
                ':admin_id' => $adminId,
                ':id' => $ruleId,
            ]);
            logAudit($adminId, 'admin_rule_' . $newStatus, 'advisory_rule', $ruleId);
            jsonResponse(['success' => true, 'message' => 'Advisory rule marked as ' . $newStatus . '.']);
        }

        $isActive = !empty($input['is_active']) ? 1 : 0;
        $pdo->prepare('UPDATE advisory_rules SET is_active = :active WHERE id = :id')
            ->execute([':active' => $isActive, ':id' => $ruleId]);
        logAudit($adminId, 'admin_rule_toggled', 'advisory_rule', $ruleId, ['is_active' => $isActive]);
        jsonResponse(['success' => true, 'message' => $isActive ? 'Rule enabled.' : 'Rule disabled.']);
    }

    $ruleId = (int) ($input['rule_id'] ?? 0);
    $ruleCode = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim((string) ($input['rule_code'] ?? ''))));
    $advisoryType = trim((string) ($input['advisory_type'] ?? ''));
    $cropId = isset($input['crop_id']) && $input['crop_id'] !== '' ? (int) $input['crop_id'] : null;
    $stageId = isset($input['crop_stage_id']) && $input['crop_stage_id'] !== '' ? (int) $input['crop_stage_id'] : null;
    $title = trim((string) ($input['title'] ?? ''));
    $severity = trim((string) ($input['severity'] ?? 'moderate'));
    $suitability = trim((string) ($input['suitability_status'] ?? 'info'));
    $metric = trim((string) ($input['condition_metric'] ?? ''));
    $operator = trim((string) ($input['operator'] ?? '>='));
    $threshMin = isset($input['threshold_min']) && $input['threshold_min'] !== '' ? (float) $input['threshold_min'] : null;
    $threshMax = isset($input['threshold_max']) && $input['threshold_max'] !== '' ? (float) $input['threshold_max'] : null;
    $recommendation = trim((string) ($input['recommendation_text'] ?? ''));
    $reason = trim((string) ($input['reason_text'] ?? ''));
    $sourceRef = trim((string) ($input['source_reference'] ?? ''));
    $validityHours = (int) ($input['validity_hours'] ?? 24);
    $approvalStatus = trim((string) ($input['approval_status'] ?? 'pending_review'));

    $errors = [];
    if (mb_strlen($ruleCode) < 3 || mb_strlen($ruleCode) > 60) $errors['rule_code'] = 'Rule code must be 3-60 characters.';
    if (!in_array($advisoryType, ['spray', 'irrigation', 'frost', 'crop_stage', 'general'], true)) $errors['advisory_type'] = 'Invalid advisory type.';
    if (mb_strlen($title) < 5 || mb_strlen($title) > 160) $errors['title'] = 'Title must be 5-160 characters.';
    if (mb_strlen($metric) < 2) $errors['condition_metric'] = 'Condition metric is required.';
    if (!in_array($operator, ['>', '>=', '<', '<=', '=', '!=', 'between', 'always'], true)) $errors['operator'] = 'Invalid operator.';
    if ($operator !== 'always' && $threshMin === null) $errors['threshold_min'] = 'Threshold value is required.';
    if ($operator === 'between' && $threshMax === null) $errors['threshold_max'] = 'Upper threshold is required for between operator.';
    if (mb_strlen($recommendation) < 10) $errors['recommendation_text'] = 'Provide a clear agricultural recommendation.';
    if (mb_strlen($reason) < 10) $errors['reason_text'] = 'Provide an explanation for the threshold.';
    if (mb_strlen($sourceRef) < 3) $errors['source_reference'] = 'Cite the agricultural source reference.';
    if ($validityHours < 1 || $validityHours > 720) $validityHours = 24;
    if (!in_array($severity, ['info', 'low', 'moderate', 'high', 'critical'], true)) $severity = 'moderate';
    if (!in_array($suitability, ['suitable', 'caution', 'unsuitable', 'alert', 'info'], true)) $suitability = 'info';
    if (!in_array($approvalStatus, ['draft', 'pending_review', 'approved', 'rejected'], true)) $approvalStatus = 'pending_review';

    if (!empty($errors)) {
        jsonError('Please fix the highlighted rule fields.', 422, $errors);
    }

    if ($stageId !== null && $cropId !== null) {
        $stCheck = $pdo->prepare('SELECT id FROM crop_stages WHERE id = :sid AND crop_id = :cid LIMIT 1');
        $stCheck->execute([':sid' => $stageId, ':cid' => $cropId]);
        if (!$stCheck->fetchColumn()) {
            jsonError('Selected growth stage does not belong to the chosen crop.', 422);
        }
    } elseif ($stageId !== null && $cropId === null) {
        jsonError('Select a crop before selecting a crop-specific stage.', 422);
    }

    $excludeId = $action === 'update' ? $ruleId : 0;
    $dupStmt = $pdo->prepare('SELECT id FROM advisory_rules WHERE rule_code = :code AND id <> :ex LIMIT 1');
    $dupStmt->execute([':code' => $ruleCode, ':ex' => $excludeId]);
    if ($dupStmt->fetchColumn()) {
        jsonError('Rule code already exists.', 409, ['rule_code' => 'Duplicate rule code.']);
    }

    $approvedBy = $approvalStatus === 'approved' ? $adminId : null;
    $approvedAtSql = $approvalStatus === 'approved' ? 'NOW()' : 'NULL';

    if ($action === 'update') {
        if ($ruleId <= 0) jsonError('Valid rule_id is required.', 422);
        $stmt = $pdo->prepare(
            "UPDATE advisory_rules
             SET rule_code = :code, advisory_type = :atype, crop_id = :crop_id, crop_stage_id = :stage_id,
                 title = :title, severity = :sev, suitability_status = :suit, condition_metric = :metric,
                 operator = :op, threshold_min = :tmin, threshold_max = :tmax,
                 recommendation_text = :rec, reason_text = :reason, source_reference = :src,
                 validity_hours = :vhours, approval_status = :astatus,
                 approved_by = :approved_by, approved_at = {$approvedAtSql}
             WHERE id = :id"
        );
        $stmt->execute([
            ':code' => $ruleCode,
            ':atype' => $advisoryType,
            ':crop_id' => $cropId,
            ':stage_id' => $stageId,
            ':title' => $title,
            ':sev' => $severity,
            ':suit' => $suitability,
            ':metric' => $metric,
            ':op' => $operator,
            ':tmin' => $threshMin,
            ':tmax' => $threshMax,
            ':rec' => $recommendation,
            ':reason' => $reason,
            ':src' => $sourceRef,
            ':vhours' => $validityHours,
            ':astatus' => $approvalStatus,
            ':approved_by' => $approvedBy,
            ':id' => $ruleId,
        ]);
        logAudit($adminId, 'admin_rule_updated', 'advisory_rule', $ruleId, ['rule_code' => $ruleCode]);
        jsonResponse(['success' => true, 'message' => 'Advisory rule updated.']);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO advisory_rules (
            rule_code, advisory_type, crop_id, crop_stage_id, title, severity, suitability_status,
            condition_metric, operator, threshold_min, threshold_max, recommendation_text, reason_text,
            source_reference, validity_hours, approval_status, approved_by, approved_at, is_active, created_by
         ) VALUES (
            :code, :atype, :crop_id, :stage_id, :title, :sev, :suit,
            :metric, :op, :tmin, :tmax, :rec, :reason,
            :src, :vhours, :astatus, :approved_by, {$approvedAtSql}, 1, :created_by
         )"
    );
    $stmt->execute([
        ':code' => $ruleCode,
        ':atype' => $advisoryType,
        ':crop_id' => $cropId,
        ':stage_id' => $stageId,
        ':title' => $title,
        ':sev' => $severity,
        ':suit' => $suitability,
        ':metric' => $metric,
        ':op' => $operator,
        ':tmin' => $threshMin,
        ':tmax' => $threshMax,
        ':rec' => $recommendation,
        ':reason' => $reason,
        ':src' => $sourceRef,
        ':vhours' => $validityHours,
        ':astatus' => $approvalStatus,
        ':approved_by' => $approvedBy,
        ':created_by' => $adminId,
    ]);
    $newId = (int) $pdo->lastInsertId();
    logAudit($adminId, 'admin_rule_created', 'advisory_rule', $newId, ['rule_code' => $ruleCode]);
    jsonResponse(['success' => true, 'message' => 'Advisory rule saved.', 'id' => $newId], 201);
} catch (Throwable $e) {
    error_log('Admin advisory-rules API error: ' . $e->getMessage());
    jsonError('Unable to process advisory rule request.', 500);
}

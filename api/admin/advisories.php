<?php
/**
 * GET / POST /api/admin/advisories.php
 * Create, edit, publish, and review/approve agricultural advisories.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../services/NotificationService.php';

$admin = requireRole('admin', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$adminId = (int) $admin['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $statusFilter = trim((string) ($_GET['review_status'] ?? ''));
        $typeFilter = trim((string) ($_GET['advisory_type'] ?? ''));

        $sql = 'SELECT a.*, f.farm_name, c.name AS crop_name, cs.stage_name,
                       uc.full_name AS created_by_name, ur.full_name AS reviewed_by_name
                FROM advisories a
                LEFT JOIN farms f ON f.id = a.farm_id
                LEFT JOIN crops c ON c.id = a.crop_id
                LEFT JOIN crop_stages cs ON cs.id = a.crop_stage_id
                LEFT JOIN users uc ON uc.id = a.created_by
                LEFT JOIN users ur ON ur.id = a.reviewed_by
                WHERE 1=1';
        $params = [];

        if (in_array($statusFilter, ['pending', 'approved', 'published', 'rejected', 'expired'], true)) {
            $sql .= ' AND a.review_status = :rstatus';
            $params[':rstatus'] = $statusFilter;
        }
        if (in_array($typeFilter, ['spray', 'irrigation', 'frost', 'crop_stage', 'general'], true)) {
            $sql .= ' AND a.advisory_type = :atype';
            $params[':atype'] = $typeFilter;
        }

        $sql .= ' ORDER BY FIELD(a.review_status, "pending", "published", "approved", "rejected", "expired"), a.created_at DESC LIMIT 150';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        jsonResponse(['success' => true, 'advisories' => $stmt->fetchAll()]);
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

    if ($action === 'review') {
        $advisoryId = (int) ($input['advisory_id'] ?? 0);
        $newStatus = trim((string) ($input['review_status'] ?? ''));
        if ($advisoryId <= 0 || !in_array($newStatus, ['approved', 'published', 'rejected', 'expired'], true)) {
            jsonError('Valid advisory_id and review_status are required.', 422);
        }

        $pdo->prepare(
            'UPDATE advisories SET review_status = :status, reviewed_by = :admin_id, reviewed_at = NOW() WHERE id = :id'
        )->execute([
            ':status' => $newStatus,
            ':admin_id' => $adminId,
            ':id' => $advisoryId,
        ]);

        logAudit($adminId, 'admin_advisory_reviewed', 'advisory', $advisoryId, ['review_status' => $newStatus]);
        jsonResponse(['success' => true, 'message' => 'Advisory review status updated to ' . $newStatus . '.']);
    }

    $advisoryId = (int) ($input['advisory_id'] ?? 0);
    $advisoryType = trim((string) ($input['advisory_type'] ?? 'general'));
    $cropId = isset($input['crop_id']) && $input['crop_id'] !== '' ? (int) $input['crop_id'] : null;
    $stageId = isset($input['crop_stage_id']) && $input['crop_stage_id'] !== '' ? (int) $input['crop_stage_id'] : null;
    $farmId = isset($input['farm_id']) && $input['farm_id'] !== '' ? (int) $input['farm_id'] : null;
    $title = trim((string) ($input['title'] ?? ''));
    $summary = trim((string) ($input['summary'] ?? ''));
    $explanation = trim((string) ($input['explanation'] ?? ''));
    $severity = trim((string) ($input['severity'] ?? 'info'));
    $suitability = trim((string) ($input['suitability_status'] ?? 'info'));
    $sourceName = trim((string) ($input['source_name'] ?? ''));
    $validFrom = trim((string) ($input['valid_from'] ?? date('Y-m-d H:i:s')));
    $validUntil = trim((string) ($input['valid_until'] ?? date('Y-m-d H:i:s', strtotime('+24 hours'))));
    $reviewStatus = trim((string) ($input['review_status'] ?? 'published'));

    $validFromDt = str_replace('T', ' ', $validFrom);
    $validUntilDt = str_replace('T', ' ', $validUntil);
    if (strlen($validFromDt) === 16) $validFromDt .= ':00';
    if (strlen($validUntilDt) === 16) $validUntilDt .= ':00';

    $errors = [];
    if (!in_array($advisoryType, ['spray', 'irrigation', 'frost', 'crop_stage', 'general'], true)) $errors['advisory_type'] = 'Invalid type.';
    if (mb_strlen($title) < 5 || mb_strlen($title) > 180) $errors['title'] = 'Title must be 5-180 characters.';
    if (mb_strlen($summary) < 10) $errors['summary'] = 'Provide a clear advisory summary.';
    if (mb_strlen($explanation) < 10) $errors['explanation'] = 'Provide the agronomic explanation.';
    if (mb_strlen($sourceName) < 3) $errors['source_name'] = 'Provide the verified source name.';
    if (!in_array($severity, ['info', 'low', 'moderate', 'high', 'critical'], true)) $severity = 'info';
    if (!in_array($suitability, ['suitable', 'caution', 'unsuitable', 'alert', 'info'], true)) $suitability = 'info';
    if (!in_array($reviewStatus, ['pending', 'approved', 'published', 'rejected'], true)) $reviewStatus = 'published';

    if (!empty($errors)) {
        jsonError('Please correct the highlighted advisory fields.', 422, $errors);
    }

    if ($action === 'update') {
        if ($advisoryId <= 0) jsonError('Valid advisory_id is required.', 422);
        $pdo->prepare(
            'UPDATE advisories
             SET farm_id = :farm_id, crop_id = :crop_id, crop_stage_id = :stage_id, advisory_type = :atype,
                 title = :title, summary = :summary, explanation = :explanation, severity = :sev,
                 suitability_status = :suit, source_name = :src, valid_from = :vfrom, valid_until = :vuntil,
                 review_status = :rstatus, reviewed_by = :admin_id, reviewed_at = NOW()
             WHERE id = :id'
        )->execute([
            ':farm_id' => $farmId,
            ':crop_id' => $cropId,
            ':stage_id' => $stageId,
            ':atype' => $advisoryType,
            ':title' => $title,
            ':summary' => $summary,
            ':explanation' => $explanation,
            ':sev' => $severity,
            ':suit' => $suitability,
            ':src' => $sourceName,
            ':vfrom' => $validFromDt,
            ':vuntil' => $validUntilDt,
            ':rstatus' => $reviewStatus,
            ':admin_id' => $adminId,
            ':id' => $advisoryId,
        ]);

        logAudit($adminId, 'admin_advisory_updated', 'advisory', $advisoryId, ['title' => $title]);
        jsonResponse(['success' => true, 'message' => 'Advisory updated successfully.']);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO advisories (
            farm_id, crop_id, crop_stage_id, advisory_type, title, summary, explanation,
            severity, suitability_status, source_name, valid_from, valid_until, review_status,
            is_expert_authored, created_by, reviewed_by, reviewed_at
         ) VALUES (
            :farm_id, :crop_id, :stage_id, :atype, :title, :summary, :explanation,
            :sev, :suit, :src, :vfrom, :vuntil, :rstatus,
            1, :created_by, :reviewed_by, NOW()
         )'
    );
    $stmt->execute([
        ':farm_id' => $farmId,
        ':crop_id' => $cropId,
        ':stage_id' => $stageId,
        ':atype' => $advisoryType,
        ':title' => $title,
        ':summary' => $summary,
        ':explanation' => $explanation,
        ':sev' => $severity,
        ':suit' => $suitability,
        ':src' => $sourceName,
        ':vfrom' => $validFromDt,
        ':vuntil' => $validUntilDt,
        ':rstatus' => $reviewStatus,
        ':created_by' => $adminId,
        ':reviewed_by' => $adminId,
    ]);
    $newId = (int) $pdo->lastInsertId();

    // Notify targeted farmer(s) when published
    if ($reviewStatus === 'published') {
        $notifService = new NotificationService($pdo);
        $notifType = match ($advisoryType) {
            'frost' => 'frost_warning',
            'irrigation' => 'irrigation_alert',
            'spray' => 'weather_warning',
            default => 'crop_advisory',
        };
        $dedupKey = 'exp_adv_' . $newId . '_' . date('Y-m-d');

        if ($farmId !== null) {
            $ownerStmt = $pdo->prepare('SELECT farmer_id FROM farms WHERE id = :fid AND is_active = 1 LIMIT 1');
            $ownerStmt->execute([':fid' => $farmId]);
            $ownerId = $ownerStmt->fetchColumn();
            if ($ownerId) {
                $notifService->createNotification((int) $ownerId, $notifType, $severity, $title, $summary, $farmId, $newId, $dedupKey);
            }
        } else {
            $targetFarmers = $pdo->query("SELECT id FROM users WHERE role = 'farmer' AND status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($targetFarmers as $uid) {
                $notifService->createNotification((int) $uid, $notifType, $severity, $title, $summary, null, $newId, $dedupKey);
            }
        }
    }

    logAudit($adminId, 'admin_advisory_published', 'advisory', $newId, ['title' => $title]);
    jsonResponse(['success' => true, 'message' => 'Advisory published successfully.', 'id' => $newId], 201);
} catch (Throwable $e) {
    error_log('Admin advisories API error: ' . $e->getMessage());
    jsonError('Unable to process advisory request.', 500);
}

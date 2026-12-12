<?php
/**
 * GET / POST /api/admin/locations.php
 * Admin CRUD for hierarchical Indian administrative locations (State -> District -> Block -> Village).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$admin = requireRole('admin', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$adminId = (int) $admin['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $q = trim((string) ($_GET['q'] ?? ''));
        $sql = 'SELECT * FROM locations WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (state LIKE :q1 OR district LIKE :q2 OR block LIKE :q3 OR village LIKE :q4 OR pincode LIKE :q5)';
            $like = '%' . $q . '%';
            $params = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like, ':q5' => $like];
        }
        $sql .= ' ORDER BY is_active DESC, state ASC, district ASC, block ASC, village ASC LIMIT 300';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        jsonResponse(['success' => true, 'locations' => $stmt->fetchAll()]);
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
        $locId = (int) ($input['location_id'] ?? 0);
        $isActive = !empty($input['is_active']) ? 1 : 0;
        if ($locId <= 0) {
            jsonError('Valid location_id is required.', 422);
        }
        $pdo->prepare('UPDATE locations SET is_active = :active WHERE id = :id')
            ->execute([':active' => $isActive, ':id' => $locId]);
        logAudit($adminId, 'admin_location_toggled', 'location', $locId, ['is_active' => $isActive]);
        jsonResponse(['success' => true, 'message' => $isActive ? 'Location activated.' : 'Location deactivated.']);
    }

    $locId = (int) ($input['location_id'] ?? 0);
    $state = trim((string) ($input['state'] ?? ''));
    $district = trim((string) ($input['district'] ?? ''));
    $block = trim((string) ($input['block'] ?? ''));
    $village = trim((string) ($input['village'] ?? ''));
    $pincode = trim((string) ($input['pincode'] ?? ''));
    $latitude = isset($input['latitude']) && $input['latitude'] !== '' ? (float) $input['latitude'] : null;
    $longitude = isset($input['longitude']) && $input['longitude'] !== '' ? (float) $input['longitude'] : null;

    $errors = [];
    if (mb_strlen($state) < 2 || mb_strlen($state) > 100) $errors['state'] = 'State is required (2-100 chars).';
    if (mb_strlen($district) < 2 || mb_strlen($district) > 100) $errors['district'] = 'District is required (2-100 chars).';
    if (mb_strlen($block) < 2 || mb_strlen($block) > 100) $errors['block'] = 'Block is required (2-100 chars).';
    if (mb_strlen($village) < 2 || mb_strlen($village) > 100) $errors['village'] = 'Village is required (2-100 chars).';
    if ($pincode !== '' && !preg_match('/^[0-9]{4,10}$/', $pincode)) $errors['pincode'] = 'Pincode must be 4-10 digits.';
    if ($latitude !== null && ($latitude < -90 || $latitude > 90)) $errors['latitude'] = 'Latitude must be between -90 and 90.';
    if ($longitude !== null && ($longitude < -180 || $longitude > 180)) $errors['longitude'] = 'Longitude must be between -180 and 180.';

    if (!empty($errors)) {
        jsonError('Please fix the highlighted location fields.', 422, $errors);
    }

    $excludeId = $action === 'update' ? $locId : 0;
    $dup = $pdo->prepare(
        'SELECT id FROM locations WHERE state = :s AND district = :d AND block = :b AND village = :v AND id <> :ex LIMIT 1'
    );
    $dup->execute([':s' => $state, ':d' => $district, ':b' => $block, ':v' => $village, ':ex' => $excludeId]);
    if ($dup->fetchColumn()) {
        jsonError('This State / District / Block / Village combination already exists.', 409);
    }

    if ($action === 'update') {
        if ($locId <= 0) jsonError('Valid location_id is required.', 422);
        $pdo->prepare(
            'UPDATE locations
             SET state = :s, district = :d, block = :b, village = :v, pincode = :pin, latitude = :lat, longitude = :lon
             WHERE id = :id'
        )->execute([
            ':s' => $state,
            ':d' => $district,
            ':b' => $block,
            ':v' => $village,
            ':pin' => $pincode !== '' ? $pincode : null,
            ':lat' => $latitude,
            ':lon' => $longitude,
            ':id' => $locId,
        ]);
        logAudit($adminId, 'admin_location_updated', 'location', $locId, ['village' => $village]);
        jsonResponse(['success' => true, 'message' => 'Location updated successfully.']);
    }

    $pdo->prepare(
        'INSERT INTO locations (state, district, block, village, pincode, latitude, longitude, is_active)
         VALUES (:s, :d, :b, :v, :pin, :lat, :lon, 1)'
    )->execute([
        ':s' => $state,
        ':d' => $district,
        ':b' => $block,
        ':v' => $village,
        ':pin' => $pincode !== '' ? $pincode : null,
        ':lat' => $latitude,
        ':lon' => $longitude,
    ]);
    $newId = (int) $pdo->lastInsertId();
    logAudit($adminId, 'admin_location_created', 'location', $newId, ['village' => $village]);
    jsonResponse(['success' => true, 'message' => 'Location added to directory.', 'id' => $newId], 201);
} catch (Throwable $e) {
    error_log('Admin locations API error: ' . $e->getMessage());
    jsonError('Unable to process location request.', 500);
}

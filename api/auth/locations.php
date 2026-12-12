<?php
/**
 * GET /api/auth/locations.php
 * Returns hierarchical Indian locations (state -> district -> block -> village)
 * for registration, farmer profile, and farm setup dropdowns.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/functions.php';

requireHttpMethod('GET');

$level = trim((string) ($_GET['level'] ?? 'states'));
$state = trim((string) ($_GET['state'] ?? ''));
$district = trim((string) ($_GET['district'] ?? ''));
$block = trim((string) ($_GET['block'] ?? ''));

try {
    $pdo = getDBConnection();

    switch ($level) {
        case 'states':
            $stmt = $pdo->query('SELECT DISTINCT state FROM locations WHERE is_active = 1 ORDER BY state ASC');
            $items = $stmt->fetchAll(PDO::FETCH_COLUMN);
            jsonResponse(['success' => true, 'items' => $items]);

        case 'districts':
            if ($state === '') {
                jsonResponse(['success' => true, 'items' => []]);
            }
            $stmt = $pdo->prepare('SELECT DISTINCT district FROM locations WHERE is_active = 1 AND state = :state ORDER BY district ASC');
            $stmt->execute([':state' => $state]);
            jsonResponse(['success' => true, 'items' => $stmt->fetchAll(PDO::FETCH_COLUMN)]);

        case 'blocks':
            if ($state === '' || $district === '') {
                jsonResponse(['success' => true, 'items' => []]);
            }
            $stmt = $pdo->prepare('SELECT DISTINCT block FROM locations WHERE is_active = 1 AND state = :state AND district = :district ORDER BY block ASC');
            $stmt->execute([':state' => $state, ':district' => $district]);
            jsonResponse(['success' => true, 'items' => $stmt->fetchAll(PDO::FETCH_COLUMN)]);

        case 'villages':
            if ($state === '' || $district === '' || $block === '') {
                jsonResponse(['success' => true, 'items' => []]);
            }
            $stmt = $pdo->prepare(
                'SELECT id, village, pincode, latitude, longitude
                 FROM locations
                 WHERE is_active = 1 AND state = :state AND district = :district AND block = :block
                 ORDER BY village ASC'
            );
            $stmt->execute([':state' => $state, ':district' => $district, ':block' => $block]);
            jsonResponse(['success' => true, 'items' => $stmt->fetchAll()]);

        default:
            jsonError('Invalid location level requested.', 400);
    }
} catch (Throwable $e) {
    error_log('Locations API error: ' . $e->getMessage());
    jsonResponse(['success' => true, 'items' => [], 'warning' => 'Location directory unavailable until database is initialized.']);
}

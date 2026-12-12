<?php
/**
 * GET / POST /api/admin/settings.php
 * Manage system settings, monitor weather API config/availability, and review contact messages.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth-check.php';

$admin = requireRole('admin', true);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$adminId = (int) $admin['id'];

try {
    $pdo = getDBConnection();

    if ($method === 'GET') {
        $apiConfig = require __DIR__ . '/../../config/api_config.php';
        $settingsRows = $pdo->query('SELECT setting_key, setting_value, description, updated_at FROM system_settings ORDER BY setting_key ASC')->fetchAll();
        $settingsMap = [];
        foreach ($settingsRows as $row) {
            $settingsMap[$row['setting_key']] = $row;
        }

        $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY FIELD(status, "new", "reviewed", "resolved"), created_at DESC LIMIT 100')->fetchAll();

        $wxTelemetry = $pdo->query(
            'SELECT source, fetch_status, MAX(fetched_at) AS last_fetched, COUNT(*) AS total_records
             FROM weather_records
             GROUP BY source, fetch_status'
        )->fetchAll();

        jsonResponse([
            'success' => true,
            'settings' => $settingsMap,
            'api_status' => [
                'primary_provider' => $apiConfig['primary_provider'],
                'cache_ttl_seconds' => $apiConfig['cache_ttl_seconds'],
                'http_timeout_seconds' => $apiConfig['http_timeout_seconds'],
                'open_meteo_enabled' => !empty($apiConfig['open_meteo']['enabled']),
                'imd_enabled' => !empty($apiConfig['imd']['enabled']),
                'imd_key_configured' => !empty($apiConfig['imd']['api_key']),
            ],
            'weather_telemetry' => $wxTelemetry,
            'contact_messages' => $messages,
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

    $action = trim((string) ($input['action'] ?? 'save_settings'));

    if ($action === 'update_contact_status') {
        $msgId = (int) ($input['message_id'] ?? 0);
        $status = trim((string) ($input['status'] ?? ''));
        if ($msgId <= 0 || !in_array($status, ['new', 'reviewed', 'resolved'], true)) {
            jsonError('Valid message_id and status are required.', 422);
        }
        $pdo->prepare('UPDATE contact_messages SET status = :status WHERE id = :id')
            ->execute([':status' => $status, ':id' => $msgId]);
        logAudit($adminId, 'admin_contact_status_updated', 'contact_message', $msgId, ['status' => $status]);
        jsonResponse(['success' => true, 'message' => 'Inquiry status updated to ' . $status . '.']);
    }

    $primarySource = trim((string) ($input['weather_primary_source'] ?? 'open_meteo'));
    $cacheTtl = (int) ($input['weather_cache_ttl_seconds'] ?? 1800);
    $autoGenerate = !empty($input['advisory_auto_generate']) ? '1' : '0';
    $defaultLang = trim((string) ($input['default_language'] ?? 'en'));
    $supportEmail = trim((string) ($input['support_email'] ?? ''));

    if (!in_array($primarySource, ['open_meteo', 'imd'], true)) {
        jsonError('Invalid weather source selection.', 422);
    }
    if ($cacheTtl < 300 || $cacheTtl > 86400) {
        jsonError('Cache TTL must be between 300 and 86400 seconds.', 422);
    }
    if (!array_key_exists($defaultLang, SUPPORTED_LANGUAGES)) {
        $defaultLang = 'en';
    }
    if ($supportEmail !== '' && !filter_var($supportEmail, FILTER_VALIDATE_EMAIL)) {
        jsonError('Enter a valid support email address.', 422);
    }

    $pairs = [
        'weather_primary_source' => $primarySource,
        'weather_cache_ttl_seconds' => (string) $cacheTtl,
        'advisory_auto_generate' => $autoGenerate,
        'default_language' => $defaultLang,
        'support_email' => $supportEmail,
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO system_settings (setting_key, setting_value, updated_by)
         VALUES (:k, :v, :uid)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
    );

    $pdo->beginTransaction();
    foreach ($pairs as $key => $val) {
        $stmt->execute([':k' => $key, ':v' => $val, ':uid' => $adminId]);
    }
    $pdo->commit();

    logAudit($adminId, 'admin_settings_updated', 'system_settings', null, $pairs);
    jsonResponse(['success' => true, 'message' => 'System settings saved successfully.']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin settings API error: ' . $e->getMessage());
    jsonError('Unable to save settings.', 500);
}

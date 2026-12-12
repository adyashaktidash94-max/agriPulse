<?php
/**
 * Admin Portal — API Availability Monitor, System Settings & Contact Inquiries
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'API & Settings — AgriPulse Admin';
$pageHeading = 'API Availability & System Settings';
$activeNav = 'settings';
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$apiConfig = require __DIR__ . '/../config/api_config.php';

$settings = [];
foreach ($pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll() as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$messages = $pdo->query(
    'SELECT * FROM contact_messages ORDER BY FIELD(status, "new", "reviewed", "resolved"), created_at DESC LIMIT 50'
)->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>System Configuration &amp; API Monitoring</h2>
        <p>Configure weather cache TTL, primary meteorological provider, and review farmer support inquiries.</p>
    </div>
</div>

<div class="grid-2" style="margin-bottom:1.5rem;">
    <section class="card">
        <div class="card-header-flex">
            <h3>Platform Settings</h3>
        </div>

        <div id="adminSettingsAlert" class="alert is-hidden" role="alert"></div>

        <form id="adminSettingsForm" novalidate>
            <?= csrfField() ?>

            <div class="form-group">
                <label class="form-label" for="setPrimaryWx">Primary Weather Source</label>
                <select class="form-control" id="setPrimaryWx" name="weather_primary_source">
                    <?php $wxSource = $settings['weather_primary_source'] ?? 'open_meteo'; ?>
                    <option value="open_meteo" <?= $wxSource === 'open_meteo' ? 'selected' : '' ?>>Open-Meteo API</option>
                    <option value="imd" <?= $wxSource === 'imd' ? 'selected' : '' ?>>India Meteorological Department (IMD)</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="setCacheTtl">Weather Cache TTL (Seconds)</label>
                <input class="form-control" type="number" id="setCacheTtl" name="weather_cache_ttl_seconds" min="300" max="86400" value="<?= e($settings['weather_cache_ttl_seconds'] ?? '1800') ?>">
                <span class="form-help">Recommended: 1800 seconds (30 minutes).</span>
            </div>

            <div class="form-group">
                <label class="form-label" for="setDefaultLang">Default Language</label>
                <select class="form-control" id="setDefaultLang" name="default_language">
                    <?php $defLang = $settings['default_language'] ?? 'en'; ?>
                    <?php foreach (SUPPORTED_LANGUAGES as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $defLang === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="setSupportEmail">Support Email</label>
                <input class="form-control" type="email" id="setSupportEmail" name="support_email" value="<?= e($settings['support_email'] ?? 'support@agripulse.local') ?>">
            </div>

            <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
                <input type="checkbox" id="setAutoAdv" name="advisory_auto_generate" value="1" <?= ($settings['advisory_auto_generate'] ?? '1') === '1' ? 'checked' : '' ?>>
                <label for="setAutoAdv" style="font-size:0.9rem;">Automatically evaluate approved rules on weather refresh</label>
            </div>

            <button type="submit" id="adminSettingsSubmitBtn" class="btn btn-primary">Save Settings</button>
        </form>
    </section>

    <section class="card">
        <div class="card-header-flex">
            <h3>External API Credentials &amp; Health</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <tbody>
                    <tr>
                        <th>Open-Meteo Forecast API</th>
                        <td><span class="badge badge-green">Active</span> (No API key required)</td>
                    </tr>
                    <tr>
                        <th>Open-Meteo Endpoint</th>
                        <td><code><?= e($apiConfig['open_meteo']['forecast_endpoint']) ?></code></td>
                    </tr>
                    <tr>
                        <th>IMD Official API</th>
                        <td>
                            <?php if (!empty($apiConfig['imd']['enabled']) && !empty($apiConfig['imd']['api_key'])): ?>
                                <span class="badge badge-green">Configured</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Credentials Required</span>
                                <div class="text-muted" style="font-size:0.8rem;margin-top:0.25rem;">
                                    Configure <code>imd_enabled</code> and <code>imd_api_key</code> in <code>config/local.php</code> once IMD access is granted.
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>HTTP Timeout</th>
                        <td><?= (int) $apiConfig['http_timeout_seconds'] ?> seconds</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="card">
    <div class="card-header-flex">
        <h3>Public Contact Inquiries (<?= count($messages) ?>)</h3>
    </div>
    <div id="adminContactAlert" class="alert is-hidden" role="alert"></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Sender</th>
                    <th>Subject &amp; Message</th>
                    <th>Submitted</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="adminContactMessagesBody">
                <?php if (empty($messages)): ?>
                    <tr><td colspan="4" class="text-center text-muted">No contact inquiries received yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($messages as $m): ?>
                        <tr>
                            <td><strong><?= e($m['name']) ?></strong><br><small class="text-muted"><?= e($m['email']) ?></small></td>
                            <td><strong><?= e($m['subject']) ?></strong><br><small class="text-muted"><?= e($m['message']) ?></small></td>
                            <td><?= e((string) $m['created_at']) ?></td>
                            <td>
                                <select class="form-control js-contact-status" data-id="<?= (int) $m['id'] ?>" style="min-width:130px;">
                                    <option value="new" <?= $m['status'] === 'new' ? 'selected' : '' ?>>New</option>
                                    <option value="reviewed" <?= $m['status'] === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                    <option value="resolved" <?= $m['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                </select>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

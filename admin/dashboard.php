<?php
/**
 * Admin / Agricultural Expert Portal — Dashboard
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'Admin Dashboard — AgriPulse';
$pageHeading = 'Agricultural Expert & Admin Dashboard';
$activeNav = 'dashboard';
$useCharts = true;
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$apiConfig = require __DIR__ . '/../config/api_config.php';

$totalFarmers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn();
$totalFarms = (int) $pdo->query('SELECT COUNT(*) FROM farms WHERE is_active = 1')->fetchColumn();
$totalCrops = (int) $pdo->query('SELECT COUNT(*) FROM crops WHERE is_active = 1')->fetchColumn();
$activeAdvisories = (int) $pdo->query(
    "SELECT COUNT(*) FROM advisories WHERE review_status IN ('approved', 'published') AND valid_until >= NOW()"
)->fetchColumn();
$pendingRules = (int) $pdo->query("SELECT COUNT(*) FROM advisory_rules WHERE approval_status = 'pending_review'")->fetchColumn();
$pendingAdvisories = (int) $pdo->query("SELECT COUNT(*) FROM advisories WHERE review_status = 'pending'")->fetchColumn();

$wxStats = $pdo->query(
    "SELECT SUM(CASE WHEN fetch_status = 'success' THEN 1 ELSE 0 END) AS ok_count,
            SUM(CASE WHEN fetch_status = 'error' THEN 1 ELSE 0 END) AS err_count,
            MAX(fetched_at) AS last_fetched
     FROM weather_records"
)->fetch() ?: [];

$recentLogs = $pdo->query(
    'SELECT al.action, al.entity_type, al.entity_id, al.created_at, u.full_name, u.role
     FROM audit_logs al
     LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC
     LIMIT 8'
)->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>Platform Overview</h2>
        <p>Monitor farmers, crop configurations, expert review queues, and weather API health.</p>
    </div>
    <a href="<?= e(appUrl('admin/advisory-rules.php')) ?>" class="btn btn-primary btn-sm">
        Review Pending Rules (<?= $pendingRules ?>)
    </a>
</div>

<section class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Registered Farmers</div>
        <div class="kpi-value"><?= $totalFarmers ?></div>
        <div class="kpi-sub"><a href="<?= e(appUrl('admin/users.php')) ?>">Manage accounts</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active Farms</div>
        <div class="kpi-value"><?= $totalFarms ?></div>
        <div class="kpi-sub"><?= $totalCrops ?> active crop types</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active Advisories</div>
        <div class="kpi-value"><?= $activeAdvisories ?></div>
        <div class="kpi-sub"><a href="<?= e(appUrl('admin/advisories.php')) ?>">Manage advisories</a></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Pending Expert Reviews</div>
        <div class="kpi-value"><?= $pendingRules + $pendingAdvisories ?></div>
        <div class="kpi-sub"><?= $pendingRules ?> rules &middot; <?= $pendingAdvisories ?> advisories</div>
    </div>
</section>

<div class="grid-2" style="margin-bottom:1.5rem;">
    <section class="card">
        <div class="card-header-flex">
            <h3>Crop Distribution (Active Plots)</h3>
            <a href="<?= e(appUrl('admin/crops.php')) ?>" class="btn btn-outline btn-sm">Manage Crops</a>
        </div>
        <div style="position:relative;height:260px;">
            <canvas id="adminCropDistChart" aria-label="Crop distribution bar chart"></canvas>
        </div>
    </section>

    <section class="card">
        <div class="card-header-flex">
            <h3>Weather API Status</h3>
            <a href="<?= e(appUrl('admin/settings.php')) ?>" class="btn btn-outline btn-sm">API Settings</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <tbody>
                    <tr>
                        <th>Primary Provider</th>
                        <td><strong><?= e(strtoupper((string) $apiConfig['primary_provider'])) ?></strong></td>
                    </tr>
                    <tr>
                        <th>Open-Meteo Endpoint</th>
                        <td><span class="badge badge-green">Configured</span></td>
                    </tr>
                    <tr>
                        <th>IMD Integration</th>
                        <td>
                            <?php if (!empty($apiConfig['imd']['enabled']) && !empty($apiConfig['imd']['api_key'])): ?>
                                <span class="badge badge-green">Enabled with Key</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Disabled (No API Key)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Cached Fetch Telemetry</th>
                        <td><?= (int) ($wxStats['ok_count'] ?? 0) ?> success / <?= (int) ($wxStats['err_count'] ?? 0) ?> errors</td>
                    </tr>
                    <tr>
                        <th>Last Weather Sync</th>
                        <td><?= e((string) ($wxStats['last_fetched'] ?? 'No sync recorded yet (Phase 5)')) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="card">
    <div class="card-header-flex">
        <h3>Recent System Activity</h3>
        <a href="<?= e(appUrl('admin/reports.php')) ?>" class="btn btn-outline btn-sm">View Full Logs</a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Target</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentLogs)): ?>
                    <tr><td colspan="4" class="text-center text-muted">No system activity logged yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recentLogs as $log): ?>
                        <tr>
                            <td><?= e((string) $log['created_at']) ?></td>
                            <td><?= e($log['full_name'] ?? 'System') ?> <small class="text-muted">(<?= e($log['role'] ?? 'system') ?>)</small></td>
                            <td><code><?= e($log['action']) ?></code></td>
                            <td><?= e($log['entity_type'] ?? '-') ?><?= $log['entity_id'] ? ' #' . (int) $log['entity_id'] : '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

<?php
/**
 * Farmer Portal — Spray Weather Suitability Advisory
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'Spray Advisory — AgriPulse';
$pageHeading = 'Spray Weather Suitability';
$activeNav = 'spray-advisory';
$useDashboardJs = true;
$useAdvisoriesJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT id, farm_name FROM farms WHERE farmer_id = :fid AND is_active = 1 ORDER BY is_primary DESC, farm_name ASC'
);
$stmt->execute([':fid' => (int) $user['id']]);
$farms = $stmt->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>Spray Weather Advisory</h2>
        <p id="advWeatherTime">Evaluates wind gusts, rain probability, temperature, and crop flowering sensitivity.</p>
    </div>

    <?php if (!empty($farms)): ?>
        <div style="display:flex;gap:0.6rem;flex-wrap:wrap;align-items:flex-end;">
            <select id="advisoryFarmSelect" class="form-control" style="min-width:210px;" aria-label="Select farm">
                <?php foreach ($farms as $f): ?>
                    <option value="<?= (int) $f['id'] ?>"><?= e($f['farm_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" id="evaluateAdvisoriesBtn" class="btn btn-primary">Refresh Spray Check</button>
        </div>
    <?php endif; ?>
</div>

<div class="alert alert-info">
    <strong>Official Label &amp; Pollinator Safety:</strong> AgriPulse evaluates meteorological spray suitability only. Never rely on unverified chemical dosages; always follow official pesticide product labels and local Krishi Vigyan Kendra (KVK) guidance.
</div>

<?php if (empty($farms)): ?>
    <div class="card empty-state">
        <p>Add a farm plot first to check spray weather windows.</p>
        <a href="<?= e(appUrl('farmer/farms.php')) ?>" class="btn btn-primary">Add Farm</a>
    </div>
<?php else: ?>
    <div id="advisoryStatusAlert" class="alert is-hidden" role="alert"></div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Current Wind Speed</div>
            <div class="kpi-value" id="advWindVal">--</div>
            <div class="kpi-sub">Drift threshold check</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Wind Gusts</div>
            <div class="kpi-value" id="advGustVal">--</div>
            <div class="kpi-sub">Off-target drift risk</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Rain Probability</div>
            <div class="kpi-value" id="advRainProbVal">--</div>
            <div class="kpi-sub">Wash-off risk window</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">24h Forecast Rain</div>
            <div class="kpi-value" id="advRain24Val">--</div>
            <div class="kpi-sub">Cumulative expected rainfall</div>
        </div>
    </section>

    <div id="advisoriesListContainer" data-advisory-type="spray">
        <div class="card empty-state"><p>Evaluating spray weather advisories...</p></div>
    </div>

    <section class="card" style="margin-top:1.5rem;">
        <div class="card-header-flex">
            <h3>Upcoming Hourly Spray Windows</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Hour</th>
                        <th>Temp</th>
                        <th>Wind / Gusts</th>
                        <th>Rain Prob / mm</th>
                        <th>Window Status</th>
                        <th>Reason</th>
                    </tr>
                </thead>
                <tbody id="sprayHourlyWindowBody">
                    <tr><td colspan="6" class="text-center text-muted">Loading hourly spray windows...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

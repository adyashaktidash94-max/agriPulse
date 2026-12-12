<?php
/**
 * Farmer Portal — All Crop & Weather Advisories
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'All Advisories — AgriPulse';
$pageHeading = 'Crop & Weather Advisories';
$activeNav = 'advisories';
$useDashboardJs = true;
$useAdvisoriesJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT id, farm_name, is_primary FROM farms WHERE farmer_id = :fid AND is_active = 1 ORDER BY is_primary DESC, farm_name ASC'
);
$stmt->execute([':fid' => (int) $user['id']]);
$farms = $stmt->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>Expert-Governed Farm Advisories</h2>
        <p id="advWeatherTime">Combines farm weather, active crop growth stages, and expert-approved agricultural rules.</p>
    </div>

    <?php if (!empty($farms)): ?>
        <div style="display:flex;gap:0.6rem;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="margin:0;min-width:200px;">
                <label class="form-label" for="advisoryFarmSelect" style="font-size:0.78rem;margin-bottom:0.2rem;">Farm</label>
                <select id="advisoryFarmSelect" class="form-control">
                    <?php foreach ($farms as $f): ?>
                        <option value="<?= (int) $f['id'] ?>"><?= e($f['farm_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;min-width:165px;">
                <label class="form-label" for="advisoryTypeFilter" style="font-size:0.78rem;margin-bottom:0.2rem;">Module</label>
                <select id="advisoryTypeFilter" class="form-control">
                    <option value="">All Modules</option>
                    <option value="spray">Spray Weather</option>
                    <option value="irrigation">Irrigation</option>
                    <option value="frost">Frost Protection</option>
                    <option value="crop_stage">Crop Stage</option>
                    <option value="general">General</option>
                </select>
            </div>
            <button type="button" id="evaluateAdvisoriesBtn" class="btn btn-primary">Re-Evaluate Now</button>
        </div>
    <?php endif; ?>
</div>

<?php if (empty($farms)): ?>
    <div class="card empty-state">
        <h3>No Farms Registered</h3>
        <p>Add a farm and select your active crops to receive tailored weather and spray advisories.</p>
        <a href="<?= e(appUrl('farmer/farms.php')) ?>" class="btn btn-primary">Add Farm</a>
    </div>
<?php else: ?>
    <div id="advisoryStatusAlert" class="alert is-hidden" role="alert"></div>

    <section class="kpi-grid" aria-label="Advisory Weather Snapshot">
        <div class="kpi-card">
            <div class="kpi-label">Wind Speed / Gusts</div>
            <div class="kpi-value" id="advWindVal">--</div>
            <div class="kpi-sub">Gusts: <strong id="advGustVal">--</strong></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Rain Probability / 24h Rain</div>
            <div class="kpi-value" id="advRainProbVal">--</div>
            <div class="kpi-sub">24h Forecast: <strong id="advRain24Val">--</strong></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Reference ET&#8320;</div>
            <div class="kpi-value" id="advEt0Val">--</div>
            <div class="kpi-sub">Daily evapotranspiration demand</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">7-Day Min Temp</div>
            <div class="kpi-value" id="advMinTempVal">--</div>
            <div class="kpi-sub">Frost vulnerability baseline</div>
        </div>
    </section>

    <div id="advisoriesListContainer" data-advisory-type="">
        <div class="card empty-state"><p>Loading advisories...</p></div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

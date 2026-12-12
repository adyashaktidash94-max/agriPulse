<?php
/**
 * Farmer Portal — Irrigation & ET0 Advisory
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'Irrigation Alerts — AgriPulse';
$pageHeading = 'Irrigation & Evapotranspiration Advisory';
$activeNav = 'irrigation';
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
        <h2>Irrigation Scheduling &amp; Alerts</h2>
        <p id="advWeatherTime">Uses forecasted rainfall, FAO-56 reference ET&#8320;, and crop stage moisture sensitivity.</p>
    </div>

    <?php if (!empty($farms)): ?>
        <div style="display:flex;gap:0.6rem;flex-wrap:wrap;align-items:flex-end;">
            <select id="advisoryFarmSelect" class="form-control" style="min-width:210px;" aria-label="Select farm">
                <?php foreach ($farms as $f): ?>
                    <option value="<?= (int) $f['id'] ?>"><?= e($f['farm_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" id="evaluateAdvisoriesBtn" class="btn btn-primary">Refresh Irrigation Check</button>
        </div>
    <?php endif; ?>
</div>

<?php if (empty($farms)): ?>
    <div class="card empty-state">
        <p>Add a farm plot first to receive irrigation advisories.</p>
        <a href="<?= e(appUrl('farmer/farms.php')) ?>" class="btn btn-primary">Add Farm</a>
    </div>
<?php else: ?>
    <div id="advisoryStatusAlert" class="alert is-hidden" role="alert"></div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Reference ET&#8320;</div>
            <div class="kpi-value" id="advEt0Val">--</div>
            <div class="kpi-sub">Daily evaporative water demand</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">24h Rain Forecast</div>
            <div class="kpi-value" id="advRain24Val">--</div>
            <div class="kpi-sub">Expected precipitation</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Rain Probability</div>
            <div class="kpi-value" id="advRainProbVal">--</div>
            <div class="kpi-sub">Near-term likelihood</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Wind Speed</div>
            <div class="kpi-value" id="advWindVal">--</div>
            <div class="kpi-sub">Sprinkler drift &amp; drying factor</div>
        </div>
    </section>

    <div id="advisoriesListContainer" data-advisory-type="irrigation">
        <div class="card empty-state"><p>Evaluating irrigation advisories...</p></div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

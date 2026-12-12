<?php
/**
 * Farmer Portal — Frost & Cold Wave Protection Advisory
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'Frost Protection — AgriPulse';
$pageHeading = 'Frost & Extreme Cold Protection';
$activeNav = 'frost-protection';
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
        <h2>Frost &amp; Low-Temperature Monitoring</h2>
        <p id="advWeatherTime">Tracks 7-day forecast minimum temperatures against crop and stage vulnerability.</p>
    </div>

    <?php if (!empty($farms)): ?>
        <div style="display:flex;gap:0.6rem;flex-wrap:wrap;align-items:flex-end;">
            <select id="advisoryFarmSelect" class="form-control" style="min-width:210px;" aria-label="Select farm">
                <?php foreach ($farms as $f): ?>
                    <option value="<?= (int) $f['id'] ?>"><?= e($f['farm_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" id="evaluateAdvisoriesBtn" class="btn btn-primary">Refresh Frost Check</button>
        </div>
    <?php endif; ?>
</div>

<?php if (empty($farms)): ?>
    <div class="card empty-state">
        <p>Add a farm plot first to monitor frost risks.</p>
        <a href="<?= e(appUrl('farmer/farms.php')) ?>" class="btn btn-primary">Add Farm</a>
    </div>
<?php else: ?>
    <div id="advisoryStatusAlert" class="alert is-hidden" role="alert"></div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">7-Day Forecast Min Temp</div>
            <div class="kpi-value" id="advMinTempVal">--</div>
            <div class="kpi-sub">Lowest expected night temperature</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Wind Speed</div>
            <div class="kpi-value" id="advWindVal">--</div>
            <div class="kpi-sub">Calm clear nights increase radiation frost</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Rain Probability</div>
            <div class="kpi-value" id="advRainProbVal">--</div>
            <div class="kpi-sub">Cloud cover indicator</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Reference ET&#8320;</div>
            <div class="kpi-value" id="advEt0Val">--</div>
            <div class="kpi-sub">Daily evaporative demand</div>
        </div>
    </section>

    <div id="advisoriesListContainer" data-advisory-type="frost">
        <div class="card empty-state"><p>Evaluating frost advisories...</p></div>
    </div>

    <section class="card" style="margin-top:1.5rem;">
        <div class="card-header-flex">
            <h3>7-Day Minimum Temperature Outlook</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Forecast Min Temp</th>
                        <th>Condition</th>
                        <th>Frost Risk Level</th>
                    </tr>
                </thead>
                <tbody id="frostDailyBody">
                    <tr><td colspan="4" class="text-center text-muted">Loading temperature outlook...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card" style="margin-top:1.5rem;">
        <div class="card-header-flex">
            <h3>Verified General Cold-Wave &amp; Frost Practices (ICAR / SAU Reference)</h3>
        </div>
        <ul style="padding-left:1.2rem;margin:0;color:var(--color-text-muted);">
            <li>Provide light evening irrigation when cold-wave advisories are issued for sensitive Rabi or vegetable crops, as moist soil releases stored heat overnight.</li>
            <li>Use organic mulch or temporary low-tunnel polythene/thatch covers for nursery seedlings and tender horticultural crops like tomato.</li>
            <li>Follow district KVK agromet bulletins for crop-specific cold-wave mitigation.</li>
        </ul>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

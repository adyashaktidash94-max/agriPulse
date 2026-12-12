<?php
/**
 * Farmer Portal — Live Weather, Hourly & 7-Day Forecasts (Open-Meteo / IMD)
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'Live Weather — AgriPulse';
$pageHeading = 'Farm Weather & Forecasts';
$activeNav = 'weather';
$useCharts = true;
$useDashboardJs = true;
$useWeatherJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT f.id, f.farm_name, f.latitude, f.longitude, f.is_primary,
            l.village, l.block, l.district, l.state
     FROM farms f
     LEFT JOIN locations l ON l.id = f.location_id
     WHERE f.farmer_id = :fid AND f.is_active = 1
     ORDER BY f.is_primary DESC, f.created_at ASC'
);
$stmt->execute([':fid' => (int) $user['id']]);
$farms = $stmt->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>Hyperlocal Farm Weather</h2>
        <p id="wxMetaTimestamp">Real-time observations, hourly trend charts, and 7-day forecast cached per farm.</p>
    </div>

    <?php if (!empty($farms)): ?>
        <div style="display:flex;gap:0.65rem;align-items:flex-end;flex-wrap:wrap;">
            <div class="form-group" style="margin:0;min-width:220px;">
                <label class="form-label" for="weatherFarmSelect" style="font-size:0.78rem;margin-bottom:0.2rem;">Select Farm</label>
                <select id="weatherFarmSelect" class="form-control">
                    <?php foreach ($farms as $f): ?>
                        <option value="<?= (int) $f['id'] ?>">
                            <?= e($f['farm_name']) ?> (<?= e((string) $f['latitude']) ?>, <?= e((string) $f['longitude']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="button" id="refreshWeatherBtn" class="btn btn-primary">Refresh Live Weather</button>
        </div>
    <?php endif; ?>
</div>

<?php if (empty($farms)): ?>
    <div class="card empty-state">
        <h3>No Farm Coordinates Found</h3>
        <p>Add your farm plot with latitude and longitude so AgriPulse can fetch hyperlocal weather forecasts.</p>
        <a href="<?= e(appUrl('farmer/farms.php')) ?>" class="btn btn-primary">Add Farm Location</a>
    </div>
<?php else: ?>
    <div id="weatherStatusBanner" class="alert is-hidden" role="alert"></div>

    <section class="kpi-grid" aria-label="Current Weather Summary">
        <div class="kpi-card">
            <div class="kpi-label">Temperature &amp; Sky</div>
            <div class="kpi-value" id="wxTempVal">--</div>
            <div class="kpi-sub"><span id="wxCondVal">Loading...</span> &middot; <span id="wxApparentVal"></span></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Relative Humidity</div>
            <div class="kpi-value" id="wxHumidityVal">--</div>
            <div class="kpi-sub">Canopy moisture &amp; fungal risk factor</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Precipitation &amp; Rain Risk</div>
            <div class="kpi-value" id="wxRainVal">--</div>
            <div class="kpi-sub" id="wxRainProbVal">--</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Wind &amp; Reference ET&#8320;</div>
            <div class="kpi-value" id="wxWindVal">--</div>
            <div class="kpi-sub"><span id="wxGustVal">--</span> &middot; ET&#8320;: <strong id="wxEt0Val">--</strong></div>
        </div>
    </section>

    <div class="grid-3" style="margin-bottom:1.5rem;">
        <section class="card">
            <div class="card-header-flex">
                <h3>24h Temperature (&deg;C)</h3>
            </div>
            <div style="position:relative;height:230px;">
                <canvas id="weatherTempChart" aria-label="24-hour temperature chart"></canvas>
            </div>
        </section>

        <section class="card">
            <div class="card-header-flex">
                <h3>24h Rainfall &amp; Probability</h3>
            </div>
            <div style="position:relative;height:230px;">
                <canvas id="weatherRainChart" aria-label="24-hour rainfall chart"></canvas>
            </div>
        </section>

        <section class="card">
            <div class="card-header-flex">
                <h3>24h Humidity (%)</h3>
            </div>
            <div style="position:relative;height:230px;">
                <canvas id="weatherHumidityChart" aria-label="24-hour humidity chart"></canvas>
            </div>
        </section>
    </div>

    <section class="card" style="margin-bottom:1.5rem;">
        <div class="card-header-flex">
            <h3>7-Day Forecast</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Min / Max Temp</th>
                        <th>Rain Prob &amp; Total</th>
                        <th>Max Wind / Gusts</th>
                        <th>Daily ET&#8320;</th>
                        <th>Condition</th>
                    </tr>
                </thead>
                <tbody id="dailyForecastBody">
                    <tr><td colspan="6" class="text-center text-muted">Loading 7-day forecast...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-header-flex">
            <h3>Next 24 Hours (Hourly Breakdown)</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Temp</th>
                        <th>Humidity</th>
                        <th>Rain Prob / Amount</th>
                        <th>Wind / Gusts</th>
                        <th>Hourly ET&#8320;</th>
                        <th>Condition</th>
                    </tr>
                </thead>
                <tbody id="hourlyForecastBody">
                    <tr><td colspan="7" class="text-center text-muted">Loading hourly forecast...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

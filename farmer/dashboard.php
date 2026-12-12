<?php
/**
 * Farmer Portal — Dashboard
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'Farmer Dashboard — AgriPulse';
$pageHeading = 'Farmer Dashboard';
$activeNav = 'dashboard';
$useCharts = true;
$useDashboardJs = true;
$useWeatherJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$farmerId = (int) $user['id'];

$farmsStmt = $pdo->prepare(
    'SELECT f.id, f.farm_name, f.latitude, f.longitude, f.area_hectares, f.soil_type, f.irrigation_source, f.is_primary,
            l.state, l.district, l.block, l.village
     FROM farms f
     LEFT JOIN locations l ON l.id = f.location_id
     WHERE f.farmer_id = :farmer_id AND f.is_active = 1
     ORDER BY f.is_primary DESC, f.created_at ASC'
);
$farmsStmt->execute([':farmer_id' => $farmerId]);
$farms = $farmsStmt->fetchAll();

$selectedFarm = $farms[0] ?? null;
$activeCrops = [];
$latestWeather = null;
$recentAdvisories = [];

if ($selectedFarm !== null) {
    $farmId = (int) $selectedFarm['id'];

    $cropsStmt = $pdo->prepare(
        'SELECT fc.id, fc.sowing_date, fc.planted_area_hectares,
                DATEDIFF(CURDATE(), fc.sowing_date) AS days_after_sowing,
                c.name AS crop_name, c.growing_season,
                cs.stage_name, cs.irrigation_sensitivity, cs.spray_sensitivity
         FROM farm_crops fc
         INNER JOIN crops c ON c.id = fc.crop_id
         LEFT JOIN crop_stages cs ON cs.id = fc.current_stage_id
         WHERE fc.farm_id = :farm_id AND fc.status = "active"
         ORDER BY fc.created_at DESC'
    );
    $cropsStmt->execute([':farm_id' => $farmId]);
    $activeCrops = $cropsStmt->fetchAll();

    $wxStmt = $pdo->prepare(
        'SELECT temperature_c, relative_humidity, wind_speed_kmh, weather_condition, fetched_at
         FROM weather_records WHERE farm_id = :farm_id ORDER BY fetched_at DESC LIMIT 1'
    );
    $wxStmt->execute([':farm_id' => $farmId]);
    $latestWeather = $wxStmt->fetch() ?: null;

    $advStmt = $pdo->prepare(
        'SELECT id, advisory_type, title, summary, severity, valid_until
         FROM advisories
         WHERE farm_id = :farm_id AND review_status IN ("approved", "published")
         ORDER BY created_at DESC LIMIT 4'
    );
    $advStmt->execute([':farm_id' => $farmId]);
    $recentAdvisories = $advStmt->fetchAll();
}

$totalCropsStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM farm_crops fc
     INNER JOIN farms f ON f.id = fc.farm_id
     WHERE f.farmer_id = :farmer_id AND f.is_active = 1 AND fc.status = "active"'
);
$totalCropsStmt->execute([':farmer_id' => $farmerId]);
$totalActiveCrops = (int) $totalCropsStmt->fetchColumn();

$unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
$unreadStmt->execute([':uid' => $farmerId]);
$unreadCount = (int) $unreadStmt->fetchColumn();

$recentNotifStmt = $pdo->prepare(
    'SELECT id, notification_type, severity, title, message, is_read, created_at
     FROM notifications
     WHERE user_id = :uid
     ORDER BY is_read ASC, created_at DESC
     LIMIT 4'
);
$recentNotifStmt->execute([':uid' => $farmerId]);
$recentNotifications = $recentNotifStmt->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2><?= e(t('welcome_back', 'Welcome back')) ?>, <?= e($user['full_name']) ?></h2>
        <p><?= e(t('dashboard_sub', 'Manage your registered farms, active crops, and growth stages from one place.')) ?></p>
    </div>

    <?php if (!empty($farms)): ?>
        <div class="form-group" style="margin:0;min-width:240px;">
            <label for="dashboardFarmSelect" class="form-label" style="font-size:0.78rem;margin-bottom:0.25rem;">Selected Farm</label>
            <select id="dashboardFarmSelect" class="form-control">
                <?php foreach ($farms as $f): ?>
                    <option value="<?= (int) $f['id'] ?>">
                        <?= e($f['farm_name']) ?><?= (int) $f['is_primary'] === 1 ? ' (Primary)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
</div>

<section class="kpi-grid" aria-label="Farm Summary Metrics">
    <div class="kpi-card">
        <div class="kpi-label">Registered Farms</div>
        <div class="kpi-value"><?= count($farms) ?></div>
        <div class="kpi-sub"><a href="<?= e(appUrl('farmer/farms.php')) ?>">Manage farms</a></div>
    </div>

    <div class="kpi-card">
        <div class="kpi-label">Active Crops</div>
        <div class="kpi-value"><?= $totalActiveCrops ?></div>
        <div class="kpi-sub"><a href="<?= e(appUrl('farmer/crops.php')) ?>">Update growth stages</a></div>
    </div>

    <div class="kpi-card">
        <div class="kpi-label">Current Primary Crop</div>
        <div class="kpi-value" style="font-size:1.15rem;">
            <?= !empty($activeCrops) ? e($activeCrops[0]['crop_name']) : 'None yet' ?>
        </div>
        <div class="kpi-sub">
            <a href="<?= e(appUrl('farmer/crops.php')) ?>">
                <?= !empty($activeCrops) ? e($activeCrops[0]['stage_name'] ?? 'Select growth stage') : 'Assign a crop to start' ?>
            </a>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-label">Unread Notifications</div>
        <div class="kpi-value"><?= $unreadCount ?></div>
        <div class="kpi-sub"><a href="<?= e(appUrl('farmer/notifications.php')) ?>">View inbox &amp; history</a></div>
    </div>
</section>

<div class="grid-2" style="margin-bottom:1.5rem;">
    <section class="card">
        <div class="card-header-flex">
            <h3>Selected Farm Details</h3>
            <a href="<?= e(appUrl('farmer/farms.php')) ?>" class="btn btn-outline btn-sm">Add / Edit Farms</a>
        </div>
        <div id="dashboardFarmMeta">
            <?php if ($selectedFarm !== null): ?>
                <?php
                $locParts = array_filter([
                    $selectedFarm['village'] ?? '',
                    $selectedFarm['block'] ?? '',
                    $selectedFarm['district'] ?? '',
                    $selectedFarm['state'] ?? '',
                ]);
                ?>
                <strong><?= e($selectedFarm['farm_name']) ?></strong>
                <div class="text-muted" style="font-size:0.88rem;">
                    <?= e(!empty($locParts) ? implode(', ', $locParts) : 'Custom GPS Location') ?>
                    &middot; <?= e((string) $selectedFarm['area_hectares']) ?> ha
                    &middot; <?= e((string) $selectedFarm['irrigation_source']) ?>
                </div>
                <div class="text-muted" style="font-size:0.82rem;margin-top:0.3rem;">
                    Coordinates: <?= e((string) $selectedFarm['latitude']) ?>, <?= e((string) $selectedFarm['longitude']) ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <strong>No farms registered yet</strong>
                    <p>Add your farm plot with coordinates so weather forecasts and crop advisories can target your field.</p>
                    <a href="<?= e(appUrl('farmer/farms.php')) ?>" class="btn btn-primary btn-sm">Add First Farm</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-header-flex">
            <h3>Live Weather Summary</h3>
            <div class="table-actions">
                <?php if ($selectedFarm !== null): ?>
                    <button type="button" id="refreshWeatherBtn" class="btn btn-outline btn-sm">Refresh</button>
                <?php endif; ?>
                <a href="<?= e(appUrl('farmer/weather.php')) ?>" class="btn btn-primary btn-sm">Full Forecast</a>
            </div>
        </div>
        <div id="weatherStatusBanner" class="alert is-hidden" role="alert"></div>
        <div id="dashboardWeatherBox">
            <?php if ($latestWeather !== null): ?>
                <a href="<?= e(appUrl('farmer/weather.php')) ?>" class="dashboard-weather-link" title="Open full weather &amp; 7-day forecast">
                    <div class="kpi-value"><?= e((string) $latestWeather['temperature_c']) ?> &deg;C</div>
                    <div class="kpi-sub">
                        <?= e((string) ($latestWeather['weather_condition'] ?? 'Observed')) ?>
                        &middot; Humidity <?= e((string) $latestWeather['relative_humidity']) ?>%
                        &middot; Wind <?= e((string) $latestWeather['wind_speed_kmh']) ?> km/h
                    </div>
                    <div class="text-muted" style="font-size:0.78rem;margin-top:0.35rem;">
                        Last updated: <?= e((string) $latestWeather['fetched_at']) ?> &middot; <span style="color:var(--color-accent);font-weight:600;">View full forecast &rarr;</span>
                    </div>
                </a>
            <?php else: ?>
                <a href="<?= e(appUrl('farmer/weather.php')) ?>" class="dashboard-weather-link">
                    <p class="text-muted" style="margin:0;">
                        <?= $selectedFarm !== null ? 'Syncing weather for your farm...' : 'Add a farm to load live weather and charts.' ?>
                    </p>
                </a>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php if ($selectedFarm !== null): ?>
    <div class="grid-3" style="margin-bottom:1.5rem;">
        <section class="card">
            <div class="card-header-flex">
                <h3>Temperature Trend</h3>
                <a href="<?= e(appUrl('farmer/weather.php')) ?>" class="card-header-link">Details &rarr;</a>
            </div>
            <div style="position:relative;height:210px;"><canvas id="weatherTempChart"></canvas></div>
        </section>
        <section class="card">
            <div class="card-header-flex">
                <h3>Rainfall Forecast</h3>
                <a href="<?= e(appUrl('farmer/weather.php')) ?>" class="card-header-link">Details &rarr;</a>
            </div>
            <div style="position:relative;height:210px;"><canvas id="weatherRainChart"></canvas></div>
        </section>
        <section class="card">
            <div class="card-header-flex">
                <h3>Humidity Trend</h3>
                <a href="<?= e(appUrl('farmer/weather.php')) ?>" class="card-header-link">Details &rarr;</a>
            </div>
            <div style="position:relative;height:210px;"><canvas id="weatherHumidityChart"></canvas></div>
        </section>
    </div>
<?php endif; ?>

<section class="card" style="margin-bottom:1.5rem;">
    <div class="card-header-flex">
        <h3>Active Crops &amp; Growth Stages</h3>
        <a href="<?= e(appUrl('farmer/crops.php')) ?>" class="btn btn-primary btn-sm">Manage Crops &amp; Stages</a>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Crop</th>
                    <th>Sowing Date</th>
                    <th>Current Growth Stage</th>
                    <th>Stage Sensitivities</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="dashboardCropsBody">
                <?php if (empty($activeCrops)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">
                            No active crops on the selected farm. <a href="<?= e(appUrl('farmer/crops.php')) ?>">Add a crop and set its growth stage</a>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($activeCrops as $c): ?>
                        <tr>
                            <td>
                                <strong><?= e($c['crop_name']) ?></strong><br>
                                <small class="text-muted"><?= e($c['growing_season']) ?></small>
                            </td>
                            <td>
                                <?= e($c['sowing_date']) ?><br>
                                <small class="text-muted"><?= (int) $c['days_after_sowing'] ?> days</small>
                            </td>
                            <td><?= e($c['stage_name'] ?? 'Not set') ?></td>
                            <td>
                                <span class="badge badge-info">Irrigation: <?= e($c['irrigation_sensitivity'] ?? 'n/a') ?></span>
                                <span class="badge badge-warning">Spray: <?= e($c['spray_sensitivity'] ?? 'n/a') ?></span>
                            </td>
                            <td>
                                <a href="<?= e(appUrl('farmer/crops.php')) ?>" class="btn btn-outline btn-sm">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="grid-2">
    <section class="card">
        <div class="card-header-flex">
            <h3>Recent Advisories</h3>
            <div class="table-actions">
                <?php if ($selectedFarm !== null): ?>
                    <button type="button" id="dashEvaluateAdvBtn" class="btn btn-outline btn-sm">Run Check</button>
                <?php endif; ?>
                <a href="<?= e(appUrl('farmer/spray-advisory.php')) ?>" class="btn btn-outline btn-sm">Spray</a>
                <a href="<?= e(appUrl('farmer/irrigation.php')) ?>" class="btn btn-outline btn-sm">Irrigation</a>
                <a href="<?= e(appUrl('farmer/frost-protection.php')) ?>" class="btn btn-outline btn-sm">Frost</a>
                <a href="<?= e(appUrl('farmer/advisories.php')) ?>" class="btn btn-primary btn-sm">All Advisories</a>
            </div>
        </div>
        <div id="dashAdvisoryAlert" class="alert is-hidden" role="alert"></div>
        <div id="dashboardAdvisoriesBox">
            <?php if (empty($recentAdvisories)): ?>
                <p class="text-muted" style="margin:0;">No advisories generated yet for this farm. <a href="<?= e(appUrl('farmer/advisories.php')) ?>">Run rule evaluation</a> to generate crop-specific spray, irrigation, and frost advisories.</p>
            <?php else: ?>
                <?php foreach ($recentAdvisories as $adv): ?>
                    <?php
                    $advPage = match ($adv['advisory_type'] ?? 'general') {
                        'spray' => 'farmer/spray-advisory.php',
                        'irrigation' => 'farmer/irrigation.php',
                        'frost' => 'farmer/frost-protection.php',
                        default => 'farmer/advisories.php',
                    };
                    ?>
                    <a href="<?= e(appUrl($advPage)) ?>" class="alert alert-info dashboard-item-link" style="margin-bottom:0.65rem;">
                        <strong><?= e($adv['title']) ?></strong>
                        <div><?= e($adv['summary']) ?></div>
                        <small style="color:var(--color-accent);font-weight:600;">Open <?= e(str_replace('_', ' ', (string) $adv['advisory_type'])) ?> advisory &rarr;</small>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-header-flex">
            <h3>Recent Notifications</h3>
            <a href="<?= e(appUrl('farmer/notifications.php')) ?>" class="btn btn-outline btn-sm">Inbox &amp; History</a>
        </div>
        <div id="dashboardNotificationsBox">
            <?php if (empty($recentNotifications)): ?>
                <p class="text-muted" style="margin:0;">No weather warnings, crop advisories, or announcements yet. <a href="<?= e(appUrl('farmer/notifications.php')) ?>">Open notification inbox</a>.</p>
            <?php else: ?>
                <?php foreach ($recentNotifications as $n): ?>
                    <a href="<?= e(appUrl('farmer/notifications.php')) ?>" class="alert <?= (int) $n['is_read'] === 0 ? 'alert-warning' : 'alert-info' ?> dashboard-item-link" style="margin-bottom:0.65rem;">
                        <strong><?= e($n['title']) ?></strong>
                        <div style="font-size:0.86rem;"><?= e($n['message']) ?></div>
                        <small class="text-muted"><?= e(str_replace('_', ' ', $n['notification_type'])) ?> &middot; <?= e((string) $n['created_at']) ?> &middot; <span style="color:var(--color-accent);font-weight:600;">View &rarr;</span></small>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

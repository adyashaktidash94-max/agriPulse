<?php
/**
 * Public Landing Page — Crop-Specific Weather & Spray Advisory App
 */

declare(strict_types=1);

$pageTitle = 'AgriPulse — Crop-Specific Weather & Spray Advisory';
$activePage = 'home';

require_once __DIR__ . '/includes/header.php';

// Optionally load active crops from MySQL; degrade cleanly if DB has not been imported yet
$crops = [];
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query(
        'SELECT name, category, growing_season, description FROM crops WHERE is_active = 1 ORDER BY id ASC LIMIT 6'
    );
    $crops = $stmt->fetchAll();
} catch (Throwable $e) {
    // Database may not be imported yet on first preview; show static catalog summary
    $crops = [
        ['name' => 'Paddy (Rice)', 'category' => 'cereal', 'growing_season' => 'kharif', 'description' => 'Stage-wise water depth and spray-window advisories from nursery to grain filling.'],
        ['name' => 'Wheat', 'category' => 'cereal', 'growing_season' => 'rabi', 'description' => 'CRI moisture alerts, heading-stage protection, and terminal heat or frost watch.'],
        ['name' => 'Maize', 'category' => 'cereal', 'growing_season' => 'kharif', 'description' => 'Drainage alerts for heavy rain and silking-stage moisture guidance.'],
        ['name' => 'Cotton', 'category' => 'cash_crop', 'growing_season' => 'kharif', 'description' => 'Wind-drift spray precautions during square formation and boll bursting.'],
        ['name' => 'Pulses (Green Gram)', 'category' => 'pulse', 'growing_season' => 'zaid', 'description' => 'Pollinator-safe flowering advisories and pod-filling moisture alerts.'],
        ['name' => 'Vegetables (Tomato)', 'category' => 'vegetable', 'growing_season' => 'all_season', 'description' => 'Frost alerts, high-humidity disease watch, and pre-harvest spray checks.'],
    ];
}
?>

<div class="falling-leaves">
    <span class="leaf">🍃</span>
    <span class="leaf">🌿</span>
    <span class="leaf">🍃</span>
    <span class="leaf">🌱</span>
    <span class="leaf">🍃</span>
    <span class="leaf">🌿</span>
    <span class="leaf">🍃</span>
</div>

<section class="hero">

<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="hero-eyebrow">
                <span class="badge badge-green"><?= e(t('hero_badge', 'Precision AgriTech Advisory Platform')) ?></span>
            </div>
            <h1 class="hero-title" style="color: white;"><?= e(t('hero_title', 'Smart Weather, Spray & Irrigation Decisions for Every Crop Stage')) ?></h1>
            <p class="hero-subtitle">
                <?= e(t('hero_subtitle', 'AgriPulse combines hyperlocal farm coordinates, real-time meteorological forecasts, and expert-reviewed agronomic rules to help farmers time spraying, irrigation, and frost protection accurately.')) ?>
            </p>
            <div class="hero-cta">
                <?php if ($user !== null): ?>
                    <a href="<?= e(appUrl($user['role'] === 'admin' ? 'admin/dashboard.php' : 'farmer/dashboard.php')) ?>" class="btn btn-primary btn-lg">
                        <?= e(t('nav_go_dashboard', 'Open My Portal')) ?>
                    </a>
                <?php else: ?>
                    <a href="<?= e(appUrl('register.php')) ?>" class="btn btn-primary btn-lg"><?= e(t('nav_register', 'Register Your Farm')) ?></a>
                    <a href="<?= e(appUrl('login.php')) ?>" class="btn btn-outline btn-lg"><?= e(t('nav_login', 'Farmer / Expert Login')) ?></a>
                <?php endif; ?>
            </div>

            <div class="hero-trust">
                <div class="trust-item">
                    <strong>Open-Meteo + IMD</strong>
                    <span>Cached Backend Weather</span>
                </div>
                <div class="trust-item">
                    <strong>4 Advisory Engines</strong>
                    <span>Spray, Irrigation, Frost, Stage</span>
                </div>
                <div class="trust-item">
                    <strong>EN / HI / OR</strong>
                    <span>Multilingual Farmer Portal</span>
                </div>
            </div>
        </div>

        <aside class="advisory-preview-card" aria-label="Sample Advisory Workflow Illustration">
            <div class="preview-header">
                <div>
                    <h2 style="color: white;">Advisory Output Preview</h2>
                    <span class="text-muted" style="font-size:0.8rem;color:aliceblue">Illustrative workflow for Paddy · Active Tillering</span>
                </div>
                <span class="badge badge-info">Workflow Demo</span>
            </div>

            <div class="preview-metrics">
                <div class="metric-box">
                    <div class="metric-label">Wind Gusts</div>
                    <div class="metric-value">18.4 km/h</div>
                </div>
                <div class="metric-box">
                    <div class="metric-label">Rain Probability</div>
                    <div class="metric-value">65%</div>
                </div>
                <div class="metric-box">
                    <div class="metric-label">Reference ET&#8320;</div>
                    <div class="metric-value">4.6 mm/day</div>
                </div>
                <div class="metric-box">
                    <div class="metric-label">Forecast Min Temp</div>
                    <div class="metric-value">23.0 &deg;C</div>
                </div>
            </div>

            <div class="preview-rule-list">
                <div class="preview-rule rule-warn">
                    <div>
                        <strong>Spray Window: Unsuitable</strong>
                        <span>Wind gusts exceed 15 km/h and rain probability is 65%. Postpone foliar spray to prevent drift and wash-off.</span>
                    </div>
                </div>
                <div class="preview-rule">
                    <div>
                        <strong>Irrigation: Monitor Forecast</strong>
                        <span style="color: black;">Incoming rain forecast reduces immediate irrigation need. Verify bund drainage.</span>
                    </div>
                </div>
            </div>

            <p class="preview-footnote">
                Illustrative sample only. Live farm weather is retrieved from Open-Meteo / IMD once a farm is registered.
            </p>
        </aside>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <h2 style="color: white;">Four Expert-Governed Advisory Modules</h2>
            <p style="color: white;">Every recommendation explains why a weather threshold matters for your specific crop growth stage and cites its agricultural reference source.</p>
        </div>

        <div class="grid-4">
            <article class="card feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9.59 4.59A2 2 0 1 1 11 8H2m10.59 11.41A2 2 0 1 0 14 16H2m15.73-8.27A2.5 2.5 0 1 1 19.5 12H2"/>
                    </svg>
                </div>
                <h3>Spray Weather Suitability</h3>
                <p>Evaluates wind speed, gusts, rainfall probability, and temperature to flag drift or washout risks while respecting label rules.</p>
            </article>

            <article class="card feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                    </svg>
                </div>
                <h3>Irrigation &amp; ET&#8320; Alerts</h3>
                <p>Combines 24-hour precipitation forecasts, reference evapotranspiration (ET&#8320;), and stage moisture sensitivity.</p>
            </article>

            <article class="card feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>
                    </svg>
                </div>
                <h3>Frost &amp; Cold Protection</h3>
                <p>Monitors minimum night temperatures against crop-specific vulnerability thresholds and shares verified protective practices.</p>
            </article>

            <article class="card feature-card">
                <div class="feature-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>
                    </svg>
                </div>
                <h3>Crop-Stage Guidance</h3>
                <p>Tracks sowing dates and growth stages from germination to maturity so advisories match active field operations.</p>
            </article>
        </div>
    </div>
</section>

<section class="section section-surface">
    <div class="container">
        <div class="section-header">
            <h2>Supported Crops &amp; Configurable Growth Stages</h2>
            <p>Agricultural administrators can manage crop catalogs, configure growth stages, and approve regional advisory thresholds.</p>
        </div>

        <div class="crop-pill-grid">
            <?php foreach ($crops as $crop): ?>
                <article class="card crop-item">
                    <span class="crop-meta"><?= e(str_replace('_', ' ', (string) $crop['category'])) ?> &middot; <?= e(str_replace('_', ' ', (string) $crop['growing_season'])) ?></span>
                    <h3><?= e((string) $crop['name']) ?></h3>
                    <p class="text-muted" style="font-size:0.9rem;margin:0;"><?= e((string) $crop['description']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-header">
            <h2 style="color: white;">How AgriPulse Works</h2>
            <p style="color: white;">Designed for both smallholder farmers and agricultural extension teams.</p>
        </div>

        <div class="grid-4">
            <article class="card">
                <span class="step-number">1</span>
                <h3>Locate Your Farm</h3>
                <p class="text-muted" style="font-size:0.9rem;margin:0;">Select State, District, Block, and Village and save coordinates for one or more farm plots.</p>
            </article>
            <article class="card">
                <span class="step-number">2</span>
                <h3>Set Crop &amp; Stage</h3>
                <p class="text-muted" style="font-size:0.9rem;margin:0;">Record sowing dates and update current crop growth stages as your crop develops.</p>
            </article>
            <article class="card">
                <span class="step-number">3</span>
                <h3>Sync Live Weather</h3>
                <p class="text-muted" style="font-size:0.9rem;margin:0;">Backend PHP services retrieve cached hourly &amp; 7-day forecasts from Open-Meteo or IMD.</p>
            </article>
            <article class="card">
                <span class="step-number">4</span>
                <h3>Act on Advisories</h3>
                <p class="text-muted" style="font-size:0.9rem;margin:0;">Review expert-approved spray, irrigation, and frost advisories with full explanation logs.</p>
            </article>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

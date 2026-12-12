<?php
/**
 * About Page — Architecture, Meteorological Sources & Agronomic Governance
 */

declare(strict_types=1);

$pageTitle = 'About — AgriPulse Weather & Spray Advisory';
$activePage = 'about';

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
    <div class="container">
        <span class="badge badge-green" style="margin-bottom:0.75rem;">Platform Architecture &amp; Standards</span>
        <h1>Built for Reliable Field Decisions</h1>
        <p>
            AgriPulse bridges real-time meteorological telemetry and verified agronomic thresholds so farmers and
            agricultural experts work from transparent, auditable guidance.
        </p>
    </div>
</section>

<section class="section" id="weather-sources">
    <div class="container grid-2">
        <article class="card">
            <h2>Meteorological Data Integration</h2>
            <p class="text-muted">
                All weather requests run securely on our Core PHP backend using farm-level latitude and longitude coordinates.
                Responses are cached in MySQL with explicit retrieval timestamps and staleness indicators.
            </p>
            <ul style="padding-left:1.2rem;margin:0;color:var(--color-text-muted);">
                <li><strong>Open-Meteo API:</strong> Primary source for temperature, relative humidity, precipitation, rain probability, wind speed, gusts, hourly trends, 7-day outlook, and reference evapotranspiration (ET&#8320;).</li>
                <li><strong>India Meteorological Department (IMD):</strong> Supported via configurable server-side adapter subject to official IMD API access and credentials.</li>
                <li><strong>Data Integrity:</strong> Weather data is never fabricated when an upstream API fails; users are clearly notified of outages or stale cache age.</li>
            </ul>
        </article>

        <article class="card" id="agronomy-governance">
            <h2>Expert-Reviewed Advisory Governance</h2>
            <p class="text-muted">
                Agronomic thresholds vary by crop, growth stage, and agro-climatic zone. AgriPulse separates rule configuration
                from software code so qualified experts stay in control.
            </p>
            <ul style="padding-left:1.2rem;margin:0;color:var(--color-text-muted);">
                <li><strong>Approval Workflow:</strong> New rules or threshold changes remain in review until approved by an authorized agricultural administrator.</li>
                <li><strong>Label-First Spray Safety:</strong> The system evaluates weather suitability only and never fabricates chemical dosages or mixing instructions.</li>
                <li><strong>Multilingual Delivery:</strong> Built-in support for English, Hindi, and Odia preferences.</li>
            </ul>
        </article>
    </div>
</section>

<section class="section section-surface">
    <div class="container">
        <div class="grid-3">
            <article class="card">
                <h3>Farmer Portal</h3>
                <p class="text-muted" style="margin:0;">Manage multiple farms, sowing dates, crop stages, live weather charts, spray warnings, irrigation alerts, frost guidance, and history.</p>
            </article>
            <article class="card">
                <h3>Admin &amp; Expert Portal</h3>
                <p class="text-muted" style="margin:0;">Configure crops, growth stages, rule thresholds, expert approvals, weather API monitoring, and system audit logs.</p>
            </article>
            <article class="card">
                <h3>Security by Design</h3>
                <p class="text-muted" style="margin:0;">Protected with PDO prepared statements, bcrypt password hashing, CSRF tokens, strict RBAC, and output escaping.</p>
            </article>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

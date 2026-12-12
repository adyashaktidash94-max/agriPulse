<?php
/**
 * Shared Authenticated Portal Header (Farmer & Admin Dashboards)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth-check.php';

$portalRole = $portalRole ?? 'farmer';
$user = requireRole($portalRole);
$pageTitle = $pageTitle ?? 'Dashboard — AgriPulse';
$activeNav = $activeNav ?? 'dashboard';
$useCharts = $useCharts ?? false;
$useCropsJs = $useCropsJs ?? false;
$useWeatherJs = $useWeatherJs ?? false;
$useAdvisoriesJs = $useAdvisoriesJs ?? false;
$useNotificationsJs = $useNotificationsJs ?? false;
$useAdminJs = $useAdminJs ?? false;
$useDashboardJs = $useDashboardJs ?? true;

$sidebarUnreadCount = 0;
if ($portalRole === 'farmer') {
    try {
        $uStmt = getDBConnection()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
        $uStmt->execute([':uid' => (int) $user['id']]);
        $sidebarUnreadCount = (int) $uStmt->fetchColumn();
    } catch (Throwable $e) {
        $sidebarUnreadCount = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e(currentLanguage()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <meta name="app-base-url" content="<?= e(BASE_URL) ?>">
    <meta name="user-role" content="<?= e($portalRole) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(appUrl('public/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(appUrl('public/css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= e(appUrl('public/css/responsive.css')) ?>">
</head>
<body class="dashboard-body">
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="dashboard-shell">
    <aside class="sidebar" id="portalSidebar" aria-label="Portal Navigation">
        <a href="<?= e(appUrl($portalRole === 'admin' ? 'admin/dashboard.php' : 'farmer/dashboard.php')) ?>" class="sidebar-brand">
            <span class="brand-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                    <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                </svg>
            </span>
            <span>
                <strong>AgriPulse</strong>
                <small><?= $portalRole === 'admin' ? 'Agri Expert Portal' : 'Farmer Portal' ?></small>
            </span>
        </a>

        <ul class="sidebar-nav">
            <?php if ($portalRole === 'farmer'): ?>
                <li class="sidebar-section-label"><?= e(t('nav_section_farm', 'Farm & Profile')) ?></li>
                <li>
                    <a href="<?= e(appUrl('farmer/dashboard.php')) ?>" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_dashboard', 'Dashboard')) ?></span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('farmer/farms.php')) ?>" class="<?= $activeNav === 'farms' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_farms', 'My Farms')) ?></span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('farmer/crops.php')) ?>" class="<?= $activeNav === 'crops' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_crops', 'Crops & Stages')) ?></span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('farmer/profile.php')) ?>" class="<?= $activeNav === 'profile' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_profile', 'Profile & Location')) ?></span>
                    </a>
                </li>

                <li class="sidebar-section-label"><?= e(t('nav_section_weather', 'Weather & Advisories')) ?></li>
                <li>
                    <a href="<?= e(appUrl('farmer/weather.php')) ?>" class="<?= $activeNav === 'weather' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_weather', 'Live Weather')) ?></span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('farmer/advisories.php')) ?>" class="<?= $activeNav === 'advisories' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_advisories', 'All Advisories')) ?></span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('farmer/spray-advisory.php')) ?>" class="<?= $activeNav === 'spray-advisory' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_spray', 'Spray Advisory')) ?></span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('farmer/irrigation.php')) ?>" class="<?= $activeNav === 'irrigation' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_irrigation', 'Irrigation Alerts')) ?></span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('farmer/frost-protection.php')) ?>" class="<?= $activeNav === 'frost-protection' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_frost', 'Frost Protection')) ?></span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('farmer/notifications.php')) ?>" class="<?= $activeNav === 'notifications' ? 'active' : '' ?>">
                        <span class="nav-item-label"><?= e(t('nav_notifications', 'Notifications')) ?></span>
                        <span id="sidebarNotifCount" class="nav-phase-tag <?= $sidebarUnreadCount === 0 ? 'is-hidden' : '' ?>"><?= $sidebarUnreadCount ?></span>
                    </a>
                </li>
            <?php else: ?>
                <li class="sidebar-section-label">Overview</li>
                <li>
                    <a href="<?= e(appUrl('admin/dashboard.php')) ?>" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                        <span class="nav-item-label">Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('admin/users.php')) ?>" class="<?= $activeNav === 'users' ? 'active' : '' ?>">
                        <span class="nav-item-label">Farmers &amp; Users</span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('admin/locations.php')) ?>" class="<?= $activeNav === 'locations' ? 'active' : '' ?>">
                        <span class="nav-item-label">Locations Directory</span>
                    </a>
                </li>

                <li class="sidebar-section-label">Agronomy &amp; Rules</li>
                <li>
                    <a href="<?= e(appUrl('admin/crops.php')) ?>" class="<?= $activeNav === 'crops' ? 'active' : '' ?>">
                        <span class="nav-item-label">Crops &amp; Categories</span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('admin/crop-stages.php')) ?>" class="<?= $activeNav === 'crop-stages' ? 'active' : '' ?>">
                        <span class="nav-item-label">Crop Growth Stages</span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('admin/advisory-rules.php')) ?>" class="<?= $activeNav === 'advisory-rules' ? 'active' : '' ?>">
                        <span class="nav-item-label">Advisory Rules</span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('admin/advisories.php')) ?>" class="<?= $activeNav === 'advisories' ? 'active' : '' ?>">
                        <span class="nav-item-label">Advisories &amp; Reviews</span>
                    </a>
                </li>

                <li class="sidebar-section-label">Operations</li>
                <li>
                    <a href="<?= e(appUrl('admin/notifications.php')) ?>" class="<?= $activeNav === 'notifications' ? 'active' : '' ?>">
                        <span class="nav-item-label">Alerts &amp; Broadcasts</span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('admin/reports.php')) ?>" class="<?= $activeNav === 'reports' ? 'active' : '' ?>">
                        <span class="nav-item-label">Analytics &amp; Logs</span>
                    </a>
                </li>
                <li>
                    <a href="<?= e(appUrl('admin/settings.php')) ?>" class="<?= $activeNav === 'settings' ? 'active' : '' ?>">
                        <span class="nav-item-label">API &amp; Settings</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>

        <div class="sidebar-footer">
            <div class="sidebar-user-meta">
                <strong><?= e($user['full_name']) ?></strong>
                <span><?= e($user['email']) ?></span>
            </div>
            <form method="POST" action="<?= e(appUrl('logout.php')) ?>">
                <?= csrfField() ?>
                <button type="submit" class="btn btn-outline btn-sm btn-block">Sign Out</button>
            </form>
        </div>
    </aside>

    <div class="dashboard-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Open navigation menu" aria-expanded="false">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <h1 class="topbar-title"><?= e($pageHeading ?? 'Dashboard') ?></h1>
            </div>

            <div class="topbar-right">
                <select id="globalLangSwitcher" class="form-control" style="width:auto;padding:0.38rem 0.6rem;font-size:0.85rem;" aria-label="Select Language">
                    <?php foreach (SUPPORTED_LANGUAGES as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= currentLanguage() === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <a href="<?= e(appUrl('index.php')) ?>" class="btn btn-outline btn-sm"><?= e(t('nav_public_site', 'Public Site')) ?></a>
            </div>
        </header>

        <main class="dashboard-content">

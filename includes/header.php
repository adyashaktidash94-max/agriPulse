<?php
/**
 * Shared Public & Auth Page Header
 */

declare(strict_types=1);

require_once __DIR__ . '/auth-check.php';

startSecureSession();
$user = currentUser();
$pageTitle = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? '';
$bodyClass = $bodyClass ?? 'public-body';
?>
<!DOCTYPE html>
<html lang="<?= e(currentLanguage()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <meta name="app-base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(appUrl('public/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(appUrl('public/css/responsive.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= e(appUrl('index.php')) ?>" class="brand" aria-label="AgriPulse Home">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong>AgriPulse</strong>
                    <small><?= e(t('app_tagline', 'Weather & Spray Advisory')) ?></small>
                </span>
            </a>

            <button class="nav-toggle" id="publicNavToggle" type="button" aria-expanded="false" aria-controls="publicNavMenu" aria-label="Toggle navigation menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>

            <nav class="main-nav" id="publicNavMenu" aria-label="Primary navigation">
                <ul class="nav-links">
                    <li><a href="<?= e(appUrl('index.php')) ?>" class="<?= $activePage === 'home' ? 'active' : '' ?>"><?= e(t('nav_home', 'Home')) ?></a></li>
                    <li><a href="<?= e(appUrl('about.php')) ?>" class="<?= $activePage === 'about' ? 'active' : '' ?>"><?= e(t('nav_about', 'About')) ?></a></li>
                    <li><a href="<?= e(appUrl('contact.php')) ?>" class="<?= $activePage === 'contact' ? 'active' : '' ?>"><?= e(t('nav_contact', 'Contact')) ?></a></li>
                    <?php if ($user !== null && $user['role'] === 'admin'): ?>
                        <li><a href="<?= e(appUrl('admin/dashboard.php')) ?>">Admin Panel</a></li>
                    <?php endif; ?>
                </ul>

                <div class="nav-actions">
                    <select id="globalLangSwitcher" class="form-control" style="width:auto;padding:0.4rem 0.6rem;font-size:0.85rem;" aria-label="Select Language">
                        <?php foreach (SUPPORTED_LANGUAGES as $code => $label): ?>
                            <option value="<?= e($code) ?>" <?= currentLanguage() === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($user !== null): ?>
                        <?php $dashUrl = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'farmer/dashboard.php'; ?>
                        <a href="<?= e(appUrl($dashUrl)) ?>" class="btn btn-primary btn-sm"><?= e(t('nav_go_dashboard', 'Go to Dashboard')) ?></a>
                        <form method="POST" action="<?= e(appUrl('logout.php')) ?>" class="inline-form">
                            <?= csrfField() ?>
                            <button type="submit" class="btn btn-outline btn-sm"><?= e(t('nav_logout', 'Log Out')) ?></button>
                        </form>
                    <?php else: ?>
                        <a href="<?= e(appUrl('login.php')) ?>" class="btn btn-outline btn-sm <?= $activePage === 'login' ? 'active' : '' ?>"><?= e(t('nav_login', 'Log In')) ?></a>
                        <a href="<?= e(appUrl('register.php')) ?>" class="btn btn-primary btn-sm <?= $activePage === 'register' ? 'active' : '' ?>"><?= e(t('nav_register', 'Register Farm')) ?></a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>
    <main id="main-content">

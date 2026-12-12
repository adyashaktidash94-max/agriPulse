<?php
/**
 * Login Page — Farmer & Admin Authentication
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';
redirectIfAuthenticated();

$pageTitle = 'Log In — AgriPulse';
$activePage = 'login';

require_once __DIR__ . '/includes/header.php';

$bannerMessage = '';
$bannerType = 'info';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'auth_required') {
        $bannerMessage = 'Please sign in to access your portal.';
        $bannerType = 'warning';
    } elseif ($_GET['error'] === 'account_inactive') {
        $bannerMessage = 'Your account is inactive or suspended. Please contact an administrator.';
        $bannerType = 'danger';
    }
} elseif (isset($_GET['logged_out'])) {
    $bannerMessage = 'You have been signed out securely.';
    $bannerType = 'success';
}
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-wrapper card">
            <div class="auth-header">
                <h1><?= e(t('login_title', 'Sign In to AgriPulse')) ?></h1>
                <p class="text-muted" style="margin:0;">Access your Farmer Advisory Portal or Agricultural Expert Dashboard.</p>
            </div>

            <?php if ($bannerMessage !== ''): ?>
                <div class="alert alert-<?= e($bannerType) ?>" role="alert"><?= e($bannerMessage) ?></div>
            <?php endif; ?>

            <div id="loginAlert" class="alert is-hidden" role="alert"></div>

            <form id="loginForm" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label class="form-label" for="loginIdentifier">Email or Phone Number <span class="required-mark">*</span></label>
                    <input class="form-control" type="text" id="loginIdentifier" name="identifier" required autocomplete="username" placeholder="farmer@agripulse.local or phone">
                    <span class="field-error" data-error-for="identifier"></span>
                </div>

                <div class="form-group">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.38rem;">
                        <label class="form-label" for="loginPassword" style="margin-bottom:0;">Password <span class="required-mark">*</span></label>
                        <a href="<?= e(appUrl('forgot-password.php')) ?>" style="font-size:0.82rem;">Forgot password?</a>
                    </div>
                    <input class="form-control" type="password" id="loginPassword" name="password" required autocomplete="current-password" placeholder="Enter your password">
                    <span class="field-error" data-error-for="password"></span>
                </div>

                <button type="submit" id="loginSubmitBtn" class="btn btn-primary btn-block">Sign In</button>
            </form>

            <p class="text-center text-muted" style="margin:1.25rem 0 0;font-size:0.9rem;">
                New farmer on AgriPulse? <a href="<?= e(appUrl('register.php')) ?>">Create your farm account</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

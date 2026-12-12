<?php
/**
 * Forgot Password Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';
redirectIfAuthenticated();

$pageTitle = 'Forgot Password — AgriPulse';
$activePage = 'login';

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-wrapper card">
            <div class="auth-header">
                <h1>Reset Your Password</h1>
                <p class="text-muted" style="margin:0;">Enter your registered email address to generate a secure, single-use password reset link.</p>
            </div>

            <div id="forgotAlert" class="alert is-hidden" role="alert"></div>

            <form id="forgotPasswordForm" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label class="form-label" for="forgotEmail">Registered Email Address <span class="required-mark">*</span></label>
                    <input class="form-control" type="email" id="forgotEmail" name="email" required maxlength="191" placeholder="farmer@agripulse.local">
                    <span class="field-error" data-error-for="email"></span>
                </div>

                <button type="submit" id="forgotSubmitBtn" class="btn btn-primary btn-block">Request Reset Link</button>
            </form>

            <div id="devResetLinkBox" class="alert alert-info is-hidden" style="margin-top:1rem;word-break:break-all;"></div>

            <p class="text-center text-muted" style="margin:1.25rem 0 0;font-size:0.9rem;">
                Remembered your password? <a href="<?= e(appUrl('login.php')) ?>">Back to Sign In</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

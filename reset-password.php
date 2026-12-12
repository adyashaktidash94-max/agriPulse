<?php
/**
 * Reset Password Page (Token Verification & New Password Entry)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';
redirectIfAuthenticated();

$pageTitle = 'Set New Password — AgriPulse';
$activePage = 'login';
$token = trim((string) ($_GET['token'] ?? ''));

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-wrapper card">
            <div class="auth-header">
                <h1>Set a New Password</h1>
                <p class="text-muted" style="margin:0;">Choose a strong password of at least 8 characters.</p>
            </div>

            <?php if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)): ?>
                <div class="alert alert-danger" role="alert">
                    Missing or invalid password reset token. Please <a href="<?= e(appUrl('forgot-password.php')) ?>">request a new reset link</a>.
                </div>
            <?php else: ?>
                <div id="resetAlert" class="alert is-hidden" role="alert"></div>

                <form id="resetPasswordForm" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">

                    <div class="form-group">
                        <label class="form-label" for="resetPw">New Password <span class="required-mark">*</span></label>
                        <input class="form-control" type="password" id="resetPw" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters">
                        <span class="field-error" data-error-for="password"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="resetConfirmPw">Confirm New Password <span class="required-mark">*</span></label>
                        <input class="form-control" type="password" id="resetConfirmPw" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="Re-enter new password">
                        <span class="field-error" data-error-for="confirm_password"></span>
                    </div>

                    <button type="submit" id="resetSubmitBtn" class="btn btn-primary btn-block">Update Password</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

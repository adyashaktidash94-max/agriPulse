<?php
/**
 * Farmer Registration Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';
redirectIfAuthenticated();

$pageTitle = 'Register — AgriPulse';
$activePage = 'register';

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-wrapper auth-wrapper-wide card">
            <div class="auth-header">
                <h1><?= e(t('register_title', 'Register Farmer Account')) ?></h1>
                <p class="text-muted" style="margin:0;">Create your profile, select your administrative location, and receive crop-stage weather advisories.</p>
            </div>

            <div id="registerAlert" class="alert is-hidden" role="alert"></div>

            <form id="registerForm" novalidate>
                <?= csrfField() ?>

                <div class="form-section-title">Account Details</div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="regFullName">Full Name <span class="required-mark">*</span></label>
                        <input class="form-control" type="text" id="regFullName" name="full_name" required maxlength="120" placeholder="e.g., Ramesh Pradhan">
                        <span class="field-error" data-error-for="full_name"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regEmail">Email Address <span class="required-mark">*</span></label>
                        <input class="form-control" type="email" id="regEmail" name="email" required maxlength="191" placeholder="farmer@example.com">
                        <span class="field-error" data-error-for="email"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regPhone">Mobile Number</label>
                        <input class="form-control" type="tel" id="regPhone" name="phone" maxlength="20" placeholder="10-digit mobile number">
                        <span class="field-error" data-error-for="phone"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regLang">Preferred Language</label>
                        <select class="form-control" id="regLang" name="preferred_lang">
                            <?php foreach (SUPPORTED_LANGUAGES as $code => $label): ?>
                                <option value="<?= e($code) ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-section-title">Location &amp; Farming Profile</div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="locState">State</label>
                        <select class="form-control" id="locState" name="state">
                            <option value="">Select State</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="locDistrict">District</label>
                        <select class="form-control" id="locDistrict" name="district" disabled>
                            <option value="">Select District</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="locBlock">Block</label>
                        <select class="form-control" id="locBlock" name="block" disabled>
                            <option value="">Select Block</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="locVillage">Village</label>
                        <select class="form-control" id="locVillage" name="location_id" disabled>
                            <option value="">Select Village</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regFarmingType">Primary Farming Type</label>
                        <select class="form-control" id="regFarmingType" name="farming_type">
                            <option value="mixed">Mixed (Irrigated &amp; Rainfed)</option>
                            <option value="irrigated">Irrigated</option>
                            <option value="rainfed">Rainfed</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regAddress">Address / Landmark</label>
                        <input class="form-control" type="text" id="regAddress" name="address_line" maxlength="255" placeholder="Optional hamlet or road name">
                    </div>
                </div>

                <div class="form-section-title">Security</div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label class="form-label" for="regPassword">Password <span class="required-mark">*</span></label>
                        <input class="form-control" type="password" id="regPassword" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimum 8 characters">
                        <span class="field-error" data-error-for="password"></span>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regConfirmPassword">Confirm Password <span class="required-mark">*</span></label>
                        <input class="form-control" type="password" id="regConfirmPassword" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="Re-enter password">
                        <span class="field-error" data-error-for="confirm_password"></span>
                    </div>
                </div>

                <button type="submit" id="registerSubmitBtn" class="btn btn-primary btn-block" style="margin-top:0.5rem;">
                    Create Farmer Account
                </button>
            </form>

            <p class="text-center text-muted" style="margin:1.25rem 0 0;font-size:0.9rem;">
                Already registered? <a href="<?= e(appUrl('login.php')) ?>">Sign in here</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

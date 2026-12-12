<?php
/**
 * Farmer Portal — Profile, Administrative Location & Language Preferences
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'Profile & Location — AgriPulse';
$pageHeading = 'Personal Profile & Location';
$activeNav = 'profile';
$useDashboardJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT u.id, u.full_name, u.email, u.phone, u.preferred_lang,
            fp.location_id, fp.address_line, fp.experience_years, fp.farming_type, fp.sms_opt_in,
            l.state, l.district, l.block, l.village, l.pincode
     FROM users u
     LEFT JOIN farmer_profiles fp ON fp.user_id = u.id
     LEFT JOIN locations l ON l.id = fp.location_id
     WHERE u.id = :id
     LIMIT 1'
);
$stmt->execute([':id' => (int) $user['id']]);
$profile = $stmt->fetch() ?: $user;
?>

<div class="page-header-row">
    <div>
        <h2>Profile &amp; Location Settings</h2>
        <p>Keep your contact details, village location, and preferred language up to date.</p>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <div class="card-header-flex">
            <h3>Farmer Profile</h3>
            <span class="badge badge-green">Account Active</span>
        </div>

        <div id="profileAlert" class="alert is-hidden" role="alert"></div>

        <form id="farmerProfileForm" novalidate>
            <?= csrfField() ?>

            <div class="form-group">
                <label class="form-label" for="profFullName">Full Name <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="profFullName" name="full_name" required maxlength="120" value="<?= e($profile['full_name'] ?? '') ?>">
                <span class="field-error" data-error-for="full_name"></span>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="profEmail">Email Address</label>
                    <input class="form-control" type="email" id="profEmail" value="<?= e($profile['email'] ?? '') ?>" disabled>
                    <span class="form-help">Contact admin to change your primary login email.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="profPhone">Mobile Number</label>
                    <input class="form-control" type="tel" id="profPhone" name="phone" maxlength="20" value="<?= e($profile['phone'] ?? '') ?>">
                    <span class="field-error" data-error-for="phone"></span>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="profLang">Preferred Language</label>
                    <select class="form-control" id="profLang" name="preferred_lang">
                        <?php foreach (SUPPORTED_LANGUAGES as $code => $label): ?>
                            <option value="<?= e($code) ?>" <?= ($profile['preferred_lang'] ?? 'en') === $code ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="profFarmingType">Farming Type</label>
                    <select class="form-control" id="profFarmingType" name="farming_type">
                        <?php
                        $ft = $profile['farming_type'] ?? 'mixed';
                        ?>
                        <option value="mixed" <?= $ft === 'mixed' ? 'selected' : '' ?>>Mixed (Irrigated &amp; Rainfed)</option>
                        <option value="irrigated" <?= $ft === 'irrigated' ? 'selected' : '' ?>>Irrigated</option>
                        <option value="rainfed" <?= $ft === 'rainfed' ? 'selected' : '' ?>>Rainfed</option>
                    </select>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="profExp">Farming Experience (Years)</label>
                    <input class="form-control" type="number" id="profExp" name="experience_years" min="0" max="80" value="<?= e((string) ($profile['experience_years'] ?? '')) ?>">
                    <span class="field-error" data-error-for="experience_years"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="profAddress">Address / Landmark</label>
                    <input class="form-control" type="text" id="profAddress" name="address_line" maxlength="255" value="<?= e($profile['address_line'] ?? '') ?>">
                </div>
            </div>

            <div class="form-section-title">Administrative Location</div>
            <?php if (!empty($profile['location_id'])): ?>
                <p class="text-muted" style="font-size:0.86rem;margin-bottom:0.75rem;">
                    Current Saved Location:
                    <strong><?= e($profile['village'] . ', ' . $profile['block'] . ', ' . $profile['district'] . ', ' . $profile['state']) ?></strong>
                    <?= !empty($profile['pincode']) ? '(' . e($profile['pincode']) . ')' : '' ?>
                </p>
            <?php endif; ?>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="locState">State</label>
                    <select class="form-control" id="locState" name="state">
                        <option value="">Change State</option>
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
                    <select class="form-control" id="locVillage" name="location_id" <?= empty($profile['location_id']) ? 'disabled' : '' ?>>
                        <?php if (!empty($profile['location_id'])): ?>
                            <option value="<?= (int) $profile['location_id'] ?>" selected>
                                <?= e($profile['village'] . (!empty($profile['pincode']) ? ' (' . $profile['pincode'] . ')' : '')) ?>
                            </option>
                        <?php else: ?>
                            <option value="">Select Village</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
                <input type="checkbox" id="profSmsOpt" name="sms_opt_in" value="1" <?= !empty($profile['sms_opt_in']) ? 'checked' : '' ?>>
                <label for="profSmsOpt" style="font-size:0.9rem;">Opt in to critical weather &amp; frost alert notifications</label>
            </div>

            <button type="submit" id="profileSubmitBtn" class="btn btn-primary">Save Profile</button>
        </form>
    </section>

    <section class="card" style="align-self:start;">
        <div class="card-header-flex">
            <h3>Change Password</h3>
            <span class="badge badge-neutral">Security</span>
        </div>

        <div id="passwordAlert" class="alert is-hidden" role="alert"></div>

        <form id="changePasswordForm" novalidate>
            <?= csrfField() ?>

            <div class="form-group">
                <label class="form-label" for="currPw">Current Password <span class="required-mark">*</span></label>
                <input class="form-control" type="password" id="currPw" name="current_password" required autocomplete="current-password">
                <span class="field-error" data-error-for="current_password"></span>
            </div>

            <div class="form-group">
                <label class="form-label" for="newPw">New Password <span class="required-mark">*</span></label>
                <input class="form-control" type="password" id="newPw" name="new_password" required minlength="8" autocomplete="new-password">
                <span class="field-error" data-error-for="new_password"></span>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirmPw">Confirm New Password <span class="required-mark">*</span></label>
                <input class="form-control" type="password" id="confirmPw" name="confirm_password" required minlength="8" autocomplete="new-password">
                <span class="field-error" data-error-for="confirm_password"></span>
            </div>

            <button type="submit" id="passwordSubmitBtn" class="btn btn-outline">Update Password</button>
        </form>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

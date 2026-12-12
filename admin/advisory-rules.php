<?php
/**
 * Admin Portal — Advisory Rules & Expert Approval Workflow
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'Advisory Rules — AgriPulse Admin';
$pageHeading = 'Advisory Rules & Expert Review';
$activeNav = 'advisory-rules';
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$crops = $pdo->query('SELECT id, name FROM crops WHERE is_active = 1 ORDER BY name ASC')->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>Agricultural Advisory Rules</h2>
        <p>Configure thresholds, cite verified ICAR/IMD sources, and approve rules before the advisory engine evaluates them.</p>
    </div>
</div>

<section class="card" style="margin-bottom:1.5rem;">
    <div class="card-header-flex">
        <h3 id="adminRuleHeading">Create Advisory Rule</h3>
    </div>

    <div id="adminRuleAlert" class="alert is-hidden" role="alert"></div>

    <form id="adminRuleForm" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="rule_id" value="">

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="ruleCode">Rule Code <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="ruleCode" name="rule_code" required maxlength="60" placeholder="e.g., SPRAY_HIGH_WIND_PADDY">
                <span class="field-error" data-error-for="rule_code"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="ruleType">Advisory Module <span class="required-mark">*</span></label>
                <select class="form-control" id="ruleType" name="advisory_type" required>
                    <option value="spray">Spray Weather Advisory</option>
                    <option value="irrigation">Irrigation Advisory</option>
                    <option value="frost">Frost Protection Advisory</option>
                    <option value="crop_stage">Crop-Stage Advisory</option>
                    <option value="general">General Advisory</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="ruleCropId">Target Crop (Optional)</label>
                <select class="form-control" id="ruleCropId" name="crop_id">
                    <option value="">All Crops (General Baseline)</option>
                    <?php foreach ($crops as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="ruleStageId">Target Growth Stage (Optional)</label>
                <select class="form-control" id="ruleStageId" name="crop_stage_id" disabled>
                    <option value="">All Stages</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="ruleTitle">Rule Title <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="ruleTitle" name="title" required maxlength="160">
                <span class="field-error" data-error-for="title"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="ruleSourceRef">Verified Source Reference <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="ruleSourceRef" name="source_reference" required maxlength="200" placeholder="e.g., IMD Agromet Bulletin / ICAR">
                <span class="field-error" data-error-for="source_reference"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="ruleMetric">Condition Metric <span class="required-mark">*</span></label>
                <select class="form-control" id="ruleMetric" name="condition_metric">
                    <option value="wind_gusts_kmh">wind_gusts_kmh (km/h)</option>
                    <option value="wind_speed_kmh">wind_speed_kmh (km/h)</option>
                    <option value="rain_probability">rain_probability (%)</option>
                    <option value="precipitation_mm">precipitation_mm (mm)</option>
                    <option value="forecast_rain_24h_mm">forecast_rain_24h_mm (mm)</option>
                    <option value="temperature_c">temperature_c (&deg;C)</option>
                    <option value="forecast_temp_min_c">forecast_temp_min_c (&deg;C)</option>
                    <option value="relative_humidity">relative_humidity (%)</option>
                    <option value="et0_mm">et0_mm (mm/day)</option>
                    <option value="stage_match">stage_match (always)</option>
                </select>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="ruleOp">Operator</label>
                    <select class="form-control" id="ruleOp" name="operator">
                        <option value=">">&gt;</option>
                        <option value=">=">&gt;=</option>
                        <option value="<">&lt;</option>
                        <option value="<=">&lt;=</option>
                        <option value="=">=</option>
                        <option value="between">between</option>
                        <option value="always">always</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ruleTmin">Threshold Value</label>
                    <input class="form-control" type="number" id="ruleTmin" name="threshold_min" step="0.01">
                    <span class="field-error" data-error-for="threshold_min"></span>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="ruleTmax">Upper Threshold (for "between")</label>
                <input class="form-control" type="number" id="ruleTmax" name="threshold_max" step="0.01">
                <span class="field-error" data-error-for="threshold_max"></span>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="ruleSeverity">Severity</label>
                    <select class="form-control" id="ruleSeverity" name="severity">
                        <option value="info">Info</option>
                        <option value="low">Low</option>
                        <option value="moderate" selected>Moderate</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="ruleSuitability">Suitability Status</label>
                    <select class="form-control" id="ruleSuitability" name="suitability_status">
                        <option value="suitable">Suitable</option>
                        <option value="caution">Caution</option>
                        <option value="unsuitable">Unsuitable</option>
                        <option value="alert">Alert</option>
                        <option value="info" selected>Info</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="ruleValidity">Validity (Hours)</label>
                <input class="form-control" type="number" id="ruleValidity" name="validity_hours" min="1" max="720" value="24">
            </div>
            <div class="form-group">
                <label class="form-label" for="ruleApproval">Review Status</label>
                <select class="form-control" id="ruleApproval" name="approval_status">
                    <option value="pending_review">Pending Expert Review</option>
                    <option value="approved">Approved</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="ruleRec">Recommendation Text <span class="required-mark">*</span></label>
            <textarea class="form-control" id="ruleRec" name="recommendation_text" required placeholder="Actionable, label-compliant guidance..."></textarea>
            <span class="field-error" data-error-for="recommendation_text"></span>
        </div>

        <div class="form-group">
            <label class="form-label" for="ruleReason">Agronomic Explanation <span class="required-mark">*</span></label>
            <textarea class="form-control" id="ruleReason" name="reason_text" required placeholder="Why this threshold affects crop safety or efficacy..."></textarea>
            <span class="field-error" data-error-for="reason_text"></span>
        </div>

        <div class="table-actions">
            <button type="submit" id="adminRuleSubmitBtn" class="btn btn-primary">Save Rule</button>
            <button type="button" id="adminRuleCancelBtn" class="btn btn-outline is-hidden">Cancel Edit</button>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-header-flex">
        <h3>Configured Rules</h3>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <select id="ruleTypeFilter" class="form-control" style="width:160px;">
                <option value="">All Modules</option>
                <option value="spray">Spray</option>
                <option value="irrigation">Irrigation</option>
                <option value="frost">Frost</option>
                <option value="crop_stage">Crop Stage</option>
                <option value="general">General</option>
            </select>
            <select id="ruleStatusFilter" class="form-control" style="width:170px;">
                <option value="">All Statuses</option>
                <option value="pending_review">Pending Review</option>
                <option value="approved">Approved</option>
                <option value="draft">Draft</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Rule</th>
                    <th>Crop / Stage Scope</th>
                    <th>Condition</th>
                    <th>Source Reference</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="adminRulesTableBody">
                <tr><td colspan="6" class="text-center text-muted">Loading rules...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

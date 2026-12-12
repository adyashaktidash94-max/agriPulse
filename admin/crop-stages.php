<?php
/**
 * Admin Portal — Crop Growth Stages Configuration
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'Crop Stages — AgriPulse Admin';
$pageHeading = 'Manage Crop Growth Stages';
$activeNav = 'crop-stages';
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$crops = $pdo->query('SELECT id, name FROM crops ORDER BY name ASC')->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>Configurable Growth Stages</h2>
        <p>Define crop-specific stages, typical day ranges, and sensitivity profiles for irrigation, spraying, and frost.</p>
    </div>
</div>

<section class="card" style="margin-bottom:1.5rem;">
    <div class="card-header-flex">
        <h3 id="adminStageHeading">Add Crop Growth Stage</h3>
    </div>

    <div id="adminStageAlert" class="alert is-hidden" role="alert"></div>

    <form id="adminStageForm" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="stage_id" value="">

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="stageCropId">Crop <span class="required-mark">*</span></label>
                <select class="form-control" id="stageCropId" name="crop_id" required>
                    <option value="">Select Crop</option>
                    <?php foreach ($crops as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="field-error" data-error-for="crop_id"></span>
            </div>

            <div class="form-group">
                <label class="form-label" for="stageName">Stage Name <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="stageName" name="stage_name" required maxlength="100" placeholder="e.g., Flowering &amp; Pollination">
                <span class="field-error" data-error-for="stage_name"></span>
            </div>

            <div class="form-group">
                <label class="form-label" for="stageOrder">Stage Sequence Order <span class="required-mark">*</span></label>
                <input class="form-control" type="number" id="stageOrder" name="stage_order" required min="1" max="30" value="1">
                <span class="field-error" data-error-for="stage_order"></span>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="stageStartDay">Typical Start (DAS)</label>
                    <input class="form-control" type="number" id="stageStartDay" name="typical_days_start" min="0" value="0">
                </div>
                <div class="form-group">
                    <label class="form-label" for="stageEndDay">Typical End (DAS)</label>
                    <input class="form-control" type="number" id="stageEndDay" name="typical_days_end" min="0" value="20">
                    <span class="field-error" data-error-for="typical_days_end"></span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="stageIrrigSens">Irrigation Sensitivity</label>
                <select class="form-control" id="stageIrrigSens" name="irrigation_sensitivity">
                    <option value="low">Low</option>
                    <option value="moderate" selected>Moderate</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="stageSpraySens">Spray Sensitivity</label>
                <select class="form-control" id="stageSpraySens" name="spray_sensitivity">
                    <option value="low">Low</option>
                    <option value="moderate" selected>Moderate</option>
                    <option value="high">High</option>
                    <option value="avoid_flowering">Avoid During Flowering</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="stageFrostVuln">Frost Vulnerability</label>
                <select class="form-control" id="stageFrostVuln" name="frost_vulnerability">
                    <option value="low">Low</option>
                    <option value="moderate" selected>Moderate</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="stageImportance">Why This Stage Matters <span class="required-mark">*</span></label>
            <textarea class="form-control" id="stageImportance" name="stage_importance" required placeholder="Explain physiological importance of this stage..."></textarea>
            <span class="field-error" data-error-for="stage_importance"></span>
        </div>

        <div class="form-group">
            <label class="form-label" for="stageGuidance">Verified General Guidance <span class="required-mark">*</span></label>
            <textarea class="form-control" id="stageGuidance" name="general_guidance" required placeholder="Verified agronomic management practices for this stage..."></textarea>
            <span class="field-error" data-error-for="general_guidance"></span>
        </div>

        <div class="table-actions">
            <button type="submit" id="adminStageSubmitBtn" class="btn btn-primary">Save Stage</button>
            <button type="button" id="adminStageCancelBtn" class="btn btn-outline is-hidden">Cancel Edit</button>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-header-flex">
        <h3>Configured Growth Stages</h3>
        <select id="stageCropFilter" class="form-control" style="width:230px;" aria-label="Filter growth stages by crop">
            <option value="">All Crops</option>
            <?php foreach ($crops as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Crop</th>
                    <th>Stage</th>
                    <th>Importance</th>
                    <th>Sensitivities</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="adminStagesTableBody">
                <tr><td colspan="6" class="text-center text-muted">Loading stages...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

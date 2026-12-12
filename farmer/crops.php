<?php
/**
 * Farmer Portal — Crop Selection, Sowing Dates & Growth-Stage Management
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'Crops & Growth Stages — AgriPulse';
$pageHeading = 'Crops & Growth Stages';
$activeNav = 'crops';
$useDashboardJs = true;
$useCropsJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$farmerId = (int) $user['id'];

$farmsStmt = $pdo->prepare(
    'SELECT id, farm_name, area_hectares, is_primary
     FROM farms WHERE farmer_id = :farmer_id AND is_active = 1
     ORDER BY is_primary DESC, farm_name ASC'
);
$farmsStmt->execute([':farmer_id' => $farmerId]);
$farms = $farmsStmt->fetchAll();

$crops = $pdo->query(
    'SELECT id, name, category, growing_season FROM crops WHERE is_active = 1 ORDER BY name ASC'
)->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>Crop &amp; Growth-Stage Manager</h2>
        <p>Select your crops, record sowing dates, and keep current growth stages updated for accurate advisories.</p>
    </div>
</div>

<?php if (empty($farms)): ?>
    <div class="card empty-state">
        <h3>Add a Farm First</h3>
        <p>You need at least one active farm plot before assigning crops and tracking growth stages.</p>
        <a href="<?= e(appUrl('farmer/farms.php')) ?>" class="btn btn-primary">Go to My Farms</a>
    </div>
<?php else: ?>
    <section class="card" style="margin-bottom:1.5rem;">
        <div class="card-header-flex">
            <h3>Assign Crop to Farm</h3>
        </div>

        <div id="cropFormAlert" class="alert is-hidden" role="alert"></div>

        <form id="assignCropForm" novalidate>
            <?= csrfField() ?>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="assignFarmId">Select Farm <span class="required-mark">*</span></label>
                    <select class="form-control" id="assignFarmId" name="farm_id" required>
                        <?php foreach ($farms as $f): ?>
                            <option value="<?= (int) $f['id'] ?>">
                                <?= e($f['farm_name']) ?> (<?= e((string) $f['area_hectares']) ?> ha)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" data-error-for="farm_id"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="assignCropId">Select Crop <span class="required-mark">*</span></label>
                    <select class="form-control" id="assignCropId" name="crop_id" required>
                        <option value="">Choose a Crop</option>
                        <?php foreach ($crops as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">
                                <?= e($c['name']) ?> (<?= e(ucfirst($c['growing_season'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-error" data-error-for="crop_id"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="assignStageId">Current Growth Stage <span class="required-mark">*</span></label>
                    <select class="form-control" id="assignStageId" name="current_stage_id" required disabled>
                        <option value="">Select Crop First</option>
                    </select>
                    <span class="field-error" data-error-for="current_stage_id"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="assignArea">Planted Area (Hectares)</label>
                    <input class="form-control" type="number" id="assignArea" name="planted_area_hectares" step="0.01" min="0.01" placeholder="Optional">
                    <span class="field-error" data-error-for="planted_area_hectares"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="assignSowingDate">Sowing / Transplanting Date <span class="required-mark">*</span></label>
                    <input class="form-control" type="date" id="assignSowingDate" name="sowing_date" required value="<?= e(date('Y-m-d')) ?>">
                    <span class="field-error" data-error-for="sowing_date"></span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="assignHarvestDate">Expected Harvest Date</label>
                    <input class="form-control" type="date" id="assignHarvestDate" name="expected_harvest_date">
                    <span class="field-error" data-error-for="expected_harvest_date"></span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="assignNotes">Field Notes</label>
                <input class="form-control" type="text" id="assignNotes" name="notes" maxlength="255" placeholder="Optional variety or plot notes">
            </div>

            <div id="stageDetailPreview" class="stage-detail-box is-hidden"></div>

            <button type="submit" id="assignCropSubmitBtn" class="btn btn-primary" style="margin-top:0.75rem;">Add Crop to Farm</button>
        </form>
    </section>

    <section class="card">
        <div class="card-header-flex">
            <h3>My Planted Crops</h3>
            <div class="form-group" style="margin:0;min-width:210px;">
                <select id="filterFarmSelect" class="form-control" aria-label="Filter crops by farm">
                    <option value="">All Farms</option>
                    <?php foreach ($farms as $f): ?>
                        <option value="<?= (int) $f['id'] ?>"><?= e($f['farm_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Farm</th>
                        <th>Crop</th>
                        <th>Sowing Date</th>
                        <th>Current Growth Stage</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="farmCropsTableBody">
                    <tr>
                        <td colspan="6" class="text-center text-muted">Loading your crops...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

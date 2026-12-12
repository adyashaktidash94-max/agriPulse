<?php
/**
 * Farmer Portal — Multi-Farm Location & Coordinate Management
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'My Farms — AgriPulse';
$pageHeading = 'My Farms & Locations';
$activeNav = 'farms';
$useDashboardJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT f.id, f.location_id, f.farm_name, f.latitude, f.longitude, f.area_hectares,
            f.soil_type, f.irrigation_source, f.is_primary,
            l.state, l.district, l.block, l.village, l.pincode,
            (SELECT COUNT(*) FROM farm_crops fc WHERE fc.farm_id = f.id AND fc.status = "active") AS active_crops_count
     FROM farms f
     LEFT JOIN locations l ON l.id = f.location_id
     WHERE f.farmer_id = :farmer_id AND f.is_active = 1
     ORDER BY f.is_primary DESC, f.created_at DESC'
);
$stmt->execute([':farmer_id' => (int) $user['id']]);
$farms = $stmt->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>My Farm Plots</h2>
        <p>Add multiple farms with accurate village or GPS coordinates for hyperlocal weather forecasts.</p>
    </div>
</div>

<div class="card" style="margin-bottom:1.5rem;">
    <div class="card-header-flex">
        <h3 id="farmFormHeading">Add New Farm</h3>
        <button type="button" id="useGpsBtn" class="btn btn-outline btn-sm">Use My Device GPS</button>
    </div>

    <div id="farmFormAlert" class="alert is-hidden" role="alert"></div>

    <form id="farmForm" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="farm_id" value="">

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="farmName">Farm Name <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="farmName" name="farm_name" required maxlength="120" placeholder="e.g., East Canal Paddy Plot">
                <span class="field-error" data-error-for="farm_name"></span>
            </div>

            <div class="form-group">
                <label class="form-label" for="farmArea">Area (Hectares) <span class="required-mark">*</span></label>
                <input class="form-control" type="number" id="farmArea" name="area_hectares" required step="0.01" min="0.01" max="10000" placeholder="e.g., 2.50">
                <span class="field-error" data-error-for="area_hectares"></span>
            </div>
        </div>

        <div class="form-section-title">Location &amp; Coordinates</div>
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
                <label class="form-label" for="locVillage">Village (Auto-fills Coordinates)</label>
                <select class="form-control" id="locVillage" name="location_id" disabled>
                    <option value="">Select Village</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="farmLat">Latitude <span class="required-mark">*</span></label>
                <input class="form-control" type="number" id="farmLat" name="latitude" required step="0.000001" min="-90" max="90" placeholder="e.g., 20.476500">
                <span class="field-error" data-error-for="latitude"></span>
            </div>

            <div class="form-group">
                <label class="form-label" for="farmLng">Longitude <span class="required-mark">*</span></label>
                <input class="form-control" type="number" id="farmLng" name="longitude" required step="0.000001" min="-180" max="180" placeholder="e.g., 86.110800">
                <span class="field-error" data-error-for="longitude"></span>
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="farmSoil">Soil Type</label>
                <input class="form-control" type="text" id="farmSoil" name="soil_type" maxlength="80" placeholder="e.g., Alluvial Clay Loam, Black Cotton">
            </div>

            <div class="form-group">
                <label class="form-label" for="farmIrrigation">Irrigation Source <span class="required-mark">*</span></label>
                <select class="form-control" id="farmIrrigation" name="irrigation_source" required>
                    <option value="canal">Canal</option>
                    <option value="borewell">Borewell</option>
                    <option value="rainfed">Rainfed</option>
                    <option value="drip">Drip</option>
                    <option value="sprinkler">Sprinkler</option>
                    <option value="pond">Farm Pond</option>
                    <option value="other">Other</option>
                </select>
                <span class="field-error" data-error-for="irrigation_source"></span>
            </div>
        </div>

        <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
            <input type="checkbox" id="farmPrimary" name="is_primary" value="1">
            <label for="farmPrimary" style="font-size:0.9rem;">Set as my primary default farm on dashboard</label>
        </div>

        <div class="table-actions">
            <button type="submit" id="farmSubmitBtn" class="btn btn-primary">Save Farm</button>
            <button type="button" id="farmCancelEditBtn" class="btn btn-outline is-hidden">Cancel Edit</button>
        </div>
    </form>
</div>

<section class="card">
    <div class="card-header-flex">
        <h3>Saved Farms (<?= count($farms) ?>)</h3>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Farm Name</th>
                    <th>Location</th>
                    <th>Coordinates</th>
                    <th>Area &amp; Soil</th>
                    <th>Irrigation &amp; Crops</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="farmsTableBody">
                <?php if (empty($farms)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted">No farms saved yet. Add your first farm above.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($farms as $f): ?>
                        <?php $loc = implode(', ', array_filter([$f['village'], $f['block'], $f['district'], $f['state']])); ?>
                        <tr data-farm-json="<?= e(json_encode($f)) ?>">
                            <td>
                                <strong><?= e($f['farm_name']) ?></strong>
                                <?php if ((int) $f['is_primary'] === 1): ?>
                                    <span class="badge badge-green">Primary</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($loc !== '' ? $loc : 'Custom GPS') ?></td>
                            <td><?= e((string) $f['latitude']) ?>, <?= e((string) $f['longitude']) ?></td>
                            <td>
                                <?= e((string) $f['area_hectares']) ?> ha<br>
                                <small class="text-muted"><?= e($f['soil_type'] ?: 'Soil n/a') ?></small>
                            </td>
                            <td>
                                <?= e($f['irrigation_source']) ?><br>
                                <small class="text-muted"><?= (int) $f['active_crops_count'] ?> active crops</small>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="btn btn-outline btn-sm js-edit-farm" data-id="<?= (int) $f['id'] ?>">Edit</button>
                                    <?php if ((int) $f['is_primary'] !== 1): ?>
                                        <button type="button" class="btn btn-outline btn-sm js-primary-farm" data-id="<?= (int) $f['id'] ?>">Set Primary</button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-danger-outline js-delete-farm" data-id="<?= (int) $f['id'] ?>" data-name="<?= e($f['farm_name']) ?>">Remove</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

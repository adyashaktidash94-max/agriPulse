<?php
/**
 * Admin Portal — Crops & Categories Management
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'Crops & Categories — AgriPulse Admin';
$pageHeading = 'Manage Crops & Categories';
$activeNav = 'crops';
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Master Crop Catalog</h2>
        <p>Add or update agricultural crops, growing seasons, temperature limits, and water requirements.</p>
    </div>
</div>

<section class="card" style="margin-bottom:1.5rem;">
    <div class="card-header-flex">
        <h3 id="adminCropHeading">Add New Crop</h3>
    </div>

    <div id="adminCropAlert" class="alert is-hidden" role="alert"></div>

    <form id="adminCropForm" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="crop_id" value="">

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="cropCode">Crop Code <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="cropCode" name="crop_code" required maxlength="40" placeholder="e.g., MUSTARD">
                <span class="field-error" data-error-for="crop_code"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="cropName">Crop Name <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="cropName" name="name" required maxlength="100" placeholder="e.g., Mustard (Rapeseed)">
                <span class="field-error" data-error-for="name"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="cropCategory">Category <span class="required-mark">*</span></label>
                <select class="form-control" id="cropCategory" name="category" required>
                    <option value="cereal">Cereal</option>
                    <option value="pulse">Pulse</option>
                    <option value="oilseed">Oilseed</option>
                    <option value="cash_crop">Cash Crop</option>
                    <option value="vegetable">Vegetable</option>
                    <option value="fruit">Fruit</option>
                    <option value="spice">Spice</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="cropSeason">Growing Season <span class="required-mark">*</span></label>
                <select class="form-control" id="cropSeason" name="growing_season" required>
                    <option value="kharif">Kharif</option>
                    <option value="rabi">Rabi</option>
                    <option value="zaid">Zaid</option>
                    <option value="perennial">Perennial</option>
                    <option value="all_season">All Season</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="cropWaterReq">Water Requirement</label>
                <input class="form-control" type="text" id="cropWaterReq" name="water_requirement_mm" maxlength="60" placeholder="e.g., 350-450 mm">
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="cropMinTemp">Min Temp (&deg;C)</label>
                    <input class="form-control" type="number" id="cropMinTemp" name="min_temp_c" step="0.1">
                </div>
                <div class="form-group">
                    <label class="form-label" for="cropMaxTemp">Max Temp (&deg;C)</label>
                    <input class="form-control" type="number" id="cropMaxTemp" name="max_temp_c" step="0.1">
                    <span class="field-error" data-error-for="max_temp_c"></span>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="cropDesc">Description <span class="required-mark">*</span></label>
            <textarea class="form-control" id="cropDesc" name="description" required placeholder="Agronomic overview of the crop..."></textarea>
            <span class="field-error" data-error-for="description"></span>
        </div>

        <div class="form-group">
            <label class="form-label" for="cropNotes">General Agronomic Notes</label>
            <textarea class="form-control" id="cropNotes" name="agronomic_notes" placeholder="Key cultivation and weather sensitivity notes..."></textarea>
        </div>

        <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
            <input type="checkbox" id="cropFrostSens" name="frost_sensitive" value="1">
            <label for="cropFrostSens" style="font-size:0.9rem;">Crop is sensitive to frost / cold waves</label>
        </div>

        <div class="table-actions">
            <button type="submit" id="adminCropSubmitBtn" class="btn btn-primary">Save Crop</button>
            <button type="button" id="adminCropCancelBtn" class="btn btn-outline is-hidden">Cancel Edit</button>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-header-flex">
        <h3>Configured Crops</h3>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Crop</th>
                    <th>Category &amp; Season</th>
                    <th>Stages &amp; Plots</th>
                    <th>Water &amp; Frost</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="adminCropsTableBody">
                <tr><td colspan="6" class="text-center text-muted">Loading crops...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

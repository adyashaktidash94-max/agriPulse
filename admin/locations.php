<?php
/**
 * Admin Portal — Location Directory Manager (State, District, Block, Village)
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'Locations Directory — AgriPulse Admin';
$pageHeading = 'Manage Administrative Locations';
$activeNav = 'locations';
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Location Directory</h2>
        <p>Add or update States, Districts, Blocks, Villages, and default GPS coordinates for farmer registration and farm plots.</p>
    </div>
</div>

<section class="card" style="margin-bottom:1.5rem;">
    <div class="card-header-flex">
        <h3 id="adminLocationHeading">Add New Location</h3>
    </div>

    <div id="adminLocationAlert" class="alert is-hidden" role="alert"></div>

    <form id="adminLocationForm" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="location_id" value="">

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="locAdminState">State <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="locAdminState" name="state" required maxlength="100" placeholder="e.g., Odisha">
                <span class="field-error" data-error-for="state"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="locAdminDistrict">District <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="locAdminDistrict" name="district" required maxlength="100" placeholder="e.g., Puri">
                <span class="field-error" data-error-for="district"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="locAdminBlock">Block <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="locAdminBlock" name="block" required maxlength="100" placeholder="e.g., Pipili">
                <span class="field-error" data-error-for="block"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="locAdminVillage">Village <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="locAdminVillage" name="village" required maxlength="100" placeholder="e.g., Dandamukundapur">
                <span class="field-error" data-error-for="village"></span>
            </div>
            <div class="form-group">
                <label class="form-label" for="locAdminPincode">Pincode</label>
                <input class="form-control" type="text" id="locAdminPincode" name="pincode" maxlength="10" placeholder="e.g., 752104">
                <span class="field-error" data-error-for="pincode"></span>
            </div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="locAdminLat">Latitude</label>
                    <input class="form-control" type="number" id="locAdminLat" name="latitude" step="0.000001" min="-90" max="90" placeholder="20.111200">
                    <span class="field-error" data-error-for="latitude"></span>
                </div>
                <div class="form-group">
                    <label class="form-label" for="locAdminLon">Longitude</label>
                    <input class="form-control" type="number" id="locAdminLon" name="longitude" step="0.000001" min="-180" max="180" placeholder="85.833100">
                    <span class="field-error" data-error-for="longitude"></span>
                </div>
            </div>
        </div>

        <div class="table-actions">
            <button type="submit" id="adminLocationSubmitBtn" class="btn btn-primary">Save Location</button>
            <button type="button" id="adminLocationCancelBtn" class="btn btn-outline is-hidden">Cancel Edit</button>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-header-flex">
        <h3>Configured Locations</h3>
        <form id="locationFilterForm" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <input type="text" id="locationSearchInput" class="form-control" placeholder="Search state, district, village..." style="width:240px;">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>State &amp; District</th>
                    <th>Block &amp; Village</th>
                    <th>Pincode</th>
                    <th>Coordinates</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="adminLocationsTableBody">
                <tr><td colspan="6" class="text-center text-muted">Loading locations...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

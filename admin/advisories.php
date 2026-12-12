<?php
/**
 * Admin Portal — Advisories Publishing & Expert Review
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'Advisories & Reviews — AgriPulse Admin';
$pageHeading = 'Advisories & Expert Reviews';
$activeNav = 'advisories';
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';

$pdo = getDBConnection();
$crops = $pdo->query('SELECT id, name FROM crops WHERE is_active = 1 ORDER BY name ASC')->fetchAll();
$farms = $pdo->query('SELECT id, farm_name FROM farms WHERE is_active = 1 ORDER BY farm_name ASC')->fetchAll();
?>

<div class="page-header-row">
    <div>
        <h2>Publish &amp; Review Advisories</h2>
        <p>Create expert-authored bulletins or approve/reject system-generated advisories.</p>
    </div>
</div>

<section class="card" style="margin-bottom:1.5rem;">
    <div class="card-header-flex">
        <h3>Publish Expert Advisory</h3>
    </div>

    <div id="adminAdvisoryAlert" class="alert is-hidden" role="alert"></div>

    <form id="adminAdvisoryForm" novalidate>
        <?= csrfField() ?>

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="advTitle">Title <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="advTitle" name="title" required maxlength="180" placeholder="e.g., High Wind Advisory — Delay Foliar Spray">
                <span class="field-error" data-error-for="title"></span>
            </div>

            <div class="form-group">
                <label class="form-label" for="advSource">Verified Source <span class="required-mark">*</span></label>
                <input class="form-control" type="text" id="advSource" name="source_name" required maxlength="180" placeholder="e.g., State KVK Agromet Cell">
                <span class="field-error" data-error-for="source_name"></span>
            </div>

            <div class="form-group">
                <label class="form-label" for="advType">Advisory Type</label>
                <select class="form-control" id="advType" name="advisory_type">
                    <option value="general">General</option>
                    <option value="spray">Spray</option>
                    <option value="irrigation">Irrigation</option>
                    <option value="frost">Frost</option>
                    <option value="crop_stage">Crop Stage</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="advCrop">Target Crop (Optional)</label>
                <select class="form-control" id="advCrop" name="crop_id">
                    <option value="">All Crops</option>
                    <?php foreach ($crops as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="advFarm">Target Farm (Optional)</label>
                <select class="form-control" id="advFarm" name="farm_id">
                    <option value="">All Matching Farms</option>
                    <?php foreach ($farms as $f): ?>
                        <option value="<?= (int) $f['id'] ?>"><?= e($f['farm_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label" for="advSeverity">Severity</label>
                    <select class="form-control" id="advSeverity" name="severity">
                        <option value="info">Info</option>
                        <option value="low">Low</option>
                        <option value="moderate" selected>Moderate</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="advSuitability">Suitability</label>
                    <select class="form-control" id="advSuitability" name="suitability_status">
                        <option value="info" selected>Info</option>
                        <option value="suitable">Suitable</option>
                        <option value="caution">Caution</option>
                        <option value="unsuitable">Unsuitable</option>
                        <option value="alert">Alert</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="advValidFrom">Valid From</label>
                <input class="form-control" type="datetime-local" id="advValidFrom" name="valid_from" value="<?= e(date('Y-m-d\TH:i')) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="advValidUntil">Valid Until</label>
                <input class="form-control" type="datetime-local" id="advValidUntil" name="valid_until" value="<?= e(date('Y-m-d\TH:i', strtotime('+48 hours'))) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="advReviewStatus">Initial Status</label>
                <select class="form-control" id="advReviewStatus" name="review_status">
                    <option value="published" selected>Publish Immediately</option>
                    <option value="pending">Save as Pending Review</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="advSummary">Recommendation Summary <span class="required-mark">*</span></label>
            <textarea class="form-control" id="advSummary" name="summary" required placeholder="Clear, label-safe guidance for farmers..."></textarea>
            <span class="field-error" data-error-for="summary"></span>
        </div>

        <div class="form-group">
            <label class="form-label" for="advExplanation">Technical Explanation <span class="required-mark">*</span></label>
            <textarea class="form-control" id="advExplanation" name="explanation" required placeholder="Agronomic reasoning behind this advisory..."></textarea>
            <span class="field-error" data-error-for="explanation"></span>
        </div>

        <button type="submit" id="adminAdvisorySubmitBtn" class="btn btn-primary">Publish Advisory</button>
    </form>
</section>

<section class="card">
    <div class="card-header-flex">
        <h3>Advisory Review Queue &amp; Archive</h3>
        <select id="advisoryStatusFilter" class="form-control" style="width:180px;">
            <option value="">All Statuses</option>
            <option value="pending">Pending Review</option>
            <option value="published">Published</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
        </select>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Advisory</th>
                    <th>Target</th>
                    <th>Summary</th>
                    <th>Valid Until</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="adminAdvisoriesTableBody">
                <tr><td colspan="6" class="text-center text-muted">Loading advisories...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

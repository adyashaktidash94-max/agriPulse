<?php
/**
 * Admin Portal — Weather Alerts & Farmer Broadcast Notifications
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'Alerts & Broadcasts — AgriPulse Admin';
$pageHeading = 'Weather Alerts & Announcements';
$activeNav = 'notifications';
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Dispatch Farmer Notifications</h2>
        <p>Send weather warnings, frost alerts, or administrative announcements to all active farmers or a specific account.</p>
    </div>
</div>

<section class="card" style="margin-bottom:1.5rem;">
    <div class="card-header-flex">
        <h3>Send Alert / Announcement</h3>
    </div>

    <div id="adminNotifAlert" class="alert is-hidden" role="alert"></div>

    <form id="adminBroadcastForm" novalidate>
        <?= csrfField() ?>

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="notifTarget">Recipients</label>
                <select class="form-control" id="notifTarget" name="target">
                    <option value="all_farmers">All Active Farmers</option>
                    <option value="single_farmer">Specific Farmer</option>
                </select>
            </div>

            <div class="form-group is-hidden" id="notifFarmerGroup">
                <label class="form-label" for="notifFarmerId">Select Farmer</label>
                <select class="form-control" id="notifFarmerId" name="user_id">
                    <option value="">Choose Farmer</option>
                </select>
                <span class="field-error" data-error-for="user_id"></span>
            </div>

            <div class="form-group">
                <label class="form-label" for="notifType">Notification Category</label>
                <select class="form-control" id="notifType" name="notification_type">
                    <option value="admin_announcement">Admin Announcement</option>
                    <option value="weather_warning">Weather Warning</option>
                    <option value="frost_warning">Frost Warning</option>
                    <option value="irrigation_alert">Irrigation Alert</option>
                    <option value="crop_advisory">Crop Advisory</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="notifSeverity">Severity</label>
                <select class="form-control" id="notifSeverity" name="severity">
                    <option value="info">Info</option>
                    <option value="moderate" selected>Moderate</option>
                    <option value="high">High</option>
                    <option value="critical">Critical</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="notifTitle">Alert Title <span class="required-mark">*</span></label>
            <input class="form-control" type="text" id="notifTitle" name="title" required maxlength="180" placeholder="e.g., Cold Wave Advisory for Rabi Vegetables">
            <span class="field-error" data-error-for="title"></span>
        </div>

        <div class="form-group">
            <label class="form-label" for="notifMessage">Message <span class="required-mark">*</span></label>
            <textarea class="form-control" id="notifMessage" name="message" required placeholder="Clear, concise guidance for recipients..."></textarea>
            <span class="field-error" data-error-for="message"></span>
        </div>

        <button type="submit" id="adminNotifSubmitBtn" class="btn btn-primary">Send Notification</button>
    </form>
</section>

<section class="card">
    <div class="card-header-flex">
        <h3>Recent Dispatched Notifications</h3>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Recipient</th>
                    <th>Type</th>
                    <th>Title &amp; Message</th>
                    <th>Read Status</th>
                    <th>Sent At</th>
                </tr>
            </thead>
            <tbody id="adminNotificationsTableBody">
                <tr><td colspan="5" class="text-center text-muted">Loading notifications...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

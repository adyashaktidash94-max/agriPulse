<?php
/**
 * Farmer Portal — In-App Notifications & Notification History
 */

declare(strict_types=1);

$portalRole = 'farmer';
$pageTitle = 'Notifications — AgriPulse';
$pageHeading = t('nav_notifications', 'Notifications & Alerts');
$activeNav = 'notifications';
$useDashboardJs = true;
$useNotificationsJs = true;

require_once __DIR__ . '/../includes/portal-header.php';
?>

<div class="page-header-row">
    <div>
        <h2><?= e(t('notif_heading', 'Notifications & Weather Warnings')) ?></h2>
        <p><?= e(t('notif_sub', 'View weather warnings, new crop advisories, frost warnings, irrigation alerts, and administrator announcements.')) ?></p>
    </div>

    <button type="button" id="markAllReadBtn" class="btn btn-outline">Mark All as Read</button>
</div>

<section class="card">
    <div class="card-header-flex">
        <h3>Notification Inbox &amp; History (<span id="notifUnreadBadge">0</span> unread)</h3>
        <div style="display:flex;gap:0.55rem;flex-wrap:wrap;">
            <select id="notifStatusFilter" class="form-control" style="width:165px;" aria-label="Filter by read status">
                <option value="all">All Notifications</option>
                <option value="unread">Unread Only</option>
                <option value="read">Notification History (Read)</option>
            </select>
            <select id="notifTypeFilter" class="form-control" style="width:210px;" aria-label="Filter by notification category">
                <option value="">All Categories</option>
                <option value="weather_warning">Weather Warnings</option>
                <option value="crop_advisory">New Crop Advisories</option>
                <option value="frost_warning">Frost Warnings</option>
                <option value="irrigation_alert">Irrigation Alerts</option>
                <option value="admin_announcement">Admin Announcements</option>
            </select>
        </div>
    </div>

    <div id="notifAlertBox" class="alert is-hidden" role="alert"></div>

    <div id="notificationsListContainer">
        <div class="empty-state"><p>Loading notifications...</p></div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

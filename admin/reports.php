<?php
/**
 * Admin Portal — Application Analytics & System Audit Logs
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'Analytics & Logs — AgriPulse Admin';
$pageHeading = 'Application Analytics & Audit Logs';
$activeNav = 'reports';
$useCharts = true;
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';
?>

<div class="page-header-row">
    <div>
        <h2>Analytics &amp; System Activity</h2>
        <p>Inspect advisory volume breakdowns and immutable security/operations audit trails.</p>
    </div>
</div>

<div class="grid-2" style="margin-bottom:1.5rem;">
    <section class="card">
        <div class="card-header-flex">
            <h3>Advisories by Module</h3>
        </div>
        <div style="position:relative;height:250px;">
            <canvas id="reportsAdvisoryChart" aria-label="Advisories breakdown chart"></canvas>
        </div>
    </section>

    <section class="card">
        <div class="card-header-flex">
            <h3>Audit Log Filter</h3>
        </div>
        <p class="text-muted">Filter security events, logins, profile updates, and admin actions by action keyword.</p>
        <form id="auditFilterForm" style="display:flex;gap:0.65rem;flex-wrap:wrap;">
            <input type="text" id="auditActionFilter" class="form-control" placeholder="e.g., login, admin_rule, farm_created" style="flex:1;min-width:200px;">
            <button type="submit" class="btn btn-primary">Filter Logs</button>
        </form>
    </section>
</div>

<section class="card">
    <div class="card-header-flex">
        <h3>System Audit Logs</h3>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Actor</th>
                    <th>Action</th>
                    <th>Entity</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody id="adminAuditLogsBody">
                <tr><td colspan="5" class="text-center text-muted">Loading audit logs...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

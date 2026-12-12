<?php
/**
 * Admin Portal — Farmers & User Account Management
 */

declare(strict_types=1);

$portalRole = 'admin';
$pageTitle = 'Farmers & Users — AgriPulse Admin';
$pageHeading = 'Registered Farmers & Accounts';
$activeNav = 'users';
$useDashboardJs = true;
$useAdminJs = true;

require_once __DIR__ . '/../includes/portal-header.php';
?>

<div class="page-header-row">
    <div>
        <h2>User Account Management</h2>
        <p>Inspect registered farmers, view their village locations and farm counts, and manage account status.</p>
    </div>
</div>

<section class="card">
    <div class="card-header-flex">
        <h3>Registered Accounts</h3>
        <form id="userFilterForm" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <input type="text" id="userSearchInput" class="form-control" placeholder="Search name, email, phone..." style="width:220px;">
            <select id="userRoleFilter" class="form-control" style="width:130px;">
                <option value="">All Roles</option>
                <option value="farmer" selected>Farmers</option>
                <option value="admin">Admins</option>
            </select>
            <select id="userStatusFilter" class="form-control" style="width:135px;">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="suspended">Suspended</option>
                <option value="inactive">Inactive</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        </form>
    </div>

    <div id="adminUsersAlert" class="alert is-hidden" role="alert"></div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name &amp; Email</th>
                    <th>Phone &amp; Language</th>
                    <th>Location &amp; Farms</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="adminUsersTableBody">
                <tr><td colspan="6" class="text-center text-muted">Loading accounts...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/portal-footer.php'; ?>

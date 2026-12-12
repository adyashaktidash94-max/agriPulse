/**
 * AgriPulse — Farmer In-App Notifications & History Interactions
 */

(function () {
    'use strict';

    const App = window.AgriPulse;
    if (!App) return;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function severityBadge(sev) {
        const map = {
            critical: 'badge-danger',
            high: 'badge-warning',
            moderate: 'badge-info',
            low: 'badge-green',
            info: 'badge-neutral',
        };
        return '<span class="badge ' + (map[sev] || 'badge-neutral') + '">' + escapeHtml(sev) + '</span>';
    }

    function typeLabel(type) {
        const map = {
            weather_warning: 'Weather Warning',
            crop_advisory: 'Crop Advisory',
            frost_warning: 'Frost Warning',
            irrigation_alert: 'Irrigation Alert',
            admin_announcement: 'Admin Announcement',
        };
        return map[type] || String(type || '').replace(/_/g, ' ');
    }

    function initNotificationsPage() {
        const container = document.getElementById('notificationsListContainer');
        if (!container) return;

        const statusFilter = document.getElementById('notifStatusFilter');
        const typeFilter = document.getElementById('notifTypeFilter');
        const markAllBtn = document.getElementById('markAllReadBtn');
        const unreadBadge = document.getElementById('notifUnreadBadge');
        const sidebarBadge = document.getElementById('sidebarNotifCount');
        const alertBox = document.getElementById('notifAlertBox');

        function updateUnreadCounters(count) {
            if (unreadBadge) unreadBadge.textContent = String(count);
            if (sidebarBadge) {
                sidebarBadge.textContent = String(count);
                sidebarBadge.classList.toggle('is-hidden', Number(count) === 0);
            }
        }

        async function loadNotifications() {
            const url =
                'api/notifications/index.php?status=' +
                encodeURIComponent(statusFilter?.value || 'all') +
                '&type=' +
                encodeURIComponent(typeFilter?.value || '');
            const res = await App.apiFetch(url);
            updateUnreadCounters(res.unread_count || 0);

            const list = res.notifications || [];
            if (list.length === 0) {
                container.innerHTML =
                    '<div class="empty-state"><p>No notifications match your current filter.</p></div>';
                return;
            }

            container.innerHTML = list
                .map((n) => {
                    const isUnread = Number(n.is_read) === 0;
                    const readMeta = !isUnread && n.read_at ? ' · Read: ' + escapeHtml(n.read_at) : '';
                    return (
                        '<article class="card" style="margin-bottom:0.85rem;' +
                        (isUnread ? 'border-left:4px solid var(--color-primary);background:var(--color-tint);' : '') +
                        '">' +
                        '<div class="card-header-flex" style="margin-bottom:0.5rem;padding-bottom:0.5rem;">' +
                        '<div>' +
                        '<strong>' + escapeHtml(n.title) + '</strong>' +
                        '<div class="text-muted" style="font-size:0.78rem;">' +
                        escapeHtml(typeLabel(n.notification_type)) +
                        (n.farm_name ? ' · ' + escapeHtml(n.farm_name) : '') +
                        ' · ' + escapeHtml(n.created_at) +
                        readMeta +
                        '</div>' +
                        '</div>' +
                        '<div class="table-actions">' +
                        severityBadge(n.severity) +
                        (isUnread
                            ? '<button type="button" class="btn btn-primary btn-sm js-mark-read" data-id="' + escapeHtml(n.id) + '">Mark Read</button>'
                            : '<span class="badge badge-neutral">Read</span>') +
                        '</div>' +
                        '</div>' +
                        '<p style="margin:0;font-size:0.92rem;">' + escapeHtml(n.message) + '</p>' +
                        '</article>'
                    );
                })
                .join('');
        }

        if (statusFilter) statusFilter.addEventListener('change', loadNotifications);
        if (typeFilter) typeFilter.addEventListener('change', loadNotifications);

        if (markAllBtn) {
            markAllBtn.addEventListener('click', async () => {
                try {
                    const res = await App.apiFetch('api/notifications/index.php', {
                        method: 'POST',
                        body: { csrf_token: App.csrfToken, action: 'mark_all_read' },
                    });
                    App.showFormAlert(alertBox, 'success', res.message);
                    await loadNotifications();
                } catch (err) {
                    App.showFormAlert(alertBox, 'danger', err.message);
                }
            });
        }

        container.addEventListener('click', async (e) => {
            const btn = e.target.closest('.js-mark-read');
            if (!btn) return;
            try {
                await App.apiFetch('api/notifications/index.php', {
                    method: 'POST',
                    body: {
                        csrf_token: App.csrfToken,
                        action: 'mark_read',
                        notification_id: btn.dataset.id,
                    },
                });
                await loadNotifications();
            } catch (err) {
                App.showFormAlert(alertBox, 'danger', err.message);
            }
        });

        loadNotifications();
    }

    document.addEventListener('DOMContentLoaded', initNotificationsPage);
})();

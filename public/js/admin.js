/**
 * AgriPulse — Admin / Agricultural Expert Portal Interactions & Charts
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

    function statusBadge(status) {
        const map = {
            active: 'badge-green',
            approved: 'badge-green',
            published: 'badge-green',
            resolved: 'badge-green',
            pending_review: 'badge-warning',
            pending: 'badge-warning',
            reviewed: 'badge-info',
            new: 'badge-info',
            draft: 'badge-neutral',
            inactive: 'badge-neutral',
            suspended: 'badge-danger',
            rejected: 'badge-danger',
            expired: 'badge-neutral',
        };
        return '<span class="badge ' + (map[status] || 'badge-neutral') + '">' + escapeHtml(status) + '</span>';
    }

    // ------------------------------------------------------------------
    // 1. Admin Dashboard & Crop Distribution Chart
    // ------------------------------------------------------------------
    async function initAdminDashboard() {
        const canvas = document.getElementById('adminCropDistChart');
        if (!canvas) return;

        try {
            const data = await App.apiFetch('api/admin/dashboard.php');
            const dist = data.crop_distribution || [];
            if (typeof window.Chart !== 'undefined' && dist.length > 0) {
                new window.Chart(canvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: dist.map((d) => d.crop_name),
                        datasets: [
                            {
                                label: 'Active Planted Plots',
                                data: dist.map((d) => Number(d.plot_count)),
                                backgroundColor: '#2D6A4F',
                                borderRadius: 6,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 } },
                        },
                    },
                });
            }
        } catch (err) {
            console.error(err);
        }
    }

    // ------------------------------------------------------------------
    // 2. Admin Users Management
    // ------------------------------------------------------------------
    function initAdminUsers() {
        const tableBody = document.getElementById('adminUsersTableBody');
        if (!tableBody) return;

        const filterForm = document.getElementById('userFilterForm');
        const alertBox = document.getElementById('adminUsersAlert');

        async function loadUsers() {
            const q = document.getElementById('userSearchInput')?.value.trim() || '';
            const role = document.getElementById('userRoleFilter')?.value || '';
            const status = document.getElementById('userStatusFilter')?.value || '';
            const url =
                'api/admin/users.php?q=' +
                encodeURIComponent(q) +
                '&role=' +
                encodeURIComponent(role) +
                '&status=' +
                encodeURIComponent(status);

            const res = await App.apiFetch(url);
            const users = res.users || [];
            if (users.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No matching users found.</td></tr>';
                return;
            }

            tableBody.innerHTML = users
                .map((u) => {
                    const loc = [u.village, u.block, u.district, u.state].filter(Boolean).join(', ');
                    return (
                        '<tr>' +
                        '<td><strong>' + escapeHtml(u.full_name) + '</strong><br><small class="text-muted">' + escapeHtml(u.email) + '</small></td>' +
                        '<td>' + escapeHtml(u.phone || '-') + '<br><small class="text-muted">Lang: ' + escapeHtml(String(u.preferred_lang || 'en').toUpperCase()) + '</small></td>' +
                        '<td>' + escapeHtml(loc || 'Not set') + '<br><small class="text-muted">' + escapeHtml(u.farms_count) + ' farm(s)</small></td>' +
                        '<td><span class="badge ' + (u.role === 'admin' ? 'badge-info' : 'badge-green') + '">' + escapeHtml(u.role) + '</span></td>' +
                        '<td>' + statusBadge(u.status) + '</td>' +
                        '<td><div class="table-actions">' +
                        (u.status !== 'active'
                            ? '<button type="button" class="btn btn-outline btn-sm js-user-status" data-id="' + escapeHtml(u.id) + '" data-status="active">Activate</button>'
                            : '<button type="button" class="btn btn-sm btn-danger-outline js-user-status" data-id="' + escapeHtml(u.id) + '" data-status="suspended">Suspend</button>') +
                        '<button type="button" class="btn btn-outline btn-sm js-user-role" data-id="' + escapeHtml(u.id) + '" data-role="' + (u.role === 'admin' ? 'farmer' : 'admin') + '">' + (u.role === 'admin' ? 'Make Farmer' : 'Make Admin') + '</button>' +
                        '</div></td>' +
                        '</tr>'
                    );
                })
                .join('');
        }

        if (filterForm) {
            filterForm.addEventListener('submit', (e) => {
                e.preventDefault();
                loadUsers();
            });
        }

        tableBody.addEventListener('click', async (event) => {
            const statusBtn = event.target.closest('.js-user-status');
            const roleBtn = event.target.closest('.js-user-role');

            if (statusBtn) {
                if (!window.confirm('Change account status to "' + statusBtn.dataset.status + '"?')) return;
                try {
                    const res = await App.apiFetch('api/admin/users.php', {
                        method: 'POST',
                        body: {
                            csrf_token: App.csrfToken,
                            action: 'update_status',
                            user_id: statusBtn.dataset.id,
                            status: statusBtn.dataset.status,
                        },
                    });
                    App.showFormAlert(alertBox, 'success', res.message);
                    await loadUsers();
                } catch (err) {
                    App.showFormAlert(alertBox, 'danger', err.message);
                }
                return;
            }

            if (roleBtn) {
                if (!window.confirm('Change user role to "' + roleBtn.dataset.role + '"?')) return;
                try {
                    const res = await App.apiFetch('api/admin/users.php', {
                        method: 'POST',
                        body: {
                            csrf_token: App.csrfToken,
                            action: 'update_role',
                            user_id: roleBtn.dataset.id,
                            role: roleBtn.dataset.role,
                        },
                    });
                    App.showFormAlert(alertBox, 'success', res.message);
                    await loadUsers();
                } catch (err) {
                    App.showFormAlert(alertBox, 'danger', err.message);
                }
            }
        });

        loadUsers();
    }

    // ------------------------------------------------------------------
    // 3. Admin Crops Management
    // ------------------------------------------------------------------
    function initAdminCrops() {
        const form = document.getElementById('adminCropForm');
        const tableBody = document.getElementById('adminCropsTableBody');
        if (!form || !tableBody) return;

        const alertBox = document.getElementById('adminCropAlert');
        const submitBtn = document.getElementById('adminCropSubmitBtn');
        const cancelBtn = document.getElementById('adminCropCancelBtn');
        const heading = document.getElementById('adminCropHeading');

        const resetForm = () => {
            form.reset();
            form.action.value = 'create';
            form.crop_id.value = '';
            if (heading) heading.textContent = 'Add New Crop';
            submitBtn.textContent = 'Save Crop';
            if (cancelBtn) cancelBtn.classList.add('is-hidden');
            App.clearFormErrors(form);
        };

        if (cancelBtn) cancelBtn.addEventListener('click', resetForm);

        async function loadCrops() {
            const res = await App.apiFetch('api/admin/crops.php');
            const crops = res.crops || [];
            if (crops.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No crops found.</td></tr>';
                return;
            }
            tableBody.innerHTML = crops
                .map((c) => {
                    const nextActive = Number(c.is_active) === 1 ? 0 : 1;
                    return (
                        '<tr data-json="' + escapeHtml(JSON.stringify(c)) + '">' +
                        '<td><strong>' + escapeHtml(c.name) + '</strong><br><small class="text-muted">' + escapeHtml(c.crop_code) + '</small></td>' +
                        '<td>' + escapeHtml(c.category) + '<br><small class="text-muted">' + escapeHtml(c.growing_season) + '</small></td>' +
                        '<td>' + escapeHtml(c.stages_count) + ' stages<br><small class="text-muted">' + escapeHtml(c.active_farms_count) + ' active plots</small></td>' +
                        '<td>' + escapeHtml(c.water_requirement_mm || '-') + '<br><small class="text-muted">Frost sensitive: ' + (Number(c.frost_sensitive) === 1 ? 'Yes' : 'No') + '</small></td>' +
                        '<td>' + statusBadge(Number(c.is_active) === 1 ? 'active' : 'inactive') + '</td>' +
                        '<td><div class="table-actions">' +
                        '<button type="button" class="btn btn-outline btn-sm js-edit-crop">Edit</button>' +
                        '<button type="button" class="btn btn-outline btn-sm js-toggle-crop" data-id="' + escapeHtml(c.id) + '" data-active="' + nextActive + '">' + (nextActive ? 'Activate' : 'Deactivate') + '</button>' +
                        '</div></td>' +
                        '</tr>'
                    );
                })
                .join('');
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                action: form.action.value,
                crop_id: form.crop_id.value,
                crop_code: form.crop_code.value.trim(),
                name: form.name.value.trim(),
                category: form.category.value,
                growing_season: form.growing_season.value,
                water_requirement_mm: form.water_requirement_mm.value.trim(),
                min_temp_c: form.min_temp_c.value,
                max_temp_c: form.max_temp_c.value,
                frost_sensitive: form.frost_sensitive.checked ? 1 : 0,
                description: form.description.value.trim(),
                agronomic_notes: form.agronomic_notes.value.trim(),
            };

            App.setButtonLoading(submitBtn, true, 'Saving...');
            try {
                const res = await App.apiFetch('api/admin/crops.php', { method: 'POST', body: payload });
                App.showFormAlert(alertBox, 'success', res.message);
                resetForm();
                await loadCrops();
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });

        tableBody.addEventListener('click', async (e) => {
            const editBtn = e.target.closest('.js-edit-crop');
            const toggleBtn = e.target.closest('.js-toggle-crop');

            if (editBtn) {
                const c = JSON.parse(editBtn.closest('tr').dataset.json || '{}');
                form.action.value = 'update';
                form.crop_id.value = c.id || '';
                form.crop_code.value = c.crop_code || '';
                form.name.value = c.name || '';
                form.category.value = c.category || 'cereal';
                form.growing_season.value = c.growing_season || 'kharif';
                form.water_requirement_mm.value = c.water_requirement_mm || '';
                form.min_temp_c.value = c.min_temp_c ?? '';
                form.max_temp_c.value = c.max_temp_c ?? '';
                form.frost_sensitive.checked = Number(c.frost_sensitive) === 1;
                form.description.value = c.description || '';
                form.agronomic_notes.value = c.agronomic_notes || '';
                if (heading) heading.textContent = 'Edit Crop: ' + c.name;
                submitBtn.textContent = 'Update Crop';
                if (cancelBtn) cancelBtn.classList.remove('is-hidden');
                form.scrollIntoView({ behavior: 'smooth' });
                return;
            }

            if (toggleBtn) {
                try {
                    const res = await App.apiFetch('api/admin/crops.php', {
                        method: 'POST',
                        body: {
                            csrf_token: App.csrfToken,
                            action: 'toggle_active',
                            crop_id: toggleBtn.dataset.id,
                            is_active: Number(toggleBtn.dataset.active),
                        },
                    });
                    App.showFormAlert(alertBox, 'success', res.message);
                    await loadCrops();
                } catch (err) {
                    App.showFormAlert(alertBox, 'danger', err.message);
                }
            }
        });

        loadCrops();
    }

    // ------------------------------------------------------------------
    // 4. Admin Crop Growth Stages Management
    // ------------------------------------------------------------------
    function initAdminCropStages() {
        const form = document.getElementById('adminStageForm');
        const tableBody = document.getElementById('adminStagesTableBody');
        if (!form || !tableBody) return;

        const alertBox = document.getElementById('adminStageAlert');
        const submitBtn = document.getElementById('adminStageSubmitBtn');
        const cancelBtn = document.getElementById('adminStageCancelBtn');
        const heading = document.getElementById('adminStageHeading');
        const filterCrop = document.getElementById('stageCropFilter');

        const resetForm = () => {
            form.reset();
            form.action.value = 'create';
            form.stage_id.value = '';
            if (heading) heading.textContent = 'Add Crop Growth Stage';
            submitBtn.textContent = 'Save Stage';
            if (cancelBtn) cancelBtn.classList.add('is-hidden');
            App.clearFormErrors(form);
        };

        if (cancelBtn) cancelBtn.addEventListener('click', resetForm);

        async function loadStages() {
            const cropId = filterCrop ? filterCrop.value : '';
            const q = cropId ? '?crop_id=' + encodeURIComponent(cropId) : '';
            const res = await App.apiFetch('api/admin/crop-stages.php' + q);
            const stages = res.stages || [];

            if (stages.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No growth stages found for the selected filter.</td></tr>';
                return;
            }

            tableBody.innerHTML = stages
                .map((s) => {
                    const nextActive = Number(s.is_active) === 1 ? 0 : 1;
                    return (
                        '<tr data-json="' + escapeHtml(JSON.stringify(s)) + '">' +
                        '<td><strong>' + escapeHtml(s.crop_name) + '</strong></td>' +
                        '<td>#' + escapeHtml(s.stage_order) + ' ' + escapeHtml(s.stage_name) + '<br><small class="text-muted">Days ' + escapeHtml(s.typical_days_start) + '-' + escapeHtml(s.typical_days_end) + '</small></td>' +
                        '<td>' + escapeHtml(s.stage_importance) + '</td>' +
                        '<td><span class="badge badge-info">Irrig: ' + escapeHtml(s.irrigation_sensitivity) + '</span> <span class="badge badge-warning">Spray: ' + escapeHtml(s.spray_sensitivity) + '</span> <span class="badge badge-danger">Frost: ' + escapeHtml(s.frost_vulnerability) + '</span></td>' +
                        '<td>' + statusBadge(Number(s.is_active) === 1 ? 'active' : 'inactive') + '</td>' +
                        '<td><div class="table-actions">' +
                        '<button type="button" class="btn btn-outline btn-sm js-edit-stage">Edit</button>' +
                        '<button type="button" class="btn btn-outline btn-sm js-toggle-stage" data-id="' + escapeHtml(s.id) + '" data-active="' + nextActive + '">' + (nextActive ? 'Activate' : 'Disable') + '</button>' +
                        '</div></td>' +
                        '</tr>'
                    );
                })
                .join('');
        }

        if (filterCrop) filterCrop.addEventListener('change', loadStages);

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                action: form.action.value,
                stage_id: form.stage_id.value,
                crop_id: form.crop_id.value,
                stage_order: form.stage_order.value,
                stage_name: form.stage_name.value.trim(),
                typical_days_start: form.typical_days_start.value,
                typical_days_end: form.typical_days_end.value,
                irrigation_sensitivity: form.irrigation_sensitivity.value,
                spray_sensitivity: form.spray_sensitivity.value,
                frost_vulnerability: form.frost_vulnerability.value,
                stage_importance: form.stage_importance.value.trim(),
                general_guidance: form.general_guidance.value.trim(),
            };

            App.setButtonLoading(submitBtn, true, 'Saving...');
            try {
                const res = await App.apiFetch('api/admin/crop-stages.php', { method: 'POST', body: payload });
                App.showFormAlert(alertBox, 'success', res.message);
                resetForm();
                await loadStages();
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });

        tableBody.addEventListener('click', async (e) => {
            const editBtn = e.target.closest('.js-edit-stage');
            const toggleBtn = e.target.closest('.js-toggle-stage');

            if (editBtn) {
                const s = JSON.parse(editBtn.closest('tr').dataset.json || '{}');
                form.action.value = 'update';
                form.stage_id.value = s.id || '';
                form.crop_id.value = s.crop_id || '';
                form.stage_order.value = s.stage_order || '';
                form.stage_name.value = s.stage_name || '';
                form.typical_days_start.value = s.typical_days_start ?? 0;
                form.typical_days_end.value = s.typical_days_end ?? 15;
                form.irrigation_sensitivity.value = s.irrigation_sensitivity || 'moderate';
                form.spray_sensitivity.value = s.spray_sensitivity || 'moderate';
                form.frost_vulnerability.value = s.frost_vulnerability || 'moderate';
                form.stage_importance.value = s.stage_importance || '';
                form.general_guidance.value = s.general_guidance || '';
                if (heading) heading.textContent = 'Edit Stage: ' + s.stage_name;
                submitBtn.textContent = 'Update Stage';
                if (cancelBtn) cancelBtn.classList.remove('is-hidden');
                form.scrollIntoView({ behavior: 'smooth' });
                return;
            }

            if (toggleBtn) {
                try {
                    const res = await App.apiFetch('api/admin/crop-stages.php', {
                        method: 'POST',
                        body: {
                            csrf_token: App.csrfToken,
                            action: 'toggle_active',
                            stage_id: toggleBtn.dataset.id,
                            is_active: Number(toggleBtn.dataset.active),
                        },
                    });
                    App.showFormAlert(alertBox, 'success', res.message);
                    await loadStages();
                } catch (err) {
                    App.showFormAlert(alertBox, 'danger', err.message);
                }
            }
        });

        loadStages();
    }

    // ------------------------------------------------------------------
    // 5. Admin Advisory Rules & Expert Approval
    // ------------------------------------------------------------------
    function initAdminRules() {
        const form = document.getElementById('adminRuleForm');
        const tableBody = document.getElementById('adminRulesTableBody');
        if (!form || !tableBody) return;

        const alertBox = document.getElementById('adminRuleAlert');
        const submitBtn = document.getElementById('adminRuleSubmitBtn');
        const cancelBtn = document.getElementById('adminRuleCancelBtn');
        const heading = document.getElementById('adminRuleHeading');
        const cropSel = document.getElementById('ruleCropId');
        const stageSel = document.getElementById('ruleStageId');
        const filterType = document.getElementById('ruleTypeFilter');
        const filterStatus = document.getElementById('ruleStatusFilter');

        async function loadStagesForRuleCrop(cropId, preselectStageId) {
            stageSel.innerHTML = '<option value="">All Stages (Crop-wide)</option>';
            if (!cropId) {
                stageSel.disabled = true;
                return;
            }
            const res = await App.apiFetch('api/admin/crop-stages.php?crop_id=' + encodeURIComponent(cropId));
            (res.stages || []).forEach((s) => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.stage_order + '. ' + s.stage_name;
                if (String(s.id) === String(preselectStageId || '')) opt.selected = true;
                stageSel.appendChild(opt);
            });
            stageSel.disabled = false;
        }

        if (cropSel) {
            cropSel.addEventListener('change', () => loadStagesForRuleCrop(cropSel.value, ''));
        }

        const resetForm = () => {
            form.reset();
            form.action.value = 'create';
            form.rule_id.value = '';
            stageSel.innerHTML = '<option value="">All Stages</option>';
            stageSel.disabled = true;
            if (heading) heading.textContent = 'Create Advisory Rule';
            submitBtn.textContent = 'Save Rule';
            if (cancelBtn) cancelBtn.classList.add('is-hidden');
            App.clearFormErrors(form);
        };

        if (cancelBtn) cancelBtn.addEventListener('click', resetForm);

        async function loadRules() {
            const url =
                'api/admin/advisory-rules.php?advisory_type=' +
                encodeURIComponent(filterType?.value || '') +
                '&approval_status=' +
                encodeURIComponent(filterStatus?.value || '');
            const res = await App.apiFetch(url);
            const rules = res.rules || [];
            if (rules.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No rules match the current filter.</td></tr>';
                return;
            }

            tableBody.innerHTML = rules
                .map((r) => {
                    const scope = r.crop_name ? r.crop_name + (r.stage_name ? ' · ' + r.stage_name : '') : 'All Crops';
                    const cond = r.condition_metric + ' ' + r.operator + ' ' + (r.threshold_min ?? '') + (r.threshold_max ? ' - ' + r.threshold_max : '');
                    return (
                        '<tr data-json="' + escapeHtml(JSON.stringify(r)) + '">' +
                        '<td><strong>' + escapeHtml(r.title) + '</strong><br><small class="text-muted">' + escapeHtml(r.rule_code) + ' · ' + escapeHtml(r.advisory_type) + '</small></td>' +
                        '<td>' + escapeHtml(scope) + '</td>' +
                        '<td><code>' + escapeHtml(cond) + '</code><br><small class="text-muted">Validity: ' + escapeHtml(r.validity_hours) + 'h</small></td>' +
                        '<td>' + escapeHtml(r.source_reference) + '</td>' +
                        '<td>' + statusBadge(r.approval_status) + (Number(r.is_active) === 0 ? ' <span class="badge badge-neutral">Disabled</span>' : '') + '</td>' +
                        '<td><div class="table-actions">' +
                        (r.approval_status !== 'approved'
                            ? '<button type="button" class="btn btn-primary btn-sm js-rule-approve" data-id="' + escapeHtml(r.id) + '">Approve</button>'
                            : '') +
                        (r.approval_status === 'pending_review'
                            ? '<button type="button" class="btn btn-sm btn-danger-outline js-rule-reject" data-id="' + escapeHtml(r.id) + '">Reject</button>'
                            : '') +
                        '<button type="button" class="btn btn-outline btn-sm js-rule-edit">Edit</button>' +
                        '</div></td>' +
                        '</tr>'
                    );
                })
                .join('');
        }

        if (filterType) filterType.addEventListener('change', loadRules);
        if (filterStatus) filterStatus.addEventListener('change', loadRules);

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                action: form.action.value,
                rule_id: form.rule_id.value,
                rule_code: form.rule_code.value.trim(),
                advisory_type: form.advisory_type.value,
                crop_id: form.crop_id.value,
                crop_stage_id: form.crop_stage_id.value,
                title: form.title.value.trim(),
                severity: form.severity.value,
                suitability_status: form.suitability_status.value,
                condition_metric: form.condition_metric.value,
                operator: form.operator.value,
                threshold_min: form.threshold_min.value,
                threshold_max: form.threshold_max.value,
                validity_hours: form.validity_hours.value,
                approval_status: form.approval_status.value,
                source_reference: form.source_reference.value.trim(),
                recommendation_text: form.recommendation_text.value.trim(),
                reason_text: form.reason_text.value.trim(),
            };

            App.setButtonLoading(submitBtn, true, 'Saving...');
            try {
                const res = await App.apiFetch('api/admin/advisory-rules.php', { method: 'POST', body: payload });
                App.showFormAlert(alertBox, 'success', res.message);
                resetForm();
                await loadRules();
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });

        tableBody.addEventListener('click', async (e) => {
            const approveBtn = e.target.closest('.js-rule-approve');
            const rejectBtn = e.target.closest('.js-rule-reject');
            const editBtn = e.target.closest('.js-rule-edit');

            if (approveBtn || rejectBtn) {
                const action = approveBtn ? 'approve' : 'reject';
                const id = (approveBtn || rejectBtn).dataset.id;
                try {
                    const res = await App.apiFetch('api/admin/advisory-rules.php', {
                        method: 'POST',
                        body: { csrf_token: App.csrfToken, action, rule_id: id },
                    });
                    App.showFormAlert(alertBox, 'success', res.message);
                    await loadRules();
                } catch (err) {
                    App.showFormAlert(alertBox, 'danger', err.message);
                }
                return;
            }

            if (editBtn) {
                const r = JSON.parse(editBtn.closest('tr').dataset.json || '{}');
                form.action.value = 'update';
                form.rule_id.value = r.id || '';
                form.rule_code.value = r.rule_code || '';
                form.advisory_type.value = r.advisory_type || 'spray';
                form.crop_id.value = r.crop_id || '';
                await loadStagesForRuleCrop(r.crop_id || '', r.crop_stage_id || '');
                form.title.value = r.title || '';
                form.severity.value = r.severity || 'moderate';
                form.suitability_status.value = r.suitability_status || 'info';
                form.condition_metric.value = r.condition_metric || 'wind_gusts_kmh';
                form.operator.value = r.operator || '>=';
                form.threshold_min.value = r.threshold_min ?? '';
                form.threshold_max.value = r.threshold_max ?? '';
                form.validity_hours.value = r.validity_hours || 24;
                form.approval_status.value = r.approval_status || 'pending_review';
                form.source_reference.value = r.source_reference || '';
                form.recommendation_text.value = r.recommendation_text || '';
                form.reason_text.value = r.reason_text || '';
                if (heading) heading.textContent = 'Edit Rule: ' + r.rule_code;
                submitBtn.textContent = 'Update Rule';
                if (cancelBtn) cancelBtn.classList.remove('is-hidden');
                form.scrollIntoView({ behavior: 'smooth' });
            }
        });

        loadRules();
    }

    // ------------------------------------------------------------------
    // 6. Admin Advisories Publishing & Review
    // ------------------------------------------------------------------
    function initAdminAdvisories() {
        const form = document.getElementById('adminAdvisoryForm');
        const tableBody = document.getElementById('adminAdvisoriesTableBody');
        if (!form || !tableBody) return;

        const alertBox = document.getElementById('adminAdvisoryAlert');
        const submitBtn = document.getElementById('adminAdvisorySubmitBtn');
        const filterStatus = document.getElementById('advisoryStatusFilter');

        async function loadAdvisories() {
            const url = 'api/admin/advisories.php?review_status=' + encodeURIComponent(filterStatus?.value || '');
            const res = await App.apiFetch(url);
            const list = res.advisories || [];
            if (list.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No advisories found.</td></tr>';
                return;
            }

            tableBody.innerHTML = list
                .map((a) => {
                    const target = [a.farm_name, a.crop_name, a.stage_name].filter(Boolean).join(' · ') || 'General Bulletin';
                    return (
                        '<tr>' +
                        '<td><strong>' + escapeHtml(a.title) + '</strong><br><small class="text-muted">' + escapeHtml(a.advisory_type) + ' · ' + escapeHtml(a.source_name) + '</small></td>' +
                        '<td>' + escapeHtml(target) + '</td>' +
                        '<td>' + escapeHtml(a.summary) + '</td>' +
                        '<td>' + escapeHtml(a.valid_until) + '</td>' +
                        '<td>' + statusBadge(a.review_status) + '</td>' +
                        '<td><div class="table-actions">' +
                        (a.review_status !== 'published'
                            ? '<button type="button" class="btn btn-primary btn-sm js-adv-review" data-id="' + escapeHtml(a.id) + '" data-status="published">Publish</button>'
                            : '') +
                        (a.review_status !== 'rejected'
                            ? '<button type="button" class="btn btn-sm btn-danger-outline js-adv-review" data-id="' + escapeHtml(a.id) + '" data-status="rejected">Reject</button>'
                            : '') +
                        '</div></td>' +
                        '</tr>'
                    );
                })
                .join('');
        }

        if (filterStatus) filterStatus.addEventListener('change', loadAdvisories);

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                action: 'create',
                advisory_type: form.advisory_type.value,
                crop_id: form.crop_id.value,
                farm_id: form.farm_id.value,
                severity: form.severity.value,
                suitability_status: form.suitability_status.value,
                review_status: form.review_status.value,
                title: form.title.value.trim(),
                source_name: form.source_name.value.trim(),
                valid_from: form.valid_from.value,
                valid_until: form.valid_until.value,
                summary: form.summary.value.trim(),
                explanation: form.explanation.value.trim(),
            };

            App.setButtonLoading(submitBtn, true, 'Publishing...');
            try {
                const res = await App.apiFetch('api/admin/advisories.php', { method: 'POST', body: payload });
                form.reset();
                App.showFormAlert(alertBox, 'success', res.message);
                await loadAdvisories();
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });

        tableBody.addEventListener('click', async (e) => {
            const btn = e.target.closest('.js-adv-review');
            if (!btn) return;
            try {
                const res = await App.apiFetch('api/admin/advisories.php', {
                    method: 'POST',
                    body: {
                        csrf_token: App.csrfToken,
                        action: 'review',
                        advisory_id: btn.dataset.id,
                        review_status: btn.dataset.status,
                    },
                });
                App.showFormAlert(alertBox, 'success', res.message);
                await loadAdvisories();
            } catch (err) {
                App.showFormAlert(alertBox, 'danger', err.message);
            }
        });

        loadAdvisories();
    }

    // ------------------------------------------------------------------
    // 7. Admin Notifications & Broadcasts
    // ------------------------------------------------------------------
    function initAdminNotifications() {
        const form = document.getElementById('adminBroadcastForm');
        const tableBody = document.getElementById('adminNotificationsTableBody');
        if (!form || !tableBody) return;

        const targetSel = document.getElementById('notifTarget');
        const farmerGroup = document.getElementById('notifFarmerGroup');
        const farmerSel = document.getElementById('notifFarmerId');
        const alertBox = document.getElementById('adminNotifAlert');
        const submitBtn = document.getElementById('adminNotifSubmitBtn');

        if (targetSel && farmerGroup) {
            targetSel.addEventListener('change', () => {
                farmerGroup.classList.toggle('is-hidden', targetSel.value !== 'single_farmer');
            });
        }

        async function loadNotifications() {
            const res = await App.apiFetch('api/admin/notifications.php');
            if (farmerSel && farmerSel.options.length <= 1) {
                (res.farmers || []).forEach((f) => {
                    const opt = document.createElement('option');
                    opt.value = f.id;
                    opt.textContent = f.full_name + ' (' + f.email + ')';
                    farmerSel.appendChild(opt);
                });
            }

            const list = res.notifications || [];
            if (list.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No notifications dispatched yet.</td></tr>';
                return;
            }
            tableBody.innerHTML = list
                .map(
                    (n) =>
                        '<tr>' +
                        '<td><strong>' + escapeHtml(n.recipient_name) + '</strong><br><small class="text-muted">' + escapeHtml(n.recipient_email) + '</small></td>' +
                        '<td>' + escapeHtml(n.notification_type) + '</td>' +
                        '<td><strong>' + escapeHtml(n.title) + '</strong><br><small class="text-muted">' + escapeHtml(n.message) + '</small></td>' +
                        '<td>' + statusBadge(Number(n.is_read) === 1 ? 'reviewed' : 'new') + '</td>' +
                        '<td>' + escapeHtml(n.created_at) + '</td>' +
                        '</tr>'
                )
                .join('');
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                target: form.target.value,
                user_id: form.user_id.value,
                notification_type: form.notification_type.value,
                severity: form.severity.value,
                title: form.title.value.trim(),
                message: form.message.value.trim(),
            };

            App.setButtonLoading(submitBtn, true, 'Sending...');
            try {
                const res = await App.apiFetch('api/admin/notifications.php', { method: 'POST', body: payload });
                form.reset();
                if (farmerGroup) farmerGroup.classList.add('is-hidden');
                App.showFormAlert(alertBox, 'success', res.message);
                await loadNotifications();
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });

        loadNotifications();
    }

    // ------------------------------------------------------------------
    // 8. Admin Reports & Audit Logs
    // ------------------------------------------------------------------
    function initAdminReports() {
        const logsBody = document.getElementById('adminAuditLogsBody');
        if (!logsBody) return;

        const filterForm = document.getElementById('auditFilterForm');
        const chartCanvas = document.getElementById('reportsAdvisoryChart');

        async function loadReports(renderChart) {
            const actionQ = document.getElementById('auditActionFilter')?.value.trim() || '';
            const res = await App.apiFetch('api/admin/reports.php?action=' + encodeURIComponent(actionQ));

            if (renderChart && chartCanvas && typeof window.Chart !== 'undefined') {
                const breakdown = res.advisory_breakdown || [];
                new window.Chart(chartCanvas.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: breakdown.length ? breakdown.map((b) => b.advisory_type) : ['No Advisories Yet'],
                        datasets: [
                            {
                                data: breakdown.length ? breakdown.map((b) => Number(b.total_count)) : [1],
                                backgroundColor: breakdown.length
                                    ? ['#1B4332', '#2D6A4F', '#40916C', '#74C69D', '#B7E4C7']
                                    : ['#DCE2DF'],
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                    },
                });
            }

            const logs = res.audit_logs || [];
            if (logs.length === 0) {
                logsBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No matching system audit logs.</td></tr>';
                return;
            }
            logsBody.innerHTML = logs
                .map(
                    (l) =>
                        '<tr>' +
                        '<td>' + escapeHtml(l.created_at) + '</td>' +
                        '<td><strong>' + escapeHtml(l.full_name || 'System / Guest') + '</strong><br><small class="text-muted">' + escapeHtml(l.role || '') + '</small></td>' +
                        '<td><code>' + escapeHtml(l.action) + '</code></td>' +
                        '<td>' + escapeHtml(l.entity_type || '-') + (l.entity_id ? ' #' + escapeHtml(l.entity_id) : '') + '</td>' +
                        '<td>' + escapeHtml(l.ip_address || '-') + '</td>' +
                        '</tr>'
                )
                .join('');
        }

        if (filterForm) {
            filterForm.addEventListener('submit', (e) => {
                e.preventDefault();
                loadReports(false);
            });
        }

        loadReports(true);
    }

    // ------------------------------------------------------------------
    // 9. Admin Settings & Contact Inquiries
    // ------------------------------------------------------------------
    function initAdminSettings() {
        const form = document.getElementById('adminSettingsForm');
        const msgBody = document.getElementById('adminContactMessagesBody');
        if (!form) return;

        const alertBox = document.getElementById('adminSettingsAlert');
        const submitBtn = document.getElementById('adminSettingsSubmitBtn');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                action: 'save_settings',
                weather_primary_source: form.weather_primary_source.value,
                weather_cache_ttl_seconds: form.weather_cache_ttl_seconds.value,
                advisory_auto_generate: form.advisory_auto_generate.checked ? 1 : 0,
                default_language: form.default_language.value,
                support_email: form.support_email.value.trim(),
            };

            App.setButtonLoading(submitBtn, true, 'Saving...');
            try {
                const res = await App.apiFetch('api/admin/settings.php', { method: 'POST', body: payload });
                App.showFormAlert(alertBox, 'success', res.message);
            } catch (err) {
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });

        if (msgBody) {
            const contactAlert = document.getElementById('adminContactAlert') || alertBox;
            msgBody.addEventListener('change', async (e) => {
                const sel = e.target.closest('.js-contact-status');
                if (!sel) return;
                try {
                    const res = await App.apiFetch('api/admin/settings.php', {
                        method: 'POST',
                        body: {
                            csrf_token: App.csrfToken,
                            action: 'update_contact_status',
                            message_id: sel.dataset.id,
                            status: sel.value,
                        },
                    });
                    App.showFormAlert(contactAlert, 'success', res.message);
                } catch (err) {
                    App.showFormAlert(contactAlert, 'danger', err.message);
                }
            });
        }
    }

    // ------------------------------------------------------------------
    // 10. Admin Location Directory Manager
    // ------------------------------------------------------------------
    function initAdminLocations() {
        const form = document.getElementById('adminLocationForm');
        const tableBody = document.getElementById('adminLocationsTableBody');
        if (!form || !tableBody) return;

        const alertBox = document.getElementById('adminLocationAlert');
        const submitBtn = document.getElementById('adminLocationSubmitBtn');
        const cancelBtn = document.getElementById('adminLocationCancelBtn');
        const heading = document.getElementById('adminLocationHeading');
        const filterForm = document.getElementById('locationFilterForm');

        const resetForm = () => {
            form.reset();
            form.action.value = 'create';
            form.location_id.value = '';
            if (heading) heading.textContent = 'Add New Location';
            submitBtn.textContent = 'Save Location';
            if (cancelBtn) cancelBtn.classList.add('is-hidden');
            App.clearFormErrors(form);
        };

        if (cancelBtn) cancelBtn.addEventListener('click', resetForm);

        async function loadLocations() {
            const q = document.getElementById('locationSearchInput')?.value.trim() || '';
            const res = await App.apiFetch('api/admin/locations.php?q=' + encodeURIComponent(q));
            const locs = res.locations || [];
            if (locs.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No matching locations found.</td></tr>';
                return;
            }
            tableBody.innerHTML = locs
                .map((l) => {
                    const nextActive = Number(l.is_active) === 1 ? 0 : 1;
                    return (
                        '<tr data-json="' + escapeHtml(JSON.stringify(l)) + '">' +
                        '<td><strong>' + escapeHtml(l.state) + '</strong><br><small class="text-muted">' + escapeHtml(l.district) + '</small></td>' +
                        '<td>' + escapeHtml(l.block) + '<br><small class="text-muted">' + escapeHtml(l.village) + '</small></td>' +
                        '<td>' + escapeHtml(l.pincode || '-') + '</td>' +
                        '<td>' + escapeHtml(l.latitude ?? '-') + ', ' + escapeHtml(l.longitude ?? '-') + '</td>' +
                        '<td>' + statusBadge(Number(l.is_active) === 1 ? 'active' : 'inactive') + '</td>' +
                        '<td><div class="table-actions">' +
                        '<button type="button" class="btn btn-outline btn-sm js-edit-loc">Edit</button>' +
                        '<button type="button" class="btn btn-outline btn-sm js-toggle-loc" data-id="' + escapeHtml(l.id) + '" data-active="' + nextActive + '">' + (nextActive ? 'Activate' : 'Disable') + '</button>' +
                        '</div></td>' +
                        '</tr>'
                    );
                })
                .join('');
        }

        if (filterForm) {
            filterForm.addEventListener('submit', (e) => {
                e.preventDefault();
                loadLocations();
            });
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                action: form.action.value,
                location_id: form.location_id.value,
                state: form.state.value.trim(),
                district: form.district.value.trim(),
                block: form.block.value.trim(),
                village: form.village.value.trim(),
                pincode: form.pincode.value.trim(),
                latitude: form.latitude.value,
                longitude: form.longitude.value,
            };

            App.setButtonLoading(submitBtn, true, 'Saving...');
            try {
                const res = await App.apiFetch('api/admin/locations.php', { method: 'POST', body: payload });
                App.showFormAlert(alertBox, 'success', res.message);
                resetForm();
                await loadLocations();
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });

        tableBody.addEventListener('click', async (e) => {
            const editBtn = e.target.closest('.js-edit-loc');
            const toggleBtn = e.target.closest('.js-toggle-loc');

            if (editBtn) {
                const l = JSON.parse(editBtn.closest('tr').dataset.json || '{}');
                form.action.value = 'update';
                form.location_id.value = l.id || '';
                form.state.value = l.state || '';
                form.district.value = l.district || '';
                form.block.value = l.block || '';
                form.village.value = l.village || '';
                form.pincode.value = l.pincode || '';
                form.latitude.value = l.latitude ?? '';
                form.longitude.value = l.longitude ?? '';
                if (heading) heading.textContent = 'Edit Location: ' + l.village;
                submitBtn.textContent = 'Update Location';
                if (cancelBtn) cancelBtn.classList.remove('is-hidden');
                form.scrollIntoView({ behavior: 'smooth' });
                return;
            }

            if (toggleBtn) {
                try {
                    const res = await App.apiFetch('api/admin/locations.php', {
                        method: 'POST',
                        body: {
                            csrf_token: App.csrfToken,
                            action: 'toggle_active',
                            location_id: toggleBtn.dataset.id,
                            is_active: Number(toggleBtn.dataset.active),
                        },
                    });
                    App.showFormAlert(alertBox, 'success', res.message);
                    await loadLocations();
                } catch (err) {
                    App.showFormAlert(alertBox, 'danger', err.message);
                }
            }
        });

        loadLocations();
    }

    document.addEventListener('DOMContentLoaded', () => {
        initAdminDashboard();
        initAdminUsers();
        initAdminCrops();
        initAdminCropStages();
        initAdminRules();
        initAdminAdvisories();
        initAdminNotifications();
        initAdminReports();
        initAdminSettings();
        initAdminLocations();
    });
})();

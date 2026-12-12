/**
 * AgriPulse — Dynamic Crop & Growth-Stage Management (Farmer Portal)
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

    function initCropsPage() {
        const form = document.getElementById('assignCropForm');
        if (!form) return;

        const cropSel = document.getElementById('assignCropId');
        const stageSel = document.getElementById('assignStageId');
        const stagePreview = document.getElementById('stageDetailPreview');
        const alertBox = document.getElementById('cropFormAlert');
        const submitBtn = document.getElementById('assignCropSubmitBtn');
        const tableBody = document.getElementById('farmCropsTableBody');
        const filterFarmSel = document.getElementById('filterFarmSelect');

        let stagesCache = {};

        async function loadStagesForCrop(cropId) {
            stageSel.innerHTML = '<option value="">Select Current Growth Stage</option>';
            stageSel.disabled = true;
            if (stagePreview) stagePreview.classList.add('is-hidden');

            if (!cropId) return;

            try {
                const res = await App.apiFetch('api/crops/index.php?mode=stages&crop_id=' + encodeURIComponent(cropId));
                stagesCache[cropId] = res.stages || [];

                res.stages.forEach((s) => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent =
                        s.stage_order + '. ' + s.stage_name + ' (Days ' + s.typical_days_start + '-' + s.typical_days_end + ')';
                    stageSel.appendChild(opt);
                });
                stageSel.disabled = res.stages.length === 0;
            } catch (err) {
                App.showFormAlert(alertBox, 'danger', err.message);
            }
        }

        if (cropSel) {
            cropSel.addEventListener('change', () => loadStagesForCrop(cropSel.value));
        }

        if (stageSel && stagePreview) {
            stageSel.addEventListener('change', () => {
                const stages = stagesCache[cropSel.value] || [];
                const found = stages.find((s) => String(s.id) === String(stageSel.value));
                if (!found) {
                    stagePreview.classList.add('is-hidden');
                    return;
                }
                stagePreview.innerHTML =
                    '<strong>' + escapeHtml(found.stage_name) + '</strong>' +
                    '<p style="margin:0.35rem 0;">' + escapeHtml(found.stage_importance) + '</p>' +
                    '<p class="text-muted" style="margin:0;"><strong>Guidance:</strong> ' + escapeHtml(found.general_guidance) + '</p>' +
                    '<div class="sensitivity-row">' +
                    '<span class="badge badge-info">Irrigation: ' + escapeHtml(found.irrigation_sensitivity) + '</span>' +
                    '<span class="badge badge-warning">Spray: ' + escapeHtml(found.spray_sensitivity) + '</span>' +
                    '<span class="badge badge-danger">Frost: ' + escapeHtml(found.frost_vulnerability) + '</span>' +
                    '</div>';
                stagePreview.classList.remove('is-hidden');
            });
        }

        async function loadStagesIntoRowDropdown(selectEl, cropId, currentStageId) {
            let stages = stagesCache[cropId];
            if (!stages) {
                const res = await App.apiFetch('api/crops/index.php?mode=stages&crop_id=' + encodeURIComponent(cropId));
                stages = res.stages || [];
                stagesCache[cropId] = stages;
            }
            selectEl.innerHTML = stages
                .map(
                    (s) =>
                        '<option value="' +
                        escapeHtml(s.id) +
                        '"' +
                        (String(s.id) === String(currentStageId) ? ' selected' : '') +
                        '>' +
                        escapeHtml(s.stage_order + '. ' + s.stage_name) +
                        '</option>'
                )
                .join('');
        }

        async function refreshFarmCrops() {
            if (!tableBody) return;
            const farmId = filterFarmSel ? filterFarmSel.value : '';
            const query = farmId ? '?farm_id=' + encodeURIComponent(farmId) : '';
            const res = await App.apiFetch('api/crops/index.php' + query);
            const list = res.farm_crops || [];

            if (list.length === 0) {
                tableBody.innerHTML =
                    '<tr><td colspan="6" class="text-center text-muted">No crops recorded yet. Use the form above to add a crop to one of your farms.</td></tr>';
                return;
            }

            tableBody.innerHTML = list
                .map((fc) => {
                    const statusBadge =
                        fc.status === 'active'
                            ? 'badge-green'
                            : fc.status === 'harvested'
                            ? 'badge-info'
                            : 'badge-neutral';

                    return (
                        '<tr>' +
                        '<td><strong>' + escapeHtml(fc.farm_name) + '</strong><br><small class="text-muted">' +
                        escapeHtml(fc.planted_area_hectares || fc.farm_area_hectares) + ' ha</small></td>' +
                        '<td><strong>' + escapeHtml(fc.crop_name) + '</strong><br><small class="text-muted">' +
                        escapeHtml(fc.growing_season) + '</small></td>' +
                        '<td>' + escapeHtml(fc.sowing_date) + '<br><small class="text-muted">' +
                        (fc.days_after_sowing != null ? escapeHtml(fc.days_after_sowing) + ' DAS' : '') + '</small></td>' +
                        '<td>' +
                        '<select class="form-control js-stage-select" data-fc-id="' + escapeHtml(fc.id) + '" data-crop-id="' + escapeHtml(fc.crop_id) + '" data-current-stage="' + escapeHtml(fc.current_stage_id || '') + '" style="min-width:200px;">' +
                        '<option value="' + escapeHtml(fc.current_stage_id || '') + '">' + escapeHtml(fc.stage_name || 'Loading stages...') + '</option>' +
                        '</select>' +
                        (fc.stage_importance ? '<small class="text-muted" style="display:block;margin-top:0.25rem;">' + escapeHtml(fc.stage_importance) + '</small>' : '') +
                        '</td>' +
                        '<td><span class="badge ' + statusBadge + '">' + escapeHtml(fc.status) + '</span></td>' +
                        '<td><div class="table-actions">' +
                        (fc.status === 'active'
                            ? '<button type="button" class="btn btn-outline btn-sm js-harvest-crop" data-id="' + escapeHtml(fc.id) + '">Mark Harvested</button>'
                            : '') +
                        '<button type="button" class="btn btn-sm btn-danger-outline js-delete-crop" data-id="' + escapeHtml(fc.id) + '" data-name="' + escapeHtml(fc.crop_name) + '">Delete</button>' +
                        '</div></td>' +
                        '</tr>'
                    );
                })
                .join('');

            // Hydrate stage options for all rows
            const selects = tableBody.querySelectorAll('.js-stage-select');
            for (const sel of selects) {
                await loadStagesIntoRowDropdown(sel, sel.dataset.cropId, sel.dataset.currentStage);
            }
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const payload = {
                csrf_token: form.csrf_token.value,
                action: 'assign',
                farm_id: form.farm_id.value,
                crop_id: form.crop_id.value,
                current_stage_id: form.current_stage_id.value,
                sowing_date: form.sowing_date.value,
                expected_harvest_date: form.expected_harvest_date.value,
                planted_area_hectares: form.planted_area_hectares.value,
                notes: form.notes.value.trim(),
            };

            App.setButtonLoading(submitBtn, true, 'Adding Crop...');
            try {
                const res = await App.apiFetch('api/crops/index.php', {
                    method: 'POST',
                    body: payload,
                });
                form.reset();
                stageSel.innerHTML = '<option value="">Select Crop First</option>';
                stageSel.disabled = true;
                if (stagePreview) stagePreview.classList.add('is-hidden');
                App.showFormAlert(alertBox, 'success', res.message);
                await refreshFarmCrops();
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });

        if (filterFarmSel) {
            filterFarmSel.addEventListener('change', refreshFarmCrops);
        }

        if (tableBody) {
            tableBody.addEventListener('change', async (event) => {
                const sel = event.target.closest('.js-stage-select');
                if (!sel) return;
                try {
                    const res = await App.apiFetch('api/crops/index.php', {
                        method: 'POST',
                        body: {
                            csrf_token: App.csrfToken,
                            action: 'update_stage',
                            farm_crop_id: sel.dataset.fcId,
                            current_stage_id: sel.value,
                        },
                    });
                    App.showFormAlert(alertBox, 'success', res.message);
                    await refreshFarmCrops();
                } catch (err) {
                    App.showFormAlert(alertBox, 'danger', err.message);
                }
            });

            tableBody.addEventListener('click', async (event) => {
                const harvestBtn = event.target.closest('.js-harvest-crop');
                const deleteBtn = event.target.closest('.js-delete-crop');

                if (harvestBtn) {
                    if (!window.confirm('Mark this crop cycle as harvested?')) return;
                    try {
                        const res = await App.apiFetch('api/crops/index.php', {
                            method: 'POST',
                            body: {
                                csrf_token: App.csrfToken,
                                action: 'update_status',
                                farm_crop_id: harvestBtn.dataset.id,
                                status: 'harvested',
                            },
                        });
                        App.showFormAlert(alertBox, 'success', res.message);
                        await refreshFarmCrops();
                    } catch (err) {
                        App.showFormAlert(alertBox, 'danger', err.message);
                    }
                    return;
                }

                if (deleteBtn) {
                    if (!window.confirm('Delete crop record "' + (deleteBtn.dataset.name || 'crop') + '"?')) return;
                    try {
                        const res = await App.apiFetch('api/crops/index.php', {
                            method: 'POST',
                            body: {
                                csrf_token: App.csrfToken,
                                action: 'delete',
                                farm_crop_id: deleteBtn.dataset.id,
                            },
                        });
                        App.showFormAlert(alertBox, 'success', res.message);
                        await refreshFarmCrops();
                    } catch (err) {
                        App.showFormAlert(alertBox, 'danger', err.message);
                    }
                }
            });
        }

        refreshFarmCrops();
    }

    document.addEventListener('DOMContentLoaded', initCropsPage);
})();

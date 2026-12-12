/**
 * AgriPulse — Portal Shell, Farmer Dashboard, Profile & Farms Management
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

    function initSidebar() {
        const toggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('portalSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!toggle || !sidebar) return;

        const close = () => {
            sidebar.classList.remove('open');
            if (backdrop) backdrop.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('open', isOpen);
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        if (backdrop) {
            backdrop.addEventListener('click', close);
        }
    }

    // ------------------------------------------------------------------
    // Farmer Dashboard Farm Switcher
    // ------------------------------------------------------------------
    function initFarmerDashboard() {
        const farmSwitcher = document.getElementById('dashboardFarmSelect');
        if (!farmSwitcher) return;

        const cropsBody = document.getElementById('dashboardCropsBody');
        const farmMetaBox = document.getElementById('dashboardFarmMeta');
        const weatherBox = document.getElementById('dashboardWeatherBox');
        const advisoriesBox = document.getElementById('dashboardAdvisoriesBox');
        const notificationsBox = document.getElementById('dashboardNotificationsBox');
        const evalBtn = document.getElementById('dashEvaluateAdvBtn');
        const evalAlert = document.getElementById('dashAdvisoryAlert');

        function advisoryUrlForType(type) {
            if (type === 'spray') return App.url('farmer/spray-advisory.php');
            if (type === 'irrigation') return App.url('farmer/irrigation.php');
            if (type === 'frost') return App.url('farmer/frost-protection.php');
            return App.url('farmer/advisories.php');
        }

        function renderDashboardAdvisories(list) {
            if (!advisoriesBox) return;
            if (!list || list.length === 0) {
                advisoriesBox.innerHTML =
                    '<p class="text-muted" style="margin:0;">No advisories generated for this farm yet. <a href="' +
                    escapeHtml(App.url('farmer/advisories.php')) +
                    '">Run rule evaluation</a> to generate crop-specific advisories.</p>';
                return;
            }
            advisoriesBox.innerHTML = list
                .slice(0, 4)
                .map(
                    (a) =>
                        '<a href="' +
                        escapeHtml(advisoryUrlForType(a.advisory_type)) +
                        '" class="alert alert-info dashboard-item-link" style="margin-bottom:0.65rem;">' +
                        '<strong>' +
                        escapeHtml(a.title) +
                        '</strong><div>' +
                        escapeHtml(a.summary) +
                        '</div><small style="color:var(--color-accent);font-weight:600;">Open ' +
                        escapeHtml(String(a.advisory_type || 'general').replace(/_/g, ' ')) +
                        ' advisory &rarr;</small></a>'
                )
                .join('');
        }

        if (evalBtn) {
            evalBtn.addEventListener('click', async () => {
                if (!farmSwitcher.value) return;
                if (evalAlert) evalAlert.classList.add('is-hidden');
                App.setButtonLoading(evalBtn, true, 'Checking...');
                try {
                    const res = await App.apiFetch('api/advisories/index.php', {
                        method: 'POST',
                        body: {
                            csrf_token: App.csrfToken,
                            farm_id: farmSwitcher.value,
                            refresh_weather: false,
                        },
                    });
                    renderDashboardAdvisories(res.advisories || []);
                    if (evalAlert) App.showFormAlert(evalAlert, 'success', res.message || 'Advisories updated.');
                } catch (err) {
                    if (evalAlert) App.showFormAlert(evalAlert, 'danger', err.message);
                } finally {
                    App.setButtonLoading(evalBtn, false);
                }
            });
        }

        farmSwitcher.addEventListener('change', async () => {
            const farmId = farmSwitcher.value;
            try {
                const data = await App.apiFetch('api/farmer/dashboard.php?farm_id=' + encodeURIComponent(farmId));
                const farm = data.selected_farm;

                if (farmMetaBox && farm) {
                    const locParts = [farm.village, farm.block, farm.district, farm.state].filter(Boolean);
                    farmMetaBox.innerHTML =
                        '<strong>' + escapeHtml(farm.farm_name) + '</strong>' +
                        '<div class="text-muted" style="font-size:0.85rem;">' +
                        escapeHtml(locParts.join(', ') || 'Coordinates saved') +
                        ' &middot; ' + escapeHtml(farm.area_hectares) + ' ha &middot; ' +
                        escapeHtml(farm.irrigation_source) +
                        '</div>' +
                        '<div class="text-muted" style="font-size:0.8rem;margin-top:0.25rem;">GPS: ' +
                        escapeHtml(farm.latitude) + ', ' + escapeHtml(farm.longitude) +
                        '</div>';
                }

                if (cropsBody) {
                    if (!data.active_crops || data.active_crops.length === 0) {
                        cropsBody.innerHTML =
                            '<tr><td colspan="5" class="text-muted text-center">No active crops on this farm yet. <a href="' +
                            escapeHtml(App.url('farmer/crops.php')) +
                            '">Add a crop</a>.</td></tr>';
                    } else {
                        cropsBody.innerHTML = data.active_crops
                            .map((c) => {
                                const das = c.days_after_sowing != null ? c.days_after_sowing + ' days' : '-';
                                return (
                                    '<tr>' +
                                    '<td><strong>' + escapeHtml(c.crop_name) + '</strong><br><small class="text-muted">' + escapeHtml(c.growing_season) + '</small></td>' +
                                    '<td>' + escapeHtml(c.sowing_date) + '<br><small class="text-muted">' + escapeHtml(das) + '</small></td>' +
                                    '<td>' + escapeHtml(c.stage_name || 'Not set') + '</td>' +
                                    '<td><span class="badge badge-info">Irrigation: ' + escapeHtml(c.irrigation_sensitivity || 'n/a') + '</span> ' +
                                    '<span class="badge badge-warning">Spray: ' + escapeHtml(c.spray_sensitivity || 'n/a') + '</span></td>' +
                                    '<td><a class="btn btn-outline btn-sm" href="' + escapeHtml(App.url('farmer/crops.php')) + '">Manage</a></td>' +
                                    '</tr>'
                                );
                            })
                            .join('');
                    }
                }

                if (weatherBox && !document.getElementById('weatherTempChart')) {
                    if (data.latest_weather) {
                        const w = data.latest_weather;
                        weatherBox.innerHTML =
                            '<a href="' + escapeHtml(App.url('farmer/weather.php')) + '" class="dashboard-weather-link">' +
                            '<div class="kpi-value">' + escapeHtml(w.temperature_c) + ' &deg;C</div>' +
                            '<div class="kpi-sub">' + escapeHtml(w.weather_condition || 'Observed') +
                            ' &middot; Humidity ' + escapeHtml(w.relative_humidity) + '%' +
                            ' &middot; Wind ' + escapeHtml(w.wind_speed_kmh) + ' km/h</div>' +
                            '<div class="text-muted" style="font-size:0.78rem;margin-top:0.35rem;">Updated: ' + escapeHtml(w.fetched_at) + ' &middot; <span style="color:var(--color-accent);font-weight:600;">View full forecast &rarr;</span></div></a>';
                    } else {
                        weatherBox.innerHTML =
                            '<a href="' + escapeHtml(App.url('farmer/weather.php')) + '" class="dashboard-weather-link">' +
                            '<p class="text-muted" style="margin:0;">Click to load live weather for this farm.</p></a>';
                    }
                }

                renderDashboardAdvisories(data.recent_advisories || []);

                if (notificationsBox && data.recent_notifications) {
                    if (data.recent_notifications.length === 0) {
                        notificationsBox.innerHTML =
                            '<p class="text-muted" style="margin:0;">No weather warnings, crop advisories, or announcements yet. <a href="' +
                            escapeHtml(App.url('farmer/notifications.php')) +
                            '">Open notification inbox</a>.</p>';
                    } else {
                        notificationsBox.innerHTML = data.recent_notifications
                            .map(
                                (n) =>
                                    '<a href="' +
                                    escapeHtml(App.url('farmer/notifications.php')) +
                                    '" class="alert ' +
                                    (Number(n.is_read) === 0 ? 'alert-warning' : 'alert-info') +
                                    ' dashboard-item-link" style="margin-bottom:0.65rem;"><strong>' +
                                    escapeHtml(n.title) +
                                    '</strong><div style="font-size:0.86rem;">' +
                                    escapeHtml(n.message) +
                                    '</div><small class="text-muted">' +
                                    escapeHtml(String(n.notification_type || '').replace(/_/g, ' ')) +
                                    ' &middot; ' +
                                    escapeHtml(n.created_at) +
                                    ' &middot; <span style="color:var(--color-accent);font-weight:600;">View &rarr;</span></small></a>'
                            )
                            .join('');
                    }
                }
            } catch (err) {
                console.error(err);
            }
        });
    }

    // ------------------------------------------------------------------
    // Farmer Profile & Password Forms
    // ------------------------------------------------------------------
    function initProfileForms() {
        const profileForm = document.getElementById('farmerProfileForm');
        if (profileForm) {
            const alertBox = document.getElementById('profileAlert');
            const submitBtn = document.getElementById('profileSubmitBtn');

            profileForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                App.clearFormErrors(profileForm);
                if (alertBox) alertBox.classList.add('is-hidden');

                const payload = {
                    csrf_token: profileForm.csrf_token.value,
                    action: 'update_profile',
                    full_name: profileForm.full_name.value.trim(),
                    phone: profileForm.phone.value.trim(),
                    preferred_lang: profileForm.preferred_lang.value,
                    location_id: profileForm.location_id ? profileForm.location_id.value : '',
                    address_line: profileForm.address_line.value.trim(),
                    experience_years: profileForm.experience_years.value,
                    farming_type: profileForm.farming_type.value,
                    sms_opt_in: profileForm.sms_opt_in.checked ? 1 : 0,
                };

                App.setButtonLoading(submitBtn, true, 'Saving...');
                try {
                    const res = await App.apiFetch('api/farmer/profile.php', {
                        method: 'POST',
                        body: payload,
                    });
                    App.showFormAlert(alertBox, 'success', res.message);
                } catch (err) {
                    App.applyFieldErrors(profileForm, err.errors);
                    App.showFormAlert(alertBox, 'danger', err.message);
                } finally {
                    App.setButtonLoading(submitBtn, false);
                }
            });
        }

        const passwordForm = document.getElementById('changePasswordForm');
        if (passwordForm) {
            const pwAlert = document.getElementById('passwordAlert');
            const pwBtn = document.getElementById('passwordSubmitBtn');

            passwordForm.addEventListener('submit', async (event) => {
                event.preventDefault();
                App.clearFormErrors(passwordForm);
                if (pwAlert) pwAlert.classList.add('is-hidden');

                const payload = {
                    csrf_token: passwordForm.csrf_token.value,
                    action: 'change_password',
                    current_password: passwordForm.current_password.value,
                    new_password: passwordForm.new_password.value,
                    confirm_password: passwordForm.confirm_password.value,
                };

                if (payload.new_password.length < 8) {
                    App.applyFieldErrors(passwordForm, { new_password: 'Minimum 8 characters required.' });
                    return;
                }
                if (payload.new_password !== payload.confirm_password) {
                    App.applyFieldErrors(passwordForm, { confirm_password: 'Passwords do not match.' });
                    return;
                }

                App.setButtonLoading(pwBtn, true, 'Updating...');
                try {
                    const res = await App.apiFetch('api/farmer/profile.php', {
                        method: 'POST',
                        body: payload,
                    });
                    passwordForm.reset();
                    App.showFormAlert(pwAlert, 'success', res.message);
                } catch (err) {
                    App.applyFieldErrors(passwordForm, err.errors);
                    App.showFormAlert(pwAlert, 'danger', err.message);
                } finally {
                    App.setButtonLoading(pwBtn, false);
                }
            });
        }
    }

    // ------------------------------------------------------------------
    // Farmer Farms Management
    // ------------------------------------------------------------------
    function initFarmsPage() {
        const form = document.getElementById('farmForm');
        if (!form) return;

        const alertBox = document.getElementById('farmFormAlert');
        const submitBtn = document.getElementById('farmSubmitBtn');
        const cancelEditBtn = document.getElementById('farmCancelEditBtn');
        const formHeading = document.getElementById('farmFormHeading');
        const villageSel = document.getElementById('locVillage');
        const latInput = document.getElementById('farmLat');
        const lngInput = document.getElementById('farmLng');
        const gpsBtn = document.getElementById('useGpsBtn');
        const tableBody = document.getElementById('farmsTableBody');

        // Auto-populate village coordinates when village changes (if user hasn't typed custom ones or wants quick fill)
        let villageCoordsMap = {};
        const blockSel = document.getElementById('locBlock');
        if (blockSel && villageSel) {
            blockSel.addEventListener('change', async () => {
                villageCoordsMap = {};
                const stateSel = document.getElementById('locState');
                const districtSel = document.getElementById('locDistrict');
                if (!stateSel || !districtSel || !blockSel.value) return;
                try {
                    const res = await App.apiFetch(
                        'api/auth/locations.php?level=villages&state=' +
                            encodeURIComponent(stateSel.value) +
                            '&district=' +
                            encodeURIComponent(districtSel.value) +
                            '&block=' +
                            encodeURIComponent(blockSel.value)
                    );
                    res.items.forEach((v) => {
                        villageCoordsMap[String(v.id)] = { lat: v.latitude, lng: v.longitude };
                    });
                } catch (_) {}
            });

            villageSel.addEventListener('change', () => {
                const coords = villageCoordsMap[villageSel.value];
                if (coords && coords.lat && coords.lng) {
                    latInput.value = coords.lat;
                    lngInput.value = coords.lng;
                }
            });
        }

        if (gpsBtn && navigator.geolocation) {
            gpsBtn.addEventListener('click', () => {
                App.setButtonLoading(gpsBtn, true, 'Locating...');
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        latInput.value = pos.coords.latitude.toFixed(6);
                        lngInput.value = pos.coords.longitude.toFixed(6);
                        App.setButtonLoading(gpsBtn, false);
                    },
                    () => {
                        App.showFormAlert(alertBox, 'warning', 'Could not read device GPS. Please enter coordinates or select a village.');
                        App.setButtonLoading(gpsBtn, false);
                    },
                    { enableHighAccuracy: true, timeout: 8000 }
                );
            });
        }

        const resetFormToCreate = () => {
            form.reset();
            form.action.value = 'create';
            form.farm_id.value = '';
            delete form.dataset.existingLocationId;
            if (formHeading) formHeading.textContent = 'Add New Farm';
            submitBtn.textContent = 'Save Farm';
            if (cancelEditBtn) cancelEditBtn.classList.add('is-hidden');
            App.clearFormErrors(form);
        };

        if (cancelEditBtn) {
            cancelEditBtn.addEventListener('click', resetFormToCreate);
        }

        async function refreshFarmsTable() {
            if (!tableBody) return;
            const res = await App.apiFetch('api/farms/index.php');
            if (!res.farms || res.farms.length === 0) {
                tableBody.innerHTML =
                    '<tr><td colspan="6" class="text-center text-muted">No farms saved yet. Add your first farm using the form.</td></tr>';
                return;
            }

            tableBody.innerHTML = res.farms
                .map((f) => {
                    const loc = [f.village, f.block, f.district, f.state].filter(Boolean).join(', ');
                    const primaryBadge = Number(f.is_primary) === 1 ? ' <span class="badge badge-green">Primary</span>' : '';
                    return (
                        '<tr data-farm-json="' + escapeHtml(JSON.stringify(f)) + '">' +
                        '<td><strong>' + escapeHtml(f.farm_name) + '</strong>' + primaryBadge + '</td>' +
                        '<td>' + escapeHtml(loc || 'Custom GPS') + '</td>' +
                        '<td>' + escapeHtml(f.latitude) + ', ' + escapeHtml(f.longitude) + '</td>' +
                        '<td>' + escapeHtml(f.area_hectares) + ' ha<br><small class="text-muted">' + escapeHtml(f.soil_type || 'Soil n/a') + '</small></td>' +
                        '<td>' + escapeHtml(f.irrigation_source) + '<br><small class="text-muted">' + escapeHtml(f.active_crops_count) + ' active crops</small></td>' +
                        '<td><div class="table-actions">' +
                        '<button type="button" class="btn btn-outline btn-sm js-edit-farm" data-id="' + escapeHtml(f.id) + '">Edit</button>' +
                        (Number(f.is_primary) !== 1
                            ? '<button type="button" class="btn btn-outline btn-sm js-primary-farm" data-id="' + escapeHtml(f.id) + '">Set Primary</button>'
                            : '') +
                        '<button type="button" class="btn btn-sm btn-danger-outline js-delete-farm" data-id="' + escapeHtml(f.id) + '" data-name="' + escapeHtml(f.farm_name) + '">Remove</button>' +
                        '</div></td>' +
                        '</tr>'
                    );
                })
                .join('');
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            App.clearFormErrors(form);
            if (alertBox) alertBox.classList.add('is-hidden');

            const selectedLocationId =
                form.location_id && form.location_id.value
                    ? form.location_id.value
                    : form.action.value === 'update' && !document.getElementById('locState')?.value
                    ? form.dataset.existingLocationId || ''
                    : '';

            const payload = {
                csrf_token: form.csrf_token.value,
                action: form.action.value,
                farm_id: form.farm_id.value,
                farm_name: form.farm_name.value.trim(),
                location_id: selectedLocationId,
                latitude: form.latitude.value.trim(),
                longitude: form.longitude.value.trim(),
                area_hectares: form.area_hectares.value.trim(),
                soil_type: form.soil_type.value.trim(),
                irrigation_source: form.irrigation_source.value,
                is_primary: form.is_primary.checked ? 1 : 0,
            };

            App.setButtonLoading(submitBtn, true, 'Saving...');
            try {
                const res = await App.apiFetch('api/farms/index.php', {
                    method: 'POST',
                    body: payload,
                });
                App.showFormAlert(alertBox, 'success', res.message);
                resetFormToCreate();
                await refreshFarmsTable();
            } catch (err) {
                App.applyFieldErrors(form, err.errors);
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(submitBtn, false);
            }
        });

        if (tableBody) {
            tableBody.addEventListener('click', async (event) => {
                const editBtn = event.target.closest('.js-edit-farm');
                const primaryBtn = event.target.closest('.js-primary-farm');
                const deleteBtn = event.target.closest('.js-delete-farm');

                if (editBtn) {
                    const row = editBtn.closest('tr');
                    const f = JSON.parse(row.dataset.farmJson || '{}');
                    form.action.value = 'update';
                    form.farm_id.value = f.id || '';
                    form.dataset.existingLocationId = f.location_id || '';
                    form.farm_name.value = f.farm_name || '';
                    form.latitude.value = f.latitude || '';
                    form.longitude.value = f.longitude || '';
                    form.area_hectares.value = f.area_hectares || '';
                    form.soil_type.value = f.soil_type || '';
                    form.irrigation_source.value = f.irrigation_source || 'rainfed';
                    form.is_primary.checked = Number(f.is_primary) === 1;
                    if (formHeading) formHeading.textContent = 'Edit Farm: ' + (f.farm_name || '');
                    submitBtn.textContent = 'Update Farm';
                    if (cancelEditBtn) cancelEditBtn.classList.remove('is-hidden');
                    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }

                if (primaryBtn) {
                    try {
                        const res = await App.apiFetch('api/farms/index.php', {
                            method: 'POST',
                            body: {
                                csrf_token: App.csrfToken,
                                action: 'set_primary',
                                farm_id: primaryBtn.dataset.id,
                            },
                        });
                        App.showFormAlert(alertBox, 'success', res.message);
                        await refreshFarmsTable();
                    } catch (err) {
                        App.showFormAlert(alertBox, 'danger', err.message);
                    }
                    return;
                }

                if (deleteBtn) {
                    const farmName = deleteBtn.dataset.name || 'this farm';
                    if (!window.confirm('Remove "' + farmName + '" from your active farms?')) {
                        return;
                    }
                    try {
                        const res = await App.apiFetch('api/farms/index.php', {
                            method: 'POST',
                            body: {
                                csrf_token: App.csrfToken,
                                action: 'delete',
                                farm_id: deleteBtn.dataset.id,
                            },
                        });
                        App.showFormAlert(alertBox, 'success', res.message);
                        await refreshFarmsTable();
                    } catch (err) {
                        App.showFormAlert(alertBox, 'danger', err.message);
                    }
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSidebar();
        initFarmerDashboard();
        initProfileForms();
        initFarmsPage();
    });
})();

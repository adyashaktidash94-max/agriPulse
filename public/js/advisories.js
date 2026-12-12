/**
 * AgriPulse — Farmer Advisories, Spray, Irrigation, Frost & History Views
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

    function badgeForSuitability(suitability, severity) {
        if (suitability === 'unsuitable' || severity === 'critical') return 'badge-danger';
        if (suitability === 'caution' || suitability === 'alert' || severity === 'high') return 'badge-warning';
        if (suitability === 'suitable') return 'badge-green';
        return 'badge-info';
    }

    function renderAdvisoryCards(container, advisories, emptyMessage) {
        if (!container) return;
        if (!advisories || advisories.length === 0) {
            container.innerHTML =
                '<div class="card empty-state"><p>' + escapeHtml(emptyMessage || 'No active advisories for this module right now.') + '</p></div>';
            return;
        }

        container.innerHTML = advisories
            .map((a) => {
                const badgeCls = badgeForSuitability(a.suitability_status, a.severity);
                const contextParts = [a.crop_name, a.stage_name].filter(Boolean);
                const contextLabel = contextParts.length ? contextParts.join(' · ') : 'Farm-wide';
                return (
                    '<article class="card" style="margin-bottom:1rem;">' +
                    '<div class="card-header-flex">' +
                    '<div>' +
                    '<h3>' + escapeHtml(a.title) + '</h3>' +
                    '<small class="text-muted">' + escapeHtml(contextLabel) + ' · Type: ' + escapeHtml(a.advisory_type) + '</small>' +
                    '</div>' +
                    '<div class="table-actions">' +
                    '<span class="badge ' + badgeCls + '">' + escapeHtml(a.suitability_status || a.severity) + '</span>' +
                    '<span class="badge badge-neutral">Severity: ' + escapeHtml(a.severity) + '</span>' +
                    '</div>' +
                    '</div>' +
                    '<p style="font-weight:600;margin-bottom:0.5rem;">' + escapeHtml(a.summary) + '</p>' +
                    '<p class="text-muted" style="font-size:0.9rem;margin-bottom:0.75rem;"><strong>Why:</strong> ' + escapeHtml(a.explanation) + '</p>' +
                    '<div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;font-size:0.8rem;" class="text-muted">' +
                    '<span><strong>Source:</strong> ' + escapeHtml(a.source_name) + '</span>' +
                    '<span><strong>Valid:</strong> ' + escapeHtml(a.valid_from) + ' to ' + escapeHtml(a.valid_until) + '</span>' +
                    '</div>' +
                    '</article>'
                );
            })
            .join('');
    }

    function renderHourlySprayWindows(hourly) {
        const tbody = document.getElementById('sprayHourlyWindowBody');
        if (!tbody) return;
        if (!hourly || hourly.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Hourly spray window forecast unavailable.</td></tr>';
            return;
        }

        tbody.innerHTML = hourly
            .slice(0, 18)
            .map((h) => {
                const gust = h.wind_gusts_kmh != null ? Number(h.wind_gusts_kmh) : 0;
                const rainProb = h.rain_probability != null ? Number(h.rain_probability) : 0;
                const temp = h.temp_c != null ? Number(h.temp_c) : 0;

                let status = 'Suitable';
                let cls = 'badge-green';
                let note = 'Calm wind & low rain probability';

                if (gust > 15 || rainProb >= 50) {
                    status = 'Unsuitable';
                    cls = 'badge-danger';
                    note = gust > 15 ? 'High wind gusts (>15 km/h)' : 'High rainfall probability (>=50%)';
                } else if (temp > 35 || rainProb >= 30 || gust > 12) {
                    status = 'Caution';
                    cls = 'badge-warning';
                    note = temp > 35 ? 'High evaporation temp (>35°C)' : 'Borderline wind/rain conditions';
                }

                return (
                    '<tr>' +
                    '<td>' + escapeHtml(h.forecast_time) + '</td>' +
                    '<td>' + escapeHtml(h.temp_c ?? '-') + ' &deg;C</td>' +
                    '<td>' + escapeHtml(h.wind_speed_kmh ?? '-') + ' / ' + escapeHtml(h.wind_gusts_kmh ?? '-') + ' km/h</td>' +
                    '<td>' + escapeHtml(h.rain_probability ?? '-') + '% (' + escapeHtml(h.precipitation_mm ?? '0') + ' mm)</td>' +
                    '<td><span class="badge ' + cls + '">' + escapeHtml(status) + '</span></td>' +
                    '<td>' + escapeHtml(note) + '</td>' +
                    '</tr>'
                );
            })
            .join('');
    }

    function renderDailyFrostOutlook(daily) {
        const tbody = document.getElementById('frostDailyBody');
        if (!tbody) return;
        if (!daily || daily.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">7-day minimum temperature forecast unavailable.</td></tr>';
            return;
        }

        tbody.innerHTML = daily
            .map((d) => {
                const tMin = d.temp_min_c != null ? Number(d.temp_min_c) : null;
                let badge = '<span class="badge badge-green">Low Risk</span>';
                if (tMin !== null && tMin <= 4) {
                    badge = '<span class="badge badge-danger">Critical Frost Risk</span>';
                } else if (tMin !== null && tMin <= 7) {
                    badge = '<span class="badge badge-warning">Cold Watch</span>';
                }
                return (
                    '<tr>' +
                    '<td><strong>' + escapeHtml(String(d.forecast_time).split(' ')[0]) + '</strong></td>' +
                    '<td>' + escapeHtml(d.temp_min_c ?? '-') + ' &deg;C</td>' +
                    '<td>' + escapeHtml(d.weather_condition || '-') + '</td>' +
                    '<td>' + badge + '</td>' +
                    '</tr>'
                );
            })
            .join('');
    }

    function updateMetricWidgets(metrics, weather) {
        const setTxt = (id, text) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };
        if (!metrics) return;
        setTxt('advWindVal', (metrics.wind_speed_kmh ?? '-') + ' km/h');
        setTxt('advGustVal', (metrics.wind_gusts_kmh ?? '-') + ' km/h');
        setTxt('advRainProbVal', (metrics.rain_probability ?? '-') + '%');
        setTxt('advRain24Val', (metrics.forecast_rain_24h_mm ?? '0') + ' mm');
        setTxt('advEt0Val', (metrics.et0_mm ?? '-') + ' mm/day');
        setTxt('advMinTempVal', (metrics.forecast_temp_min_c ?? '-') + ' °C');
        if (weather && weather.fetched_at) {
            setTxt('advWeatherTime', 'Weather updated: ' + weather.fetched_at + (weather.is_stale ? ' (Stale Cache)' : ''));
        }
    }

    function initAdvisoryPage() {
        const container = document.getElementById('advisoriesListContainer');
        if (!container) return;

        const farmSel = document.getElementById('advisoryFarmSelect');
        const typeSel = document.getElementById('advisoryTypeFilter');
        const evaluateBtn = document.getElementById('evaluateAdvisoriesBtn');
        const alertBox = document.getElementById('advisoryStatusAlert');
        const pageType = container.dataset.advisoryType || '';

        async function loadAdvisories(forceEvaluate) {
            const farmId = farmSel ? farmSel.value : '';
            if (!farmId) return;

            const chosenType = pageType || (typeSel ? typeSel.value : '');
            if (alertBox) alertBox.classList.add('is-hidden');

            try {
                let data;
                if (forceEvaluate) {
                    App.setButtonLoading(evaluateBtn, true, 'Evaluating...');
                    data = await App.apiFetch('api/advisories/index.php', {
                        method: 'POST',
                        body: {
                            csrf_token: App.csrfToken,
                            farm_id: farmId,
                            refresh_weather: true,
                        },
                    });
                    App.showFormAlert(alertBox, 'success', data.message);
                } else {
                    const url =
                        'api/advisories/index.php?farm_id=' +
                        encodeURIComponent(farmId) +
                        (chosenType ? '&advisory_type=' + encodeURIComponent(chosenType) : '');
                    data = await App.apiFetch(url);
                }

                let list = data.advisories || [];
                if (chosenType) {
                    list = list.filter((a) => a.advisory_type === chosenType);
                }

                if (data.weather && data.weather.is_stale && alertBox && alertBox.classList.contains('is-hidden')) {
                    App.showFormAlert(alertBox, 'warning', data.weather.warning || 'Evaluated using stale weather cache.');
                }

                updateMetricWidgets(data.metrics, data.weather);
                renderAdvisoryCards(container, list);
                renderHourlySprayWindows(data.weather ? data.weather.hourly : []);
                renderDailyFrostOutlook(data.weather ? data.weather.daily : []);
            } catch (err) {
                App.showFormAlert(alertBox, 'danger', err.message);
            } finally {
                App.setButtonLoading(evaluateBtn, false);
            }
        }

        if (farmSel) farmSel.addEventListener('change', () => loadAdvisories(false));
        if (typeSel) typeSel.addEventListener('change', () => loadAdvisories(false));
        if (evaluateBtn) evaluateBtn.addEventListener('click', () => loadAdvisories(true));

        loadAdvisories(false);
    }

    function initAdvisoryHistory() {
        const tbody = document.getElementById('advisoryHistoryBody');
        if (!tbody) return;

        const farmSel = document.getElementById('historyFarmSelect');
        const typeSel = document.getElementById('historyTypeSelect');

        async function loadHistory() {
            const url =
                'api/advisories/index.php?mode=history&farm_id=' +
                encodeURIComponent(farmSel?.value || '') +
                '&advisory_type=' +
                encodeURIComponent(typeSel?.value || '');
            const res = await App.apiFetch(url);
            const rows = res.history || [];

            if (rows.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No advisory logs recorded yet.</td></tr>';
                return;
            }

            tbody.innerHTML = rows
                .map((r) => {
                    let snapText = '-';
                    try {
                        const snap = typeof r.weather_snapshot === 'string' ? JSON.parse(r.weather_snapshot) : r.weather_snapshot;
                        if (snap) {
                            snapText =
                                'Temp: ' +
                                (snap.temperature_c ?? '-') +
                                '°C, Gusts: ' +
                                (snap.wind_gusts_kmh ?? '-') +
                                ' km/h, Rain%: ' +
                                (snap.rain_probability ?? '-') +
                                '%';
                        }
                    } catch (_) {}
                    return (
                        '<tr>' +
                        '<td>' + escapeHtml(r.generated_at) + '</td>' +
                        '<td><strong>' + escapeHtml(r.farm_name || '-') + '</strong><br><small class="text-muted">' + escapeHtml(r.crop_name || 'General') + '</small></td>' +
                        '<td><span class="badge badge-info">' + escapeHtml(r.advisory_type) + '</span></td>' +
                        '<td><strong>' + escapeHtml(r.title) + '</strong><br><small class="text-muted">' + escapeHtml(r.summary) + '</small></td>' +
                        '<td><small>' + escapeHtml(snapText) + '</small></td>' +
                        '<td>' + escapeHtml(r.source_name) + '</td>' +
                        '</tr>'
                    );
                })
                .join('');
        }

        if (farmSel) farmSel.addEventListener('change', loadHistory);
        if (typeSel) typeSel.addEventListener('change', loadHistory);
        loadHistory();
    }

    document.addEventListener('DOMContentLoaded', () => {
        initAdvisoryPage();
        initAdvisoryHistory();
    });
})();

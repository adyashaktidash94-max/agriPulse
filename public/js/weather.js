/**
 * AgriPulse — Asynchronous Weather Loading & Chart.js Visualizations
 */

(function () {
    'use strict';

    const App = window.AgriPulse;
    if (!App) return;

    const chartInstances = {};

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function destroyChart(id) {
        if (chartInstances[id]) {
            chartInstances[id].destroy();
            delete chartInstances[id];
        }
    }

    function formatHourLabel(dtStr) {
        if (!dtStr) return '';
        const parts = String(dtStr).split(' ');
        return parts[1] ? parts[1].slice(0, 5) : dtStr;
    }

    function formatDayLabel(dtStr) {
        if (!dtStr) return '';
        return String(dtStr).split(' ')[0];
    }

    function renderCharts(hourly) {
        if (typeof window.Chart === 'undefined' || !Array.isArray(hourly) || hourly.length === 0) {
            return;
        }

        const slice = hourly.slice(0, 24);
        const labels = slice.map((h) => formatHourLabel(h.forecast_time));

        // 1. Temperature Chart
        const tempCanvas = document.getElementById('weatherTempChart');
        if (tempCanvas) {
            destroyChart('temp');
            chartInstances.temp = new window.Chart(tempCanvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Temperature (°C)',
                            data: slice.map((h) => (h.temp_c != null ? Number(h.temp_c) : null)),
                            borderColor: '#1B4332',
                            backgroundColor: 'rgba(45, 106, 79, 0.12)',
                            fill: true,
                            tension: 0.3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { title: { display: true, text: '°C' } } },
                },
            });
        }

        // 2. Rainfall & Rain Probability Bar Chart
        const rainCanvas = document.getElementById('weatherRainChart');
        if (rainCanvas) {
            destroyChart('rain');
            chartInstances.rain = new window.Chart(rainCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Precipitation (mm)',
                            data: slice.map((h) => (h.precipitation_mm != null ? Number(h.precipitation_mm) : 0)),
                            backgroundColor: '#2D6A4F',
                            borderRadius: 4,
                            yAxisID: 'y',
                        },
                        {
                            label: 'Rain Probability (%)',
                            type: 'line',
                            data: slice.map((h) => (h.rain_probability != null ? Number(h.rain_probability) : 0)),
                            borderColor: '#0F528A',
                            backgroundColor: 'transparent',
                            tension: 0.25,
                            yAxisID: 'y1',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, position: 'left', title: { display: true, text: 'mm' } },
                        y1: { beginAtZero: true, max: 100, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: '%' } },
                    },
                },
            });
        }

        // 3. Humidity Chart
        const humCanvas = document.getElementById('weatherHumidityChart');
        if (humCanvas) {
            destroyChart('humidity');
            chartInstances.humidity = new window.Chart(humCanvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'Relative Humidity (%)',
                            data: slice.map((h) => (h.relative_humidity != null ? Number(h.relative_humidity) : null)),
                            borderColor: '#40916C',
                            backgroundColor: 'rgba(64, 145, 108, 0.14)',
                            fill: true,
                            tension: 0.3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, max: 100, title: { display: true, text: '%' } } },
                },
            });
        }
    }

    function renderForecastTables(hourly, daily) {
        const hourlyBody = document.getElementById('hourlyForecastBody');
        if (hourlyBody) {
            if (!hourly || hourly.length === 0) {
                hourlyBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Hourly forecast unavailable.</td></tr>';
            } else {
                hourlyBody.innerHTML = hourly
                    .slice(0, 24)
                    .map(
                        (h) =>
                            '<tr>' +
                            '<td>' + escapeHtml(h.forecast_time) + '</td>' +
                            '<td>' + escapeHtml(h.temp_c ?? '-') + ' &deg;C</td>' +
                            '<td>' + escapeHtml(h.relative_humidity ?? '-') + '%</td>' +
                            '<td>' + escapeHtml(h.rain_probability ?? '-') + '% / ' + escapeHtml(h.precipitation_mm ?? '0') + ' mm</td>' +
                            '<td>' + escapeHtml(h.wind_speed_kmh ?? '-') + ' km/h (gust ' + escapeHtml(h.wind_gusts_kmh ?? '-') + ')</td>' +
                            '<td>' + escapeHtml(h.et0_mm ?? '-') + ' mm</td>' +
                            '<td>' + escapeHtml(h.weather_condition || '-') + '</td>' +
                            '</tr>'
                    )
                    .join('');
            }
        }

        const dailyBody = document.getElementById('dailyForecastBody');
        if (dailyBody) {
            if (!daily || daily.length === 0) {
                dailyBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">7-day forecast unavailable.</td></tr>';
            } else {
                dailyBody.innerHTML = daily
                    .map(
                        (d) =>
                            '<tr>' +
                            '<td><strong>' + escapeHtml(formatDayLabel(d.forecast_time)) + '</strong></td>' +
                            '<td>' + escapeHtml(d.temp_min_c ?? '-') + ' &deg;C / ' + escapeHtml(d.temp_max_c ?? '-') + ' &deg;C</td>' +
                            '<td>' + escapeHtml(d.rain_probability ?? '-') + '% / ' + escapeHtml(d.precipitation_mm ?? '0') + ' mm</td>' +
                            '<td>' + escapeHtml(d.wind_speed_kmh ?? '-') + ' / ' + escapeHtml(d.wind_gusts_kmh ?? '-') + ' km/h</td>' +
                            '<td>' + escapeHtml(d.et0_mm ?? '-') + ' mm/day</td>' +
                            '<td>' + escapeHtml(d.weather_condition || '-') + '</td>' +
                            '</tr>'
                    )
                    .join('');
            }
        }
    }

    function renderWeatherCards(data) {
        const cur = data.current || {};
        const setTxt = (id, value) => {
            const el = document.getElementById(id);
            if (el) el.textContent = value;
        };

        setTxt('wxTempVal', cur.temperature_c != null ? cur.temperature_c + ' °C' : 'N/A');
        setTxt('wxApparentVal', cur.apparent_temp_c != null ? 'Feels like ' + cur.apparent_temp_c + ' °C' : '');
        setTxt('wxHumidityVal', cur.relative_humidity != null ? cur.relative_humidity + '%' : 'N/A');
        setTxt('wxRainVal', (cur.precipitation_mm != null ? cur.precipitation_mm : '0') + ' mm');
        setTxt('wxRainProbVal', cur.rain_probability != null ? 'Prob: ' + cur.rain_probability + '%' : 'Prob: N/A');
        setTxt('wxWindVal', cur.wind_speed_kmh != null ? cur.wind_speed_kmh + ' km/h' : 'N/A');
        setTxt('wxGustVal', cur.wind_gusts_kmh != null ? 'Gusts: ' + cur.wind_gusts_kmh + ' km/h' : '');
        setTxt('wxEt0Val', cur.et0_mm != null ? cur.et0_mm + ' mm/day' : 'N/A');
        setTxt('wxCondVal', cur.weather_condition || 'Unavailable');
        setTxt(
            'wxMetaTimestamp',
            'Source: ' +
                String(data.source || '').toUpperCase().replace('_', '-') +
                ' · Observed: ' +
                (data.observed_at || '-') +
                ' · Last updated: ' +
                (data.fetched_at || '-') +
                (data.cache_hit ? ' (Cached)' : ' (Live)')
        );

        const dashWxBox = document.getElementById('dashboardWeatherBox');
        if (dashWxBox) {
            dashWxBox.innerHTML =
                '<a href="' +
                escapeHtml(App.url('farmer/weather.php')) +
                '" class="dashboard-weather-link" title="Open full weather &amp; 7-day forecast">' +
                '<div class="kpi-value">' +
                escapeHtml(cur.temperature_c ?? '-') +
                ' &deg;C</div>' +
                '<div class="kpi-sub">' +
                escapeHtml(cur.weather_condition || 'Observed') +
                ' &middot; Humidity ' +
                escapeHtml(cur.relative_humidity ?? '-') +
                '% &middot; Wind ' +
                escapeHtml(cur.wind_speed_kmh ?? '-') +
                ' km/h (Gusts ' +
                escapeHtml(cur.wind_gusts_kmh ?? '-') +
                ' km/h)</div>' +
                '<div class="text-muted" style="font-size:0.78rem;margin-top:0.35rem;">' +
                'Rain Prob: ' +
                escapeHtml(cur.rain_probability ?? '-') +
                '% &middot; ET&#8320;: ' +
                escapeHtml(cur.et0_mm ?? '-') +
                ' mm/day &middot; Updated: ' +
                escapeHtml(data.fetched_at || '-') +
                (data.is_stale ? ' <span class="badge badge-warning">Stale Cache</span>' : ' <span class="badge badge-green">Current</span>') +
                ' &middot; <span style="color:var(--color-accent);font-weight:600;">View full forecast &rarr;</span>' +
                '</div>' +
                '</a>';
        }
    }

    async function loadFarmWeather(farmId, forceRefresh) {
        if (!farmId) return;

        const statusBanner = document.getElementById('weatherStatusBanner');
        const refreshBtn = document.getElementById('refreshWeatherBtn');

        if (statusBanner) {
            statusBanner.className = 'alert alert-info';
            statusBanner.textContent = forceRefresh ? 'Fetching latest weather from meteorological API...' : 'Loading weather data...';
            statusBanner.classList.remove('is-hidden');
        }
        App.setButtonLoading(refreshBtn, true, 'Syncing...');

        try {
            const url =
                'api/weather/index.php?farm_id=' +
                encodeURIComponent(farmId) +
                (forceRefresh ? '&refresh=1' : '');

            const response = await fetch(App.url(url), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const data = await response.json();

            if (!response.ok || !data.available) {
                if (statusBanner) {
                    statusBanner.className = 'alert alert-danger';
                    statusBanner.textContent = data.error_message || data.message || 'Weather data is currently unavailable.';
                    statusBanner.classList.remove('is-hidden');
                }
                const dashWxBox = document.getElementById('dashboardWeatherBox');
                if (dashWxBox) {
                    dashWxBox.innerHTML =
                        '<div class="alert alert-danger" style="margin:0;">' +
                        escapeHtml(data.error_message || 'Weather API unavailable.') +
                        '</div>';
                }
                return;
            }

            if (statusBanner) {
                if (data.is_stale) {
                    statusBanner.className = 'alert alert-warning';
                    statusBanner.textContent = data.warning || 'Displaying stale cached weather data.';
                } else {
                    statusBanner.classList.add('is-hidden');
                }
            }

            renderWeatherCards(data);
            renderCharts(data.hourly || []);
            renderForecastTables(data.hourly || [], data.daily || []);
        } catch (err) {
            if (statusBanner) {
                statusBanner.className = 'alert alert-danger';
                statusBanner.textContent = 'Network error while loading weather data.';
                statusBanner.classList.remove('is-hidden');
            }
        } finally {
            App.setButtonLoading(refreshBtn, false);
        }
    }

    function initWeatherModule() {
        const farmSelect = document.getElementById('weatherFarmSelect') || document.getElementById('dashboardFarmSelect');
        if (!farmSelect) return;

        const refreshBtn = document.getElementById('refreshWeatherBtn');

        if (farmSelect.value) {
            loadFarmWeather(farmSelect.value, false);
        }

        farmSelect.addEventListener('change', () => {
            if (farmSelect.value) {
                loadFarmWeather(farmSelect.value, false);
            }
        });

        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                if (farmSelect.value) {
                    loadFarmWeather(farmSelect.value, true);
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', initWeatherModule);
})();

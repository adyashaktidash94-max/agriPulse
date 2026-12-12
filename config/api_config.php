<?php
/**
 * External Weather & Advisory API Configuration
 * Keep all secret credentials server-side only (config/local.php or environment variables).
 */

declare(strict_types=1);

$localConfigPath = __DIR__ . '/local.php';
$localConfig = is_file($localConfigPath) ? (array) require $localConfigPath : [];

return [
    'primary_provider' => 'open_meteo',
    'cache_ttl_seconds' => (int) ($localConfig['weather_cache_ttl'] ?? 1800), // 30 minutes
    'stale_grace_seconds' => (int) ($localConfig['weather_stale_grace'] ?? 21600), // 6 hours max display as stale warning
    'http_timeout_seconds' => (int) ($localConfig['weather_http_timeout'] ?? 10),
    'user_agent' => 'AgriPulse-WeatherAdvisory/1.0 (+https://localhost)',

    'open_meteo' => [
        'enabled' => true,
        'forecast_endpoint' => 'https://api.open-meteo.com/v1/forecast',
        'geocoding_endpoint' => 'https://geocoding-api.open-meteo.com/v1/search',
        'timezone' => 'Asia/Kolkata',
        'forecast_days' => 7,
    ],

    // India Meteorological Department (IMD) — subject to official API access & terms
    'imd' => [
        'enabled' => (bool) ($localConfig['imd_enabled'] ?? (getenv('IMD_API_ENABLED') === '1')),
        'base_url' => $localConfig['imd_base_url'] ?? (getenv('IMD_BASE_URL') ?: 'https://mausam.imd.gov.in/api'),
        'api_key' => $localConfig['imd_api_key'] ?? (getenv('IMD_API_KEY') ?: ''),
        'station_endpoint' => '/current_wx_api.php',
        'district_forecast_endpoint' => '/district_forecast_api.php',
    ],
];

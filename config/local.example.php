<?php
/**
 * Optional local environment overrides.
 * Copy this file to config/local.php and fill in your local credentials.
 * Never commit config/local.php to version control.
 */

return [
    'app_env' => 'development',
    'app_debug' => true,
    'base_url' => '', // Leave empty for auto-detection, or e.g. 'http://localhost/Crop%20and%20spray%20Advisory'

    // MySQL 8+ credentials
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'crop_weather_advisory',
    'db_user' => 'root',
    'db_pass' => '',

    // Weather cache & API settings
    'weather_cache_ttl' => 1800,
    'weather_http_timeout' => 10,

    // Optional IMD official API credentials (subject to IMD access approval)
    'imd_enabled' => false,
    'imd_base_url' => 'https://mausam.imd.gov.in/api',
    'imd_api_key' => '',
];

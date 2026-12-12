<?php
/**
 * India Meteorological Department (IMD) Service Adapter
 * Subject to official IMD API access, endpoint terms, and server-side API credentials.
 */

declare(strict_types=1);

class IMDService
{
    private array $config;
    private int $timeoutSeconds;
    private string $userAgent;

    public function __construct(array $apiConfig)
    {
        $this->config = $apiConfig['imd'] ?? [];
        $this->timeoutSeconds = (int) ($apiConfig['http_timeout_seconds'] ?? 10);
        $this->userAgent = (string) ($apiConfig['user_agent'] ?? 'AgriPulse/1.0');
    }

    public function isConfigured(): bool
    {
        return !empty($this->config['enabled']) && !empty($this->config['api_key']) && !empty($this->config['base_url']);
    }

    /**
     * Queries authorized IMD station/district forecast endpoint when credentials are present.
     *
     * @throws RuntimeException When IMD access is not configured or the upstream request fails.
     */
    public function fetchWeather(float $latitude, float $longitude): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('IMD API is not enabled or official IMD API credentials are missing in config/local.php.');
        }

        $baseUrl = rtrim((string) $this->config['base_url'], '/');
        $endpoint = (string) ($this->config['station_endpoint'] ?? '/current_wx_api.php');
        $url = $baseUrl . $endpoint . '?' . http_build_query([
            'lat' => number_format($latitude, 6, '.', ''),
            'lon' => number_format($longitude, 6, '.', ''),
        ]);

        if (!function_exists('curl_init')) {
            throw new RuntimeException('cURL extension is required for IMD API integration.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => min(5, $this->timeoutSeconds),
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'X-API-Key: ' . (string) $this->config['api_key'],
            ],
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $status < 200 || $status >= 300) {
            throw new RuntimeException('IMD API request failed' . ($err !== '' ? ': ' . $err : ' (HTTP ' . $status . ')'));
        }

        $decoded = json_decode((string) $body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('IMD API returned an invalid JSON payload.');
        }

        // Map standard fields if IMD response structure is present
        $station = $decoded[0] ?? $decoded;
        if (!isset($station['temperature']) && !isset($station['temp'])) {
            throw new RuntimeException('IMD payload did not match expected meteorological fields.');
        }

        return [
            'source' => 'imd',
            'observed_at' => date('Y-m-d H:i:s'),
            'current' => [
                'temperature_c' => isset($station['temperature']) ? (float) $station['temperature'] : (isset($station['temp']) ? (float) $station['temp'] : null),
                'apparent_temp_c' => null,
                'relative_humidity' => isset($station['humidity']) ? (int) round((float) $station['humidity']) : null,
                'precipitation_mm' => isset($station['rainfall']) ? (float) $station['rainfall'] : null,
                'rain_probability' => null,
                'wind_speed_kmh' => isset($station['wind_speed']) ? (float) $station['wind_speed'] : null,
                'wind_gusts_kmh' => null,
                'wind_direction_deg' => null,
                'weather_code' => null,
                'weather_condition' => (string) ($station['weather'] ?? 'IMD Observation'),
                'et0_mm' => null,
            ],
            'hourly' => [],
            'daily' => [],
            'raw_payload' => $decoded,
        ];
    }
}

<?php
/**
 * Open-Meteo Meteorological Service Adapter
 * Retrieves real forecast and current weather data from api.open-meteo.com.
 */

declare(strict_types=1);

class OpenMeteoService
{
    private array $config;
    private int $timeoutSeconds;
    private string $userAgent;

    public function __construct(array $apiConfig)
    {
        $this->config = $apiConfig['open_meteo'] ?? [];
        $this->timeoutSeconds = (int) ($apiConfig['http_timeout_seconds'] ?? 10);
        $this->userAgent = (string) ($apiConfig['user_agent'] ?? 'AgriPulse/1.0');
    }

    /**
     * Fetches current, hourly (48h), and 7-day daily weather for coordinates.
     *
     * @throws RuntimeException On network, timeout, or invalid response payload.
     */
    public function fetchWeather(float $latitude, float $longitude): array
    {
        if (empty($this->config['enabled'])) {
            throw new RuntimeException('Open-Meteo provider is disabled in configuration.');
        }

        $endpoint = (string) ($this->config['forecast_endpoint'] ?? 'https://api.open-meteo.com/v1/forecast');
        $params = [
            'latitude' => number_format($latitude, 6, '.', ''),
            'longitude' => number_format($longitude, 6, '.', ''),
            'timezone' => (string) ($this->config['timezone'] ?? 'Asia/Kolkata'),
            'forecast_days' => (int) ($this->config['forecast_days'] ?? 7),
            'current' => implode(',', [
                'temperature_2m',
                'relative_humidity_2m',
                'apparent_temperature',
                'precipitation',
                'weather_code',
                'wind_speed_10m',
                'wind_gusts_10m',
                'wind_direction_10m',
            ]),
            'hourly' => implode(',', [
                'temperature_2m',
                'relative_humidity_2m',
                'precipitation_probability',
                'precipitation',
                'weather_code',
                'wind_speed_10m',
                'wind_gusts_10m',
                'et0_fao_evapotranspiration',
            ]),
            'daily' => implode(',', [
                'weather_code',
                'temperature_2m_max',
                'temperature_2m_min',
                'precipitation_sum',
                'precipitation_probability_max',
                'wind_speed_10m_max',
                'wind_gusts_10m_max',
                'et0_fao_evapotranspiration',
            ]),
        ];

        $url = $endpoint . '?' . http_build_query($params);
        $rawJson = $this->httpGet($url);
        $decoded = json_decode($rawJson, true);

        if (!is_array($decoded) || !isset($decoded['current'])) {
            $reason = is_array($decoded) && isset($decoded['reason']) ? (string) $decoded['reason'] : 'Invalid payload';
            throw new RuntimeException('Open-Meteo API error: ' . $reason);
        }

        return $this->normalize($decoded);
    }

    private function httpGet(string $url): string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeoutSeconds,
                CURLOPT_CONNECTTIMEOUT => min(5, $this->timeoutSeconds),
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_USERAGENT => $this->userAgent,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($body === false) {
                throw new RuntimeException('Open-Meteo connection failed: ' . ($err !== '' ? $err : 'unknown error'));
            }
            if ($status < 200 || $status >= 300) {
                throw new RuntimeException('Open-Meteo HTTP status ' . $status);
            }
            return (string) $body;
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->timeoutSeconds,
                'header' => "Accept: application/json\r\nUser-Agent: {$this->userAgent}\r\n",
                'ignore_errors' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            throw new RuntimeException('Open-Meteo request failed or timed out.');
        }
        return $body;
    }

    private function normalize(array $data): array
    {
        $cur = $data['current'] ?? [];
        $hourly = $data['hourly'] ?? [];
        $daily = $data['daily'] ?? [];

        $hourlyTimes = $hourly['time'] ?? [];
        $hourlyItems = [];
        $nowTs = time() - 3600;
        foreach ($hourlyTimes as $idx => $timeStr) {
            $ts = strtotime((string) $timeStr);
            if ($ts === false || $ts < $nowTs) {
                continue;
            }
            if (count($hourlyItems) >= 48) {
                break;
            }
            $wCode = isset($hourly['weather_code'][$idx]) ? (int) $hourly['weather_code'][$idx] : null;
            $hourlyItems[] = [
                'forecast_time' => date('Y-m-d H:i:s', $ts),
                'temp_c' => isset($hourly['temperature_2m'][$idx]) ? (float) $hourly['temperature_2m'][$idx] : null,
                'relative_humidity' => isset($hourly['relative_humidity_2m'][$idx]) ? (int) round((float) $hourly['relative_humidity_2m'][$idx]) : null,
                'rain_probability' => isset($hourly['precipitation_probability'][$idx]) ? (int) round((float) $hourly['precipitation_probability'][$idx]) : null,
                'precipitation_mm' => isset($hourly['precipitation'][$idx]) ? (float) $hourly['precipitation'][$idx] : null,
                'wind_speed_kmh' => isset($hourly['wind_speed_10m'][$idx]) ? (float) $hourly['wind_speed_10m'][$idx] : null,
                'wind_gusts_kmh' => isset($hourly['wind_gusts_10m'][$idx]) ? (float) $hourly['wind_gusts_10m'][$idx] : null,
                'et0_mm' => isset($hourly['et0_fao_evapotranspiration'][$idx]) ? (float) $hourly['et0_fao_evapotranspiration'][$idx] : null,
                'weather_code' => $wCode,
                'weather_condition' => self::describeWeatherCode($wCode),
            ];
        }

        $dailyTimes = $daily['time'] ?? [];
        $dailyItems = [];
        foreach ($dailyTimes as $idx => $dateStr) {
            $ts = strtotime((string) $dateStr . ' 00:00:00');
            if ($ts === false) {
                continue;
            }
            $wCode = isset($daily['weather_code'][$idx]) ? (int) $daily['weather_code'][$idx] : null;
            $dailyItems[] = [
                'forecast_time' => date('Y-m-d 00:00:00', $ts),
                'temp_min_c' => isset($daily['temperature_2m_min'][$idx]) ? (float) $daily['temperature_2m_min'][$idx] : null,
                'temp_max_c' => isset($daily['temperature_2m_max'][$idx]) ? (float) $daily['temperature_2m_max'][$idx] : null,
                'precipitation_mm' => isset($daily['precipitation_sum'][$idx]) ? (float) $daily['precipitation_sum'][$idx] : null,
                'rain_probability' => isset($daily['precipitation_probability_max'][$idx]) ? (int) round((float) $daily['precipitation_probability_max'][$idx]) : null,
                'wind_speed_kmh' => isset($daily['wind_speed_10m_max'][$idx]) ? (float) $daily['wind_speed_10m_max'][$idx] : null,
                'wind_gusts_kmh' => isset($daily['wind_gusts_10m_max'][$idx]) ? (float) $daily['wind_gusts_10m_max'][$idx] : null,
                'et0_mm' => isset($daily['et0_fao_evapotranspiration'][$idx]) ? (float) $daily['et0_fao_evapotranspiration'][$idx] : null,
                'weather_code' => $wCode,
                'weather_condition' => self::describeWeatherCode($wCode),
            ];
        }

        $curCode = isset($cur['weather_code']) ? (int) $cur['weather_code'] : null;
        $firstHour = $hourlyItems[0] ?? [];
        $todayDaily = $dailyItems[0] ?? [];
        $observedTs = isset($cur['time']) ? strtotime((string) $cur['time']) : time();

        return [
            'source' => 'open_meteo',
            'observed_at' => date('Y-m-d H:i:s', $observedTs ?: time()),
            'current' => [
                'temperature_c' => isset($cur['temperature_2m']) ? (float) $cur['temperature_2m'] : null,
                'apparent_temp_c' => isset($cur['apparent_temperature']) ? (float) $cur['apparent_temperature'] : null,
                'relative_humidity' => isset($cur['relative_humidity_2m']) ? (int) round((float) $cur['relative_humidity_2m']) : null,
                'precipitation_mm' => isset($cur['precipitation']) ? (float) $cur['precipitation'] : null,
                'rain_probability' => $firstHour['rain_probability'] ?? ($todayDaily['rain_probability'] ?? null),
                'wind_speed_kmh' => isset($cur['wind_speed_10m']) ? (float) $cur['wind_speed_10m'] : null,
                'wind_gusts_kmh' => isset($cur['wind_gusts_10m']) ? (float) $cur['wind_gusts_10m'] : null,
                'wind_direction_deg' => isset($cur['wind_direction_10m']) ? (int) round((float) $cur['wind_direction_10m']) : null,
                'weather_code' => $curCode,
                'weather_condition' => self::describeWeatherCode($curCode),
                'et0_mm' => $todayDaily['et0_mm'] ?? ($firstHour['et0_mm'] ?? null),
            ],
            'hourly' => $hourlyItems,
            'daily' => $dailyItems,
            'raw_payload' => $data,
        ];
    }

    public static function describeWeatherCode(?int $code): string
    {
        if ($code === null) {
            return 'Unavailable';
        }
        $map = [
            0 => 'Clear sky',
            1 => 'Mainly clear',
            2 => 'Partly cloudy',
            3 => 'Overcast',
            45 => 'Fog',
            48 => 'Depositing rime fog',
            51 => 'Light drizzle',
            53 => 'Moderate drizzle',
            55 => 'Dense drizzle',
            56 => 'Light freezing drizzle',
            57 => 'Dense freezing drizzle',
            61 => 'Slight rain',
            63 => 'Moderate rain',
            65 => 'Heavy rain',
            66 => 'Light freezing rain',
            67 => 'Heavy freezing rain',
            71 => 'Slight snowfall',
            73 => 'Moderate snowfall',
            75 => 'Heavy snowfall',
            80 => 'Slight rain showers',
            81 => 'Moderate rain showers',
            82 => 'Violent rain showers',
            95 => 'Thunderstorm',
            96 => 'Thunderstorm with slight hail',
            99 => 'Thunderstorm with heavy hail',
        ];
        return $map[$code] ?? ('WMO Code ' . $code);
    }
}

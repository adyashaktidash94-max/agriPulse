<?php
/**
 * Weather Orchestration & MySQL Caching Service
 * Guarantees source attribution, retrieval timestamps, cache TTL, and explicit staleness handling.
 */

declare(strict_types=1);

require_once __DIR__ . '/OpenMeteoService.php';
require_once __DIR__ . '/IMDService.php';

class WeatherService
{
    private PDO $pdo;
    private array $apiConfig;
    private OpenMeteoService $openMeteo;
    private IMDService $imd;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->apiConfig = require __DIR__ . '/../config/api_config.php';
        $this->openMeteo = new OpenMeteoService($this->apiConfig);
        $this->imd = new IMDService($this->apiConfig);
    }

    /**
     * Retrieves weather for a farm (cached if fresh, otherwise fetches upstream API).
     */
    public function getWeatherForFarm(int $farmId, bool $forceRefresh = false): array
    {
        $farmStmt = $this->pdo->prepare(
            'SELECT f.id, f.farm_name, f.latitude, f.longitude, l.state, l.district, l.block, l.village
             FROM farms f
             LEFT JOIN locations l ON l.id = f.location_id
             WHERE f.id = :id AND f.is_active = 1
             LIMIT 1'
        );
        $farmStmt->execute([':id' => $farmId]);
        $farm = $farmStmt->fetch();

        if (!$farm) {
            throw new InvalidArgumentException('Farm not found.');
        }

        $ttlSeconds = $this->getSettingInt('weather_cache_ttl_seconds', (int) ($this->apiConfig['cache_ttl_seconds'] ?? 1800));
        $staleGraceSeconds = (int) ($this->apiConfig['stale_grace_seconds'] ?? 21600);
        $preferredSource = $this->getSettingString('weather_primary_source', (string) ($this->apiConfig['primary_provider'] ?? 'open_meteo'));

        $cachedRecord = $this->getLatestValidRecord($farmId);

        if (!$forceRefresh && $cachedRecord !== null && strtotime((string) $cachedRecord['expires_at']) > time()) {
            return $this->formatRecordResponse($farm, $cachedRecord, true, false, null);
        }

        try {
            $payload = $this->fetchFromUpstream(
                $preferredSource,
                (float) $farm['latitude'],
                (float) $farm['longitude']
            );
            $newRecord = $this->storeWeatherSnapshot($farmId, (float) $farm['latitude'], (float) $farm['longitude'], $payload, $ttlSeconds);
            return $this->formatRecordResponse($farm, $newRecord, false, false, null);
        } catch (Throwable $e) {
            $errMsg = mb_substr($e->getMessage(), 0, 250);
            $this->logFetchError($farmId, $preferredSource, (float) $farm['latitude'], (float) $farm['longitude'], $errMsg);

            if ($cachedRecord !== null) {
                $ageSeconds = time() - (int) strtotime((string) $cachedRecord['fetched_at']);
                if ($ageSeconds <= $staleGraceSeconds) {
                    $warning = 'Live weather refresh failed (' . $errMsg . '). Showing cached weather from '
                        . $cachedRecord['fetched_at'] . ' — do not treat as current conditions.';
                    return $this->formatRecordResponse($farm, $cachedRecord, true, true, $warning);
                }
            }

            return [
                'available' => false,
                'is_stale' => true,
                'cache_hit' => false,
                'farm' => $farm,
                'source' => $preferredSource,
                'observed_at' => null,
                'fetched_at' => null,
                'expires_at' => null,
                'error_message' => 'Weather data is currently unavailable (' . $errMsg . '). Please try again shortly.',
                'current' => null,
                'hourly' => [],
                'daily' => [],
            ];
        }
    }

    private function fetchFromUpstream(string $preferredSource, float $lat, float $lon): array
    {
        if ($preferredSource === 'imd') {
            return $this->imd->fetchWeather($lat, $lon);
        }
        return $this->openMeteo->fetchWeather($lat, $lon);
    }

    private function getLatestValidRecord(int $farmId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM weather_records
             WHERE farm_id = :farm_id AND fetch_status = 'success'
             ORDER BY fetched_at DESC, id DESC
             LIMIT 1"
        );
        $stmt->execute([':farm_id' => $farmId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function storeWeatherSnapshot(int $farmId, float $lat, float $lon, array $payload, int $ttlSeconds): array
    {
        $cur = $payload['current'];
        $source = (string) $payload['source'];
        $fetchedAt = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $this->pdo->beginTransaction();
        try {
            $ins = $this->pdo->prepare(
                'INSERT INTO weather_records (
                    farm_id, source, latitude, longitude, temperature_c, apparent_temp_c, relative_humidity,
                    precipitation_mm, rain_probability, wind_speed_kmh, wind_gusts_kmh, wind_direction_deg,
                    weather_code, weather_condition, et0_mm, raw_payload, observed_at, fetched_at, expires_at, fetch_status
                 ) VALUES (
                    :farm_id, :source, :lat, :lon, :temp, :app_temp, :rh,
                    :precip, :rain_prob, :wind_spd, :wind_gust, :wind_dir,
                    :wcode, :wcond, :et0, :raw, :obs_at, :fetched_at, :expires_at, "success"
                 )'
            );
            $ins->execute([
                ':farm_id' => $farmId,
                ':source' => $source,
                ':lat' => $lat,
                ':lon' => $lon,
                ':temp' => $cur['temperature_c'],
                ':app_temp' => $cur['apparent_temp_c'],
                ':rh' => $cur['relative_humidity'],
                ':precip' => $cur['precipitation_mm'],
                ':rain_prob' => $cur['rain_probability'],
                ':wind_spd' => $cur['wind_speed_kmh'],
                ':wind_gust' => $cur['wind_gusts_kmh'],
                ':wind_dir' => $cur['wind_direction_deg'],
                ':wcode' => $cur['weather_code'],
                ':wcond' => $cur['weather_condition'],
                ':et0' => $cur['et0_mm'],
                ':raw' => json_encode($payload['raw_payload'], JSON_UNESCAPED_UNICODE),
                ':obs_at' => $payload['observed_at'],
                ':fetched_at' => $fetchedAt,
                ':expires_at' => $expiresAt,
            ]);
            $recordId = (int) $this->pdo->lastInsertId();

            // Replace future/current forecast slots for this farm & source cleanly
            $this->pdo->prepare('DELETE FROM weather_forecasts WHERE farm_id = :farm_id AND source = :source')
                ->execute([':farm_id' => $farmId, ':source' => $source]);

            $fcStmt = $this->pdo->prepare(
                'INSERT INTO weather_forecasts (
                    farm_id, weather_record_id, source, forecast_type, forecast_time,
                    temp_c, temp_min_c, temp_max_c, relative_humidity, precipitation_mm,
                    rain_probability, wind_speed_kmh, wind_gusts_kmh, weather_code, weather_condition, et0_mm, fetched_at
                 ) VALUES (
                    :farm_id, :rec_id, :source, :ftype, :ftime,
                    :temp, :tmin, :tmax, :rh, :precip,
                    :rprob, :wspd, :wgst, :wcode, :wcond, :et0, :fetched_at
                 )'
            );

            foreach ($payload['hourly'] as $h) {
                $fcStmt->execute([
                    ':farm_id' => $farmId,
                    ':rec_id' => $recordId,
                    ':source' => $source,
                    ':ftype' => 'hourly',
                    ':ftime' => $h['forecast_time'],
                    ':temp' => $h['temp_c'],
                    ':tmin' => null,
                    ':tmax' => null,
                    ':rh' => $h['relative_humidity'],
                    ':precip' => $h['precipitation_mm'],
                    ':rprob' => $h['rain_probability'],
                    ':wspd' => $h['wind_speed_kmh'],
                    ':wgst' => $h['wind_gusts_kmh'],
                    ':wcode' => $h['weather_code'],
                    ':wcond' => $h['weather_condition'],
                    ':et0' => $h['et0_mm'],
                    ':fetched_at' => $fetchedAt,
                ]);
            }

            foreach ($payload['daily'] as $d) {
                $fcStmt->execute([
                    ':farm_id' => $farmId,
                    ':rec_id' => $recordId,
                    ':source' => $source,
                    ':ftype' => 'daily',
                    ':ftime' => $d['forecast_time'],
                    ':temp' => null,
                    ':tmin' => $d['temp_min_c'],
                    ':tmax' => $d['temp_max_c'],
                    ':rh' => null,
                    ':precip' => $d['precipitation_mm'],
                    ':rprob' => $d['rain_probability'],
                    ':wspd' => $d['wind_speed_kmh'],
                    ':wgst' => $d['wind_gusts_kmh'],
                    ':wcode' => $d['weather_code'],
                    ':wcond' => $d['weather_condition'],
                    ':et0' => $d['et0_mm'],
                    ':fetched_at' => $fetchedAt,
                ]);
            }

            $this->pdo->commit();

            $recStmt = $this->pdo->prepare('SELECT * FROM weather_records WHERE id = :id LIMIT 1');
            $recStmt->execute([':id' => $recordId]);
            return $recStmt->fetch();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function formatRecordResponse(array $farm, array $record, bool $cacheHit, bool $isStale, ?string $warning): array
    {
        $recId = (int) $record['id'];

        $hStmt = $this->pdo->prepare(
            "SELECT forecast_time, temp_c, relative_humidity, precipitation_mm, rain_probability,
                    wind_speed_kmh, wind_gusts_kmh, weather_code, weather_condition, et0_mm
             FROM weather_forecasts
             WHERE weather_record_id = :rec_id AND forecast_type = 'hourly'
             ORDER BY forecast_time ASC
             LIMIT 24"
        );
        $hStmt->execute([':rec_id' => $recId]);
        $hourly = $hStmt->fetchAll();

        $dStmt = $this->pdo->prepare(
            "SELECT forecast_time, temp_min_c, temp_max_c, precipitation_mm, rain_probability,
                    wind_speed_kmh, wind_gusts_kmh, weather_code, weather_condition, et0_mm
             FROM weather_forecasts
             WHERE weather_record_id = :rec_id AND forecast_type = 'daily'
             ORDER BY forecast_time ASC
             LIMIT 7"
        );
        $dStmt->execute([':rec_id' => $recId]);
        $daily = $dStmt->fetchAll();

        return [
            'available' => true,
            'is_stale' => $isStale,
            'cache_hit' => $cacheHit,
            'warning' => $warning,
            'farm' => $farm,
            'weather_record_id' => $recId,
            'source' => $record['source'],
            'observed_at' => $record['observed_at'],
            'fetched_at' => $record['fetched_at'],
            'expires_at' => $record['expires_at'],
            'current' => [
                'temperature_c' => $record['temperature_c'],
                'apparent_temp_c' => $record['apparent_temp_c'],
                'relative_humidity' => $record['relative_humidity'],
                'precipitation_mm' => $record['precipitation_mm'],
                'rain_probability' => $record['rain_probability'],
                'wind_speed_kmh' => $record['wind_speed_kmh'],
                'wind_gusts_kmh' => $record['wind_gusts_kmh'],
                'wind_direction_deg' => $record['wind_direction_deg'],
                'weather_code' => $record['weather_code'],
                'weather_condition' => $record['weather_condition'],
                'et0_mm' => $record['et0_mm'],
            ],
            'hourly' => $hourly,
            'daily' => $daily,
        ];
    }

    private function logFetchError(int $farmId, string $source, float $lat, float $lon, string $errorMessage): void
    {
        try {
            $now = date('Y-m-d H:i:s');
            $stmt = $this->pdo->prepare(
                'INSERT INTO weather_records (
                    farm_id, source, latitude, longitude, observed_at, fetched_at, expires_at, fetch_status, error_message
                 ) VALUES (
                    :farm_id, :source, :lat, :lon, :obs, :fetched, :exp, "error", :err
                 )'
            );
            $stmt->execute([
                ':farm_id' => $farmId,
                ':source' => in_array($source, ['open_meteo', 'imd'], true) ? $source : 'open_meteo',
                ':lat' => $lat,
                ':lon' => $lon,
                ':obs' => $now,
                ':fetched' => $now,
                ':exp' => $now,
                ':err' => $errorMessage,
            ]);
        } catch (Throwable $e) {
            error_log('Weather error log write failed: ' . $e->getMessage());
        }
    }

    private function getSettingString(string $key, string $default): string
    {
        try {
            $stmt = $this->pdo->prepare('SELECT setting_value FROM system_settings WHERE setting_key = :k LIMIT 1');
            $stmt->execute([':k' => $key]);
            $val = $stmt->fetchColumn();
            return ($val !== false && $val !== null && $val !== '') ? (string) $val : $default;
        } catch (Throwable $e) {
            return $default;
        }
    }

    private function getSettingInt(string $key, int $default): int
    {
        $val = $this->getSettingString($key, (string) $default);
        $num = (int) $val;
        return $num > 0 ? $num : $default;
    }
}

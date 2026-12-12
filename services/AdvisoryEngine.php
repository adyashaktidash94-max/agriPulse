<?php
/**
 * Rule-Based Agricultural Advisory Engine
 * Combines farm location, real/cached weather, selected crop, active growth stage,
 * and expert-approved database rules to generate Spray, Irrigation, Frost, and Crop-Stage advisories.
 */

declare(strict_types=1);

require_once __DIR__ . '/WeatherService.php';
require_once __DIR__ . '/NotificationService.php';

class AdvisoryEngine
{
    private PDO $pdo;
    private WeatherService $weatherService;
    private NotificationService $notificationService;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->weatherService = new WeatherService($pdo);
        $this->notificationService = new NotificationService($pdo);
    }

    /**
     * Evaluates all active crops on a farm against weather and approved rules.
     */
    public function evaluateFarm(int $farmId, bool $forceWeatherRefresh = false, ?int $actorUserId = null): array
    {
        $farmStmt = $this->pdo->prepare(
            'SELECT f.*, l.state, l.district, l.block, l.village
             FROM farms f
             LEFT JOIN locations l ON l.id = f.location_id
             WHERE f.id = :id AND f.is_active = 1
             LIMIT 1'
        );
        $farmStmt->execute([':id' => $farmId]);
        $farm = $farmStmt->fetch();

        if (!$farm) {
            throw new InvalidArgumentException('Active farm not found.');
        }

        $weather = $this->weatherService->getWeatherForFarm($farmId, $forceWeatherRefresh);
        if (empty($weather['available'])) {
            return [
                'evaluated' => false,
                'weather' => $weather,
                'farm' => $farm,
                'advisories' => [],
                'message' => $weather['error_message'] ?? 'Weather data unavailable; advisories cannot be evaluated without current weather.',
            ];
        }

        $cropsStmt = $this->pdo->prepare(
            'SELECT fc.id AS farm_crop_id, fc.farm_id, fc.crop_id, fc.current_stage_id, fc.sowing_date,
                    DATEDIFF(CURDATE(), fc.sowing_date) AS days_after_sowing,
                    c.name AS crop_name, c.crop_code, c.category, c.growing_season, c.frost_sensitive, c.min_temp_c, c.max_temp_c,
                    cs.stage_name, cs.stage_order, cs.typical_days_start, cs.typical_days_end,
                    cs.stage_importance, cs.irrigation_sensitivity, cs.spray_sensitivity, cs.frost_vulnerability, cs.general_guidance
             FROM farm_crops fc
             INNER JOIN crops c ON c.id = fc.crop_id
             LEFT JOIN crop_stages cs ON cs.id = fc.current_stage_id
             WHERE fc.farm_id = :farm_id AND fc.status = "active" AND c.is_active = 1
             ORDER BY fc.created_at DESC'
        );
        $cropsStmt->execute([':farm_id' => $farmId]);
        $farmCrops = $cropsStmt->fetchAll();

        $metrics = $this->computeWeatherMetrics($weather);
        $approvedRules = $this->loadApprovedRules();

        $generated = [];
        $farmerId = (int) $farm['farmer_id'];
        $weatherRecordId = (int) ($weather['weather_record_id'] ?? 0);

        if (empty($farmCrops)) {
            // Evaluate general farm-level weather rules even before a crop is assigned
            $generalAdvisories = $this->evaluateRulesForContext($farm, null, $metrics, $approvedRules);
            foreach ($generalAdvisories as $advData) {
                $generated[] = $this->persistAdvisory($advData, $farmId, $farmerId, null, $weatherRecordId, $metrics, $actorUserId);
            }
        } else {
            foreach ($farmCrops as $fc) {
                $cropAdvisories = $this->evaluateRulesForContext($farm, $fc, $metrics, $approvedRules);
                foreach ($cropAdvisories as $advData) {
                    $generated[] = $this->persistAdvisory($advData, $farmId, $farmerId, $fc, $weatherRecordId, $metrics, $actorUserId);
                }
            }
        }

        return [
            'evaluated' => true,
            'farm' => $farm,
            'weather' => $weather,
            'metrics' => $metrics,
            'farm_crops' => $farmCrops,
            'advisories' => $generated,
        ];
    }

    /**
     * Derives standardized agronomic metrics from WeatherService output.
     */
    public function computeWeatherMetrics(array $weather): array
    {
        $cur = $weather['current'] ?? [];
        $hourly = $weather['hourly'] ?? [];
        $daily = $weather['daily'] ?? [];

        $rain24h = 0.0;
        $hasHourlyRain = false;
        foreach (array_slice($hourly, 0, 24) as $h) {
            if (isset($h['precipitation_mm']) && $h['precipitation_mm'] !== null) {
                $rain24h += (float) $h['precipitation_mm'];
                $hasHourlyRain = true;
            }
        }
        if (!$hasHourlyRain && isset($daily[0]['precipitation_mm']) && $daily[0]['precipitation_mm'] !== null) {
            $rain24h = (float) $daily[0]['precipitation_mm'];
        }

        $tempMinForecast = null;
        foreach ($daily as $d) {
            if (isset($d['temp_min_c']) && $d['temp_min_c'] !== null) {
                $val = (float) $d['temp_min_c'];
                if ($tempMinForecast === null || $val < $tempMinForecast) {
                    $tempMinForecast = $val;
                }
            }
        }
        if ($tempMinForecast === null) {
            foreach ($hourly as $h) {
                if (isset($h['temp_c']) && $h['temp_c'] !== null) {
                    $val = (float) $h['temp_c'];
                    if ($tempMinForecast === null || $val < $tempMinForecast) {
                        $tempMinForecast = $val;
                    }
                }
            }
        }

        $maxRainProb24h = isset($cur['rain_probability']) && $cur['rain_probability'] !== null
            ? (float) $cur['rain_probability']
            : null;
        foreach (array_slice($hourly, 0, 12) as $h) {
            if (isset($h['rain_probability']) && $h['rain_probability'] !== null) {
                $rp = (float) $h['rain_probability'];
                if ($maxRainProb24h === null || $rp > $maxRainProb24h) {
                    $maxRainProb24h = $rp;
                }
            }
        }

        return [
            'temperature_c' => isset($cur['temperature_c']) && $cur['temperature_c'] !== null ? (float) $cur['temperature_c'] : null,
            'relative_humidity' => isset($cur['relative_humidity']) && $cur['relative_humidity'] !== null ? (float) $cur['relative_humidity'] : null,
            'precipitation_mm' => isset($cur['precipitation_mm']) && $cur['precipitation_mm'] !== null ? (float) $cur['precipitation_mm'] : null,
            'rain_probability' => $maxRainProb24h,
            'wind_speed_kmh' => isset($cur['wind_speed_kmh']) && $cur['wind_speed_kmh'] !== null ? (float) $cur['wind_speed_kmh'] : null,
            'wind_gusts_kmh' => isset($cur['wind_gusts_kmh']) && $cur['wind_gusts_kmh'] !== null ? (float) $cur['wind_gusts_kmh'] : null,
            'et0_mm' => isset($cur['et0_mm']) && $cur['et0_mm'] !== null ? (float) $cur['et0_mm'] : null,
            'forecast_rain_24h_mm' => round($rain24h, 2),
            'forecast_temp_min_c' => $tempMinForecast,
            'stage_match' => 1.0,
            'weather_source' => $weather['source'] ?? 'open_meteo',
            'weather_fetched_at' => $weather['fetched_at'] ?? null,
            'is_stale' => !empty($weather['is_stale']),
        ];
    }

    private function loadApprovedRules(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM advisory_rules
             WHERE approval_status = 'approved' AND is_active = 1
             ORDER BY crop_id DESC, crop_stage_id DESC, FIELD(severity, 'critical', 'high', 'moderate', 'low', 'info')"
        );
        return $stmt->fetchAll();
    }

    private function evaluateRulesForContext(array $farm, ?array $fc, array $metrics, array $rules): array
    {
        $cropId = $fc !== null ? (int) $fc['crop_id'] : null;
        $stageId = ($fc !== null && !empty($fc['current_stage_id'])) ? (int) $fc['current_stage_id'] : null;

        $matched = [];
        $sprayNegativeMatched = false;
        $deferredSuitableSpray = [];

        foreach ($rules as $rule) {
            if (!$this->ruleAppliesToCropStage($rule, $cropId, $stageId)) {
                continue;
            }
            if (!$this->ruleConditionMatches($rule, $metrics)) {
                continue;
            }

            if ($rule['advisory_type'] === 'spray' && $rule['suitability_status'] === 'suitable') {
                $deferredSuitableSpray[] = $rule;
                continue;
            }

            if ($rule['advisory_type'] === 'spray' && in_array($rule['suitability_status'], ['unsuitable', 'caution', 'alert'], true)) {
                $sprayNegativeMatched = true;
            }

            $matched[] = $this->buildRuleAdvisoryPayload($rule, $fc, $metrics);
        }

        // Check crop-stage flowering spray sensitivity from configured stage data
        if ($fc !== null && ($fc['spray_sensitivity'] ?? '') === 'avoid_flowering') {
            $sprayNegativeMatched = true;
            $matched[] = [
                'rule_id' => null,
                'advisory_type' => 'spray',
                'title' => 'Spray Caution: ' . $fc['crop_name'] . ' is in ' . ($fc['stage_name'] ?? 'Flowering Stage'),
                'summary' => 'Avoid foliar pesticide spraying during active flowering/anthesis unless specifically cleared by an agricultural expert and permitted on the product label.',
                'explanation' => 'The selected growth stage (' . ($fc['stage_name'] ?? 'Flowering') . ') is marked as pollinator- and blossom-sensitive in the crop stage catalog. Always follow official product label precautions.',
                'severity' => 'high',
                'suitability_status' => 'caution',
                'source_name' => 'Crop Stage Catalog · Expert Agronomic Configuration',
                'validity_hours' => 24,
            ];
        }

        // Only include positive "suitable" spray window rules if no unsuitable/caution trigger fired
        if (!$sprayNegativeMatched) {
            foreach ($deferredSuitableSpray as $rule) {
                $matched[] = $this->buildRuleAdvisoryPayload($rule, $fc, $metrics);
            }
        }

        // Crop-Stage Advisory module (always generated when a growth stage is selected)
        if ($fc !== null && !empty($fc['current_stage_id'])) {
            $dasText = $fc['days_after_sowing'] !== null ? ' (' . (int) $fc['days_after_sowing'] . ' days after sowing)' : '';
            $matched[] = [
                'rule_id' => null,
                'advisory_type' => 'crop_stage',
                'title' => $fc['crop_name'] . ' — ' . $fc['stage_name'] . ' Stage Guidance',
                'summary' => (string) $fc['general_guidance'],
                'explanation' => 'Importance of ' . $fc['stage_name'] . $dasText . ': ' . $fc['stage_importance']
                    . ' Sensitivities — Irrigation: ' . $fc['irrigation_sensitivity']
                    . ', Spray: ' . $fc['spray_sensitivity']
                    . ', Frost: ' . $fc['frost_vulnerability'] . '.',
                'severity' => in_array('critical', [$fc['irrigation_sensitivity'], $fc['frost_vulnerability']], true) ? 'high' : 'info',
                'suitability_status' => 'info',
                'source_name' => 'Verified Crop Stage Knowledge Base',
                'validity_hours' => 48,
            ];
        }

        // Ensure Irrigation context is surfaced when stage sensitivity is high/critical and no rule fired
        $hasIrrig = false;
        foreach ($matched as $m) {
            if ($m['advisory_type'] === 'irrigation') {
                $hasIrrig = true;
                break;
            }
        }
        if (!$hasIrrig && $fc !== null && in_array($fc['irrigation_sensitivity'] ?? '', ['high', 'critical'], true)) {
            $et0Text = $metrics['et0_mm'] !== null ? $metrics['et0_mm'] . ' mm/day' : 'N/A';
            $rain24Text = $metrics['forecast_rain_24h_mm'] . ' mm';
            $matched[] = [
                'rule_id' => null,
                'advisory_type' => 'irrigation',
                'title' => 'Critical Moisture Stage: ' . $fc['crop_name'] . ' (' . ($fc['stage_name'] ?? 'Active Stage') . ')',
                'summary' => 'Current stage has ' . $fc['irrigation_sensitivity'] . ' moisture sensitivity. Check field soil moisture alongside forecasted 24h rain (' . $rain24Text . ') and ET₀ (' . $et0Text . ').',
                'explanation' => 'No extreme rain or ET₀ threshold rule fired, but your crop stage (' . ($fc['stage_name'] ?? '') . ') is sensitive to moisture deficit. Farm irrigation source: ' . ($farm['irrigation_source'] ?? 'recorded') . '.',
                'severity' => $fc['irrigation_sensitivity'] === 'critical' ? 'moderate' : 'info',
                'suitability_status' => 'info',
                'source_name' => 'Crop Stage Sensitivity + Open-Meteo ET₀',
                'validity_hours' => 24,
            ];
        }

        return $matched;
    }

    private function ruleAppliesToCropStage(array $rule, ?int $cropId, ?int $stageId): bool
    {
        $ruleCropId = $rule['crop_id'] !== null ? (int) $rule['crop_id'] : null;
        $ruleStageId = $rule['crop_stage_id'] !== null ? (int) $rule['crop_stage_id'] : null;

        if ($ruleCropId !== null && $cropId !== $ruleCropId) {
            return false;
        }
        if ($ruleStageId !== null && $stageId !== $ruleStageId) {
            return false;
        }
        return true;
    }

    private function ruleConditionMatches(array $rule, array $metrics): bool
    {
        $op = (string) $rule['operator'];
        if ($op === 'always') {
            return true;
        }

        $metricKey = (string) $rule['condition_metric'];
        if (!array_key_exists($metricKey, $metrics) || $metrics[$metricKey] === null) {
            return false;
        }

        $actual = (float) $metrics[$metricKey];
        $min = $rule['threshold_min'] !== null ? (float) $rule['threshold_min'] : null;
        $max = $rule['threshold_max'] !== null ? (float) $rule['threshold_max'] : null;

        if ($min === null) {
            return false;
        }

        return match ($op) {
            '>' => $actual > $min,
            '>=' => $actual >= $min,
            '<' => $actual < $min,
            '<=' => $actual <= $min,
            '=' => abs($actual - $min) < 0.0001,
            '!=' => abs($actual - $min) >= 0.0001,
            'between' => $max !== null && $actual >= $min && $actual <= $max,
            default => false,
        };
    }

    private function buildRuleAdvisoryPayload(array $rule, ?array $fc, array $metrics): array
    {
        $cropPrefix = $fc !== null ? ($fc['crop_name'] . ': ') : '';
        $metricKey = (string) $rule['condition_metric'];
        $observedVal = isset($metrics[$metricKey]) && $metrics[$metricKey] !== null ? (string) $metrics[$metricKey] : 'N/A';

        $staleNote = !empty($metrics['is_stale'])
            ? ' [Warning: Evaluated on cached weather from ' . ($metrics['weather_fetched_at'] ?? 'earlier') . '.]'
            : '';

        return [
            'rule_id' => (int) $rule['id'],
            'advisory_type' => (string) $rule['advisory_type'],
            'title' => $cropPrefix . $rule['title'],
            'summary' => (string) $rule['recommendation_text'],
            'explanation' => $rule['reason_text'] . ' (Observed ' . $metricKey . ': ' . $observedVal . ')' . $staleNote,
            'severity' => (string) $rule['severity'],
            'suitability_status' => (string) $rule['suitability_status'],
            'source_name' => (string) $rule['source_reference'],
            'validity_hours' => max(1, (int) ($rule['validity_hours'] ?? 24)),
        ];
    }

    private function persistAdvisory(
        array $adv,
        int $farmId,
        int $farmerId,
        ?array $fc,
        int $weatherRecordId,
        array $metrics,
        ?int $actorUserId
    ): array {
        $farmCropId = $fc !== null ? (int) $fc['farm_crop_id'] : null;
        $cropId = $fc !== null ? (int) $fc['crop_id'] : null;
        $stageId = ($fc !== null && !empty($fc['current_stage_id'])) ? (int) $fc['current_stage_id'] : null;

        // Prevent duplicate identical active advisories for the same farm/crop/title while still valid
        $dupStmt = $this->pdo->prepare(
            "SELECT id, valid_from, valid_until FROM advisories
             WHERE farm_id = :farm_id
               AND (farm_crop_id <=> :fc_id)
               AND advisory_type = :atype
               AND title = :title
               AND review_status IN ('approved', 'published')
               AND valid_until > NOW()
             ORDER BY id DESC
             LIMIT 1"
        );
        $dupStmt->execute([
            ':farm_id' => $farmId,
            ':fc_id' => $farmCropId,
            ':atype' => $adv['advisory_type'],
            ':title' => $adv['title'],
        ]);
        $existing = $dupStmt->fetch();

        if ($existing) {
            $advisoryId = (int) $existing['id'];
            $this->pdo->prepare(
                'UPDATE advisories
                 SET summary = :summary, explanation = :explanation, severity = :sev,
                     suitability_status = :suit, weather_record_id = :wx_id
                 WHERE id = :id'
            )->execute([
                ':summary' => $adv['summary'],
                ':explanation' => $adv['explanation'],
                ':sev' => $adv['severity'],
                ':suit' => $adv['suitability_status'],
                ':wx_id' => $weatherRecordId > 0 ? $weatherRecordId : null,
                ':id' => $advisoryId,
            ]);
            $validFrom = $existing['valid_from'];
            $validUntil = $existing['valid_until'];
        } else {
            $validFrom = date('Y-m-d H:i:s');
            $validUntil = date('Y-m-d H:i:s', time() + ($adv['validity_hours'] * 3600));

            $ins = $this->pdo->prepare(
                'INSERT INTO advisories (
                    farm_id, farm_crop_id, crop_id, crop_stage_id, rule_id, weather_record_id,
                    advisory_type, title, summary, explanation, severity, suitability_status,
                    source_name, valid_from, valid_until, review_status, is_expert_authored, created_by
                 ) VALUES (
                    :farm_id, :fc_id, :crop_id, :stage_id, :rule_id, :wx_id,
                    :atype, :title, :summary, :explanation, :sev, :suit,
                    :src, :vfrom, :vuntil, "published", 0, :created_by
                 )'
            );
            $ins->execute([
                ':farm_id' => $farmId,
                ':fc_id' => $farmCropId,
                ':crop_id' => $cropId,
                ':stage_id' => $stageId,
                ':rule_id' => $adv['rule_id'],
                ':wx_id' => $weatherRecordId > 0 ? $weatherRecordId : null,
                ':atype' => $adv['advisory_type'],
                ':title' => $adv['title'],
                ':summary' => $adv['summary'],
                ':explanation' => $adv['explanation'],
                ':sev' => $adv['severity'],
                ':suit' => $adv['suitability_status'],
                ':src' => $adv['source_name'],
                ':vfrom' => $validFrom,
                ':vuntil' => $validUntil,
                ':created_by' => $actorUserId,
            ]);
            $advisoryId = (int) $this->pdo->lastInsertId();

            // Write immutable evaluation trace into advisory_logs
            $this->pdo->prepare(
                'INSERT INTO advisory_logs (advisory_id, farm_id, farmer_id, rule_id, weather_snapshot, evaluation_notes)
                 VALUES (:adv_id, :farm_id, :farmer_id, :rule_id, :wx_snap, :notes)'
            )->execute([
                ':adv_id' => $advisoryId,
                ':farm_id' => $farmId,
                ':farmer_id' => $farmerId,
                ':rule_id' => $adv['rule_id'],
                ':wx_snap' => json_encode($metrics, JSON_UNESCAPED_UNICODE),
                ':notes' => $adv['explanation'],
            ]);

            $this->notificationService->notifyFromAdvisory(
                array_merge($adv, ['id' => $advisoryId]),
                $farmerId,
                $farmId
            );
        }

        return array_merge($adv, [
            'id' => $advisoryId,
            'farm_id' => $farmId,
            'crop_name' => $fc['crop_name'] ?? null,
            'stage_name' => $fc['stage_name'] ?? null,
            'valid_from' => $validFrom,
            'valid_until' => $validUntil,
        ]);
    }
}

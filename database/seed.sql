-- ============================================================================
-- Crop-Specific Weather & Spray Advisory App
-- Initial Seed Data (Idempotent)
-- ============================================================================
-- Note: Demo/initial user accounts are created via registration or
--       database/seed_users.php using PHP password_hash() to ensure valid
--       cryptographic bcrypt hashes rather than hardcoded SQL placeholders.
-- ============================================================================

USE `crop_weather_advisory`;

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. Locations (State -> District -> Block -> Village with coordinates)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `locations` (`state`, `district`, `block`, `village`, `pincode`, `latitude`, `longitude`) VALUES
('Odisha', 'Cuttack', 'Salepur', 'Salepur', '754202', 20.476500, 86.110800),
('Odisha', 'Cuttack', 'Athagarh', 'Athagarh', '754029', 20.528400, 85.622700),
('Odisha', 'Khordha', 'Bhubaneswar', 'Kausalyaganga', '751002', 20.193200, 85.854800),
('Odisha', 'Bargarh', 'Attabira', 'Attabira', '768027', 21.372400, 83.776400),
('Odisha', 'Sambalpur', 'Dhankauda', 'Burla', '768017', 21.503400, 83.873200),
('Punjab', 'Ludhiana', 'Ludhiana-I', 'Baddowal', '142021', 30.869800, 75.747800),
('Punjab', 'Patiala', 'Nabha', 'Rohti', '147201', 30.376500, 76.152800),
('Madhya Pradesh', 'Sehore', 'Ashta', 'Kothri', '466116', 23.021900, 76.716600),
('Maharashtra', 'Nagpur', 'Hingna', 'Wanadongri', '441110', 21.101400, 78.979400),
('Maharashtra', 'Nashik', 'Niphad', 'Pimpalgaon', '422209', 20.167800, 73.987500);

-- ----------------------------------------------------------------------------
-- 2. Crops (Paddy, Wheat, Maize, Cotton, Pulses, Vegetables)
-- ----------------------------------------------------------------------------
INSERT INTO `crops` (`crop_code`, `name`, `category`, `growing_season`, `description`, `agronomic_notes`, `min_temp_c`, `max_temp_c`, `frost_sensitive`, `water_requirement_mm`) VALUES
(
    'PADDY',
    'Paddy (Rice)',
    'cereal',
    'kharif',
    'Staple cereal crop cultivated under lowland irrigated or rainfed bunded ecosystems.',
    'Maintain recommended standing water depth only during sensitive vegetative and reproductive stages; avoid spraying during active pollination hours.',
    15.00, 38.00, 1, '1100-1400 mm'
),
(
    'WHEAT',
    'Wheat',
    'cereal',
    'rabi',
    'Major winter cereal crop grown in well-drained alluvial and loamy soils.',
    'Crown Root Initiation (CRI) at 20-25 DAS is a critical moisture-sensitive stage. Terminal heat or sudden frost during grain filling affects yield.',
    4.00, 32.00, 1, '450-650 mm'
),
(
    'MAIZE',
    'Maize',
    'cereal',
    'kharif',
    'Versatile coarse cereal grown across Kharif and Rabi seasons with sensitivity to both waterlogging and moisture stress.',
    'Ensure proper field drainage during heavy rainfall events; tasseling and silking stages are critical for moisture availability.',
    10.00, 36.00, 1, '500-800 mm'
),
(
    'COTTON',
    'Cotton',
    'cash_crop',
    'kharif',
    'Long-duration commercial fiber crop suited to deep black and loamy soils.',
    'Square formation and boll development require balanced moisture; avoid foliar sprays when wind gusts increase spray drift risk.',
    15.00, 40.00, 1, '700-1200 mm'
),
(
    'PULSES_MOONG',
    'Pulses (Green Gram / Moong)',
    'pulse',
    'zaid',
    'Short-duration leguminous crop fixing atmospheric nitrogen and fitting well in crop rotations.',
    'Sensitive to waterlogging; moderate irrigation at branching and pod development supports uniform pod filling.',
    14.00, 38.00, 1, '300-450 mm'
),
(
    'VEG_TOMATO',
    'Vegetables (Tomato)',
    'vegetable',
    'all_season',
    'High-value horticultural crop sensitive to frost, high humidity fungal pressure, and blossom drop under extreme heat.',
    'Avoid overhead irrigation during high-humidity blight-conducive periods; protect seedlings and flowering plants when night temperatures drop sharply.',
    10.00, 34.00, 1, '400-600 mm'
)
ON DUPLICATE KEY UPDATE
    `description` = VALUES(`description`),
    `agronomic_notes` = VALUES(`agronomic_notes`);

-- ----------------------------------------------------------------------------
-- 3. Crop Growth Stages (Configurable per crop)
-- ----------------------------------------------------------------------------
-- Paddy stages
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 1, 'Nursery & Transplanting', 0, 25, 'Establishes uniform seedling stand and healthy root anchorage.', 'high', 'moderate', 'moderate', 'Keep nursery soil moist without submerging tender seedlings; inspect seedlings before transplanting.' FROM crops WHERE crop_code = 'PADDY';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 2, 'Active Tillering', 26, 50, 'Determines productive panicle count per square meter.', 'high', 'moderate', 'low', 'Maintain shallow moisture and monitor leaf folders or stem borer incidence per local KVK threshold.' FROM crops WHERE crop_code = 'PADDY';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 3, 'Panicle Initiation & Booting', 51, 75, 'Reproductive structures form; moisture stress directly reduces spikelet number.', 'critical', 'high', 'high', 'Avoid moisture stress during booting; follow label-approved wind and rain windows before any field spray.' FROM crops WHERE crop_code = 'PADDY';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 4, 'Flowering & Anthesis', 76, 95, 'Pollination occurs during morning hours; highly sensitive to spray disturbance and washout.', 'critical', 'avoid_flowering', 'high', 'Avoid spraying during active morning anthesis to protect pollinators and prevent spikelet sterility.' FROM crops WHERE crop_code = 'PADDY';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 5, 'Grain Filling & Maturity', 96, 130, 'Starch accumulation and ripening determine final grain weight and milling quality.', 'moderate', 'high', 'moderate', 'Gradually drain standing water 10-15 days before harvest for uniform ripening.' FROM crops WHERE crop_code = 'PADDY';

-- Wheat stages
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 1, 'Germination & Crown Root Initiation (CRI)', 0, 25, 'Crown roots develop ~21 DAS and govern tiller survival and nutrient uptake.', 'critical', 'moderate', 'moderate', 'Provide timely first irrigation around 20-25 DAS if rainfall has not occurred.' FROM crops WHERE crop_code = 'WHEAT';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 2, 'Tillering & Jointing', 26, 60, 'Vegetative canopy expansion and stem elongation set ear-bearing capacity.', 'high', 'moderate', 'moderate', 'Schedule weed management per approved local recommendations only in calm, dry weather.' FROM crops WHERE crop_code = 'WHEAT';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 3, 'Booting & Heading', 61, 85, 'Ear emergence requires adequate soil moisture and protection from sudden cold snaps.', 'critical', 'high', 'high', 'Monitor minimum night temperatures closely and avoid moisture deficit during ear emergence.' FROM crops WHERE crop_code = 'WHEAT';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 4, 'Flowering & Milk Stage', 86, 105, 'Pollination and early kernel filling are highly vulnerable to frost and high winds.', 'critical', 'avoid_flowering', 'critical', 'Avoid foliar sprays during flowering; use light evening irrigation only if expert frost alert is issued.' FROM crops WHERE crop_code = 'WHEAT';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 5, 'Dough & Physiological Maturity', 106, 135, 'Kernel hardening; excessive wind or late heavy irrigation increases lodging risk.', 'low', 'high', 'low', 'Withhold irrigation during hard dough stage and avoid spraying near harvest interval.' FROM crops WHERE crop_code = 'WHEAT';

-- Maize stages
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 1, 'Emergence & Seedling', 0, 20, 'Uniform early stand is critical; maize seedlings do not tolerate standing water.', 'moderate', 'moderate', 'high', 'Ensure surface drainage channels are clear before forecasted heavy rain.' FROM crops WHERE crop_code = 'MAIZE';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 2, 'Knee-High Vegetative', 21, 45, 'Rapid stalk and leaf area growth determines photosynthetic capacity.', 'high', 'moderate', 'moderate', 'Monitor whorl foliage and avoid any spraying ahead of forecasted rain showers.' FROM crops WHERE crop_code = 'MAIZE';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 3, 'Tasseling & Silking', 46, 68, 'Most moisture-sensitive stage; drought or heat stress causes poor cob fertilization.', 'critical', 'avoid_flowering', 'high', 'Prioritize moisture conservation/irrigation if dry spell coincides with silking.' FROM crops WHERE crop_code = 'MAIZE';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 4, 'Grain Filling & Maturity', 69, 105, 'Kernel weight accumulation and husk drying.', 'moderate', 'high', 'moderate', 'Prevent waterlogging and prepare for dry-weather harvesting.' FROM crops WHERE crop_code = 'MAIZE';

-- Cotton stages
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 1, 'Seedling & Vegetative', 0, 35, 'Early root and branch frame establishment.', 'moderate', 'moderate', 'high', 'Keep field weed-free and avoid water stagnation in early seedling rows.' FROM crops WHERE crop_code = 'COTTON';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 2, 'Square Formation & Flowering', 36, 85, 'Buds and flowers form; stress triggers square shedding.', 'critical', 'avoid_flowering', 'high', 'Maintain even soil moisture; spray only under calm wind conditions if ETL thresholds are met per expert advice.' FROM crops WHERE crop_code = 'COTTON';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 3, 'Boll Development & Bursting', 86, 150, 'Fiber elongation and boll opening require dry weather near picking.', 'high', 'high', 'high', 'Avoid excessive late irrigation once boll bursting begins to prevent boll rot.' FROM crops WHERE crop_code = 'COTTON';

-- Pulses (Green Gram) stages
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 1, 'Vegetative & Branching', 0, 25, 'Establishes nodulation and flowering branches.', 'moderate', 'moderate', 'high', 'Ensure well-drained soil; excess moisture impairs root nodules.' FROM crops WHERE crop_code = 'PULSES_MOONG';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 2, 'Flowering & Pod Initiation', 26, 48, 'Moisture stress or harsh wind reduces pod set.', 'critical', 'avoid_flowering', 'high', 'Avoid spraying during peak bloom to safeguard pollinating insects.' FROM crops WHERE crop_code = 'PULSES_MOONG';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 3, 'Pod Filling & Harvest', 49, 70, 'Seed development and uniform pod drying.', 'low', 'high', 'moderate', 'Withhold irrigation during pod ripening; harvest in dry weather.' FROM crops WHERE crop_code = 'PULSES_MOONG';

-- Vegetables (Tomato) stages
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 1, 'Transplanting & Establishment', 0, 20, 'Tender transplants need root moisture and frost/heat protection.', 'high', 'moderate', 'critical', 'Water gently around root zone; protect young plants if cold wave alert is active.' FROM crops WHERE crop_code = 'VEG_TOMATO';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 2, 'Flowering & Fruit Set', 21, 55, 'Blossom retention depends on moderate temperatures and consistent moisture.', 'critical', 'avoid_flowering', 'critical', 'Maintain consistent root moisture to reduce blossom-end rot; avoid spraying in hot midday or windy hours.' FROM crops WHERE crop_code = 'VEG_TOMATO';
INSERT IGNORE INTO `crop_stages` (`crop_id`, `stage_order`, `stage_name`, `typical_days_start`, `typical_days_end`, `stage_importance`, `irrigation_sensitivity`, `spray_sensitivity`, `frost_vulnerability`, `general_guidance`)
SELECT id, 3, 'Fruiting & Picking', 56, 110, 'Active harvesting requires strict adherence to pre-harvest intervals.', 'high', 'high', 'high', 'Avoid overhead wetting in humid weather and follow official pre-harvest waiting periods on any product label.' FROM crops WHERE crop_code = 'VEG_TOMATO';

-- ----------------------------------------------------------------------------
-- 4. Advisory Rules (Configurable, expert-reviewed reference rules)
--    Note: Agricultural experts / admins should review and customize these
--    thresholds in Admin -> Advisory Rules for local agro-climatic zones.
-- ----------------------------------------------------------------------------
INSERT INTO `advisory_rules` (
    `rule_code`, `advisory_type`, `crop_id`, `crop_stage_id`, `title`,
    `severity`, `suitability_status`, `condition_metric`, `operator`,
    `threshold_min`, `threshold_max`, `recommendation_text`, `reason_text`,
    `source_reference`, `validity_hours`, `approval_status`, `is_active`
) VALUES
(
    'SPRAY_HIGH_GUSTS', 'spray', NULL, NULL,
    'Unsuitable for Spraying: High Wind Gusts',
    'high', 'unsuitable', 'wind_gusts_kmh', '>', 15.00, NULL,
    'Postpone foliar spraying until wind gusts subside below safe drift limits. Follow official product label wind restrictions.',
    'Wind gusts above 15 km/h cause significant spray drift, uneven canopy coverage, and off-target environmental risk.',
    'IMD Agromet & CIB&RC General Spray Practice Guidelines (Expert Baseline)', 12, 'approved', 1
),
(
    'SPRAY_HIGH_RAIN_PROB', 'spray', NULL, NULL,
    'Unsuitable for Spraying: High Rainfall Probability',
    'high', 'unsuitable', 'rain_probability', '>=', 50.00, NULL,
    'Delay spraying operations until a dry weather window is confirmed. Check product label rainfastness guidance.',
    'A rainfall probability of 50% or higher increases the risk of chemical wash-off, reduced efficacy, and field runoff.',
    'IMD Agromet Advisory Bulletin — General Crop Protection Guidance', 12, 'approved', 1
),
(
    'SPRAY_EXTREME_HEAT', 'spray', NULL, NULL,
    'Caution for Spraying: High Ambient Temperature',
    'moderate', 'caution', 'temperature_c', '>', 35.00, NULL,
    'Avoid midday spraying; schedule operations only during cooler early morning or late afternoon calm windows per label instructions.',
    'Temperatures above 35°C accelerate droplet evaporation, increase volatilization, and can cause phytotoxicity on foliage.',
    'ICAR General Agronomic Spray Safety Reference', 12, 'approved', 1
),
(
    'SPRAY_OPTIMAL_WINDOW', 'spray', NULL, NULL,
    'Favorable Weather Window for Field Operations',
    'info', 'suitable', 'wind_speed_kmh', '<=', 10.00, NULL,
    'Weather parameters appear relatively calm for scheduled field inspection or label-compliant spraying, provided no rain or crop flowering restriction applies.',
    'Wind speeds at or below 10 km/h with low rain risk minimize drift and wash-off.',
    'IMD Agromet General Field Operations Baseline', 6, 'approved', 1
),
(
    'IRRIG_RAIN_EXPECTED', 'irrigation', NULL, NULL,
    'Hold Irrigation: Significant Rainfall Forecasted',
    'moderate', 'info', 'forecast_rain_24h_mm', '>=', 10.00, NULL,
    'Defer scheduled irrigation and ensure field drainage channels remain clear to utilize incoming rainfall effectively.',
    'Forecasted rainfall of 10 mm or more within 24 hours can meet short-term crop water demand and prevent waterlogging.',
    'ICAR Water Management & IMD Agromet Guidance', 24, 'approved', 1
),
(
    'IRRIG_HIGH_ET0', 'irrigation', NULL, NULL,
    'High Evapotranspiration Demand — Monitor Soil Moisture',
    'high', 'alert', 'et0_mm', '>=', 5.50, NULL,
    'Check root-zone moisture closely and prioritize irrigation for crops in critical vegetative or reproductive stages.',
    'Reference evapotranspiration (ET₀) at or above 5.5 mm/day indicates rapid moisture depletion from soil and crop canopy.',
    'FAO-56 ET₀ & ICAR Irrigation Scheduling Reference', 24, 'approved', 1
),
(
    'FROST_CRITICAL_TOMATO', 'frost',
    (SELECT id FROM crops WHERE crop_code = 'VEG_TOMATO' LIMIT 1), NULL,
    'Frost Risk Alert for Tomato Crop',
    'critical', 'alert', 'forecast_temp_min_c', '<=', 4.00, NULL,
    'Apply protective measures recommended by local horticulture experts such as mulching, low-tunnel covers, or light evening soil moistening.',
    'Forecasted minimum temperatures of 4°C or lower pose severe cellular freeze injury risk to tender vegetable crops like tomato.',
    'ICAR / State Agricultural University Cold Wave Advisory', 24, 'approved', 1
),
(
    'FROST_GENERAL_WARNING', 'frost', NULL, NULL,
    'Low-Temperature / Ground Frost Watch',
    'high', 'alert', 'forecast_temp_min_c', '<=', 5.00, NULL,
    'Inspect frost-sensitive crops and prepare verified protective covers or light irrigation practices as advised by your local KVK.',
    'Minimum temperatures dropping to 5°C or below can trigger ground frost in clear, calm night conditions.',
    'IMD Cold Wave & Agromet Advisory Reference', 24, 'approved', 1
),
(
    'WHEAT_CRI_IRRIGATION_REVIEW', 'irrigation',
    (SELECT id FROM crops WHERE crop_code = 'WHEAT' LIMIT 1),
    (SELECT id FROM crop_stages WHERE stage_name LIKE '%Crown Root Initiation%' LIMIT 1),
    'Wheat CRI Stage Moisture Check (Pending Expert Review)',
    'high', 'alert', 'et0_mm', '>=', 3.00, NULL,
    'Verify soil moisture at Crown Root Initiation (20-25 DAS) and apply timely light irrigation if dry conditions persist.',
    'Crown Root Initiation is the most moisture-sensitive stage in wheat for nodal root and tiller development.',
    'ICAR-IIWBR Wheat Production Advisory (Pending Local KVK Sign-off)', 48, 'pending_review', 1
)
ON DUPLICATE KEY UPDATE
    `title` = VALUES(`title`),
    `recommendation_text` = VALUES(`recommendation_text`);

-- ----------------------------------------------------------------------------
-- 5. System Settings
-- ----------------------------------------------------------------------------
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('weather_primary_source', 'open_meteo', 'Primary weather provider (open_meteo or imd)'),
('weather_cache_ttl_seconds', '1800', 'Weather cache validity duration in seconds'),
('advisory_auto_generate', '1', 'Automatically evaluate approved rules on weather refresh'),
('imd_integration_status', 'disabled_no_key', 'Current IMD API integration status'),
('default_language', 'en', 'Default application language code (en, hi, or)'),
('support_email', 'support@agripulse.local', 'Public contact support email address')
ON DUPLICATE KEY UPDATE
    `description` = VALUES(`description`);

-- ============================================================================
-- Crop-Specific Weather & Spray Advisory App
-- Database Schema (MySQL 8.0+)
-- Charset: utf8mb4 | Engine: InnoDB
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `crop_weather_advisory`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `crop_weather_advisory`;

SET NAMES utf8mb4;
SET time_zone = '+05:30';

-- ----------------------------------------------------------------------------
-- 1. users: Core authentication & role-based access control
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `phone` VARCHAR(20) NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('farmer', 'admin') NOT NULL DEFAULT 'farmer',
    `preferred_lang` ENUM('en', 'hi', 'or') NOT NULL DEFAULT 'en',
    `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    `last_login_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_email` (`email`),
    UNIQUE KEY `uk_users_phone` (`phone`),
    KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. locations: Hierarchical Indian administrative location directory
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `locations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `state` VARCHAR(100) NOT NULL,
    `district` VARCHAR(100) NOT NULL,
    `block` VARCHAR(100) NOT NULL,
    `village` VARCHAR(100) NOT NULL,
    `pincode` VARCHAR(10) NULL,
    `latitude` DECIMAL(9,6) NULL,
    `longitude` DECIMAL(9,6) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_location_hierarchy` (`state`, `district`, `block`, `village`),
    KEY `idx_locations_state_district` (`state`, `district`),
    KEY `idx_locations_block` (`block`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. farmer_profiles: Extended personal & location profile for farmers (1:1)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `farmer_profiles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `location_id` BIGINT UNSIGNED NULL,
    `address_line` VARCHAR(255) NULL,
    `experience_years` SMALLINT UNSIGNED NULL,
    `farming_type` ENUM('irrigated', 'rainfed', 'mixed') NOT NULL DEFAULT 'mixed',
    `sms_opt_in` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_farmer_profiles_user` (`user_id`),
    KEY `idx_farmer_profiles_location` (`location_id`),
    CONSTRAINT `fk_farmer_profiles_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_farmer_profiles_location`
        FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. farms: Individual farm plots with geographic coordinates (1:N with users)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `farms` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farmer_id` BIGINT UNSIGNED NOT NULL,
    `location_id` BIGINT UNSIGNED NULL,
    `farm_name` VARCHAR(120) NOT NULL,
    `latitude` DECIMAL(9,6) NOT NULL,
    `longitude` DECIMAL(9,6) NOT NULL,
    `area_hectares` DECIMAL(8,2) NOT NULL DEFAULT 1.00,
    `soil_type` VARCHAR(80) NULL,
    `irrigation_source` ENUM('canal', 'borewell', 'rainfed', 'drip', 'sprinkler', 'pond', 'other') NOT NULL DEFAULT 'rainfed',
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_farmer_farm_name` (`farmer_id`, `farm_name`),
    KEY `idx_farms_farmer_active` (`farmer_id`, `is_active`),
    KEY `idx_farms_location` (`location_id`),
    KEY `idx_farms_coords` (`latitude`, `longitude`),
    CONSTRAINT `fk_farms_farmer`
        FOREIGN KEY (`farmer_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_farms_location`
        FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. crops: Master crop catalog managed by agricultural admins
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `crops` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `crop_code` VARCHAR(40) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `category` ENUM('cereal', 'pulse', 'oilseed', 'cash_crop', 'vegetable', 'fruit', 'spice', 'other') NOT NULL,
    `growing_season` ENUM('kharif', 'rabi', 'zaid', 'perennial', 'all_season') NOT NULL,
    `description` TEXT NOT NULL,
    `agronomic_notes` TEXT NULL,
    `min_temp_c` DECIMAL(5,2) NULL,
    `max_temp_c` DECIMAL(5,2) NULL,
    `frost_sensitive` TINYINT(1) NOT NULL DEFAULT 0,
    `water_requirement_mm` VARCHAR(60) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_crops_code` (`crop_code`),
    UNIQUE KEY `uk_crops_name` (`name`),
    KEY `idx_crops_category_season` (`category`, `growing_season`),
    KEY `idx_crops_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. crop_stages: Configurable growth stages per crop (1:N with crops)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `crop_stages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `crop_id` BIGINT UNSIGNED NOT NULL,
    `stage_order` TINYINT UNSIGNED NOT NULL,
    `stage_name` VARCHAR(100) NOT NULL,
    `typical_days_start` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `typical_days_end` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    `stage_importance` TEXT NOT NULL,
    `irrigation_sensitivity` ENUM('low', 'moderate', 'high', 'critical') NOT NULL DEFAULT 'moderate',
    `spray_sensitivity` ENUM('low', 'moderate', 'high', 'avoid_flowering') NOT NULL DEFAULT 'moderate',
    `frost_vulnerability` ENUM('low', 'moderate', 'high', 'critical') NOT NULL DEFAULT 'moderate',
    `general_guidance` TEXT NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_crop_stage_order` (`crop_id`, `stage_order`),
    UNIQUE KEY `uk_crop_stage_name` (`crop_id`, `stage_name`),
    KEY `idx_crop_stages_crop_active` (`crop_id`, `is_active`),
    CONSTRAINT `fk_crop_stages_crop`
        FOREIGN KEY (`crop_id`) REFERENCES `crops` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. farm_crops: Crops planted on specific farms with sowing date & stage
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `farm_crops` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farm_id` BIGINT UNSIGNED NOT NULL,
    `crop_id` BIGINT UNSIGNED NOT NULL,
    `current_stage_id` BIGINT UNSIGNED NULL,
    `sowing_date` DATE NOT NULL,
    `expected_harvest_date` DATE NULL,
    `planted_area_hectares` DECIMAL(8,2) NULL,
    `status` ENUM('active', 'harvested', 'failed', 'archived') NOT NULL DEFAULT 'active',
    `notes` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_farm_crop_sowing` (`farm_id`, `crop_id`, `sowing_date`),
    KEY `idx_farm_crops_farm_status` (`farm_id`, `status`),
    KEY `idx_farm_crops_crop` (`crop_id`),
    KEY `idx_farm_crops_stage` (`current_stage_id`),
    CONSTRAINT `fk_farm_crops_farm`
        FOREIGN KEY (`farm_id`) REFERENCES `farms` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_farm_crops_crop`
        FOREIGN KEY (`crop_id`) REFERENCES `crops` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_farm_crops_stage`
        FOREIGN KEY (`current_stage_id`) REFERENCES `crop_stages` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. weather_records: Cached real-time weather observations per farm
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `weather_records` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farm_id` BIGINT UNSIGNED NOT NULL,
    `source` ENUM('open_meteo', 'imd') NOT NULL DEFAULT 'open_meteo',
    `latitude` DECIMAL(9,6) NOT NULL,
    `longitude` DECIMAL(9,6) NOT NULL,
    `temperature_c` DECIMAL(5,2) NULL,
    `apparent_temp_c` DECIMAL(5,2) NULL,
    `relative_humidity` TINYINT UNSIGNED NULL,
    `precipitation_mm` DECIMAL(6,2) NULL,
    `rain_probability` TINYINT UNSIGNED NULL,
    `wind_speed_kmh` DECIMAL(6,2) NULL,
    `wind_gusts_kmh` DECIMAL(6,2) NULL,
    `wind_direction_deg` SMALLINT UNSIGNED NULL,
    `weather_code` SMALLINT UNSIGNED NULL,
    `weather_condition` VARCHAR(100) NULL,
    `et0_mm` DECIMAL(6,2) NULL,
    `raw_payload` JSON NULL,
    `observed_at` DATETIME NOT NULL,
    `fetched_at` DATETIME NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `fetch_status` ENUM('success', 'stale', 'error') NOT NULL DEFAULT 'success',
    `error_message` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_weather_farm_fetched` (`farm_id`, `fetched_at`),
    KEY `idx_weather_expires` (`expires_at`),
    KEY `idx_weather_status` (`fetch_status`),
    CONSTRAINT `fk_weather_records_farm`
        FOREIGN KEY (`farm_id`) REFERENCES `farms` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. weather_forecasts: Hourly and 7-day daily forecast slots per farm
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `weather_forecasts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farm_id` BIGINT UNSIGNED NOT NULL,
    `weather_record_id` BIGINT UNSIGNED NULL,
    `source` ENUM('open_meteo', 'imd') NOT NULL DEFAULT 'open_meteo',
    `forecast_type` ENUM('hourly', 'daily') NOT NULL,
    `forecast_time` DATETIME NOT NULL,
    `temp_c` DECIMAL(5,2) NULL,
    `temp_min_c` DECIMAL(5,2) NULL,
    `temp_max_c` DECIMAL(5,2) NULL,
    `relative_humidity` TINYINT UNSIGNED NULL,
    `precipitation_mm` DECIMAL(6,2) NULL,
    `rain_probability` TINYINT UNSIGNED NULL,
    `wind_speed_kmh` DECIMAL(6,2) NULL,
    `wind_gusts_kmh` DECIMAL(6,2) NULL,
    `weather_code` SMALLINT UNSIGNED NULL,
    `weather_condition` VARCHAR(100) NULL,
    `et0_mm` DECIMAL(6,2) NULL,
    `fetched_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_farm_forecast_slot` (`farm_id`, `source`, `forecast_type`, `forecast_time`),
    KEY `idx_forecasts_lookup` (`farm_id`, `forecast_type`, `forecast_time`),
    KEY `idx_forecasts_record` (`weather_record_id`),
    CONSTRAINT `fk_weather_forecasts_farm`
        FOREIGN KEY (`farm_id`) REFERENCES `farms` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_weather_forecasts_record`
        FOREIGN KEY (`weather_record_id`) REFERENCES `weather_records` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. advisory_rules: Expert-configured & approved agronomic decision rules
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `advisory_rules` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `rule_code` VARCHAR(60) NOT NULL,
    `advisory_type` ENUM('spray', 'irrigation', 'frost', 'crop_stage', 'general') NOT NULL,
    `crop_id` BIGINT UNSIGNED NULL,
    `crop_stage_id` BIGINT UNSIGNED NULL,
    `title` VARCHAR(160) NOT NULL,
    `severity` ENUM('info', 'low', 'moderate', 'high', 'critical') NOT NULL DEFAULT 'moderate',
    `suitability_status` ENUM('suitable', 'caution', 'unsuitable', 'alert', 'info') NOT NULL DEFAULT 'info',
    `condition_metric` VARCHAR(60) NOT NULL,
    `operator` ENUM('>', '>=', '<', '<=', '=', '!=', 'between', 'always') NOT NULL,
    `threshold_min` DECIMAL(8,2) NULL,
    `threshold_max` DECIMAL(8,2) NULL,
    `recommendation_text` TEXT NOT NULL,
    `reason_text` TEXT NOT NULL,
    `source_reference` VARCHAR(200) NOT NULL,
    `validity_hours` SMALLINT UNSIGNED NOT NULL DEFAULT 24,
    `approval_status` ENUM('draft', 'pending_review', 'approved', 'rejected') NOT NULL DEFAULT 'pending_review',
    `approved_by` BIGINT UNSIGNED NULL,
    `approved_at` DATETIME NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_advisory_rules_code` (`rule_code`),
    KEY `idx_rules_lookup` (`advisory_type`, `crop_id`, `crop_stage_id`, `approval_status`, `is_active`),
    CONSTRAINT `fk_rules_crop`
        FOREIGN KEY (`crop_id`) REFERENCES `crops` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rules_stage`
        FOREIGN KEY (`crop_stage_id`) REFERENCES `crop_stages` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rules_approved_by`
        FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_rules_created_by`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. advisories: Generated or expert-published advisories for farms
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `advisories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `farm_id` BIGINT UNSIGNED NULL,
    `farm_crop_id` BIGINT UNSIGNED NULL,
    `crop_id` BIGINT UNSIGNED NULL,
    `crop_stage_id` BIGINT UNSIGNED NULL,
    `rule_id` BIGINT UNSIGNED NULL,
    `weather_record_id` BIGINT UNSIGNED NULL,
    `advisory_type` ENUM('spray', 'irrigation', 'frost', 'crop_stage', 'general') NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `summary` TEXT NOT NULL,
    `explanation` TEXT NOT NULL,
    `severity` ENUM('info', 'low', 'moderate', 'high', 'critical') NOT NULL DEFAULT 'info',
    `suitability_status` ENUM('suitable', 'caution', 'unsuitable', 'alert', 'info') NOT NULL DEFAULT 'info',
    `source_name` VARCHAR(180) NOT NULL,
    `valid_from` DATETIME NOT NULL,
    `valid_until` DATETIME NOT NULL,
    `review_status` ENUM('pending', 'approved', 'published', 'rejected', 'expired') NOT NULL DEFAULT 'published',
    `is_expert_authored` TINYINT(1) NOT NULL DEFAULT 0,
    `created_by` BIGINT UNSIGNED NULL,
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_advisories_farm_type` (`farm_id`, `advisory_type`, `valid_until`),
    KEY `idx_advisories_crop` (`crop_id`, `crop_stage_id`),
    KEY `idx_advisories_review` (`review_status`, `valid_until`),
    CONSTRAINT `fk_advisories_farm`
        FOREIGN KEY (`farm_id`) REFERENCES `farms` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_advisories_farm_crop`
        FOREIGN KEY (`farm_crop_id`) REFERENCES `farm_crops` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_advisories_crop`
        FOREIGN KEY (`crop_id`) REFERENCES `crops` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_advisories_stage`
        FOREIGN KEY (`crop_stage_id`) REFERENCES `crop_stages` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_advisories_rule`
        FOREIGN KEY (`rule_id`) REFERENCES `advisory_rules` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_advisories_weather`
        FOREIGN KEY (`weather_record_id`) REFERENCES `weather_records` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_advisories_created_by`
        FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_advisories_reviewed_by`
        FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. advisory_logs: Immutable trace of rule evaluations & weather snapshots
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `advisory_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `advisory_id` BIGINT UNSIGNED NOT NULL,
    `farm_id` BIGINT UNSIGNED NULL,
    `farmer_id` BIGINT UNSIGNED NULL,
    `rule_id` BIGINT UNSIGNED NULL,
    `weather_snapshot` JSON NULL,
    `evaluation_notes` TEXT NULL,
    `generated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_adv_logs_advisory` (`advisory_id`),
    KEY `idx_adv_logs_farmer_date` (`farmer_id`, `generated_at`),
    KEY `idx_adv_logs_farm` (`farm_id`),
    CONSTRAINT `fk_adv_logs_advisory`
        FOREIGN KEY (`advisory_id`) REFERENCES `advisories` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_adv_logs_farm`
        FOREIGN KEY (`farm_id`) REFERENCES `farms` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_adv_logs_farmer`
        FOREIGN KEY (`farmer_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_adv_logs_rule`
        FOREIGN KEY (`rule_id`) REFERENCES `advisory_rules` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. notifications: Deduplicated in-app alerts & admin announcements
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `farm_id` BIGINT UNSIGNED NULL,
    `advisory_id` BIGINT UNSIGNED NULL,
    `notification_type` ENUM('weather_warning', 'crop_advisory', 'frost_warning', 'irrigation_alert', 'admin_announcement') NOT NULL,
    `severity` ENUM('info', 'low', 'moderate', 'high', 'critical') NOT NULL DEFAULT 'info',
    `title` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `dedup_key` VARCHAR(128) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_notifications_user_dedup` (`user_id`, `dedup_key`),
    KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notifications_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_notifications_farm`
        FOREIGN KEY (`farm_id`) REFERENCES `farms` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_notifications_advisory`
        FOREIGN KEY (`advisory_id`) REFERENCES `advisories` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. audit_logs: Security & administrative activity audit trail
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(60) NULL,
    `entity_id` BIGINT UNSIGNED NULL,
    `details` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_user_action` (`user_id`, `action`, `created_at`),
    KEY `idx_audit_entity` (`entity_type`, `entity_id`),
    KEY `idx_audit_created` (`created_at`),
    CONSTRAINT `fk_audit_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. system_settings: Admin-configurable application & weather settings
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `system_settings` (
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT NULL,
    `description` VARCHAR(255) NULL,
    `updated_by` BIGINT UNSIGNED NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`),
    CONSTRAINT `fk_settings_updated_by`
        FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. contact_messages: Public contact form submissions
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `subject` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('new', 'reviewed', 'resolved') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_contact_status_created` (`status`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. password_resets: Single-use SHA-256 hashed password recovery tokens
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_password_resets_token` (`token_hash`),
    KEY `idx_password_resets_user` (`user_id`, `expires_at`),
    CONSTRAINT `fk_password_resets_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

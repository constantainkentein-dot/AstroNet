-- ============================================================================
-- ASTRONET E-Learning Astronomy Backend Database Schema
-- Engine: MySQL 8.0+ (InnoDB, utf8mb4)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `astronet_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `astronet_db`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Users & Authentication
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `full_name` VARCHAR(100) NULL DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `avatar_url` VARCHAR(255) NULL DEFAULT NULL,
  `total_xp` INT UNSIGNED NOT NULL DEFAULT 0,
  `email_verified_at` DATETIME NULL DEFAULT NULL,
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_total_xp` (`total_xp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `auth_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` VARCHAR(255) NULL DEFAULT NULL,
  `expires_at` DATETIME NOT NULL,
  `revoked_at` DATETIME NULL DEFAULT NULL,
  `last_used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_auth_tokens_hash` (`token_hash`),
  KEY `idx_auth_tokens_user_active` (`user_id`, `revoked_at`, `expires_at`),
  CONSTRAINT `fk_auth_tokens_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_verification_codes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `purpose` ENUM('password_reset', 'email_verification') NOT NULL DEFAULT 'password_reset',
  `code_hash` VARCHAR(255) NOT NULL,
  `reset_token_hash` CHAR(64) NULL DEFAULT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `expires_at` DATETIME NOT NULL,
  `verified_at` DATETIME NULL DEFAULT NULL,
  `reset_expires_at` DATETIME NULL DEFAULT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `request_ip` VARCHAR(45) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_evc_reset_token_hash` (`reset_token_hash`),
  KEY `idx_evc_user_purpose` (`user_id`, `purpose`, `used_at`),
  KEY `idx_evc_email_purpose` (`email`, `purpose`, `expires_at`),
  CONSTRAINT `fk_evc_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rate_limits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rate_key` VARCHAR(191) NOT NULL,
  `hits` INT UNSIGNED NOT NULL DEFAULT 1,
  `window_start` DATETIME NOT NULL,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rate_limits_key` (`rate_key`),
  KEY `idx_rate_limits_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Learning Topics, Materials & Celestial Profiles
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `learning_topics` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(100) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `description` TEXT NULL DEFAULT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_topics_slug` (`slug`),
  KEY `idx_topics_active_order` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `learning_materials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `topic_id` INT UNSIGNED NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `subtitle` VARCHAR(220) NULL DEFAULT NULL,
  `material_type` ENUM('planetarium', 'article') NOT NULL DEFAULT 'planetarium',
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
  `summary` TEXT NOT NULL,
  `content` LONGTEXT NOT NULL,
  `cover_image_url` VARCHAR(255) NULL DEFAULT NULL,
  `video_url` VARCHAR(255) NULL DEFAULT NULL,
  `estimated_read_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  `status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'published',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_materials_slug` (`slug`),
  KEY `idx_materials_topic_order` (`topic_id`, `status`, `sort_order`),
  KEY `idx_materials_type_status` (`material_type`, `status`),
  CONSTRAINT `fk_materials_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `learning_topics` (`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `celestial_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `material_id` INT UNSIGNED NOT NULL,
  `sector_name` VARCHAR(80) NOT NULL,
  `planet_label` VARCHAR(80) NOT NULL,
  `distance_label` VARCHAR(60) NOT NULL DEFAULT 'Distance from Sun',
  `distance_value` VARCHAR(80) NOT NULL,
  `rotation_time` VARCHAR(80) NOT NULL,
  `revolution_time` VARCHAR(80) NOT NULL,
  `temperature_info` TEXT NOT NULL,
  `atmosphere_info` TEXT NOT NULL,
  `geography_info` TEXT NOT NULL,
  `water_info` TEXT NOT NULL,
  `highlight_fact_label` VARCHAR(100) NULL DEFAULT NULL,
  `highlight_fact_value` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_celestial_material` (`material_id`),
  CONSTRAINT `fk_celestial_material`
    FOREIGN KEY (`material_id`) REFERENCES `learning_materials` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Quizzes, Questions, Options, Attempts & Answers
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `quizzes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `material_id` INT UNSIGNED NULL DEFAULT NULL,
  `topic_id` INT UNSIGNED NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NULL DEFAULT NULL,
  `passing_score` DECIMAL(5,2) NOT NULL DEFAULT 70.00,
  `time_limit_minutes` SMALLINT UNSIGNED NULL DEFAULT 15,
  `max_attempts` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `status` ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'published',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quizzes_slug` (`slug`),
  KEY `idx_quizzes_material` (`material_id`),
  KEY `idx_quizzes_topic_status` (`topic_id`, `status`),
  CONSTRAINT `fk_quizzes_material`
    FOREIGN KEY (`material_id`) REFERENCES `learning_materials` (`id`)
    ON DELETE SET NULL,
  CONSTRAINT `fk_quizzes_topic`
    FOREIGN KEY (`topic_id`) REFERENCES `learning_topics` (`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quiz_id` INT UNSIGNED NOT NULL,
  `question_text` TEXT NOT NULL,
  `difficulty` ENUM('mudah', 'sedang', 'sulit') NOT NULL DEFAULT 'sedang',
  `xp_reward` SMALLINT UNSIGNED NOT NULL DEFAULT 150,
  `explanation` TEXT NULL DEFAULT NULL,
  `sort_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_questions_quiz_order` (`quiz_id`, `is_active`, `sort_order`),
  CONSTRAINT `fk_questions_quiz`
    FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `question_options` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id` INT UNSIGNED NOT NULL,
  `option_key` CHAR(1) NOT NULL,
  `option_text` VARCHAR(500) NOT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_question_option_key` (`question_id`, `option_key`),
  KEY `idx_options_question` (`question_id`, `sort_order`),
  CONSTRAINT `fk_options_question`
    FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `quiz_id` INT UNSIGNED NOT NULL,
  `status` ENUM('in_progress', 'completed', 'expired') NOT NULL DEFAULT 'in_progress',
  `total_questions` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `answered_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `correct_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `wrong_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `skipped_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `score_percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `xp_earned` INT UNSIGNED NOT NULL DEFAULT 0,
  `max_possible_xp` INT UNSIGNED NOT NULL DEFAULT 0,
  `max_streak` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `passed` TINYINT(1) NOT NULL DEFAULT 0,
  `duration_seconds` INT UNSIGNED NULL DEFAULT NULL,
  `started_at` DATETIME NOT NULL,
  `expires_at` DATETIME NULL DEFAULT NULL,
  `completed_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_user_quiz` (`user_id`, `quiz_id`, `status`),
  KEY `idx_attempts_user_completed` (`user_id`, `completed_at`),
  CONSTRAINT `fk_attempts_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_attempts_quiz`
    FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_answers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id` BIGINT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `selected_option_id` INT UNSIGNED NULL DEFAULT NULL,
  `is_skipped` TINYINT(1) NOT NULL DEFAULT 0,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  `xp_awarded` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `answered_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attempt_question` (`attempt_id`, `question_id`),
  KEY `idx_answers_question` (`question_id`),
  CONSTRAINT `fk_answers_attempt`
    FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_answers_question`
    FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_answers_option`
    FOREIGN KEY (`selected_option_id`) REFERENCES `question_options` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Learning Progress
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `learning_progress` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `material_id` INT UNSIGNED NOT NULL,
  `status` ENUM('not_started', 'in_progress', 'completed') NOT NULL DEFAULT 'not_started',
  `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `video_watched` TINYINT(1) NOT NULL DEFAULT 0,
  `quiz_passed` TINYINT(1) NOT NULL DEFAULT 0,
  `best_quiz_score` DECIMAL(5,2) NULL DEFAULT NULL,
  `last_accessed_at` DATETIME NULL DEFAULT NULL,
  `completed_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_progress_user_material` (`user_id`, `material_id`),
  KEY `idx_progress_user_status` (`user_id`, `status`),
  CONSTRAINT `fk_progress_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_progress_material`
    FOREIGN KEY (`material_id`) REFERENCES `learning_materials` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

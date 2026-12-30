-- Unified Sambhav Platform Database (keeps sambhav_avatar and sambhav_isl intact)
CREATE DATABASE IF NOT EXISTS `sambhav_platform` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sambhav_platform`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `avatar_photo` VARCHAR(255) DEFAULT '',
  `role_profile` ENUM('deaf','hard_of_hearing','non_speaking','hearing_ally','educator','kid_learner','other') NOT NULL DEFAULT 'deaf',
  `preferred_lang` VARCHAR(10) NOT NULL DEFAULT 'en',
  `default_comm_mode` VARCHAR(32) NOT NULL DEFAULT 'text_to_isl',
  `auto_tts` TINYINT(1) NOT NULL DEFAULT 1,
  `accessibility_prefs` TEXT DEFAULT NULL,
  `xp_points` INT UNSIGNED NOT NULL DEFAULT 120,
  `streak_days` INT UNSIGNED NOT NULL DEFAULT 3,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `call_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `room_code` VARCHAR(32) NOT NULL,
  `participant_role` ENUM('deaf','normal') NOT NULL DEFAULT 'deaf',
  `status` ENUM('CREATED','JOINED','ENDED') NOT NULL DEFAULT 'CREATED',
  `duration_sec` INT UNSIGNED NOT NULL DEFAULT 0,
  `notes` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_calls` (`user_id`, `created_at`),
  KEY `idx_room_code` (`room_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `learning_progress` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `module_slug` VARCHAR(64) NOT NULL,
  `completed` TINYINT(1) NOT NULL DEFAULT 0,
  `score_pct` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_mod` (`user_id`, `module_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `platform_feedback` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(120) DEFAULT '',
  `category` VARCHAR(64) DEFAULT 'General',
  `rating` TINYINT UNSIGNED DEFAULT 5,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed demo account: demo@sambhav.in / Sambhav@2026
INSERT INTO `users` (`full_name`, `email`, `password_hash`, `role_profile`, `preferred_lang`, `xp_points`, `streak_days`)
VALUES (
  'Aarav Sharma',
  'demo@sambhav.in',
  '$2y$10$wX5h8R/1yN.L0Q0f.6v9U.vQ3n4J9e5gG5L9q0Y2u4H0e8q3G5w1a',
  'deaf',
  'en',
  240,
  5
)
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`);

-- Seed initial progress & sample recent calls for demo user
INSERT INTO `learning_progress` (`user_id`, `module_slug`, `completed`, `score_pct`)
SELECT u.id, m.slug, m.done, m.score
FROM `users` u
CROSS JOIN (
  SELECT 'zero-greetings' AS slug, 1 AS done, 100 AS score
  UNION ALL SELECT 'level1-alphabet-am', 1, 92
  UNION ALL SELECT 'level2-daily-words', 0, 45
) m
WHERE u.email = 'demo@sambhav.in'
ON DUPLICATE KEY UPDATE `updated_at` = CURRENT_TIMESTAMP;

INSERT INTO `call_history` (`user_id`, `room_code`, `participant_role`, `status`, `duration_sec`, `notes`)
SELECT u.id, c.room, c.role, c.st, c.dur, c.note
FROM `users` u
CROSS JOIN (
  SELECT 'SMB-408' AS room, 'deaf' AS role, 'ENDED' AS st, 320 AS dur, 'Hospital reception demo' AS note
  UNION ALL SELECT 'EDU-214', 'deaf', 'CREATED', 0, 'ISL tutor check-in'
) c
WHERE u.email = 'demo@sambhav.in'
  AND NOT EXISTS (SELECT 1 FROM `call_history` WHERE `user_id` = u.id LIMIT 1);

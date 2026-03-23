-- ============================================
-- Habit Streak Tracker - Database Schema
-- MySQL 5.7+ / MariaDB 10.3+
-- ============================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Users tablosu
CREATE TABLE IF NOT EXISTS `users` (
  `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(100)    NOT NULL,
  `email`        VARCHAR(150)    NOT NULL,
  `password`     VARCHAR(255)    NOT NULL,
  `language`     ENUM('tr','en') NOT NULL DEFAULT 'tr',
  `timezone`     VARCHAR(50)     NOT NULL DEFAULT 'Europe/Istanbul',
  `avatar_emoji` VARCHAR(10)     NOT NULL DEFAULT '🧑',
  `created_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Habits tablosu
CREATE TABLE IF NOT EXISTS `habits` (
  `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED    NOT NULL,
  `name`        VARCHAR(100)    NOT NULL,
  `icon`        VARCHAR(10)     NOT NULL DEFAULT '⭐',
  `color`       VARCHAR(7)      NOT NULL DEFAULT '#6366f1',
  `target_days` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  `sort_order`  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_habits_user` (`user_id`),
  CONSTRAINT `fk_habits_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Günlük check-in log tablosu
CREATE TABLE IF NOT EXISTS `habit_logs` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `habit_id`   INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED NOT NULL,
  `log_date`   DATE         NOT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_habit_date` (`habit_id`, `log_date`),
  KEY `idx_logs_user_date` (`user_id`, `log_date`),
  KEY `idx_logs_habit` (`habit_id`),
  CONSTRAINT `fk_logs_habit` FOREIGN KEY (`habit_id`) REFERENCES `habits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_logs_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Başarım/rozet tablosu
CREATE TABLE IF NOT EXISTS `achievements` (
  `id`        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`   INT UNSIGNED  NOT NULL,
  `habit_id`  INT UNSIGNED  NOT NULL,
  `type`      VARCHAR(20)   NOT NULL,   -- '7day', '30day', '100day'
  `earned_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_achievement` (`habit_id`, `type`),
  KEY `idx_ach_user` (`user_id`),
  CONSTRAINT `fk_ach_habit` FOREIGN KEY (`habit_id`) REFERENCES `habits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ach_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

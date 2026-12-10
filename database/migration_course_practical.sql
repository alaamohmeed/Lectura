-- Lectura additive migration: per-course practical component + per-track lecturers
-- Run once on an existing database. Do NOT import schema.sql over existing data.
-- MariaDB 10.4+ / MySQL 8.x, utf8mb4.
--
-- 1. courses.has_practical controls whether the Theory/Practice chooser appears.
-- 2. course_lecturers.track stores separate theory/practice lecturer assignments.
-- Existing courses stay without practical and existing lecturer assignments stay theory.

SET NAMES utf8mb4;

ALTER TABLE `courses`
    ADD COLUMN `has_practical` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0 AFTER `color`;

ALTER TABLE `course_lecturers`
    ADD COLUMN `track` ENUM('theory','practice') NOT NULL DEFAULT 'theory' AFTER `course_id`,
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (`user_id`, `course_id`, `track`);

-- Bump the live-content version so open pages refresh course/track visibility.
UPDATE `content_version` SET `version` = `version` + 1 WHERE `id` = 1;

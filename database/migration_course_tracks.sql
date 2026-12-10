-- Lectura additive migration: theory/practice course tracks
-- Run once on an existing database. Do NOT import schema.sql over existing data.
-- MariaDB 10.4+ / MySQL 8.x, utf8mb4.

SET NAMES utf8mb4;

ALTER TABLE `items`
    ADD COLUMN `track` ENUM('theory','practice') NOT NULL DEFAULT 'theory' AFTER `type`,
    ADD KEY `idx_items_course_track` (`course_id`, `track`, `created_at`);

-- Existing materials are assigned to the theory track by the column default.
-- Bump the live-content version so open pages refresh their material lists.
UPDATE `content_version` SET `version` = `version` + 1 WHERE `id` = 1;

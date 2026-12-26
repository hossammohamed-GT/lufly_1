-- =====================================================================
-- LUFLY Home promotional cards + independent delayed popup
-- Target: MySQL only. This file is a patch, not an executed migration.
-- Apply with: php cli db:patch (after reviewing php cli db:patch --dry-run)
-- =====================================================================
-- lufly: driver=mysql

-- FEATURE 1: HOME PROMOTIONAL CARD SECTION
-- Existing announcements rows with placement = 'home_promotion' are used.
-- Each active row is one admin-managed card; there is no fixed card count.
-- Image rule: portrait 2:3. Reference size: 832 x 1248 px; other resolutions
-- with the same ratio are valid (the reference size is not a fixed minimum).
ALTER TABLE `announcements` ADD COLUMN `image_path` VARCHAR(255) NULL AFTER `link_url`;
ALTER TABLE `announcements` ADD COLUMN `image_width` INTEGER NULL AFTER `image_path`;
ALTER TABLE `announcements` ADD COLUMN `image_height` INTEGER NULL AFTER `image_width`;
ALTER TABLE `announcements` ADD COLUMN `target_type` VARCHAR(20) NULL AFTER `image_height`;
ALTER TABLE `announcements` ADD COLUMN `target_id` BIGINT NULL AFTER `target_type`;

-- Translated card details: title uses the existing message column.
ALTER TABLE `announcement_translations` ADD COLUMN `eyebrow` VARCHAR(150) NULL AFTER `cta_label`;
ALTER TABLE `announcement_translations` ADD COLUMN `description` TEXT NULL AFTER `eyebrow`;
ALTER TABLE `announcement_translations` ADD COLUMN `alt_text` VARCHAR(255) NULL AFTER `description`;

-- FEATURE 2: SEPARATE DELAYED IMAGE POPUP
-- Existing announcements rows with placement = 'home_popup' are used.
-- The popup is independent from the Home card section.
-- Image rule: landscape 16:9. 1280 x 720 px is only an example, not a required size.
-- Timing defaults: 2500 ms delay, 7000 ms visible duration. Administrators may
-- choose 1–60 seconds for the visible duration; hovering pauses the countdown.
ALTER TABLE `announcements` ADD COLUMN `delay_ms` INTEGER NULL AFTER `target_id`;
ALTER TABLE `announcements` ADD COLUMN `duration_ms` INTEGER NULL AFTER `delay_ms`;

-- Default feature switches. Existing administrator choices are never overwritten.
-- home_promotions.enabled: Home card feature on/off.
-- home_promotions.section_visible: master hide/show switch for the whole section.
-- home_popup.enabled: independent popup on/off.
INSERT INTO `settings` (`key`, `value`, `created_at`, `updated_at`)
VALUES
    ('home_promotions.enabled', 'true', NOW(), NOW()),
    ('home_promotions.section_visible', 'true', NOW(), NOW()),
    ('home_popup.enabled', 'false', NOW(), NOW())
ON DUPLICATE KEY UPDATE `key` = `key`;

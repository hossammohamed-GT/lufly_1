-- =====================================================================
-- LUFLY Home promotional cards + independent delayed popup (SQLite)
-- Additive only; safe to run again because existing columns are skipped.
-- Apply with: php cli db:patch
-- =====================================================================
-- lufly: driver=sqlite

ALTER TABLE `announcements` ADD COLUMN `image_path` VARCHAR(255) NULL;
ALTER TABLE `announcements` ADD COLUMN `image_width` INTEGER NULL;
ALTER TABLE `announcements` ADD COLUMN `image_height` INTEGER NULL;
ALTER TABLE `announcements` ADD COLUMN `target_type` VARCHAR(20) NULL;
ALTER TABLE `announcements` ADD COLUMN `target_id` BIGINT NULL;
ALTER TABLE `announcements` ADD COLUMN `delay_ms` INTEGER NULL;
ALTER TABLE `announcements` ADD COLUMN `duration_ms` INTEGER NULL;

ALTER TABLE `announcement_translations` ADD COLUMN `eyebrow` VARCHAR(150) NULL;
ALTER TABLE `announcement_translations` ADD COLUMN `description` TEXT NULL;
ALTER TABLE `announcement_translations` ADD COLUMN `alt_text` VARCHAR(255) NULL;

INSERT OR IGNORE INTO `settings` (`key`, `value`, `created_at`, `updated_at`)
VALUES
    ('home_promotions.enabled', 'true', datetime('now'), datetime('now')),
    ('home_promotions.section_visible', 'true', datetime('now'), datetime('now')),
    ('home_popup.enabled', 'false', datetime('now'), datetime('now'));

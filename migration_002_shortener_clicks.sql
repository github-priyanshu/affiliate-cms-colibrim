-- ============================================================
-- migration_002_shortener_clicks.sql
-- Run this ONLY if you already imported the original schema.sql
-- and now need the URL shortener + click tracking additions.
--
-- If you are setting up a BRAND NEW database, just import the
-- full schema.sql instead — it already contains these changes.
-- ============================================================

ALTER TABLE `slug_table`
  ADD COLUMN `shortSlug` VARCHAR(220) DEFAULT NULL UNIQUE AFTER `slugName`;

CREATE TABLE IF NOT EXISTS `click_log` (
  `id`          INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`        VARCHAR(220) NOT NULL,
  `sourceType`  ENUM('product','slug') NOT NULL,
  `destination` VARCHAR(1000) DEFAULT NULL,
  `referrer`    VARCHAR(500) DEFAULT NULL,
  `ipAddress`   VARCHAR(64) DEFAULT NULL,
  `userAgent`   VARCHAR(500) DEFAULT NULL,
  `clickedAt`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `slug_idx` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `product_table`
  ADD COLUMN `clickCount` INT(11) UNSIGNED NOT NULL DEFAULT 0 AFTER `productReviewCount`;

ALTER TABLE `slug_table`
  ADD COLUMN `clickCount` INT(11) UNSIGNED NOT NULL DEFAULT 0 AFTER `urldev`;

-- ── IMPORTANT ──────────────────────────────────────────────
-- Existing rows in slug_table will have shortSlug = NULL.
-- Run this to auto-fill shortSlug from slugName for old rows
-- (simple slugify — lowercase, spaces to hyphens). Adjust manually
-- afterward in the CMS if any duplicates occur.
-- ──────────────────────────────────────────────────────────
UPDATE `slug_table`
SET `shortSlug` = LOWER(REPLACE(REPLACE(TRIM(`slugName`), ' ', '-'), '_', '-'))
WHERE `shortSlug` IS NULL;

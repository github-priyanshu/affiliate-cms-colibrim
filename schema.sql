-- ============================================================
-- Supplement CMS - Full Database Schema
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- ------------------------------------------------------------
-- Admin Users Table
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id`           INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`     VARCHAR(80)  NOT NULL UNIQUE,
  `email`        VARCHAR(180) NOT NULL UNIQUE,
  `passwordHash` VARCHAR(255) NOT NULL,
  `role`         ENUM('superadmin') NOT NULL DEFAULT 'superadmin',
  `isActive`     TINYINT(1) NOT NULL DEFAULT 1,
  `lastLogin`    DATETIME DEFAULT NULL,
  `createdAt`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Niche Table
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `niche_table` (
  `id`                    INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nicheName`             VARCHAR(200) NOT NULL UNIQUE,
  `nicheSlug`             VARCHAR(220) NOT NULL UNIQUE,
  `nicheTagLine`          VARCHAR(350) DEFAULT NULL,
  `nicheImage`            VARCHAR(500) DEFAULT NULL,
  `nicheColorTheme`       VARCHAR(20)  DEFAULT '#2d7a4f',
  `nicheDetail`           LONGTEXT DEFAULT NULL,
  `nicheAdditionalHTMLText` LONGTEXT DEFAULT NULL,
  `metaTitle`             VARCHAR(160) DEFAULT NULL,
  `metaDescription`       VARCHAR(320) DEFAULT NULL,
  `metaKeywords`          VARCHAR(500) DEFAULT NULL,
  `activeStatus`          TINYINT(1) NOT NULL DEFAULT 1,
  `createdAt`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- productUsedFor Table (Tag/Problem categories)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `productUsedFor_table` (
  `id`                 INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `productUsedFor`     VARCHAR(200) NOT NULL UNIQUE,
  `slug`               VARCHAR(220) NOT NULL UNIQUE,
  `additionalHTMLText` LONGTEXT DEFAULT NULL,
  `createdAt`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt`          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Product Table
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_table` (
  `id`                       INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `productName`              VARCHAR(300) NOT NULL,
  `productTagLine`           VARCHAR(400) DEFAULT NULL,
  `productNiche`             INT(11) UNSIGNED DEFAULT NULL,
  `productDescription`       LONGTEXT DEFAULT NULL,
  `productSalesPageLink`     VARCHAR(1000) DEFAULT NULL,
  `productEducationalPageLink` VARCHAR(1000) DEFAULT NULL,
  `productBuyLink`           VARCHAR(1000) DEFAULT NULL,
  `productShortSlug`         VARCHAR(220) NOT NULL UNIQUE,
  `sarvabhiReviewScore`      DECIMAL(3,1) DEFAULT NULL,
  `productFeaturedImage`     VARCHAR(500) DEFAULT NULL,
  `productPrice`             DECIMAL(10,2) DEFAULT NULL,
  `productRating`            DECIMAL(3,2) DEFAULT NULL,
  `productReviewCount`       INT(11) DEFAULT 0,
  `liveOffer`                VARCHAR(500) DEFAULT NULL,
  `activeStatus`             TINYINT(1) NOT NULL DEFAULT 1,
  `createdAt`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt`                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`productNiche`) REFERENCES `niche_table`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Product <-> UsedFor pivot (many-to-many)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_usedfor_pivot` (
  `productId`    INT(11) UNSIGNED NOT NULL,
  `usedForId`    INT(11) UNSIGNED NOT NULL,
  PRIMARY KEY (`productId`, `usedForId`),
  FOREIGN KEY (`productId`) REFERENCES `product_table`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`usedForId`) REFERENCES `productUsedFor_table`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Slug Table
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `slug_table` (
  `id`        INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slugName`  VARCHAR(200) NOT NULL,
  `slugUrl`   VARCHAR(500) NOT NULL,
  `urldev`    VARCHAR(500) DEFAULT NULL,
  `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Sitemap Table
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sitemap_table` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `url`        VARCHAR(1000) NOT NULL,
  `changefreq` ENUM('always','hourly','daily','weekly','monthly','yearly','never') DEFAULT 'weekly',
  `priority`   DECIMAL(2,1) DEFAULT 0.5,
  `lastmod`    DATE DEFAULT NULL,
  `createdAt`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updatedAt`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `url` (`url`(500))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- IndexNow Settings Table
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings_table` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `settingKey` VARCHAR(100) NOT NULL UNIQUE,
  `settingValue` TEXT DEFAULT NULL,
  `updatedAt`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default settings
INSERT INTO `settings_table` (`settingKey`, `settingValue`) VALUES
('indexnow_token', ''),
('site_url', 'https://domain.com'),
('site_name', 'SupplementReview'),
('site_tagline', 'Trusted Supplement Reviews & Guides');

-- Default superadmin (password: Admin@1234 — CHANGE IMMEDIATELY)
INSERT INTO `admin_users` (`username`, `email`, `passwordHash`, `role`) VALUES
('superadmin', 'admin@domain.com', '$2y$12$exampleHashChangeMe111111111111111111111111111111111111111', 'superadmin');

-- ============================================================
-- ADDITIONS — URL Shortener / Click Tracking
-- ============================================================

-- A "shortSlug" column on slug_table so /get/{shortSlug} can resolve
-- generic slugs too (separate from productShortSlug on product_table).
ALTER TABLE `slug_table`
  ADD COLUMN `shortSlug` VARCHAR(220) DEFAULT NULL UNIQUE AFTER `slugName`;

-- Click log for the /get/{slug} shortener
CREATE TABLE IF NOT EXISTS `click_log` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`       VARCHAR(220) NOT NULL,
  `sourceType` ENUM('product','slug') NOT NULL,
  `destination` VARCHAR(1000) DEFAULT NULL,
  `referrer`   VARCHAR(500) DEFAULT NULL,
  `ipAddress`  VARCHAR(64) DEFAULT NULL,
  `userAgent`  VARCHAR(500) DEFAULT NULL,
  `clickedAt`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `slug_idx` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Aggregate click counter directly on product_table for quick dashboard display
ALTER TABLE `product_table`
  ADD COLUMN `clickCount` INT(11) UNSIGNED NOT NULL DEFAULT 0 AFTER `productReviewCount`;

ALTER TABLE `slug_table`
  ADD COLUMN `clickCount` INT(11) UNSIGNED NOT NULL DEFAULT 0 AFTER `urldev`;

-- Email Subscribers
CREATE TABLE IF NOT EXISTS `subscribers_table` (
      `id`          INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`       VARCHAR(320) NOT NULL UNIQUE,
  `ipAddress`   VARCHAR(64) DEFAULT NULL,
  `confirmedAt` DATETIME DEFAULT NULL,
  `createdAt`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `email_idx` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
<?php
// ============================================================
// config/config.php  —  LIVE SERVER CONFIG
// Update DB_NAME, DB_USER, DB_PASS to match your hosting cPanel values.
// ============================================================


define('DB_HOST', 'localhost');
define('DB_NAME', '_aff_cms_pk');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Site password=cms-934875839-sumit-sarvabhi-98789*&(*
define('SITE_URL',  'http://localhost/projects/affiliate%20cms/domain.com');   // no trailing slash
define('SITE_NAME', 'SupplementReview');

// ── Filesystem base (no trailing slash) ─────────────────────
// BASE_PATH = the folder this config/ folder lives inside (your public_html).
// __DIR__ here is .../public_html/config, so go up one level.
define('BASE_PATH', dirname(__DIR__));

// ── CMS ─────────────────────────────────────────────────────
define('CMS_URL',  SITE_URL  . '/cms-3847567435897');
define('CMS_PATH', BASE_PATH . '/cms-3847567435897');

// ── Uploads ─────────────────────────────────────────────────
define('UPLOAD_URL',  CMS_URL  . '/uploads');
define('UPLOAD_PATH', CMS_PATH . '/uploads');

// ── Public niche pages ──────────────────────────────────────
define('NICHE_PUBLIC_PATH', BASE_PATH . '/niche');
define('NICHE_PUBLIC_URL',  SITE_URL  . '/niche');

// ── Session ─────────────────────────────────────────────────
define('SESSION_NAME',    'cms_session_38475');
define('SESSION_TIMEOUT', 3600 * 4);

// ── Timezone ────────────────────────────────────────────────
date_default_timezone_set('Asia/Kolkata');

// ── Error reporting ──────────────────────────────────────────
// IMPORTANT: keep display_errors OFF on a live/production site.
// Turn it on temporarily only while debugging, then set back to 0.
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

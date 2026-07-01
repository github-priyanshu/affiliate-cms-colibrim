<?php
/**
 * public/includes/helpers-public.php
 * Lightweight helper functions for the public-facing frontend.
 * Mirrors cms helpers but trimmed to what the public site needs.
 */
if (!defined('IN_PUBLIC')) die('Direct access not allowed.');

if (!function_exists('h')) {
    function h(?string $s): string {
        return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

function setting(string $key): string {
    static $cache = [];
    if (isset($cache[$key])) return $cache[$key];
    try {
        $stmt = db()->prepare('SELECT settingValue FROM settings_table WHERE settingKey = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? (string)$row['settingValue'] : '';
    } catch (Exception $e) {
        $cache[$key] = '';
    }
    return $cache[$key];
}

/** All active niches — used in nav dropdowns / footer */
function get_all_niches(): array {
    static $niches = null;
    if ($niches === null) {
        $niches = db()->query('SELECT id, nicheName, nicheSlug FROM niche_table WHERE activeStatus = 1 ORDER BY nicheName')->fetchAll();
    }
    return $niches;
}

/** All used-for tags — used in nav dropdowns / footer */
function get_all_tags(): array {
    static $tags = null;
    if ($tags === null) {
        $tags = db()->query('SELECT id, productUsedFor, slug FROM productUsedFor_table ORDER BY productUsedFor')->fetchAll();
    }
    return $tags;
}

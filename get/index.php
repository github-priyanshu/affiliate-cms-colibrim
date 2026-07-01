<?php
/**
 * public/get/index.php
 * Reached as: domain.com/get/{slug}
 * via .htaccess rewrite: get/([^/]+)/?$ → get/index.php?slug=$1
 *
 * Resolution order:
 *   1. product_table.productShortSlug  → redirect to productBuyLink
 *   2. slug_table (shortSlug or slugName) → redirect to slugUrl
 *   3. Neither found → 404
 *
 * Every successful redirect is logged to click_log and increments
 * a running counter for quick dashboard display.
 */
define('IN_PUBLIC', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$pdo  = db();
$slug = trim($_GET['slug'] ?? '', '/');

if ($slug === '') {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}

function log_click(PDO $pdo, string $slug, string $sourceType, ?string $destination): void {
    $stmt = $pdo->prepare('INSERT INTO click_log (slug, sourceType, destination, referrer, ipAddress, userAgent)
                            VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $slug,
        $sourceType,
        $destination,
        $_SERVER['HTTP_REFERER']    ?? null,
        $_SERVER['REMOTE_ADDR']     ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
    ]);
}

// ---- 1. Try product_table first ----
$stmt = $pdo->prepare('SELECT id, productBuyLink FROM product_table WHERE productShortSlug = ? AND activeStatus = 1 LIMIT 1');
$stmt->execute([$slug]);
$product = $stmt->fetch();

if ($product && !empty($product['productBuyLink'])) {
    log_click($pdo, $slug, 'product', $product['productBuyLink']);
    $pdo->prepare('UPDATE product_table SET clickCount = clickCount + 1 WHERE id = ?')->execute([$product['id']]);

    header('Location: ' . $product['productBuyLink'], true, 302);
    exit;
}

// ---- 2. Fall back to slug_table ----
$stmt = $pdo->prepare('SELECT id, slugUrl FROM slug_table WHERE shortSlug = ? OR slugName = ? LIMIT 1');
$stmt->execute([$slug, $slug]);
$slugRow = $stmt->fetch();

if ($slugRow && !empty($slugRow['slugUrl'])) {
    log_click($pdo, $slug, 'slug', $slugRow['slugUrl']);
    $pdo->prepare('UPDATE slug_table SET clickCount = clickCount + 1 WHERE id = ?')->execute([$slugRow['id']]);

    header('Location: ' . $slugRow['slugUrl'], true, 302);
    exit;
}

// ---- 3. Nothing matched ----
http_response_code(404);
require __DIR__ . '/../404.php';
exit;

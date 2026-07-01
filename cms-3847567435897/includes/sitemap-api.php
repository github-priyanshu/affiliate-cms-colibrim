<?php
// ============================================================
// cms-3847567435897/includes/sitemap-api.php
// ============================================================

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/helpers.php';

function sitemap_upsert(string $url, string $changefreq = 'weekly', float $priority = 0.7): void {
    db()->prepare('INSERT INTO sitemap_table (url, changefreq, priority, lastmod)
                   VALUES (?, ?, ?, CURDATE())
                   ON DUPLICATE KEY UPDATE changefreq=?, priority=?, lastmod=CURDATE(), updatedAt=NOW()')
       ->execute([$url, $changefreq, $priority, $changefreq, $priority]);
}

function sitemap_delete(string $url): void {
    db()->prepare('DELETE FROM sitemap_table WHERE url = ?')->execute([$url]);
}

function sitemap_generate(): array {
    $rows    = db()->query('SELECT url, changefreq, priority, lastmod FROM sitemap_table ORDER BY priority DESC, updatedAt DESC')->fetchAll();
    $xmlPath = BASE_PATH . '/sitemap.xml';

    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($rows as $r) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>" . htmlspecialchars($r['url']) . "</loc>\n";
        if ($r['lastmod']) $xml .= "    <lastmod>" . $r['lastmod'] . "</lastmod>\n";
        $xml .= "    <changefreq>" . $r['changefreq'] . "</changefreq>\n";
        $xml .= "    <priority>" . number_format((float)$r['priority'], 1) . "</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    $written = file_put_contents($xmlPath, $xml);
    if ($written === false) {
        return ['success' => false, 'message' => 'Failed to write sitemap.xml — check write permissions on: ' . BASE_PATH];
    }
    return ['success' => true, 'message' => 'sitemap.xml updated with ' . count($rows) . ' URLs.'];
}

function indexnow_ping(array $urls): array {
    $token   = setting('indexnow_token');
    $siteUrl = setting('site_url') ?: SITE_URL;

    if (empty($token)) {
        return ['success' => false, 'message' => 'IndexNow token is not configured. Go to Settings to add it.'];
    }

    // Auto-create token file at site root
    $tokenFile = BASE_PATH . '/' . $token . '.txt';
    if (!file_exists($tokenFile)) {
        file_put_contents($tokenFile, $token);
    }

    $host    = parse_url($siteUrl, PHP_URL_HOST);
    $payload = json_encode([
        'host'        => $host,
        'key'         => $token,
        'keyLocation' => $siteUrl . '/' . $token . '.txt',
        'urlList'     => array_values($urls),
    ]);

    $ch = curl_init('https://api.indexnow.org/indexnow');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json; charset=utf-8'],
        CURLOPT_TIMEOUT        => 15,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) return ['success' => false, 'message' => 'cURL error: ' . $err];

    $success = in_array($code, [200, 202]);
    return [
        'success'  => $success,
        'httpCode' => $code,
        'message'  => $success
            ? 'IndexNow ping sent successfully (HTTP ' . $code . ').'
            : 'IndexNow ping failed — HTTP ' . $code . '. Response: ' . $resp,
        'urls'     => $urls,
    ];
}

function sitemap_and_indexnow(array $urls, string $changefreq = 'weekly', float $priority = 0.7): array {
    foreach ($urls as $url) {
        sitemap_upsert($url, $changefreq, $priority);
    }
    return [
        'sitemap'  => sitemap_generate(),
        'indexnow' => indexnow_ping($urls),
    ];
}

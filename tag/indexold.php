<?php
/**
 * public/tag/index.php
 * Reached as: domain.com/tag/{tagSlug}/
 * via .htaccess rewrite: tag/([^/]+)/?$ → tag/index.php?slug=$1
 *
 * Fully dynamic. Lists every active product carrying this "Used For" tag.
 * Reflects CMS changes (add/edit/delete tag, or change a product's tags)
 * immediately on every page load.
 */
define('IN_PUBLIC', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

$pdo  = db();
$slug = trim($_GET['slug'] ?? '', '/');

if (!$slug) {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM productUsedFor_table WHERE slug = ? LIMIT 1');
$stmt->execute([$slug]);
$tag = $stmt->fetch();

if (!$tag) {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}

// ---- Fetch products carrying this tag ----
$prodStmt = $pdo->prepare('SELECT p.*, n.nicheName, n.nicheSlug
                            FROM product_table p
                            JOIN product_usedfor_pivot pup ON p.id = pup.productId
                            LEFT JOIN niche_table n ON p.productNiche = n.id
                            WHERE pup.usedForId = ? AND p.activeStatus = 1
                            ORDER BY p.sarvabhiReviewScore DESC, p.createdAt DESC');
$prodStmt->execute([$tag['id']]);
$products = $prodStmt->fetchAll();


// ---- Attach tags to each product (for card pills) ----
$prodIds = array_column($products, 'id');
$tagMap  = [];
if ($prodIds) {
    $in = implode(',', array_fill(0, count($prodIds), '?'));
    $ts = $pdo->prepare("SELECT pup.productId, uf.productUsedFor
                          FROM product_usedfor_pivot pup
                          JOIN productUsedFor_table uf ON pup.usedForId = uf.id
                          WHERE pup.productId IN ($in)");
    $ts->execute($prodIds);
    foreach ($ts->fetchAll() as $row) {
        $tagMap[$row['productId']][] = $row['productUsedFor'];
    }
}
foreach ($products as &$p) { $p['tags'] = $tagMap[$p['id']] ?? []; }
unset($p);

// ---- Niches represented in this tag's products (sidebar) ----
$nicheBreakdown = [];
foreach ($products as $p) {
    if ($p['nicheName']) {
        $key = $p['nicheSlug'];
        if (!isset($nicheBreakdown[$key])) {
            $nicheBreakdown[$key] = ['name' => $p['nicheName'], 'slug' => $p['nicheSlug'], 'count' => 0];
        }
        $nicheBreakdown[$key]['count']++;
    }
}
usort($nicheBreakdown, fn($a, $b) => $b['count'] <=> $a['count']);

// ---- Other popular tags (sidebar cloud) ----
$otherTags = $pdo->prepare('SELECT t.productUsedFor, t.slug, COUNT(p.productId) as cnt
                             FROM productUsedFor_table t
                             LEFT JOIN product_usedfor_pivot p ON t.id = p.usedForId
                             WHERE t.id != ?
                             GROUP BY t.id ORDER BY cnt DESC LIMIT 10');
$otherTags->execute([$tag['id']]);
$otherTags = $otherTags->fetchAll();

// ---- SEO meta ----

require_once __DIR__ . '/../includes/helpers-public.php';

$metaTitle = 'Best Supplements for ' . $tag['productUsedFor'] . ' — Reviewed | ' . (setting('site_name') ?: SITE_NAME);
$metaDesc  = 'Compare top-rated, independently reviewed supplements for ' . $tag['productUsedFor'] . '. ' . count($products) . ' products evaluated.';
$metaKw    = $tag['productUsedFor'];
$canonical = SITE_URL . '/tag/' . $tag['slug'] . '/';
$ogImage   = SITE_URL . '/assets/img/og-default.jpg';

require_once __DIR__ . '/../header.php';

?>

<body class="tag-page" style="--niche-accent: #3f8a4a;">

<?php require_once __DIR__ . '/../header-nav.php'; ?>

<main>
  <!-- ============== HERO ============== -->
  <section class="np-hero">
    <svg class="np-hero-veins" viewBox="0 0 800 400" preserveAspectRatio="none">
      <path d="M0,180 Q210,260 410,180 T800,180" stroke="white" stroke-width="1" fill="none"/>
      <path d="M0,240 Q190,160 390,240 T800,240" stroke="white" stroke-width="1" fill="none"/>
    </svg>

    <div class="np-container">
      <div class="np-hero-inner">
        <div>
          <nav class="np-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= SITE_URL ?>/">Home</a>
            <svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
            <a href="<?= SITE_URL ?>/solutions">Solutions</a>
            <svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
            <span><?= h($tag['productUsedFor']) ?></span>
          </nav>

          <span class="np-eyebrow">
            <svg width="13" height="13" viewBox="0 0 20 20" fill="white"><path d="M10 2l2.5 5 5.5.8-4 3.9.9 5.4L10 14.5 5.1 17l.9-5.4-4-3.9 5.5-.8z"/></svg>
            Health Goal
          </span>

          <h1>Supplements for <?= h($tag['productUsedFor']) ?></h1>

          <p class="np-tagline">
            Independently reviewed and ranked products specifically suited for <?= h(mb_strtolower($tag['productUsedFor'])) ?>.
            Every listing below is evaluated using our Sarvabhi Review Score.
          </p>

          <div class="np-hero-stats">
            <div class="np-hero-stat">
              <span class="num"><?= count($products) ?></span>
              <span class="lbl">Products Found</span>
            </div>
            <div class="np-hero-stat">
              <span class="num"><?= count($nicheBreakdown) ?></span>
              <span class="lbl">Categories</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ============== MAIN: article + aside ============== -->
  <div class="np-container">
    <div class="np-main">
      <article>
        <h2 class="np-section-title">Top Picks for <?= h($tag['productUsedFor']) ?></h2>
        <p class="np-section-sub">
          Sorted by Sarvabhi Review Score — our independent evaluation of ingredient
          quality, dosing accuracy, and verified results.
        </p>

        <?php require __DIR__ . '/../includes/partial-product-grid.php'; ?>
        
        <?php if ($tag['additionalHTMLText']): ?>
        <section class="np-detail np-reveal">
          <div class="np-detail-content">
            <?= $tag['additionalHTMLText'] /* raw HTML by design, set in CMS */ ?>
          </div>
        </section>
        <?php endif; ?>
      </article>

      <aside class="np-aside">
        <?php if ($nicheBreakdown): ?>
        <div class="np-widget np-reveal">
          <h4>
            <svg viewBox="0 0 20 20"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>
            Browse by Category
          </h4>
          <div class="np-cloud">
            <?php foreach ($nicheBreakdown as $nb): ?>
              <a href="<?= SITE_URL ?>/niche/<?= h($nb['slug']) ?>/"><?= h($nb['name']) ?> (<?= $nb['count'] ?>)</a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($otherTags): ?>
        <div class="np-widget np-reveal">
          <h4>
            <svg viewBox="0 0 20 20"><path d="M3 3h7l7 7-7 7-7-7V3z"/></svg>
            Other Health Goals
          </h4>
          <div class="np-cloud">
            <?php foreach ($otherTags as $ot): ?>
              <a href="<?= SITE_URL ?>/tag/<?= h($ot['slug']) ?>/"><?= h($ot['productUsedFor']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <div class="np-widget np-cta-widget np-reveal">
          <h4>Not Sure Where to Start?</h4>
          <p>Read our editorial guides on choosing the right supplement.</p>
          <a href="<?= SITE_URL ?>/health-articles" class="np-btn-light">Read Our Guides</a>
        </div>
      </aside>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../footer.php'; ?>

<script src="<?= SITE_URL ?>/assets/js/niche-tag.js" defer></script>
</body>
</html>

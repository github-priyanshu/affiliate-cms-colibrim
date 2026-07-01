<?php
/**
 * tag/index.php
 * Reached as: domain.com/tag/{tagSlug}/
 * via .htaccess rewrite: tag/([^/]+)/?$ → tag/index.php?slug=$1
 *
 * Fully dynamic — queries DB live on every visit. Production-ready.
 * Sections: hero (top-rated product card) → goal strip (all tags) →
 *           top-3 podium → full product grid → additional HTML → footer.
 * Currency: USD ($). Images: object-fit contain.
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

require_once __DIR__ . '/../includes/helpers-public.php';

// ---- All products carrying this tag, with niche info ----
$prodStmt = $pdo->prepare(
    'SELECT p.*, n.nicheName, n.nicheSlug, n.nicheColorTheme
     FROM product_table p
     JOIN product_usedfor_pivot pup ON p.id = pup.productId
     LEFT JOIN niche_table n ON p.productNiche = n.id
     WHERE pup.usedForId = ? AND p.activeStatus = 1
     ORDER BY p.sarvabhiReviewScore DESC, p.clickCount DESC, p.createdAt DESC'
);
$prodStmt->execute([$tag['id']]);
$products = $prodStmt->fetchAll();

// ---- Attach all tags to each product (for card pills) ----
$prodIds = array_column($products, 'id');
$tagMap  = [];
if ($prodIds) {
    $in = implode(',', array_fill(0, count($prodIds), '?'));
    $ts = $pdo->prepare(
        "SELECT pup.productId, uf.productUsedFor
         FROM product_usedfor_pivot pup
         JOIN productUsedFor_table uf ON pup.usedForId = uf.id
         WHERE pup.productId IN ($in)"
    );
    $ts->execute($prodIds);
    foreach ($ts->fetchAll() as $row) {
        $tagMap[$row['productId']][] = $row['productUsedFor'];
    }
}
foreach ($products as &$p) { $p['tags'] = $tagMap[$p['id']] ?? []; }
unset($p);

// ---- Top 3 for podium (already sorted by score DESC) ----
$topThree   = array_slice($products, 0, 3);
// Remaining products (below podium)
$restProducts = array_slice($products, 3);

// ---- Top-rated product for hero card ----
$topProduct = $products[0] ?? null;

// ---- Niche breakdown from this tag's products ----
$nicheBreakdown = [];
foreach ($products as $p) {
    if ($p['nicheName']) {
        $key = $p['nicheSlug'];
        if (!isset($nicheBreakdown[$key])) {
            $nicheBreakdown[$key] = [
                'name'  => $p['nicheName'],
                'slug'  => $p['nicheSlug'],
                'color' => $p['nicheColorTheme'] ?? '#3f8a4a',
                'count' => 0,
            ];
        }
        $nicheBreakdown[$key]['count']++;
    }
}
usort($nicheBreakdown, fn($a, $b) => $b['count'] <=> $a['count']);

// ---- All tags for the goal strip (including current) ----
$allTags = $pdo->query(
    'SELECT t.id, t.productUsedFor, t.slug, COUNT(p.productId) as cnt
     FROM productUsedFor_table t
     LEFT JOIN product_usedfor_pivot p ON t.id = p.usedForId
     GROUP BY t.id
     ORDER BY cnt DESC, t.productUsedFor ASC
     LIMIT 24'
)->fetchAll();

// ---- Other tags for sidebar cloud ----
$otherTags = $pdo->prepare(
    'SELECT t.productUsedFor, t.slug, COUNT(p.productId) as cnt
     FROM productUsedFor_table t
     LEFT JOIN product_usedfor_pivot p ON t.id = p.usedForId
     WHERE t.id != ?
     GROUP BY t.id ORDER BY cnt DESC LIMIT 12'
);
$otherTags->execute([$tag['id']]);
$otherTags = $otherTags->fetchAll();

// ---- Avg score across products ----
$scored   = array_filter($products, fn($p) => $p['sarvabhiReviewScore'] !== null);
$avgScore = count($scored) ? array_sum(array_column($scored, 'sarvabhiReviewScore')) / count($scored) : null;

// ---- SEO meta ----
$siteName  = setting('site_name') ?: SITE_NAME;
$metaTitle = 'Best Supplements for ' . $tag['productUsedFor'] . ' (' . count($products) . ' Reviewed) | ' . $siteName;
$metaDesc  = 'Compare ' . count($products) . ' independently reviewed supplements for ' . $tag['productUsedFor'] . '. Ranked by the Sarvabhi Review Score — unbiased ingredient & efficacy analysis.';
$metaKw    = $tag['productUsedFor'] . ', supplements, ' . $tag['productUsedFor'] . ' supplements, best ' . $tag['productUsedFor'] . ' supplement';
$canonical = SITE_URL . '/tag/' . $tag['slug'] . '/';
$ogImage   = $topProduct && $topProduct['productFeaturedImage']
             ? UPLOAD_URL . '/' . $topProduct['productFeaturedImage']
             : SITE_URL . '/assets/img/og-default.jpg';

// ---- Structured data ----
$ldItems = array_map(fn($p, $i) => [
    '@type'    => 'ListItem',
    'position' => $i + 1,
    'url'      => SITE_URL . '/get/' . $p['productShortSlug'],
    'name'     => $p['productName'],
], $products, array_keys($products));

require_once __DIR__ . '/../header.php';
?>

<body class="tag-page" style="--niche-accent: #3f8a4a;">

<?php require_once __DIR__ . '/../header-nav.php'; ?>

<?php if ($products): ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "ItemList",
  "name": <?= json_encode('Best Supplements for ' . $tag['productUsedFor']) ?>,
  "description": <?= json_encode($metaDesc) ?>,
  "numberOfItems": <?= count($products) ?>,
  "itemListElement": <?= json_encode(array_values($ldItems)) ?>
}
</script>
<?php endif; ?>

<main>
  <!-- ============================================================
       HERO
  ============================================================ -->
  <section class="np-hero">
    <svg class="np-hero-veins" viewBox="0 0 800 400" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0,180 Q210,260 410,180 T800,180" stroke="white" stroke-width="1" fill="none"/>
      <path d="M0,240 Q190,160 390,240 T800,240" stroke="white" stroke-width="1" fill="none"/>
      <path d="M0,310 Q240,230 440,310 T800,310" stroke="white" stroke-width="1" fill="none"/>
    </svg>

    <div class="np-container">
      <div class="np-hero-inner">
        <div>
          <nav class="np-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= SITE_URL ?>/">Home</a>
            <svg viewBox="0 0 10 10" aria-hidden="true"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
            <a href="<?= SITE_URL ?>/solutions">Solutions</a>
            <svg viewBox="0 0 10 10" aria-hidden="true"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
            <span><?= h($tag['productUsedFor']) ?></span>
          </nav>

          <span class="np-eyebrow">
            <svg width="13" height="13" viewBox="0 0 20 20" fill="white" aria-hidden="true">
              <path d="M10 2l2.5 5 5.5.8-4 3.9.9 5.4L10 14.5 5.1 17l.9-5.4-4-3.9 5.5-.8z"/>
            </svg>
            Health Goal
          </span>

          <h1>Supplements for <?= h($tag['productUsedFor']) ?></h1>

          <p class="np-tagline">
            Independently reviewed and ranked specifically for
            <?= h(mb_strtolower($tag['productUsedFor'])) ?>.
            Every product below is evaluated using our Sarvabhi Review Score —
            unbiased ingredient quality, dose accuracy, and verified outcomes.
          </p>

          <div class="np-hero-stats">
            <div class="np-hero-stat">
              <span class="num"><?= count($products) ?></span>
              <span class="lbl">Products Reviewed</span>
            </div>
            <?php if ($avgScore !== null): ?>
            <div class="np-hero-stat">
              <span class="num"><?= number_format($avgScore, 1) ?></span>
              <span class="lbl">Avg. Score</span>
            </div>
            <?php endif; ?>
            <div class="np-hero-stat">
              <span class="num"><?= count($nicheBreakdown) ?></span>
              <span class="lbl">Categories</span>
            </div>
          </div>
        </div>

        <!-- Top-rated product card in hero right column -->
        <?php if ($topProduct): ?>
        <a href="<?= SITE_URL ?>/get/<?= h($topProduct['productShortSlug']) ?>" class="tp-hero-product">
          <span class="tp-hero-product-badge">
            <svg viewBox="0 0 20 20" fill="currentColor">
              <path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/>
            </svg>
            #1 Rated for <?= h($tag['productUsedFor']) ?>
          </span>
          <div class="tp-hero-product-img">
            <?php if ($topProduct['productFeaturedImage']): ?>
              <img src="<?= UPLOAD_URL . '/' . h($topProduct['productFeaturedImage']) ?>"
                   alt="<?= h($topProduct['productName']) ?>" loading="eager">
            <?php else: ?>
              <div class="np-noimg">
                <svg viewBox="0 0 24 24" width="44" height="44" fill="none" stroke="currentColor" stroke-width="1.2">
                  <path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/><path d="M12 14v8"/>
                </svg>
              </div>
            <?php endif; ?>
          </div>
          <div class="tp-hero-product-body">
            <h3><?= h($topProduct['productName']) ?></h3>
            <div class="tp-hero-product-meta">
              <?php if ($topProduct['sarvabhiReviewScore'] !== null): ?>
                <span>
                  <svg viewBox="0 0 20 20" fill="var(--c-gold-400)">
                    <path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/>
                  </svg>
                  <?= h(rtrim(rtrim((string)$topProduct['sarvabhiReviewScore'], '0'), '.')) ?>/10 Score
                </span>
              <?php endif; ?>
              <?php if ($topProduct['productPrice'] !== null): ?>
                <span>$<?= number_format((float)$topProduct['productPrice'], 2) ?></span>
              <?php endif; ?>
              <?php if ($topProduct['liveOffer']): ?>
                <span style="color:#fde68a;"><?= h($topProduct['liveOffer']) ?></span>
              <?php endif; ?>
            </div>
            <span class="tp-hero-product-cta">
              View This Product
              <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M7 4l6 6-6 6"/>
              </svg>
            </span>
          </div>
        </a>
        <?php else: ?>
          <div class="tp-hero-product-empty">
            <p>No products reviewed yet for this goal.<br>Check back soon.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- ============================================================
       GOAL STRIP — all health goals / tags
  ============================================================ -->
  <?php if ($allTags): ?>
  <section class="tp-goal-strip-section">
    <div class="np-container">
      <div class="tp-goal-strip-header">
        <h2>Browse All Health Goals</h2>
        <a href="<?= SITE_URL ?>/solutions" style="font-size:13px;font-weight:700;color:var(--c-clay-600);text-decoration:none;">
          View All Goals →
        </a>
      </div>
      <div class="tp-goal-cloud">
        <?php foreach ($allTags as $gt): ?>
          <a href="<?= SITE_URL ?>/tag/<?= h($gt['slug']) ?>/"
             class="tp-goal-pill <?= $gt['id'] == $tag['id'] ? 'tp-goal-pill-active' : '' ?>">
            <?= h($gt['productUsedFor']) ?>
            <span class="tp-goal-pill-count"><?= (int)$gt['cnt'] ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ============================================================
       MAIN: article + aside
  ============================================================ -->
  <div class="np-container">
    <div class="np-main">
      <article>

        <!-- ---- Top 3 Podium ---- -->
        <?php if ($topThree): ?>
        <div class="np-section-block">
          <h2 class="np-section-title">
            Top <?= count($topThree) === 1 ? 'Pick' : count($topThree) . ' Picks' ?> for <?= h($tag['productUsedFor']) ?>
          </h2>
          <p class="np-section-sub">
            Our highest-rated supplements for <?= h(mb_strtolower($tag['productUsedFor'])) ?>,
            ranked by Sarvabhi Review Score.
          </p>
          <div class="tp-podium">
            <?php foreach ($topThree as $rank => $p): ?>
              <div class="tp-podium-card np-reveal" style="transition-delay:<?= $rank * 80 ?>ms;">
                <span class="tp-rank-badge">#<?= $rank + 1 ?></span>
                <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" style="display:block;text-decoration:none;">
                  <div class="tp-podium-img">
                    <?php if ($p['productFeaturedImage']): ?>
                      <img src="<?= UPLOAD_URL . '/' . h($p['productFeaturedImage']) ?>"
                           alt="<?= h($p['productName']) ?>" loading="lazy">
                    <?php else: ?>
                      <div class="np-noimg">
                        <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.5">
                          <path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/><path d="M12 14v8"/>
                        </svg>
                      </div>
                    <?php endif; ?>
                  </div>
                </a>
                <div class="tp-podium-body">
                  <h3><?= h($p['productName']) ?></h3>
                  <div class="tp-podium-meta">
                    <?php if ($p['sarvabhiReviewScore'] !== null): ?>
                      <span class="score">
                        <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                        <?= h(rtrim(rtrim((string)$p['sarvabhiReviewScore'],'0'),'.')) ?>/10
                      </span>
                    <?php endif; ?>
                    <?php if ($p['productPrice'] !== null): ?>
                      <span class="price">$<?= number_format((float)$p['productPrice'], 2) ?></span>
                    <?php endif; ?>
                  </div>
                  <?php if ($p['productTagLine']): ?>
                    <p style="font-size:12.5px;color:var(--c-ink-500);margin:0 0 4px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                      <?= h($p['productTagLine']) ?>
                    </p>
                  <?php endif; ?>
                  <div class="tp-podium-btns">
                    <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" class="np-btn-buy">
                      <svg viewBox="0 0 20 20" fill="currentColor" width="12" height="12">
                        <path d="M3 3h2l1 9h9l2-6H6"/><circle cx="8" cy="16" r="1.3"/><circle cx="13" cy="16" r="1.3"/>
                      </svg>
                      Official site
                    </a>
                    <?php if (!empty($p['productEducationalPageLink'])): ?>
                      <a href="<?= h($p['productEducationalPageLink']) ?>" class="np-btn-detail" target="_blank" rel="noopener">
                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" width="12" height="12">
                          <circle cx="10" cy="10" r="7.5"/>
                          <path d="M10 13.5v.01M10 6.5a2 2 0 011.8 2.9c-.3.6-1 .9-1.4 1.4-.3.4-.4.7-.4 1.2"/>
                        </svg>
                        Details
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- ---- Rest of products grid (4th onward) ---- -->
        <?php if ($restProducts): ?>
        <div class="np-section-block">
          <h2 class="np-section-title" style="font-size:1.35rem;">More Options</h2>
          <p class="np-section-sub">More independently reviewed supplements for <?= h(mb_strtolower($tag['productUsedFor'])) ?>.</p>
          <div class="np-grid">
            <?php foreach ($restProducts as $i => $p): ?>
              <div class="np-card np-reveal" style="transition-delay:<?= min($i * 40, 280) ?>ms;">
                <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" class="np-card-img-link" aria-label="<?= h($p['productName']) ?>">
                  <div class="np-card-img">
                    <?php if ($p['productFeaturedImage']): ?>
                      <img src="<?= UPLOAD_URL . '/' . h($p['productFeaturedImage']) ?>"
                           alt="<?= h($p['productName']) ?>" loading="lazy">
                    <?php else: ?>
                      <div class="np-noimg">
                        <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.5">
                          <path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/><path d="M12 14v8"/>
                        </svg>
                      </div>
                    <?php endif; ?>
                    <?php if ($p['sarvabhiReviewScore'] !== null): ?>
                      <span class="np-score-badge">
                        <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                        <?= h(rtrim(rtrim((string)$p['sarvabhiReviewScore'],'0'),'.')) ?>/10
                      </span>
                    <?php endif; ?>
                    <?php if ($p['liveOffer']): ?>
                      <span class="np-offer-ribbon"><?= h($p['liveOffer']) ?></span>
                    <?php endif; ?>
                  </div>
                </a>
                <div class="np-card-body">
                  <h3><a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>"><?= h($p['productName']) ?></a></h3>
                  <?php if ($p['productTagLine']): ?>
                    <p class="np-card-tagline"><?= h($p['productTagLine']) ?></p>
                  <?php endif; ?>
                  <?php if (!empty($p['tags'])): ?>
                    <div class="np-card-tags">
                      <?php foreach (array_slice($p['tags'], 0, 3) as $ptag): ?>
                        <span class="np-tag-pill"><?= h($ptag) ?></span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                  <div class="np-card-footer">
                    <span class="np-price">
                      <?= $p['productPrice'] !== null ? '$' . number_format((float)$p['productPrice'], 2) : 'View Price' ?>
                    </span>
                    <div class="np-card-btns">
                      <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" class="np-btn-buy">
                        <svg viewBox="0 0 20 20" fill="currentColor" width="12" height="12">
                          <path d="M3 3h2l1 9h9l2-6H6"/><circle cx="8" cy="16" r="1.3"/><circle cx="13" cy="16" r="1.3"/>
                        </svg>
                        Official site
                      </a>
                      <?php if (!empty($p['productEducationalPageLink'])): ?>
                        <a href="<?= h($p['productEducationalPageLink']) ?>" class="np-btn-detail" target="_blank" rel="noopener">
                          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" width="12" height="12">
                            <circle cx="10" cy="10" r="7.5"/>
                            <path d="M10 13.5v.01M10 6.5a2 2 0 011.8 2.9c-.3.6-1 .9-1.4 1.4-.3.4-.4.7-.4 1.2"/>
                          </svg>
                          View Detail
                        </a>
                      <?php else: ?>
                        <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" class="np-btn-detail">View Detail</a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php elseif (!$topThree): ?>
          <div class="np-empty np-reveal np-in">
            <p>No products reviewed for this goal yet. Check back soon.</p>
          </div>
        <?php endif; ?>

        <!-- ---- Additional HTML (from CMS) ---- -->
        <?php if ($tag['additionalHTMLText']): ?>
        <section class="np-detail np-reveal">
          <div class="np-detail-content">
            <?= $tag['additionalHTMLText'] ?>
          </div>
        </section>
        <?php endif; ?>
      </article>

      <!-- ============================================================
           ASIDE — sticky
      ============================================================ -->
      <aside class="np-aside">

        <!-- Niche breakdown -->
        <?php if ($nicheBreakdown): ?>
        <div class="np-widget np-reveal">
          <h4>
            <svg viewBox="0 0 20 20" fill="currentColor">
              <path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/>
            </svg>
            Browse by Category
          </h4>
          <ul class="tp-niche-list">
            <?php foreach ($nicheBreakdown as $nb): ?>
              <li>
                <a href="<?= SITE_URL ?>/niche/<?= h($nb['slug']) ?>/">
                  <span class="dot" style="background:<?= h($nb['color']) ?>;"></span>
                  <?= h($nb['name']) ?>
                </a>
                <span class="count"><?= $nb['count'] ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <!-- Other health goals cloud -->
        <?php if ($otherTags): ?>
        <div class="np-widget np-reveal">
          <h4>
            <svg viewBox="0 0 20 20" fill="currentColor">
              <path d="M3 3h7l7 7-7 7-7-7V3z"/>
            </svg>
            Other Health Goals
          </h4>
          <div class="np-cloud">
            <?php foreach ($otherTags as $ot): ?>
              <a href="<?= SITE_URL ?>/tag/<?= h($ot['slug']) ?>/"><?= h($ot['productUsedFor']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Top product quick-view widget -->
        <?php if ($topProduct): ?>
        <div class="np-widget np-reveal" style="padding:0;overflow:hidden;border:1px solid var(--surface-border); min-height: min-content;">
          <div style="padding:14px 18px 12px;border-bottom:1px solid var(--surface-border);">
            <p style="margin:0;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--c-ink-500);">
              Top Pick
            </p>
            <p style="margin:4px 0 0;font-family:var(--font-display);font-size:14.5px;font-weight:600;color:var(--c-ink-900);line-height:1.3;">
              <?= h($topProduct['productName']) ?>
            </p>
          </div>
          <?php if ($topProduct['productFeaturedImage']): ?>
          <div style="background:var(--c-paper-100);aspect-ratio:4/3;overflow:hidden;">
            <img src="<?= UPLOAD_URL . '/' . h($topProduct['productFeaturedImage']) ?>"
                 alt="<?= h($topProduct['productName']) ?>"
                 style="width:100%;height:100%;object-fit:contain;padding:12px;" loading="lazy">
          </div>
          <?php endif; ?>
          <div style="padding:14px 16px;">
            <?php if ($topProduct['productTagLine']): ?>
              <p style="font-size:12.5px;color:var(--c-ink-500);margin:0 0 12px;line-height:1.5;">
                <?= h($topProduct['productTagLine']) ?>
              </p>
            <?php endif; ?>
            <div style="display:flex;gap:8px;">
              <a href="<?= SITE_URL ?>/get/<?= h($topProduct['productShortSlug']) ?>" class="np-btn-buy" style="flex:1;justify-content:center;">
                <svg viewBox="0 0 20 20" fill="currentColor" width="12" height="12">
                  <path d="M3 3h2l1 9h9l2-6H6"/><circle cx="8" cy="16" r="1.3"/><circle cx="13" cy="16" r="1.3"/>
                </svg>
                Official site
              </a>
              <?php if (!empty($topProduct['productEducationalPageLink'])): ?>
                <a href="<?= h($topProduct['productEducationalPageLink']) ?>" class="np-btn-detail" target="_blank" rel="noopener" style="flex:1;justify-content:center;">
                  Details
                </a>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>

        <!-- CTA widget -->
        <div class="np-widget np-cta-widget np-reveal">
          <h4>Not Sure Where to Start?</h4>
          <p>Read our editorial guides on choosing the right supplement for your goal.</p>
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

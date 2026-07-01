<?php
/**
 * niche/index.php
 * Reached as: domain.com/niche/{nicheSlug}/
 * via .htaccess rewrite: niche/([^/]+)/?$ → niche/index.php?slug=$1
 *
 * Fully dynamic — queries DB live on every visit. Production-ready.
 * Sections: hero (with most-clicked product card) → niche strip →
 *           product grid → latest product banner → niche detail →
 *           additional HTML → footer.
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

$stmt = $pdo->prepare('SELECT * FROM niche_table WHERE nicheSlug = ? AND activeStatus = 1 LIMIT 1');
$stmt->execute([$slug]);
$niche = $stmt->fetch();

if (!$niche) {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}

require_once __DIR__ . '/../includes/helpers-public.php';

// ---- Fetch ALL active products in this niche ----
$prodStmt = $pdo->prepare('SELECT * FROM product_table
                            WHERE productNiche = ? AND activeStatus = 1
                            ORDER BY sarvabhiReviewScore DESC, createdAt DESC');
$prodStmt->execute([$niche['id']]);
$products = $prodStmt->fetchAll();

// ---- Attach tags to each product ----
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

// ---- Most popular product WITHIN this niche (by clickCount) — replaces hero image ----
$popStmt = $pdo->prepare('SELECT * FROM product_table
                           WHERE productNiche = ? AND activeStatus = 1
                           ORDER BY clickCount DESC, sarvabhiReviewScore DESC LIMIT 1');
$popStmt->execute([$niche['id']]);
$popularProduct = $popStmt->fetch();

// ---- Latest product WITHIN this niche (newest by createdAt) ----
$latestStmt = $pdo->prepare('SELECT * FROM product_table
                              WHERE productNiche = ? AND activeStatus = 1
                              ORDER BY createdAt DESC LIMIT 1');
$latestStmt->execute([$niche['id']]);
$latestProduct = $latestStmt->fetch();

// ---- All active niches, ranked by product count (for the niche strip) ----
$nicheStrip = $pdo->query("SELECT n.id, n.nicheName, n.nicheSlug, n.nicheImage,
                                   COUNT(p.id) as productCount
                            FROM niche_table n
                            LEFT JOIN product_table p ON p.productNiche = n.id AND p.activeStatus = 1
                            WHERE n.activeStatus = 1
                            GROUP BY n.id
                            ORDER BY productCount DESC, n.nicheName ASC
                            LIMIT 12")->fetchAll();

// ---- Popular tags across these products (sidebar cloud) ----
$tagCloud = [];
if ($prodIds) {
    $in = implode(',', array_fill(0, count($prodIds), '?'));
    $tc = $pdo->prepare("SELECT uf.productUsedFor, uf.slug, COUNT(*) as cnt
                          FROM product_usedfor_pivot pup
                          JOIN productUsedFor_table uf ON pup.usedForId = uf.id
                          WHERE pup.productId IN ($in)
                          GROUP BY uf.id ORDER BY cnt DESC LIMIT 10");
    $tc->execute($prodIds);
    $tagCloud = $tc->fetchAll();
}

// ---- Related niches (sidebar list) ----
$relNiches = $pdo->prepare('SELECT id, nicheName, nicheSlug, nicheImage FROM niche_table
                             WHERE activeStatus = 1 AND id != ? ORDER BY RAND() LIMIT 5');
$relNiches->execute([$niche['id']]);
$relNiches = $relNiches->fetchAll();

// ---- SEO meta ----
$metaTitle = $niche['metaTitle'] ?: ($niche['nicheName'] . ' — Best Supplements & Reviews | ' . (setting('site_name') ?: SITE_NAME));
$metaDesc  = $niche['metaDescription'] ?: ($niche['nicheTagLine'] ?: 'Explore reviewed, top-rated ' . $niche['nicheName'] . ' supplements.');
$metaKw    = $niche['metaKeywords'];
$canonical = SITE_URL . '/niche/' . $niche['nicheSlug'] . '/';
$ogImage   = $niche['nicheImage'] ? UPLOAD_URL . '/' . $niche['nicheImage'] : (SITE_URL . '/assets/img/og-default.jpg');

// ---- Structured data: ItemList of products (SEO) ----
$ldProducts = array_map(function($p, $i) {
    return [
        '@type'    => 'ListItem',
        'position' => $i + 1,
        'url'      => SITE_URL . '/get/' . $p['productShortSlug'],
        'name'     => $p['productName'],
    ];
}, $products, array_keys($products));

require_once __DIR__ . '/../header.php';
?>

<body class="niche-page" style="--niche-accent: <?= h($niche['nicheColorTheme'] ?: '#3f8a4a') ?>;">

<?php require_once __DIR__ . '/../header-nav.php'; ?>

<?php if ($products): ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "ItemList",
  "name": <?= json_encode($niche['nicheName'] . ' Supplements') ?>,
  "itemListElement": <?= json_encode(array_values($ldProducts)) ?>
}
</script>
<?php endif; ?>

<main>
  <!-- ============== HERO ============== -->
  <section class="np-hero">
    <svg class="np-hero-veins" viewBox="0 0 800 400" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0,200 Q200,100 400,200 T800,200" stroke="white" stroke-width="1" fill="none"/>
      <path d="M0,260 Q220,180 420,260 T800,260" stroke="white" stroke-width="1" fill="none"/>
      <path d="M0,140 Q180,220 380,140 T800,140" stroke="white" stroke-width="1" fill="none"/>
    </svg>

    <div class="np-container">
      <div class="np-hero-inner">
        <div>
          <nav class="np-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= SITE_URL ?>/">Home</a>
            <svg viewBox="0 0 10 10" aria-hidden="true"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
            <a href="<?= SITE_URL ?>/categories">Categories</a>
            <svg viewBox="0 0 10 10" aria-hidden="true"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
            <span><?= h($niche['nicheName']) ?></span>
          </nav>

          <span class="np-eyebrow">
            <svg width="13" height="13" viewBox="0 0 20 20" fill="white" aria-hidden="true"><path d="M10 1c-2 6-7 7-7 13a7 7 0 0 0 14 0c0-6-5-7-7-13z"/></svg>
            Supplement Category
          </span>

          <h1><?= h($niche['nicheName']) ?></h1>

          <?php if ($niche['nicheTagLine']): ?>
            <p class="np-tagline"><?= h($niche['nicheTagLine']) ?></p>
          <?php endif; ?>

          <div class="np-hero-stats">
            <div class="np-hero-stat">
              <span class="num"><?= count($products) ?></span>
              <span class="lbl">Products Reviewed</span>
            </div>
            <?php
              $scored = array_filter($products, fn($p) => $p['sarvabhiReviewScore'] !== null);
              if ($scored):
                $avgScore = array_sum(array_column($scored, 'sarvabhiReviewScore')) / count($scored);
            ?>
            <div class="np-hero-stat">
              <span class="num"><?= number_format($avgScore, 1) ?></span>
              <span class="lbl">Avg. Review Score</span>
            </div>
            <?php endif; ?>
            <div class="np-hero-stat">
              <span class="num"><?= count($tagCloud) ?></span>
              <span class="lbl">Use Cases Covered</span>
            </div>
          </div>
        </div>

        <!-- Most Popular Product (replaces hero niche image) -->
        <?php if ($popularProduct): ?>
        <a href="<?= SITE_URL ?>/get/<?= h($popularProduct['productShortSlug']) ?>" class="np-popular-card">
          <span class="np-popular-eyebrow">
            <svg viewBox="0 0 20 20"><path d="M10 1l2.6 6.6L19 8l-5 4.6L15.5 19 10 15.5 4.5 19 6 12.6 1 8l6.4-.4z"/></svg>
            Most Popular in <?= h($niche['nicheName']) ?>
          </span>
          <div class="np-popular-img">
            <?php if ($popularProduct['productFeaturedImage']): ?>
              <img src="<?= UPLOAD_URL . '/' . h($popularProduct['productFeaturedImage']) ?>"
                   alt="<?= h($popularProduct['productName']) ?>" loading="lazy">
            <?php else: ?>
              <div class="np-noimg">
                <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg>
              </div>
            <?php endif; ?>
          </div>
          <div class="np-popular-body">
            <h3><?= h($popularProduct['productName']) ?></h3>
            <div class="np-popular-meta">
              <?php if ($popularProduct['sarvabhiReviewScore'] !== null): ?>
                <span class="gold">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                  <?= h(rtrim(rtrim((string)$popularProduct['sarvabhiReviewScore'], '0'), '.')) ?>/10
                </span>
              <?php endif; ?>
              <span><?= number_format((int)$popularProduct['clickCount']) ?> clicks</span>
              <?php if ($popularProduct['productPrice'] !== null): ?>
                <span class="clay">$<?= number_format((float)$popularProduct['productPrice'], 0) ?></span>
              <?php endif; ?>
            </div>
            <span class="np-popular-cta">
              View This Product
              <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
            </span>
          </div>
        </a>
        <?php else: ?>
        <div class="np-popular-empty">
          <p>No product clicks recorded yet in this category.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- ============== NICHE STRIP: all categories, icon + name, ranked ============== -->
  <?php if ($nicheStrip): ?>
  <section class="np-niche-strip-section">
    <div class="np-container">
      <div class="np-niche-strip-header">
        <h2>Browse All Categories</h2>
        <a href="<?= SITE_URL ?>/categories">
          View All
          <svg viewBox="0 0 16 16" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 3l6 5-6 5"/></svg>
        </a>
      </div>
      <div class="np-niche-strip">
        <?php foreach ($nicheStrip as $i => $ns): ?>
          <a href="<?= SITE_URL ?>/niche/<?= h($ns['nicheSlug']) ?>/"
             class="np-niche-pill <?= $ns['id'] == $niche['id'] ? 'np-niche-pill-active' : '' ?>">
            <span class="np-niche-pill-rank">#<?= $i + 1 ?></span>
            <span class="np-niche-pill-icon">
              <?php if ($ns['nicheImage']): ?>
                <img src="<?= UPLOAD_URL . '/' . h($ns['nicheImage']) ?>" alt="" loading="lazy">
              <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg>
              <?php endif; ?>
            </span>
            <span class="np-niche-pill-name"><?= h($ns['nicheName']) ?></span>
            <span class="np-niche-pill-count"><?= (int)$ns['productCount'] ?> products</span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ============== MAIN: article + aside ============== -->
  <div class="np-container">
    <div class="np-main">
      <article>

        <!-- ---- Product Grid ---- -->
        <div class="np-section-block">
          <h2 class="np-section-title">Top <?= h($niche['nicheName']) ?> Supplements</h2>
          <p class="np-section-sub">
            Ranked by our independent Sarvabhi Review Score — based on ingredient quality,
            third-party testing, and verified customer outcomes.
          </p>

          <?php if ($products): ?>
          <div class="np-grid">
            <?php foreach ($products as $i => $p): ?>
              <div class="np-card np-reveal" style="transition-delay: <?= min($i * 40, 320) ?>ms;">
                <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" class="np-card-img-link" aria-label="<?= h($p['productName']) ?>">
                  <div class="np-card-img">
                    <?php if ($p['productFeaturedImage']): ?>
                      <img src="<?= UPLOAD_URL . '/' . h($p['productFeaturedImage']) ?>"
                           alt="<?= h($p['productName']) ?>" loading="lazy">
                    <?php else: ?>
                      <div class="np-noimg">
                        <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg>
                      </div>
                    <?php endif; ?>

                    <?php if ($p['sarvabhiReviewScore'] !== null): ?>
                      <span class="np-score-badge">
                        <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                        <?= h(rtrim(rtrim((string)$p['sarvabhiReviewScore'], '0'), '.')) ?>/10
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
                    <?php foreach (array_slice($p['tags'], 0, 3) as $tag): ?>
                      <span class="np-tag-pill"><?= h($tag) ?></span>
                    <?php endforeach; ?>
                  </div>
                  <?php endif; ?>

                  <div class="np-card-footer">
                    <span class="np-price">
                      <?= $p['productPrice'] !== null ? '$' . number_format((float)$p['productPrice'], 0) : 'View Price' ?>
                    </span>
                    <div class="np-card-btns">
                      <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" class="np-btn-buy">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path d="M3 3h2l1 9h9l2-6H6"/><circle cx="8" cy="16" r="1.3"/><circle cx="13" cy="16" r="1.3"/></svg>
                        Official site
                      </a>
                      <?php if (!empty($p['productEducationalPageLink'])): ?>
                        <a href="<?= h($p['productEducationalPageLink']) ?>" class="np-btn-detail" target="_blank" rel="noopener">
                          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10" cy="10" r="7.5"/><path d="M10 13.5v.01M10 6.5a2 2 0 011.8 2.9c-.3.6-1 .9-1.4 1.4-.3.4-.4.7-.4 1.2"/></svg>
                          View Detail
                        </a>
                      <?php else: ?>
                        <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" class="np-btn-detail">
                          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10" cy="10" r="7.5"/><path d="M10 13.5v.01M10 6.5a2 2 0 011.8 2.9c-.3.6-1 .9-1.4 1.4-.3.4-.4.7-.4 1.2"/></svg>
                          View Detail
                        </a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
            <div class="np-empty np-reveal np-in">
              <p>No products listed here yet. Check back soon — we're reviewing more options.</p>
            </div>
          <?php endif; ?>
        </div>


        <!-- ---- Niche Detail (About section) ---- -->
        <?php if ($niche['nicheDetail']): ?>
        <section class="np-detail np-reveal">
          <h2>About <?= h($niche['nicheName']) ?></h2>
          <div class="np-detail-content"><?= nl2br(h($niche['nicheDetail'])) ?></div>
        </section>
        <?php endif; ?>

        <!-- ---- Additional HTML (set in CMS) ---- -->
        <?php if ($niche['nicheAdditionalHTMLText']): ?>
        <section class="np-detail np-reveal">
          <div class="np-detail-content">
            <?= $niche['nicheAdditionalHTMLText'] /* raw HTML by design, set in CMS */ ?>
          </div>
        </section>
        <?php endif; ?>

                <!-- ---- Latest Product Banner ---- -->
        <?php if ($latestProduct): ?>
        <div class="np-latest-banner np-reveal">
          <div class="np-latest-banner-img">
            <span class="np-latest-badge">
              <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 2a8 8 0 100 16 8 8 0 000-16zm.75 4v4.4l3.5 2.1-.75 1.2L9 11.5V6h1.75z"/></svg>
              Just Added
            </span>
            <?php if ($latestProduct['productFeaturedImage']): ?>
              <img src="<?= UPLOAD_URL . '/' . h($latestProduct['productFeaturedImage']) ?>" alt="<?= h($latestProduct['productName']) ?>" loading="lazy">
            <?php else: ?>
              <div class="np-noimg">
                <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg>
              </div>
            <?php endif; ?>
          </div>
          <div class="np-latest-banner-body">
            <span class="eyebrow">Newest in <?= h($niche['nicheName']) ?></span>
            <h3><?= h($latestProduct['productName']) ?></h3>
            <?php if ($latestProduct['productTagLine']): ?>
              <p><?= h($latestProduct['productTagLine']) ?></p>
            <?php endif; ?>
            <div class="np-latest-banner-meta">
              <?php if ($latestProduct['sarvabhiReviewScore'] !== null): ?>
                <span>
                  <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                  <?= h(rtrim(rtrim((string)$latestProduct['sarvabhiReviewScore'], '0'), '.')) ?>/10 Score
                </span>
              <?php endif; ?>
              <?php if ($latestProduct['productPrice'] !== null): ?>
                <span>$<?= number_format((float)$latestProduct['productPrice'], 0) ?></span>
              <?php endif; ?>
            </div>
            <div class="np-latest-banner-btns">
              <a href="<?= SITE_URL ?>/get/<?= h($latestProduct['productShortSlug']) ?>" class="np-btn-buy">
                <svg viewBox="0 0 20 20" fill="currentColor"><path d="M3 3h2l1 9h9l2-6H6"/><circle cx="8" cy="16" r="1.3"/><circle cx="13" cy="16" r="1.3"/></svg>
                Official site
              </a>
              <?php if (!empty($latestProduct['productEducationalPageLink'])): ?>
                <a href="<?= h($latestProduct['productEducationalPageLink']) ?>" class="np-btn-detail" target="_blank" rel="noopener">View Detail</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </article>

      <aside class="np-aside">
        <?php if ($tagCloud): ?>
        <div class="np-widget np-reveal">
          <h4>
            <svg viewBox="0 0 20 20"><path d="M3 3h7l7 7-7 7-7-7V3z"/></svg>
            Common Goals
          </h4>
          <div class="np-cloud">
            <?php foreach ($tagCloud as $t): ?>
              <a href="<?= SITE_URL ?>/tag/<?= h($t['slug']) ?>/"><?= h($t['productUsedFor']) ?> (<?= $t['cnt'] ?>)</a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ($relNiches): ?>
        <div class="np-widget np-reveal">
          <h4>
            <svg viewBox="0 0 20 20"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>
            Explore Other Categories
          </h4>
          <ul class="np-related-list">
            <?php foreach ($relNiches as $rn): ?>
              <li>
                <a href="<?= SITE_URL ?>/niche/<?= h($rn['nicheSlug']) ?>/">
                  <?php if ($rn['nicheImage']): ?>
                    <img src="<?= UPLOAD_URL . '/' . h($rn['nicheImage']) ?>" alt="">
                  <?php endif; ?>
                  <?= h($rn['nicheName']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <div class="np-widget np-cta-widget np-reveal">
          <h4>Need Personalized Advice?</h4>
          <p>Our editorial team reviews every product before it's listed here.</p>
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

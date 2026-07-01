<?php
/**
 * coupon/index.php
 * Reached as: domain.com/coupon OR domain.com/coupon?search=query
 * Lists products matching the search, showing live offer status.
 */
define('IN_PUBLIC', true);
define('COUPON_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$pdo    = db();
$search = trim($_GET['search'] ?? '');

// ---- Build query ----
if ($search) {
    $stmt = $pdo->prepare(
        "SELECT p.*, n.nicheName, n.nicheSlug
         FROM product_table p
         LEFT JOIN niche_table n ON p.productNiche = n.id
         WHERE p.activeStatus = 1
           AND (p.productName LIKE ? OR p.productTagLine LIKE ? OR p.productShortSlug LIKE ?)
         ORDER BY (p.liveOffer IS NOT NULL AND p.liveOffer != '') DESC,
                  p.sarvabhiReviewScore DESC, p.productName ASC"
    );
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like, $like]);
} else {
    // Show all products that have live offers first, then rest
    $stmt = $pdo->query(
        "SELECT p.*, n.nicheName, n.nicheSlug
         FROM product_table p
         LEFT JOIN niche_table n ON p.productNiche = n.id
         WHERE p.activeStatus = 1
         ORDER BY (p.liveOffer IS NOT NULL AND p.liveOffer != '') DESC,
                  p.clickCount DESC LIMIT 60"
    );
}
$products = $stmt->fetchAll();

// ---- SEO meta ----
$siteName  = setting('site_name') ?: SITE_NAME;
$metaTitle = $search
    ? 'Coupon Results for "' . $search . '" | ' . $siteName
    : 'Supplement Coupons & Live Offers | ' . $siteName;
$metaDesc  = $search
    ? 'Find verified supplement discounts and coupon codes for "' . $search . '". Save money on lab-tested, independently reviewed products.'
    : 'Browse verified supplement coupons, discount codes, and live offers across ' . count($products) . ' reviewed products.';
$canonical = SITE_URL . '/coupon' . ($search ? '?search=' . urlencode($search) : '');

require_once __DIR__ . '/../header.php';
?>
<body class="home-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>

<main>
  <!-- Hero + search bar -->
  <section class="cp-hero">
    <div class="cp-container">
      <div style="display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);color:rgba(255,255,255,.9);font-size:11.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;padding:7px 16px;border-radius:999px;margin-bottom:18px;">
        <svg viewBox="0 0 24 24" fill="white" width="13" height="13"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82zM7 7H7.01"/></svg>
        Coupon Finder
      </div>
      <h1><?= $search ? 'Results for "' . h($search) . '"' : 'Supplement Coupons &amp; Live Offers' ?></h1>
      <p>
        <?= $search
            ? 'Showing verified offers and discount codes for your search.'
            : 'Search any supplement to instantly find verified discount codes and live offers.' ?>
      </p>
      <form class="cp-search-bar" action="<?= SITE_URL ?>/coupon" method="GET">
        <input type="search" name="search" placeholder="Search product name…"
               value="<?= h($search) ?>" autofocus autocomplete="off" aria-label="Search supplements">
        <button type="submit">
          <svg viewBox="0 0 20 20" fill="none" stroke="white" stroke-width="2"><circle cx="9" cy="9" r="6.5"/><path d="M18 18l-4-4" stroke-linecap="round"/></svg>
          Search
        </button>
      </form>
    </div>
  </section>

  <!-- Results -->
  <div class="cp-main">
    <div class="cp-container">
      <?php if ($search): ?>
        <p class="cp-results-count">
          <?= count($products) ?> result<?= count($products) !== 1 ? 's' : '' ?>
          for <strong>"<?= h($search) ?>"</strong>
          — <a href="<?= SITE_URL ?>/coupon" style="color:var(--c-clay-600);font-weight:700;">Clear search</a>
        </p>
      <?php else: ?>
        <p class="cp-results-count">Showing all products — offers highlighted first.</p>
      <?php endif; ?>

      <?php if ($products): ?>
        <div class="cp-product-list">
          <?php foreach ($products as $p):
            $hasOffer = !empty($p['liveOffer']);
          ?>
            <a href="<?= SITE_URL ?>/coupon/<?= h($p['productShortSlug']) ?>" class="cp-product-row">
              <div class="cp-product-row-img">
                <?php if ($p['productFeaturedImage']): ?>
                  <img src="<?= UPLOAD_URL . '/' . h($p['productFeaturedImage']) ?>"
                       alt="<?= h($p['productName']) ?>" loading="lazy">
                <?php else: ?>
                  <div class="cp-noimg">
                    <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.5">
                      <path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/>
                    </svg>
                  </div>
                <?php endif; ?>
              </div>
              <div class="cp-product-row-body">
                <h3><?= h($p['productName']) ?></h3>
                <?php if ($p['productTagLine']): ?>
                  <p><?= h($p['productTagLine']) ?></p>
                <?php endif; ?>
                <div class="cp-product-row-tags">
                  <?php if ($p['nicheName']): ?>
                    <span><?= h($p['nicheName']) ?></span>
                  <?php endif; ?>
                  <?php if ($p['sarvabhiReviewScore'] !== null): ?>
                    <span>★ <?= rtrim(rtrim((string)$p['sarvabhiReviewScore'],'0'),'.') ?>/10</span>
                  <?php endif; ?>
                  <?php if ($p['productPrice'] !== null): ?>
                    <span>$<?= number_format((float)$p['productPrice'], 2) ?></span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="cp-product-row-offer">
                <?php if ($hasOffer): ?>
                  <span class="cp-offer-badge">🎟 Offer Available</span>
                <?php else: ?>
                  <span class="cp-offer-none">No current offer</span>
                <?php endif; ?>
                <span class="cp-arrow">
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
                </span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div style="text-align:center;padding:72px 24px;color:var(--c-ink-500);">
          <p style="font-size:1.1rem;font-weight:600;">No results found for "<?= h($search) ?>"</p>
          <p style="font-size:14px;margin-top:8px;">Try a shorter keyword or browse all products below.</p>
          <a href="<?= SITE_URL ?>/coupon" style="display:inline-block;margin-top:20px;background:var(--c-green-600);color:#fff;padding:12px 28px;border-radius:999px;font-weight:700;text-decoration:none;">
            Browse All Products
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../footer.php'; ?>
</body>
</html>
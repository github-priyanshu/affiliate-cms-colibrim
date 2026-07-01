<?php
/**
 * coupon/product.php
 * Reached as: domain.com/coupon/{productShortSlug}
 * via .htaccess: ^coupon/([a-zA-Z0-9\-_]+)/?$ → coupon/product.php?p=$1
 *
 * Shows liveOffer text as "applied", then CTA to visit buyLink.
 * If no offer → redirect directly to productBuyLink.
 */
define('IN_PUBLIC', true);
define('COUPON_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$pdo  = db();
$slug = trim($_GET['p'] ?? '');

if (!$slug) {
    header('Location: ' . SITE_URL . '/coupon');
    exit;
}

// ---- Fetch product ----
$stmt = $pdo->prepare(
    'SELECT p.*, n.nicheName, n.nicheSlug
     FROM product_table p
     LEFT JOIN niche_table n ON p.productNiche = n.id
     WHERE p.productShortSlug = ? AND p.activeStatus = 1 LIMIT 1'
);
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}

$hasOffer = !empty($product['liveOffer']);

// No offer → redirect to buy link directly
if (!$hasOffer) {
    if (!empty($product['productBuyLink'])) {
        // Log the click
        $pdo->prepare('UPDATE product_table SET clickCount = clickCount + 1 WHERE id = ?')
            ->execute([$product['id']]);
        header('Location: ' . $product['productBuyLink']);
        exit;
    } else {
        header('Location: ' . SITE_URL . '/coupon');
        exit;
    }
}

// ---- Related products in same niche ----
$related = [];
if ($product['productNiche']) {
    $rs = $pdo->prepare(
        'SELECT id, productName, productShortSlug, productFeaturedImage,
                sarvabhiReviewScore, productPrice, liveOffer
         FROM product_table
         WHERE productNiche = ? AND id != ? AND activeStatus = 1
         ORDER BY sarvabhiReviewScore DESC LIMIT 4'
    );
    $rs->execute([$product['productNiche'], $product['id']]);
    $related = $rs->fetchAll();
}

// ---- SEO meta ----
$siteName  = setting('site_name') ?: SITE_NAME;
$metaTitle = h($product['productName']) . ' Coupon & Offer | ' . $siteName;
$metaDesc  = 'Claim the verified offer for ' . $product['productName'] . ': ' . $product['liveOffer'] . '. Independently reviewed, lab-tested supplement.';
$canonical = SITE_URL . '/coupon/' . $product['productShortSlug'];
$ogImage   = $product['productFeaturedImage']
             ? UPLOAD_URL . '/' . $product['productFeaturedImage']
             : SITE_URL . '/assets/img/og-default.jpg';

require_once __DIR__ . '/../header.php';
?>
<body class="home-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>

<!-- Structured data: Product with offer -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Product",
  "name": <?= json_encode($product['productName']) ?>,
  "description": <?= json_encode($product['productTagLine'] ?: $product['productDescription'] ?: '') ?>,
  "image": <?= json_encode($ogImage) ?>,
  "url": <?= json_encode($canonical) ?>,
  <?php if ($product['sarvabhiReviewScore'] !== null): ?>
  "aggregateRating": {
    "@type": "AggregateRating",
    "ratingValue": <?= json_encode($product['sarvabhiReviewScore']) ?>,
    "bestRating": "10",
    "ratingCount": <?= json_encode(max(1, (int)$product['productReviewCount'])) ?>
  },
  <?php endif; ?>
  "offers": {
    "@type": "Offer",
    "url": <?= json_encode($product['productBuyLink'] ?: $canonical) ?>,
    "priceCurrency": "USD",
    <?php if ($product['productPrice'] !== null): ?>
    "price": <?= json_encode(number_format((float)$product['productPrice'], 2)) ?>,
    <?php endif; ?>
    "availability": "https://schema.org/InStock",
    "description": <?= json_encode($product['liveOffer']) ?>
  }
}
</script>

<main>
  <!-- ---- Product hero ---- -->
  <section class="cp-single-hero">
    <div class="cp-container">
      <nav style="font-size:12.5px;color:rgba(255,255,255,.7);margin-bottom:20px;">
        <a href="<?= SITE_URL ?>/" style="color:rgba(255,255,255,.8);text-decoration:none;">Home</a>
        <span style="margin:0 8px;opacity:.5;">›</span>
        <a href="<?= SITE_URL ?>/coupon" style="color:rgba(255,255,255,.8);text-decoration:none;">Coupons</a>
        <?php if ($product['nicheName']): ?>
          <span style="margin:0 8px;opacity:.5;">›</span>
          <a href="<?= SITE_URL ?>/niche/<?= h($product['nicheSlug']) ?>/" style="color:rgba(255,255,255,.8);text-decoration:none;"><?= h($product['nicheName']) ?></a>
        <?php endif; ?>
        <span style="margin:0 8px;opacity:.5;">›</span>
        <span><?= h($product['productName']) ?></span>
      </nav>
      <div class="cp-single-inner">
        <div class="cp-single-img">
          <?php if ($product['productFeaturedImage']): ?>
            <img src="<?= UPLOAD_URL . '/' . h($product['productFeaturedImage']) ?>"
                 alt="<?= h($product['productName']) ?>" loading="eager">
          <?php else: ?>
            <div class="cp-noimg" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.2);font-size:4rem;">
              <svg viewBox="0 0 24 24" width="56" height="56" fill="none" stroke="currentColor" stroke-width="1.2">
                <path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/>
              </svg>
            </div>
          <?php endif; ?>
        </div>
        <div>
          <?php if ($product['nicheName']): ?>
            <a href="<?= SITE_URL ?>/niche/<?= h($product['nicheSlug']) ?>/"
               style="display:inline-block;background:rgba(255,255,255,.12);color:rgba(255,255,255,.9);font-size:11px;font-weight:700;letter-spacing:.07em;text-transform:uppercase;padding:6px 14px;border-radius:999px;text-decoration:none;margin-bottom:14px;">
              <?= h($product['nicheName']) ?>
            </a>
          <?php endif; ?>
          <h1 style="font-family:var(--font-display);font-size:clamp(1.6rem,3.5vw,2.4rem);font-weight:700;color:#fff;margin:0 0 10px;line-height:1.15;">
            <?= h($product['productName']) ?>
          </h1>
          <?php if ($product['productTagLine']): ?>
            <p style="font-size:15px;color:rgba(255,255,255,.78);margin:0 0 14px;line-height:1.6;"><?= h($product['productTagLine']) ?></p>
          <?php endif; ?>
          <div class="cp-single-meta">
            <?php if ($product['sarvabhiReviewScore'] !== null): ?>
              <span>
                <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                <?= rtrim(rtrim((string)$product['sarvabhiReviewScore'],'0'),'.') ?>/10 Sarvabhi Score
              </span>
            <?php endif; ?>
            <?php if ($product['productPrice'] !== null): ?>
              <span>$<?= number_format((float)$product['productPrice'], 2) ?></span>
            <?php endif; ?>
            <?php if ($product['productReviewCount']): ?>
              <span><?= number_format((int)$product['productReviewCount']) ?> reviews</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ---- Main content ---- -->
  <div class="cp-product-detail">
    <div class="cp-container">
      <div style="display:grid;grid-template-columns:1fr 320px;gap:40px;align-items:start;">
        <div>
          <!-- Offer box -->
          <div class="cp-offer-box">
            <h2>
              <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
              Your Offer Has Been Applied
            </h2>
            <div class="cp-offer-text">
              <svg viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82zM7 7H7.01"/></svg>
              <?= h($product['liveOffer']) ?>
            </div>
            <?php if (!empty($product['productBuyLink'])): ?>
              <a href="<?= h($product['productBuyLink']) ?>" class="cp-claim-btn" target="_blank" rel="noopener sponsored"
                 onclick="fetch('<?= SITE_URL ?>/get/<?= h($product['productShortSlug']) ?>',{method:'HEAD'})">
                <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                Claim This Offer Now
              </a>
              <p class="cp-disclaimer">
                <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v4a1 1 0 002 0V5zm-1 8a1 1 0 100 2 1 1 0 000-2z"/></svg>
                You will be taken to the brand's official website to complete your purchase.
                Offer validity is subject to the seller's terms. We may earn a commission at no extra cost to you.
              </p>
            <?php endif; ?>
          </div>

          <!-- Product description -->
          <?php if ($product['productDescription']): ?>
            <h3>About This Supplement</h3>
            <p><?= nl2br(h($product['productDescription'])) ?></p>
          <?php endif; ?>

          <!-- External links -->
          <?php if (!empty($product['productEducationalPageLink'])): ?>
            <div style="margin-top:24px;padding:18px 22px;background:var(--c-green-50);border:1.5px solid var(--c-green-100);border-radius:14px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
              <div>
                <strong style="display:block;font-size:14px;color:var(--c-green-700);">Want to learn more?</strong>
                <span style="font-size:13px;color:var(--c-ink-500);">Read the full educational guide on this product.</span>
              </div>
              <a href="<?= h($product['productEducationalPageLink']) ?>" target="_blank" rel="noopener"
                 style="background:var(--c-green-600);color:#fff;font-weight:700;font-size:13.5px;padding:10px 22px;border-radius:999px;text-decoration:none;white-space:nowrap;">
                Read Guide →
              </a>
            </div>
          <?php endif; ?>
        </div>

        <!-- Sidebar sticky -->
        <div style="position:sticky;top:84px;">
          <div style="background:var(--c-paper-0);border:1.5px solid var(--surface-border);border-radius:16px;overflow:hidden;box-shadow:var(--shadow-md);">
            <div style="background:var(--c-green-700);padding:16px 20px;">
              <p style="margin:0;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:rgba(255,255,255,.7);">Active Offer</p>
              <p style="margin:6px 0 0;font-size:13.5px;font-weight:700;color:#fff;line-height:1.4;"><?= h($product['liveOffer']) ?></p>
            </div>
            <div style="padding:20px;">
              <?php if ($product['productPrice'] !== null): ?>
                <p style="margin:0 0 12px;font-family:var(--font-display);font-size:1.7rem;font-weight:700;color:var(--c-green-700);">
                  $<?= number_format((float)$product['productPrice'], 2) ?>
                </p>
              <?php endif; ?>
              <?php if ($product['sarvabhiReviewScore'] !== null): ?>
                <div style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--c-gold-500);font-weight:700;margin-bottom:16px;">
                  <svg viewBox="0 0 20 20" fill="currentColor" width="15" height="15"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                  <?= rtrim(rtrim((string)$product['sarvabhiReviewScore'],'0'),'.') ?>/10 Sarvabhi Score
                </div>
              <?php endif; ?>
              <?php if (!empty($product['productBuyLink'])): ?>
                <a href="<?= h($product['productBuyLink']) ?>" class="cp-claim-btn" target="_blank" rel="noopener sponsored">
                  <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                  Claim Offer
                </a>
              <?php endif; ?>
              <?php if (!empty($product['productSalesPageLink'])): ?>
                <a href="<?= h($product['productSalesPageLink']) ?>" target="_blank" rel="noopener"
                   style="display:block;text-align:center;margin-top:10px;font-size:13px;color:var(--c-green-700);text-decoration:none;font-weight:600;">
                  View Sales Page →
                </a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Related products -->
      <?php if ($related): ?>
        <div class="cp-related" style="margin-top:48px;">
          <h3>More in <?= h($product['nicheName']) ?></h3>
          <div class="cp-related-list">
            <?php foreach ($related as $r): ?>
              <a href="<?= SITE_URL ?>/coupon/<?= h($r['productShortSlug']) ?>" class="cp-related-link">
                <?php if ($r['productFeaturedImage']): ?>
                  <img src="<?= UPLOAD_URL . '/' . h($r['productFeaturedImage']) ?>" alt="<?= h($r['productName']) ?>" loading="lazy">
                <?php endif; ?>
                <div>
                  <strong><?= h($r['productName']) ?></strong>
                  <span>
                    <?= !empty($r['liveOffer']) ? '🎟 Offer available' : 'No current offer' ?>
                    <?php if ($r['sarvabhiReviewScore'] !== null): ?>
                      &nbsp;· ★ <?= rtrim(rtrim((string)$r['sarvabhiReviewScore'],'0'),'.') ?>/10
                    <?php endif; ?>
                  </span>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../footer.php'; ?>
</body>
</html>
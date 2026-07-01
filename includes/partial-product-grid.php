<?php
/**
 * partial-product-grid.php
 * Expects: $products (array of rows from product_table, with nicheName + tags)
 * Renders the article-level product grid used on both niche & tag pages.
 */
if (!defined('IN_PUBLIC')) die('Direct access not allowed.');
?>
<?php if ($products): ?>
<div class="np-grid">
  <?php foreach ($products as $i => $p): ?>
    <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>"
       class="np-card np-reveal"
       style="transition-delay: <?= min($i * 40, 320) ?>ms;">
      <div class="np-card-img">
        <?php if ($p['productFeaturedImage']): ?>
          <img src="<?= UPLOAD_URL . '/' . h($p['productFeaturedImage']) ?>"
               alt="<?= h($p['productName']) ?>" loading="lazy">
        <?php else: ?>
          <div class="np-noimg">
            <svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5">
              <path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/>
              <path d="M12 14v8"/>
            </svg>
          </div>
        <?php endif; ?>

        <?php if ($p['sarvabhiReviewScore'] !== null): ?>
          <span class="np-score-badge">
            <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
            <?= h(rtrim(rtrim((string)$p['sarvabhiReviewScore'], '0'), '.')) ?: h($p['sarvabhiReviewScore']) ?>/10
          </span>
        <?php endif; ?>

        <?php if ($p['liveOffer']): ?>
          <span class="np-offer-ribbon"><?= h($p['liveOffer']) ?></span>
        <?php endif; ?>
      </div>

      <div class="np-card-body">
        <h3><?= h($p['productName']) ?></h3>
        <?php if ($p['productTagLine']): ?>
          <p class="np-card-tagline"><?= h($p['productTagLine']) ?></p>
        <?php endif; ?>

        <?php if (!empty($p['tags'])): ?>
        <div class="np-card-tags">
          <?php foreach (array_slice($p['tags'], 0, 3) as $tagNamexingrid): ?>
            <span class="np-tag-pill"><?= h($tagNamexingrid) ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="np-card-footer">
          <span class="np-price">
            <?= $p['productPrice'] !== null ? '$' . number_format((float)$p['productPrice'], 0) : 'View Price' ?>
          </span>
          <span class="np-cta">
            View Details
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
          </span>
        </div>
      </div>
    </a>
  <?php endforeach; ?>
</div>
<?php else: ?>
  <div class="np-empty np-reveal np-in">
    <p>No products listed here yet. Check back soon — we're reviewing more options.</p>
  </div>
<?php endif; ?>

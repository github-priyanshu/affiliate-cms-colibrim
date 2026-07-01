<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$pdo = db();
$siteName = setting('site_name') ?: SITE_NAME;

// All tags with their products (that have an educational page link)
$tags = $pdo->query(
    "SELECT t.id, t.productUsedFor, t.slug, t.additionalHTMLText,
            COUNT(p.id) as productCount
     FROM productUsedFor_table t
     LEFT JOIN product_usedfor_pivot pup ON t.id = pup.usedForId
     LEFT JOIN product_table p ON pup.productId = p.id AND p.activeStatus = 1
     GROUP BY t.id HAVING productCount > 0
     ORDER BY productCount DESC, t.productUsedFor ASC"
)->fetchAll();

// For each tag, load its products
$tagProducts = [];
foreach ($tags as $t) {
    $ps = $pdo->prepare(
        "SELECT p.productName, p.productShortSlug, p.productFeaturedImage,
                p.productTagLine, p.productEducationalPageLink, p.sarvabhiReviewScore, p.productPrice
         FROM product_table p
         JOIN product_usedfor_pivot pup ON p.id = pup.productId
         WHERE pup.usedForId = ? AND p.activeStatus = 1
         ORDER BY p.sarvabhiReviewScore DESC LIMIT 6"
    );
    $ps->execute([$t['id']]);
    $tagProducts[$t['id']] = $ps->fetchAll();
}

$totalProducts = $pdo->query('SELECT COUNT(*) FROM product_table WHERE activeStatus = 1')->fetchColumn();
$totalTags     = count($tags);

$metaTitle = 'Health Articles — Supplement Guides by Health Goal | ' . $siteName;
$metaDesc  = 'Browse independent supplement guides organised by health goal. From weight management to cognitive wellness — find research-backed articles and ranked product recommendations for every objective.';
$metaKw    = 'supplement health articles, supplement guides, health goals supplements, supplement research';
$canonical = SITE_URL . '/health-articles';

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "CollectionPage",
  "name": <?= json_encode($metaTitle) ?>,
  "description": <?= json_encode($metaDesc) ?>,
  "url": <?= json_encode($canonical) ?>
}
</script>
<main>
  <!-- Hero -->
  <section class="pg-hero">
    <svg class="pg-hero-veins" viewBox="0 0 1000 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <path d="M0,150 Q250,60 500,150 T1000,150" stroke="white" stroke-width="1.5" fill="none"/>
      <path d="M0,220 Q300,100 600,220 T1000,100" stroke="white" stroke-width="1" fill="none"/>
    </svg>
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>Health Articles</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M9 4H5a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h4v4M10 14L20 4"/></svg>Research-Backed Guides</div>
      <h1>Health Articles &amp; Supplement Guides</h1>
      <p class="pg-hero-sub">Independent, research-backed supplement guides organised by health goal. Every article links directly to products that have cleared our independent lab testing threshold and earned a qualifying Sarvabhi Review Score.</p>
      <div class="pg-hero-stats">
        <div class="pg-hero-stat"><span class="num"><?= $totalTags ?></span><span class="lbl">Health Goals Covered</span></div>
        <div class="pg-hero-stat"><span class="num"><?= $totalProducts ?>+</span><span class="lbl">Reviewed Products</span></div>
      </div>
    </div>
  </section>

  <div class="pg-container">
    <div class="pg-main">
      <article>
        <!-- Intro SEO content -->
        <div class="pg-reveal" style="margin-bottom:40px;padding:28px 32px;background:var(--c-paper-100);border-radius:16px;border:1.5px solid var(--surface-border);">
          <h2 style="font-family:var(--font-display);font-size:1.3rem;color:var(--c-green-700);margin:0 0 10px;">How We Organise Our Health Articles</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 12px;">Every health article on this platform is structured around a specific, evidence-supported health objective — not around brands or products. We identify the physiological target (e.g. improving sleep quality, reducing oxidative stress), review the peer-reviewed literature on relevant ingredients, and only then surface the products that contain those ingredients at efficacious doses.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0;">This approach ensures that what you read here is grounded in science first — and that any supplement recommendation you see has earned its place through our Sarvabhi Review Score process, not through a sponsored arrangement.</p>
        </div>

        <?php if ($tags): ?>
          <?php foreach ($tags as $i => $tag): ?>
          <?php $prods = $tagProducts[$tag['id']] ?? []; if (!$prods) continue; ?>
          <div class="ha-goal-section pg-reveal" style="transition-delay:<?= min($i * 40, 240) ?>ms;">
            <div class="ha-goal-header">
              <h2 class="ha-goal-title">
                <svg viewBox="0 0 20 20" fill="currentColor" width="18" height="18" style="color:var(--c-green-500)"><path d="M10 2l2.5 5 5.5.8-4 3.9.9 5.4L10 14.5 5.1 17l.9-5.4-4-3.9 5.5-.8z"/></svg>
                <?= h($tag['productUsedFor']) ?>
                <span class="ha-goal-count"><?= $tag['productCount'] ?> products</span>
              </h2>
              <a href="<?= SITE_URL ?>/tag/<?= h($tag['slug']) ?>/" class="pg-view-all">
                All <?= h($tag['productUsedFor']) ?> Supplements
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 3l6 5-6 5"/></svg>
              </a>
            </div>

            <?php if ($tag['additionalHTMLText']): ?>
              <div style="font-size:14px;color:var(--c-ink-700);line-height:1.75;margin-bottom:16px;padding:14px 18px;background:var(--c-green-50);border-radius:10px;border:1px solid var(--c-green-100);">
                <?= $tag['additionalHTMLText'] ?>
              </div>
            <?php endif; ?>

            <div class="ha-product-list">
              <?php foreach ($prods as $p):
                $link = !empty($p['productEducationalPageLink'])
                        ? $p['productEducationalPageLink']
                        : SITE_URL . '/get/' . $p['productShortSlug'];
              ?>
                <a href="<?= h($link) ?>" class="ha-product-card" <?= !empty($p['productEducationalPageLink']) ? 'target="_blank" rel="noopener"' : '' ?>>
                  <div class="ha-card-img">
                    <?php if ($p['productFeaturedImage']): ?>
                      <img src="<?= UPLOAD_URL . '/' . h($p['productFeaturedImage']) ?>" alt="<?= h($p['productName']) ?>" loading="lazy">
                    <?php else: ?>
                      <div class="ha-noimg"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg></div>
                    <?php endif; ?>
                  </div>
                  <div class="ha-card-body">
                    <h3><?= h($p['productName']) ?></h3>
                    <p>
                      <?php if ($p['sarvabhiReviewScore'] !== null): ?>★ <?= rtrim(rtrim((string)$p['sarvabhiReviewScore'],'0'),'.') ?>/10 &nbsp;·&nbsp; <?php endif; ?>
                      <?= $p['productTagLine'] ? h($p['productTagLine']) : 'View full research guide →' ?>
                    </p>
                  </div>
                  <div class="ha-card-arrow"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg></div>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="color:var(--c-ink-500);text-align:center;padding:60px 0;">No health goal articles yet. Add tags and products in the CMS.</p>
        <?php endif; ?>

        <!-- SEO editorial section -->
        <div class="pg-reveal" style="margin-top:52px;padding-top:40px;border-top:1px solid var(--surface-border);">
          <h2 style="font-family:var(--font-display);font-size:1.35rem;color:var(--c-green-700);margin:0 0 12px;">Why Goal-Based Supplement Research Matters</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 14px;">The supplement industry generates hundreds of billions of dollars globally, yet the majority of products on the market contain insufficient doses, unverified ingredients, or misleading claims. The problem isn't just poor regulation — it's that most consumers have no reliable, independent resource to turn to.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 14px;">Our goal-based article structure is designed to close that gap. By anchoring every article to a specific physiological outcome — rather than a product category or brand — we ensure the research we present maps directly to what you actually want to achieve.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0;">Every product recommendation linked from these articles has been independently evaluated, scored using our multi-criterion Sarvabhi Review Score, and verified against third-party lab analysis. We believe that better information leads to better decisions — and better health outcomes.</p>
        </div>
      </article>

      <aside class="pg-aside">
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M3 3h7l7 7-7 7-7-7V3z"/></svg>Health Goals</h4>
          <div class="pg-tags">
            <?php foreach ($tags as $t): ?>
              <a href="<?= SITE_URL ?>/tag/<?= h($t['slug']) ?>/" class="pg-tag"><?= h($t['productUsedFor']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="pg-widget pg-widget-cta pg-reveal">
          <h4>Find Your Supplement</h4>
          <p>Use our free Supplement Finder to match the right product to your specific health goal.</p>
          <a href="<?= SITE_URL ?>/#finder-heading" class="pg-cta-btn">Open Finder</a>
        </div>
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>Categories</h4>
          <div class="pg-tags">
            <?php foreach (get_all_niches() as $n): ?>
              <a href="<?= SITE_URL ?>/niche/<?= h($n['nicheSlug']) ?>/" class="pg-tag"><?= h($n['nicheName']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded',function(){
  var io=new IntersectionObserver(function(e){e.forEach(function(x){if(x.isIntersecting){x.target.classList.add('pg-in');io.unobserve(x.target);}});},{threshold:.07,rootMargin:'0px 0px -30px 0px'});
  document.querySelectorAll('.pg-reveal').forEach(function(el){io.observe(el);});
});
</script>
</body>
</html>

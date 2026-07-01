<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$pdo      = db();
$siteName = setting('site_name') ?: SITE_NAME;

$niches = $pdo->query(
    "SELECT n.*, COUNT(p.id) as productCount
     FROM niche_table n
     LEFT JOIN product_table p ON p.productNiche = n.id AND p.activeStatus = 1
     WHERE n.activeStatus = 1
     GROUP BY n.id ORDER BY productCount DESC, n.nicheName ASC"
)->fetchAll();

$totalProducts = $pdo->query('SELECT COUNT(*) FROM product_table WHERE activeStatus=1')->fetchColumn();

$metaTitle = 'Supplement Categories — Browse Every Health Niche | ' . $siteName;
$metaDesc  = 'Explore all ' . count($niches) . ' supplement categories reviewed on ' . $siteName . '. From weight management to cognitive wellness, immune support to joint health — every category is independently ranked with lab-tested, Sarvabhi Score-verified products.';
$metaKw    = 'supplement categories, supplement niches, health supplement types, best supplements by category';
$canonical = SITE_URL . '/categories';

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
  "url": <?= json_encode($canonical) ?>,
  "numberOfItems": <?= count($niches) ?>
}
</script>
<main>
  <section class="pg-hero">
    <svg class="pg-hero-veins" viewBox="0 0 1000 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <path d="M0,150 Q250,60 500,150 T1000,150" stroke="white" stroke-width="1.5" fill="none"/>
      <path d="M0,80 Q350,200 700,80 T1000,200" stroke="white" stroke-width="1" fill="none"/>
    </svg>
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb">
        <a href="<?= SITE_URL ?>/">Home</a>
        <svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
        <span>Categories</span>
      </nav>
      <div class="pg-hero-eyebrow">
        <svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>
        All Niches
      </div>
      <h1>Browse Every Supplement Category</h1>
      <p class="pg-hero-sub">Every major health niche, independently reviewed. Click any category to explore ranked, lab-tested supplement recommendations — each one scored using our rigorous Sarvabhi Review Score methodology.</p>
      <div class="pg-hero-stats">
        <div class="pg-hero-stat"><span class="num"><?= count($niches) ?></span><span class="lbl">Categories</span></div>
        <div class="pg-hero-stat"><span class="num"><?= $totalProducts ?>+</span><span class="lbl">Products Reviewed</span></div>
      </div>
    </div>
  </section>

  <div class="pg-container">
    <div class="pg-main">
      <article>
        <!-- Intro -->
        <div class="pg-reveal" style="margin-bottom:40px;padding:28px 32px;background:var(--c-paper-100);border-radius:16px;border:1.5px solid var(--surface-border);">
          <h2 style="font-family:var(--font-display);font-size:1.25rem;color:var(--c-green-700);margin:0 0 10px;">How We Define a Supplement Category</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 10px;">Each category on this platform corresponds to a distinct physiological system or health objective — not a marketing segment. Weight management, cognitive function, cardiovascular support, sleep quality, immune defence: these are categories defined by the clinical literature, not by the supplement industry.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0;">Within each category, products are ranked by Sarvabhi Review Score — a composite of ingredient quality, dose accuracy, third-party testing compliance, label transparency, and verified user outcomes. The top-ranked product in any category has genuinely outperformed its peers across all five dimensions.</p>
        </div>

        <!-- Category grid -->
        <?php if ($niches): ?>
        <div class="cat-grid">
          <?php foreach ($niches as $i => $n): ?>
          <a href="<?= SITE_URL ?>/niche/<?= h($n['nicheSlug']) ?>/"
             class="cat-card pg-reveal"
             style="--cat-color:<?= h($n['nicheColorTheme'] ?: '#b8862a') ?>;transition-delay:<?= min($i*35,280) ?>ms;">
            <div class="cat-card-img">
              <?php if ($n['nicheImage']): ?>
                <img src="<?= UPLOAD_URL.'/'.h($n['nicheImage']) ?>" alt="<?= h($n['nicheName']) ?>" loading="lazy">
              <?php else: ?>
                <div class="cat-noimg" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:var(--c-paper-100);">
                  <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="var(--c-green-200)" stroke-width="1.5"><path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg>
                </div>
              <?php endif; ?>
              <div class="cat-card-overlay"></div>
            </div>
            <div class="cat-card-body">
              <h3><?= h($n['nicheName']) ?></h3>
              <?php if ($n['nicheTagLine']): ?>
                <p><?= h($n['nicheTagLine']) ?></p>
              <?php endif; ?>
              <div class="cat-card-footer">
                <span class="cat-card-count"><?= (int)$n['productCount'] ?> products</span>
                <span class="cat-card-arrow">
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
                </span>
              </div>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
          <p style="color:var(--c-ink-500);text-align:center;padding:60px 0;">No categories yet. Add niches in the CMS to populate this page.</p>
        <?php endif; ?>

        <!-- Long-form SEO content -->
        <div class="pg-reveal" style="margin-top:56px;padding-top:40px;border-top:1px solid var(--surface-border);">
          <h2 style="font-family:var(--font-display);font-size:1.35rem;color:var(--c-green-700);margin:0 0 12px;">Choosing the Right Supplement Category for Your Goals</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0 0 14px;">One of the most common mistakes supplement consumers make is approaching the market product-first rather than goal-first. A protein powder is not inherently better or worse than a collagen supplement — the right answer depends entirely on what you are trying to achieve, your current dietary intake, your health status, and how a given product fits into your broader lifestyle.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0 0 14px;">Our category structure is designed to reverse that dynamic. By organising every supplement review around a specific health niche — and within that niche, around specific physiological goals — we make it easier to start with the outcome you want and work backwards to the product that is most likely to support it.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0 0 14px;">Each category page shows you not just the highest-scoring products, but also the health goals those products address, the ingredients that drive their efficacy, and the quality factors that distinguish the top performers from the rest of the field.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0;">If you are unsure which category applies to your situation, use our <a href="<?= SITE_URL ?>/#finder-heading" style="color:var(--c-green-600);font-weight:600;">Supplement Finder</a> tool on the homepage — it surfaces the highest-scoring products for any health goal in seconds.</p>
        </div>

        <!-- Why trust our category rankings -->
        <div class="pg-reveal" style="margin-top:36px;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;">
          <?php
          $pillars = [
            ['Lab Verified', 'Every listed product has a confirmed Certificate of Analysis from an accredited laboratory.'],
            ['Score-Ranked', 'Rankings reflect Sarvabhi Review Scores — a composite of five independent criteria.'],
            ['Updated Quarterly', 'Category rankings are reviewed every quarter as new data, research, and lab results become available.'],
            ['No Pay-to-Rank', 'No brand can purchase a higher position. Score determines rank, always.'],
          ];
          foreach ($pillars as $i => $pl): ?>
          <div style="background:var(--c-paper-0);border:1.5px solid var(--surface-border);border-radius:14px;padding:20px;box-shadow:var(--shadow-sm);">
            <div style="width:36px;height:36px;border-radius:9px;background:var(--c-green-50);border:1px solid var(--c-green-100);display:flex;align-items:center;justify-content:center;margin-bottom:12px;">
              <svg viewBox="0 0 20 20" fill="none" stroke="var(--c-green-600)" stroke-width="1.8" width="18" height="18"><path d="M9 12l2 2 4-4"/><path d="M19 10a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <strong style="display:block;font-size:13.5px;color:var(--c-ink-900);margin-bottom:5px;"><?= h($pl[0]) ?></strong>
            <p style="font-size:12.5px;color:var(--c-ink-500);margin:0;line-height:1.6;"><?= h($pl[1]) ?></p>
          </div>
          <?php endforeach; ?>
        </div>
      </article>

      <aside class="pg-aside">
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>All Categories</h4>
          <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:9px;">
            <?php foreach ($niches as $n): ?>
            <li>
              <a href="<?= SITE_URL ?>/niche/<?= h($n['nicheSlug']) ?>/"
                 style="display:flex;align-items:center;justify-content:space-between;gap:8px;text-decoration:none;color:var(--c-ink-900);font-size:13.5px;font-weight:600;padding:6px 0;border-bottom:1px solid var(--surface-border);">
                <?= h($n['nicheName']) ?>
                <span style="font-size:11px;background:var(--c-green-100);color:var(--c-green-700);padding:2px 8px;border-radius:999px;font-weight:700;"><?= (int)$n['productCount'] ?></span>
              </a>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="pg-widget pg-widget-cta pg-reveal">
          <h4>Not Sure Where to Start?</h4>
          <p>Use our Supplement Finder to match a category to your specific health goal.</p>
          <a href="<?= SITE_URL ?>/#finder-heading" class="pg-cta-btn">Open Finder</a>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
<script>document.addEventListener('DOMContentLoaded',function(){var io=new IntersectionObserver(function(e){e.forEach(function(x){if(x.isIntersecting){x.target.classList.add('pg-in');io.unobserve(x.target);}});},{threshold:.07});document.querySelectorAll('.pg-reveal').forEach(function(el){io.observe(el);});});</script>
</body>
</html>

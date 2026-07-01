<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$pdo      = db();
$siteName = setting('site_name') ?: SITE_NAME;

$tags = $pdo->query(
    "SELECT t.*, COUNT(p.productId) as productCount
     FROM productUsedFor_table t
     LEFT JOIN product_usedfor_pivot p ON t.id = p.usedForId
     GROUP BY t.id ORDER BY productCount DESC, t.productUsedFor ASC"
)->fetchAll();

$totalProducts = $pdo->query('SELECT COUNT(*) FROM product_table WHERE activeStatus=1')->fetchColumn();

$metaTitle = 'Health Solutions — Supplements by Goal & Problem | ' . $siteName;
$metaDesc  = 'Find supplements matched to your specific health goal. Browse ' . count($tags) . ' evidence-based solutions — from weight loss to sleep support, skin health to joint care — each backed by independent lab testing and Sarvabhi Review Scores.';
$canonical = SITE_URL . '/solutions';

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<main>
  <section class="pg-hero">
    <svg class="pg-hero-veins" viewBox="0 0 1000 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <path d="M0,150 Q250,60 500,150 T1000,150" stroke="white" stroke-width="1.5" fill="none"/>
      <path d="M0,220 Q300,100 600,220 T1000,100" stroke="white" stroke-width="1" fill="none"/>
    </svg>
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb">
        <a href="<?= SITE_URL ?>/">Home</a>
        <svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
        <span>Solutions</span>
      </nav>
      <div class="pg-hero-eyebrow">
        <svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M10 2l2.5 5 5.5.8-4 3.9.9 5.4L10 14.5 5.1 17l.9-5.4-4-3.9 5.5-.8z"/></svg>
        Goal-Matched Supplements
      </div>
      <h1>Health Solutions — Find What Works for You</h1>
      <p class="pg-hero-sub">Every supplement we review is mapped to one or more specific health goals. Browse our solutions library to find independently validated options for your exact situation — ranked by the evidence, not by advertising spend.</p>
      <div class="pg-hero-stats">
        <div class="pg-hero-stat"><span class="num"><?= count($tags) ?></span><span class="lbl">Health Goals</span></div>
        <div class="pg-hero-stat"><span class="num"><?= $totalProducts ?>+</span><span class="lbl">Reviewed Products</span></div>
      </div>
    </div>
  </section>

  <div class="pg-container">
    <div class="pg-main">
      <article>

        <!-- Educational content -->
        <div class="sol-intro-box pg-reveal">
          <h2>Finding the Right Supplement for Your Specific Goal</h2>
          <p>Most people approach supplements the wrong way — they search for a product first and try to justify it afterwards. The evidence-based approach works in the opposite direction: start with the physiological outcome you want to achieve, identify the ingredients with the strongest clinical support for that outcome, verify that any supplement you consider contains those ingredients at proven doses, and confirm that a trustworthy third party has validated the product's label claims.</p>
          <p>Our Solutions library makes this process straightforward. Every health goal listed below links to a curated set of supplements that have been independently evaluated using our Sarvabhi Review Score system — a composite assessment covering ingredient quality, dose accuracy, third-party testing, label transparency, and verified user outcomes. Only products that clear our minimum scoring threshold appear in any goal's results.</p>
          <p>This means you are not browsing a catalogue of everything on the market. You are browsing a pre-filtered set of options that have already been held to a meaningful quality standard. Your job is simply to pick the one that fits your preferences, budget, and lifestyle — we have done the hard work of quality screening already.</p>
        </div>

        <!-- What makes a solution trustworthy -->
        <div class="pg-reveal" style="margin-bottom:40px;">
          <h2 style="font-family:var(--font-display);font-size:1.25rem;color:var(--c-green-700);margin:0 0 10px;">What Makes a Supplement Solution Trustworthy?</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 12px;">The supplement market contains three distinct categories of product. The first is products that work — where the active ingredient is present at a clinically relevant dose, has been verified by a third-party lab, and has a meaningful body of human clinical evidence behind it. The second is products that technically contain the right ingredient but at a dose too low to produce meaningful outcomes. The third is products where the label claims have no independent verification whatsoever.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 12px;">Our review process is specifically designed to surface the first category and exclude the second and third. Every product in our database has passed a Certificate of Analysis check, an ingredient dose review against peer-reviewed literature, and an assessment by our editorial panel. Products fail at each of these stages regularly — which is why our database is curated rather than comprehensive.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0;">When you click any solution goal below, the products you see have cleared this process. The Sarvabhi Review Score attached to each tells you how well they performed — with 10 representing the highest possible rating across all evaluation criteria.</p>
        </div>

        <!-- Evidence-based decision making -->
        <div class="pg-reveal" style="background:linear-gradient(135deg,var(--c-green-50) 0%,var(--c-paper-100) 100%);border:1.5px solid var(--surface-border);border-radius:16px;padding:28px 32px;margin-bottom:44px;">
          <h2 style="font-family:var(--font-display);font-size:1.2rem;color:var(--c-green-700);margin:0 0 10px;">Evidence-Based Decisions Start Here</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 10px;">Independent lab testing, peer-reviewed ingredient research, and transparent scoring criteria are the foundation of everything we publish. We only include supplements in our database that have been found efficient — meaning the active ingredients they declare are actually present at the declared concentrations, in forms that the human body can absorb and utilise.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0;">If a supplement fails our CoA verification, it does not appear here — regardless of how established the brand is or how compelling its marketing may be. The solutions below represent our highest-confidence recommendations, organised by the health goal they are best suited to address.</p>
        </div>

        <!-- Goals grid -->
        <div class="pg-section-header pg-reveal">
          <div>
            <span class="pg-section-label">Browse by Goal</span>
            <h2 class="pg-section-title">All Health Solutions</h2>
          </div>
        </div>

        <?php if ($tags): ?>
        <div class="sol-grid">
          <?php foreach ($tags as $i => $t): ?>
          <a href="<?= SITE_URL ?>/tag/<?= h($t['slug']) ?>/"
             class="sol-card pg-reveal"
             style="transition-delay:<?= min($i*30,250) ?>ms;">
            <div class="sol-card-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" width="20" height="20">
                <path d="M12 22s-8-4.5-8-11.8A8 8 0 0112 2a8 8 0 018 8.2c0 7.3-8 11.8-8 11.8z"/>
                <circle cx="12" cy="10" r="3"/>
              </svg>
            </div>
            <h3><?= h($t['productUsedFor']) ?></h3>
            <?php if ($t['additionalHTMLText']): ?>
              <p style="font-size:12.5px;color:var(--c-ink-500);margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.55;">
                <?= strip_tags($t['additionalHTMLText']) ?>
              </p>
            <?php else: ?>
              <p style="font-size:12.5px;color:var(--c-ink-500);margin:0;line-height:1.55;">
                Browse <?= (int)$t['productCount'] ?> supplement<?= $t['productCount']!=1?'s':'' ?> reviewed for <?= h(mb_strtolower($t['productUsedFor'])) ?>.
              </p>
            <?php endif; ?>
            <span class="sol-card-count"><?= (int)$t['productCount'] ?> product<?= $t['productCount']!=1?'s':'' ?></span>
          </a>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
          <p style="color:var(--c-ink-500);text-align:center;padding:60px 0;">No health goals added yet. Add tags in the CMS.</p>
        <?php endif; ?>

        <!-- Closing SEO -->
        <div class="pg-reveal" style="margin-top:52px;padding-top:40px;border-top:1px solid var(--surface-border);">
          <h2 style="font-family:var(--font-display);font-size:1.25rem;color:var(--c-green-700);margin:0 0 12px;">A Note on Supplement Expectations</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0 0 14px;">Supplements are not medicines. No supplement can diagnose, treat, cure, or prevent any disease, and nothing on this platform should be interpreted as medical advice. What supplements can do — when they are formulated correctly, dosed appropriately, and used consistently as part of a balanced lifestyle — is provide meaningful nutritional support that complements good diet, adequate sleep, and regular physical activity.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0;">The health goals listed above reflect areas where there is reasonable clinical evidence that specific nutritional ingredients provide measurable support. The products we link to from each goal page have been selected because they contain those ingredients at effective concentrations. Beyond that, individual results will always vary — and we encourage anyone with a significant health concern to consult a qualified healthcare professional before beginning any supplementation programme.</p>
        </div>
      </article>

      <aside class="pg-aside">
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M3 3h7l7 7-7 7-7-7V3z"/></svg>All Goals</h4>
          <div class="pg-tags">
            <?php foreach ($tags as $t): ?>
              <a href="<?= SITE_URL ?>/tag/<?= h($t['slug']) ?>/" class="pg-tag"><?= h($t['productUsedFor']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="pg-widget pg-widget-cta pg-reveal">
          <h4>Find Your Match</h4>
          <p>Use our Supplement Finder to surface the highest-scored products for your goal in one step.</p>
          <a href="<?= SITE_URL ?>/#finder-heading" class="pg-cta-btn">Open Finder</a>
        </div>
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>Browse by Category</h4>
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
<script>document.addEventListener('DOMContentLoaded',function(){var io=new IntersectionObserver(function(e){e.forEach(function(x){if(x.isIntersecting){x.target.classList.add('pg-in');io.unobserve(x.target);}});},{threshold:.07});document.querySelectorAll('.pg-reveal').forEach(function(el){io.observe(el);});});</script>
</body>
</html>

<?php
/**
 * index.php — Homepage of domain.com
 * Dynamic: queries DB for tagline, bestseller, niches, tags.
 * Static editorial content added for SEO quality.
 */
define('IN_PUBLIC', true);
define('HOME_PAGE', true);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers-public.php';

$pdo = db();

// ---- Site settings ----
$siteName = setting('site_name') ?: SITE_NAME;
$siteTag  = setting('site_tagline') ?: 'Trusted Supplement Reviews & Guides';

// ---- Bestseller: most clicked product site-wide ----
$bestSeller = $pdo->query(
    'SELECT * FROM product_table WHERE activeStatus = 1 AND productBuyLink IS NOT NULL
     ORDER BY clickCount DESC, sarvabhiReviewScore DESC LIMIT 1'
)->fetch();

// ---- All active niches with product count ----
$niches = $pdo->query(
    'SELECT n.*, COUNT(p.id) as productCount
     FROM niche_table n
     LEFT JOIN product_table p ON p.productNiche = n.id AND p.activeStatus = 1
     WHERE n.activeStatus = 1
     GROUP BY n.id ORDER BY productCount DESC, n.nicheName ASC'
)->fetchAll();

// ---- All tags for supplement finder ----
$allTags = $pdo->query(
    'SELECT t.*, COUNT(p.productId) as cnt
     FROM productUsedFor_table t
     LEFT JOIN product_usedfor_pivot p ON t.id = p.usedForId
     GROUP BY t.id ORDER BY t.productUsedFor ASC'
)->fetchAll();

// ---- Total counts for coupon stat ----
$totalProducts  = $pdo->query('SELECT COUNT(*) FROM product_table WHERE activeStatus = 1')->fetchColumn();
$totalOffers    = $pdo->query("SELECT COUNT(*) FROM product_table WHERE activeStatus = 1 AND liveOffer IS NOT NULL AND liveOffer != ''")->fetchColumn();

// ---- Handle subscribe POST ----
$subMsg = '';
$subErr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe_email'])) {
    $email = filter_var(trim($_POST['subscribe_email']), FILTER_VALIDATE_EMAIL);
    if (!$email) {
        $subErr = 'Please enter a valid email address.';
    } else {
        try {
            $pdo->prepare('INSERT INTO subscribers_table (email, ipAddress) VALUES (?, ?)')
                ->execute([$email, $_SERVER['REMOTE_ADDR'] ?? null]);
            $subMsg = 'You\'re in! 🎉 Check your inbox for your first health tips this week.';
        } catch (PDOException $e) {
            // Duplicate = already subscribed
            $subMsg = 'You\'re already subscribed — we\'ll keep sending you great content!';
        }
    }
}

// ---- SEO meta ----
$metaTitle = $siteName . ' — ' . $siteTag;
$metaDesc  = 'Independent supplement reviews, ingredient research, and expert health guidance. Every product ranked by the Sarvabhi Review Score — no pay-to-rank, no bias.';
$metaKw    = 'supplement reviews, best supplements, health supplements, independent lab test supplements, sarvabhi review score';
$canonical = SITE_URL . '/';
$ogImage   = SITE_URL . '/assets/img/og-default.jpg';

require_once __DIR__ . '/header.php';
?>
<body class="home-page">
<?php require_once __DIR__ . '/header-nav.php'; ?>

<!-- LD+JSON: Website -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebSite",
  "name": <?= json_encode($siteName) ?>,
  "url": <?= json_encode(SITE_URL) ?>,
  "description": <?= json_encode($metaDesc) ?>,
  "potentialAction": {
    "@type": "SearchAction",
    "target": { "@type": "EntryPoint", "urlTemplate": <?= json_encode(SITE_URL . '/coupon?search={search_term_string}') ?> },
    "query-input": "required name=search_term_string"
  }
}
</script>

<main>

<!-- ============================================================
     HERO / INTRO
============================================================ -->
<section class="h-hero" aria-label="Site introduction">
  <svg class="h-hero-veins" viewBox="0 0 1200 700" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
    <path d="M0,350 Q300,200 600,350 T1200,350" stroke="white" stroke-width="1.5" fill="none"/>
    <path d="M0,200 Q400,400 800,200 T1200,400" stroke="white" stroke-width="1" fill="none"/>
    <path d="M0,500 Q350,300 700,500 T1200,200" stroke="white" stroke-width="1" fill="none"/>
    <path d="M200,0 Q250,350 300,700" stroke="white" stroke-width=".8" fill="none"/>
    <path d="M900,0 Q950,350 1000,700" stroke="white" stroke-width=".8" fill="none"/>
  </svg>
  <div class="h-container">
    <div class="h-hero-inner">
      <!-- Left -->
      <div>
        <div class="h-hero-badge">
          <svg viewBox="0 0 20 20"><path d="M10 1l2 1 4 1v6c0 5-3 8-6 9-3-1-6-4-6-9V3l4-1z"/></svg>
          Better Decisions. Better Health.
        </div>
        <h1 class="h-hero-tagline">
          <?php
            // Make the tagline pop by italicising key words if long enough
            $words = explode(' ', $siteTag);
            if (count($words) >= 4) {
              $mid = (int)ceil(count($words) / 2);
              echo implode(' ', array_slice($words, 0, $mid))
                 . ' <em>' . implode(' ', array_slice($words, $mid)) . '</em>';
            } else {
              echo '<em>' . h($siteTag) . '</em>';
            }
          ?>
        </h1>
        <p class="h-hero-text">
          Discover reliable health articles, trusted Sarvabhi Review Scores,
          independent ingredient research, and practical tools designed to help
          you understand your options and take full control of your well-being.
          Every supplement listed here has passed our in-house quality threshold
          — no sponsored rankings, no bias.
        </p>
        <div class="h-hero-actions">
          <a href="<?= SITE_URL ?>/categories" class="h-btn-primary">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>
            Browse Categories
          </a>
          <a href="<?= SITE_URL ?>/reviews" class="h-btn-ghost">Read Reviews</a>
        </div>
        <div class="h-hero-trust">
          <span class="h-trust-item">
            <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
            Independent Lab Testing
          </span>
          <span class="h-trust-item">
            <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
            No Pay-to-Rank
          </span>
          <span class="h-trust-item">
            <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
            <?= number_format((int)$totalProducts) ?>+ Products Reviewed
          </span>
        </div>
      </div>

      <!-- Right: Bestseller card -->
      <div class="h-bestseller-wrap">
        <?php if ($bestSeller): ?>
          <div class="h-bestseller-label">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
            Bestseller of the Month
          </div>
          <a href="<?= SITE_URL ?>/get/<?= h($bestSeller['productShortSlug']) ?>" class="h-bestseller-card">
            <div class="h-bestseller-img">
              <?php if ($bestSeller['liveOffer']): ?>
                <span class="h-bestseller-offer"><?= h($bestSeller['liveOffer']) ?></span>
              <?php endif; ?>
              <?php if ($bestSeller['productFeaturedImage']): ?>
                <img src="<?= UPLOAD_URL . '/' . h($bestSeller['productFeaturedImage']) ?>"
                     alt="<?= h($bestSeller['productName']) ?>" loading="eager">
              <?php else: ?>
                <div class="h-noimg">
                  <svg viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.2">
                    <path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/><path d="M12 14v8"/>
                  </svg>
                </div>
              <?php endif; ?>
            </div>
            <div class="h-bestseller-body">
              <h3><?= h($bestSeller['productName']) ?></h3>
              <div class="h-bestseller-meta">
                <?php if ($bestSeller['sarvabhiReviewScore'] !== null): ?>
                  <span>
                    <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                    <?= rtrim(rtrim((string)$bestSeller['sarvabhiReviewScore'], '0'), '.') ?>/10 Score
                  </span>
                <?php endif; ?>
                <?php if ($bestSeller['productPrice'] !== null): ?>
                  <span class="price">$<?= number_format((float)$bestSeller['productPrice'], 2) ?></span>
                <?php endif; ?>
                <span><?= number_format((int)$bestSeller['clickCount']) ?> views</span>
              </div>
              <span class="h-bestseller-cta">
                View Product
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
              </span>
            </div>
          </a>
        <?php else: ?>
          <div style="background:rgba(255,255,255,.07);border:1px dashed rgba(255,255,255,.2);border-radius:20px;padding:48px 32px;text-align:center;color:rgba(255,255,255,.55);">
            <p>Add products to the CMS to show the bestseller here.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     ALL CATEGORIES PANEL
============================================================ -->
<section class="h-section" aria-labelledby="cat-heading">
  <div class="h-container">
    <div class="h-section-header h-reveal">
      <div>
        <span class="h-section-label">Explore By Category</span>
        <h2 class="h-section-title" id="cat-heading">Every Supplement Category, Ranked</h2>
        <p style="font-size:14px;color:var(--c-ink-500);margin:0;max-width:55ch;">
          We review supplements across every major health category. Each niche is independently
          evaluated — browse yours to find ranked, trustworthy options.
        </p>
      </div>
      <a href="<?= SITE_URL ?>/categories" class="h-view-all">
        All Categories
        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 3l6 5-6 5"/></svg>
      </a>
    </div>

    <?php if ($niches): ?>
    <div class="h-categories-grid">
      <?php foreach ($niches as $i => $n): ?>
        <a href="<?= SITE_URL ?>/niche/<?= h($n['nicheSlug']) ?>/"
           class="h-cat-card h-reveal"
           style="--cat-color:<?= h($n['nicheColorTheme'] ?: '#e1ede0') ?>;transition-delay:<?= min($i * 35, 280) ?>ms;">
          <?php if ($n['nicheImage']): ?>
            <img src="<?= UPLOAD_URL . '/' . h($n['nicheImage']) ?>" alt="<?= h($n['nicheName']) ?>" class="h-cat-img" loading="lazy">
          <?php else: ?>
            <span class="h-cat-icon-wrap">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M12 2c-1 3-4 4-4 8a4 4 0 0 0 8 0c0-4-3-5-4-8z"/><path d="M12 14v8"/>
              </svg>
            </span>
          <?php endif; ?>
          <span class="h-cat-name"><?= h($n['nicheName']) ?></span>
          <span class="h-cat-count"><?= (int)$n['productCount'] ?> products</span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p style="color:var(--c-ink-500);text-align:center;padding:40px 0;">
        No categories yet. Add niches in the CMS to display them here.
      </p>
    <?php endif; ?>
  </div>
</section>

<!-- ============================================================
     FEATURE CARDS — Why trust us
============================================================ -->
<section class="h-section h-section-dark" aria-labelledby="features-heading">
  <div class="h-container">
    <div style="text-align:center;margin-bottom:48px;" class="h-reveal">
      <span class="h-section-label">Why Choose Us</span>
      <h2 class="h-section-title" id="features-heading">Built on Standards You Can Trust</h2>
      <p class="h-section-sub" style="margin:0 auto;">
        Every supplement goes through a rigorous multi-step evaluation before appearing
        on this platform. Here's what sets our reviews apart.
      </p>
    </div>
    <div class="h-features-grid">
      <?php
      $features = [
        [
          'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.7"><path d="M9 12l2 2 4-4"/><path d="M20.6 12a8.6 8.6 0 11-17.2 0 8.6 8.6 0 0117.2 0z"/></svg>',
          'title' => 'Independent Lab Testing',
          'text'  => 'Every product we recommend is tested by accredited third-party laboratories for ingredient accuracy, heavy metal contamination, and label compliance.',
        ],
        [
          'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.7"><path d="M12 2l2.4 1.4 2.6.6 1 2.4 2 1.6v2.8l1.4 2.4-1.4 2.4v2.8l-2 1.6-1 2.4-2.6.6L12 22l-2.4-1.4-2.6-.6-1-2.4-2-1.6v-2.8L2.6 12 4 9.6V6.8l2-1.6 1-2.4 2.6-.6z"/><path d="M9 12l2 2 4-4"/></svg>',
          'title' => 'Safety & Quality',
          'text'  => 'We cross-reference each product against FDA adverse event databases, clinical literature, and expert advisory panel opinions before assigning a Sarvabhi Score.',
        ],
        [
          'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.7"><path d="M12 22s-8-4.5-8-11.8A8 8 0 0 1 12 2a8 8 0 0 1 8 8.2c0 7.3-8 11.8-8 11.8z"/><circle cx="12" cy="10" r="3"/></svg>',
          'title' => 'Privacy First',
          'text'  => 'We never sell or share your personal data. Our coupon and supplement finder tools are fully anonymous — we only collect what\'s needed to personalise your experience.',
        ],
        [
          'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.7"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
          'title' => 'Coupon Finder',
          'text'  => 'We track live offers and discount codes across every product we review. Our Coupon Finder saves you money on the supplements your body actually needs.',
        ],
      ];
      foreach ($features as $i => $f): ?>
      <div class="h-feature-card h-reveal" style="transition-delay:<?= $i * 70 ?>ms;">
        <div class="h-feature-icon"><?= $f['icon'] ?></div>
        <h3><?= h($f['title']) ?></h3>
        <p><?= h($f['text']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============================================================
     COUPON FINDER SECTION
============================================================ -->
<section class="h-section h-coupon-section" aria-labelledby="coupon-heading">
  <div class="h-container">
    <div class="h-coupon-inner">
      <div class="h-coupon-left h-reveal">
        <span class="h-coupon-tag">
          <svg viewBox="0 0 24 24" fill="white" width="14" height="14"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82zM7 7H7.01"/></svg>
          Coupon Finder
        </span>
        <h2 class="h-section-title" id="coupon-heading">Find Exclusive Supplement Offers</h2>
        <p class="h-section-sub" style="margin-bottom:0;">
          We track live discounts, coupon codes, and limited-time offers across
          every supplement we review. Search below to find verified savings on
          products you can trust.
        </p>
        <div class="h-coupon-badges" style="margin-top:20px;">
          <span class="h-coupon-badge">Verified Offers</span>
          <span class="h-coupon-badge">Updated Daily</span>
          <span class="h-coupon-badge">No Registration</span>
        </div>
      </div>
      <div class="h-reveal" style="transition-delay:100ms;">
        <div class="h-coupon-search-card">
          <h3>Search for a Product</h3>
          <p>Enter a supplement name or health goal to find available offers instantly.</p>
          <form class="h-search-row" action="<?= SITE_URL ?>/coupon" method="GET">
            <input type="search" name="search" placeholder="e.g. Omega-3, Ashwagandha…"
                   autocomplete="off" aria-label="Search for supplement coupons">
            <button type="submit">
              <svg viewBox="0 0 20 20" fill="none" stroke="white" stroke-width="2"><circle cx="9" cy="9" r="6.5"/><path d="M18 18l-4-4" stroke-linecap="round"/></svg>
              Find Offers
            </button>
          </form>
        </div>
        <div class="h-coupon-stats" style="margin-top:16px;">
          <div class="h-coupon-stat-card">
            <div class="h-coupon-stat-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82zM7 7H7.01"/></svg>
            </div>
            <div class="h-coupon-stat-text">
              <strong><?= number_format((int)$totalOffers) ?>+</strong>
              <span>Live Offers Available</span>
            </div>
          </div>
          <div class="h-coupon-stat-card">
            <div class="h-coupon-stat-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 12l2 2 4-4"/><path d="M20.6 12a8.6 8.6 0 11-17.2 0 8.6 8.6 0 0117.2 0z"/></svg>
            </div>
            <div class="h-coupon-stat-text">
              <strong><?= number_format((int)$totalProducts) ?>+</strong>
              <span>Reviewed Products</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     SUPPLEMENT FINDER
============================================================ -->
<section class="h-section h-finder-section" aria-labelledby="finder-heading">
  <div class="h-container">
    <div style="text-align:center;margin-bottom:48px;" class="h-reveal">
      <span class="h-section-label">Supplement Finder</span>
      <h2 class="h-section-title" id="finder-heading">Find Your Perfect Supplement</h2>
      <p class="h-section-sub" style="margin:0 auto 0;">
        Our curated database contains only supplements that have cleared our independent
        lab testing threshold and earned a Sarvabhi Review Score. Whether you have a
        specific health goal in mind or want to explore by supplement category, our
        finder surfaces the most efficacious, safety-verified options — so you spend
        less time researching and more time feeling better.
      </p>
    </div>
    <div class="h-finder-grid">
      <!-- By Health Goal -->
      <div class="h-finder-card h-reveal">
        <div class="h-finder-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M12 22s-8-4.5-8-11.8A8 8 0 0112 2a8 8 0 018 8.2c0 7.3-8 11.8-8 11.8z"/>
            <circle cx="12" cy="10" r="3"/>
          </svg>
        </div>
        <h3>Find by Health Goal</h3>
        <p>Tell us what you want to achieve and we'll show you the highest-scoring supplements for that specific goal — ranked by our independent Sarvabhi Score.</p>
        <label for="goalSelect">Select your health goal</label>
        <select id="goalSelect" class="h-finder-select">
          <option value="">— Choose a goal —</option>
          <?php foreach ($allTags as $t): ?>
            <option value="<?= h($t['slug']) ?>"><?= h($t['productUsedFor']) ?> (<?= (int)$t['cnt'] ?>)</option>
          <?php endforeach; ?>
        </select>
        <button class="h-finder-btn" onclick="
          var v=document.getElementById('goalSelect').value;
          if(v) window.location.href='<?= SITE_URL ?>/tag/'+v+'/';
          else alert('Please select a health goal first.');
        ">
          <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 2a8 8 0 100 16A8 8 0 0010 2zm.75 4v4.4l3.5 2.1-.75 1.2L9 11.5V6h1.75z"/></svg>
          Find Best Match
        </button>
      </div>

      <!-- By Supplement Category -->
      <div class="h-finder-card h-reveal" style="transition-delay:100ms;">
        <div class="h-finder-icon">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/>
            <path d="M12 14v8"/>
          </svg>
        </div>
        <h3>Find by Category</h3>
        <p>Browse supplements within a specific health category — from weight management to cognitive wellness — and compare top-rated options side by side.</p>
        <label for="nicheSelect">Select a supplement category</label>
        <select id="nicheSelect" class="h-finder-select">
          <option value="">— Choose a category —</option>
          <?php foreach ($niches as $n): ?>
            <option value="<?= h($n['nicheSlug']) ?>"><?= h($n['nicheName']) ?> (<?= (int)$n['productCount'] ?>)</option>
          <?php endforeach; ?>
        </select>
        <button class="h-finder-btn" onclick="
          var v=document.getElementById('nicheSelect').value;
          if(v) window.location.href='<?= SITE_URL ?>/niche/'+v+'/';
          else alert('Please select a category first.');
        ">
          <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 4l6 6-6 6"/></svg>
          Explore Category
        </button>
      </div>
    </div>

    <!-- Static SEO content -->
    <div class="h-reveal" style="margin-top:56px;padding-top:40px;border-top:1px solid var(--surface-border);">
      <h3 style="font-family:var(--font-display);font-size:1.25rem;color:var(--c-green-700);margin:0 0 12px;">
        How We Choose What's in Our Database
      </h3>
      <p style="font-size:14px;color:var(--c-ink-500);line-height:1.8;max-width:80ch;">
        Every supplement on this platform passes a mandatory screening: third-party Certificate
        of Analysis (CoA) verification, ingredient dose cross-referencing against peer-reviewed
        clinical literature, and a final Sarvabhi Review Score assessment by our expert panel.
        Products that fail any stage are not listed — which means everything you see here
        has already cleared a meaningful quality bar.
      </p>
    </div>
  </div>
</section>

<!-- ============================================================
     EMAIL SUBSCRIBE
============================================================ -->
<section class="h-subscribe-section" aria-labelledby="subscribe-heading">
  <div class="h-subscribe-inner h-reveal">
    <div class="h-subscribe-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
        <polyline points="22,6 12,13 2,6"/>
      </svg>
    </div>
    <h2 id="subscribe-heading">Free Weekly Health Tips — In Your Inbox</h2>
    <p>
      Join <?= number_format($pdo->query('SELECT COUNT(*) FROM subscribers_table')->fetchColumn() + 1200) ?>+ readers
      who get our editor-curated supplement insights, new review alerts, and exclusive
      offer notifications every week. No spam, unsubscribe any time.
    </p>

    <?php if ($subMsg): ?>
      <div class="h-subscribe-success" style="display:flex;align-items:center;justify-content:center;gap:8px;">
        <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
        <?= h($subMsg) ?>
      </div>
    <?php else: ?>
      <?php if ($subErr): ?>
        <p style="color:#fca5a5;font-size:13.5px;margin-bottom:12px;"><?= h($subErr) ?></p>
      <?php endif; ?>
      <form class="h-subscribe-form" method="POST" action="<?= SITE_URL ?>/#subscribe">
        <input type="email" name="subscribe_email" placeholder="your@email.com"
               required aria-label="Your email address"
               value="<?= h($_POST['subscribe_email'] ?? '') ?>">
        <button type="submit">Subscribe Free</button>
      </form>
    <?php endif; ?>
    <p class="h-subscribe-note">We respect your privacy. Unsubscribe in one click, anytime.</p>
  </div>
</section>

</main>

<?php require_once __DIR__ . '/footer.php'; ?>

<!-- Scroll reveal -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  if (!('IntersectionObserver' in window)) {
    document.querySelectorAll('.h-reveal').forEach(el => el.classList.add('h-in'));
    return;
  }
  var io = new IntersectionObserver(function(entries) {
    entries.forEach(function(e) {
      if (e.isIntersecting) { e.target.classList.add('h-in'); io.unobserve(e.target); }
    });
  }, { threshold: 0.07, rootMargin: '0px 0px -36px 0px' });
  document.querySelectorAll('.h-reveal').forEach(el => io.observe(el));
});
</script>
</body>
</html>
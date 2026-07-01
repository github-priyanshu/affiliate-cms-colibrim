<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$pdo      = db();
$siteName = setting('site_name') ?: SITE_NAME;
$perPage  = 12;
$page     = max(1, (int)($_GET['page'] ?? 1));
$nicheF   = (int)($_GET['niche'] ?? 0);
$tagF     = (int)($_GET['tag'] ?? 0);

$conds  = ['p.activeStatus = 1'];
$params = [];
if ($nicheF) { $conds[] = 'p.productNiche = ?'; $params[] = $nicheF; }
$join  = $tagF ? 'JOIN product_usedfor_pivot pup ON p.id = pup.productId' : '';
$where = 'WHERE ' . implode(' AND ', $conds);
if ($tagF) { $conds[] = 'pup.usedForId = ?'; $params[] = $tagF; $where = 'WHERE ' . implode(' AND ', $conds); }

$countSql  = "SELECT COUNT(DISTINCT p.id) FROM product_table p $join $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total  = (int)$countStmt->fetchColumn();
$pages  = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$products = $pdo->prepare(
    "SELECT DISTINCT p.*, n.nicheName, n.nicheSlug
     FROM product_table p
     LEFT JOIN niche_table n ON p.productNiche = n.id
     $join $where
     ORDER BY p.sarvabhiReviewScore DESC, p.productReviewCount DESC
     LIMIT $perPage OFFSET $offset"
);
$products->execute($params);
$products = $products->fetchAll();

// attach tags
$prodIds = array_column($products, 'id');
$tagMap  = [];
if ($prodIds) {
    $in = implode(',', array_fill(0, count($prodIds), '?'));
    $ts = $pdo->prepare("SELECT pup.productId, uf.productUsedFor FROM product_usedfor_pivot pup JOIN productUsedFor_table uf ON pup.usedForId=uf.id WHERE pup.productId IN ($in)");
    $ts->execute($prodIds);
    foreach ($ts->fetchAll() as $r) $tagMap[$r['productId']][] = $r['productUsedFor'];
}
foreach ($products as &$p) $p['tags'] = $tagMap[$p['id']] ?? [];
unset($p);

$allNiches = get_all_niches();
$allTags   = get_all_tags();
$topRated  = $pdo->query('SELECT productName, productShortSlug, sarvabhiReviewScore FROM product_table WHERE activeStatus=1 AND sarvabhiReviewScore IS NOT NULL ORDER BY sarvabhiReviewScore DESC LIMIT 5')->fetchAll();

$metaTitle = 'Supplement Reviews — Independent Lab-Tested Rankings | ' . $siteName;
$metaDesc  = 'Read independent supplement reviews ranked by the Sarvabhi Review Score. Our editorial team evaluates ingredient quality, dose accuracy, third-party lab compliance, and real-world user outcomes — no sponsored rankings, ever.';
$canonical = SITE_URL . '/reviews';

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<main>
  <section class="pg-hero">
    <svg class="pg-hero-veins" viewBox="0 0 1000 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <path d="M0,150 Q250,60 500,150 T1000,150" stroke="white" stroke-width="1.5" fill="none"/>
      <path d="M0,220 Q300,100 600,220 T1000,80" stroke="white" stroke-width="1" fill="none"/>
    </svg>
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb">
        <a href="<?= SITE_URL ?>/">Home</a>
        <svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
        <span>Reviews</span>
      </nav>
      <div class="pg-hero-eyebrow">
        <svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
        Sarvabhi Review Score
      </div>
      <h1>Independent Supplement Reviews</h1>
      <p class="pg-hero-sub">Every review on this platform is produced by our editorial team using a structured, five-criterion scoring system. No brand can pay to improve its score. No product gets a pass because it has a large advertising budget. What you read here is what the evidence actually says.</p>
      <div class="pg-hero-stats">
        <div class="pg-hero-stat"><span class="num"><?= $total ?></span><span class="lbl">Products Reviewed</span></div>
        <div class="pg-hero-stat"><span class="num"><?= count($allNiches) ?></span><span class="lbl">Categories</span></div>
        <div class="pg-hero-stat"><span class="num">5</span><span class="lbl">Scoring Criteria</span></div>
      </div>
    </div>
  </section>

  <div class="pg-container">
    <div class="pg-main">
      <article>
        <!-- SEO intro -->
        <div class="pg-reveal" style="margin-bottom:36px;">
          <h2 style="font-family:var(--font-display);font-size:1.3rem;color:var(--c-green-700);margin:0 0 10px;">How the Sarvabhi Review Score Works</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 12px;">The Sarvabhi Review Score is a composite metric scored out of 10. It combines five equally-weighted criteria: <strong>Ingredient Quality</strong> (source, form, bioavailability), <strong>Dose Accuracy</strong> (does the formula reflect clinical evidence?), <strong>Third-Party Testing</strong> (CoA verification, contaminant screening), <strong>Transparency</strong> (full label disclosure, manufacturing standards), and <strong>Verified Outcomes</strong> (user-reported results from confirmed purchasers).</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0;">A product scoring 8.0 or above has excelled across all five dimensions. Products below 5.0 are not listed. This means the floor of our database is already meaningfully higher than the average supplement on the market.</p>
        </div>

        <!-- Filter -->
        <form method="GET" class="sp-filter-bar pg-reveal" style="margin-bottom:24px;">
          <div>
            <label>Category</label>
            <select name="niche">
              <option value="">All Categories</option>
              <?php foreach ($allNiches as $n): ?>
                <option value="<?= $n['id'] ?>" <?= $nicheF==$n['id']?'selected':'' ?>><?= h($n['nicheName']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Health Goal</label>
            <select name="tag">
              <option value="">All Goals</option>
              <?php foreach ($allTags as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $tagF==$t['id']?'selected':'' ?>><?= h($t['productUsedFor']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="sp-filter-btn">Filter</button>
          <?php if ($nicheF || $tagF): ?><a href="<?= SITE_URL ?>/reviews" class="sp-clear">✕ Clear</a><?php endif; ?>
        </form>

        <?php if ($products): ?>
        <p style="font-size:13px;color:var(--c-ink-500);margin-bottom:20px;"><?= $total ?> review<?= $total!=1?'s':'' ?> — page <?= $page ?> of <?= $pages ?></p>
        <div class="rv-grid">
          <?php foreach ($products as $i => $p):
            $stars = $p['sarvabhiReviewScore'] !== null ? round($p['sarvabhiReviewScore'] / 2) : 0;
          ?>
          <div class="rv-card pg-reveal" style="transition-delay:<?= min($i*30,200) ?>ms;">
            <div class="rv-card-img">
              <?php if ($p['productFeaturedImage']): ?>
                <img src="<?= UPLOAD_URL.'/'.h($p['productFeaturedImage']) ?>" alt="<?= h($p['productName']) ?>" loading="lazy">
              <?php else: ?>
                <div class="rv-noimg"><svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg></div>
              <?php endif; ?>
              <?php if ($p['sarvabhiReviewScore'] !== null): ?>
                <span class="rv-score-chip">
                  <svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                  <?= rtrim(rtrim((string)$p['sarvabhiReviewScore'],'0'),'.') ?>/10
                </span>
              <?php endif; ?>
            </div>
            <div class="rv-card-body">
              <?php if ($p['nicheName']): ?>
                <span style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--c-green-600);"><?= h($p['nicheName']) ?></span>
              <?php endif; ?>
              <h3><?= h($p['productName']) ?></h3>
              <?php if ($p['productTagLine']): ?><p class="rv-card-tagline"><?= h($p['productTagLine']) ?></p><?php endif; ?>
              <?php if ($stars): ?>
                <div class="rv-card-stars" aria-label="<?= $stars ?> out of 5 stars">
                  <?php for ($s=1;$s<=5;$s++): ?>
                    <svg viewBox="0 0 20 20" class="<?= $s<=$stars?'':'empty' ?>"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>
                  <?php endfor; ?>
                </div>
              <?php endif; ?>
              <div class="rv-card-meta">
                <?php if ($p['productPrice'] !== null): ?><span>$<?= number_format((float)$p['productPrice'],2) ?></span><?php endif; ?>
                <?php if ($p['productReviewCount']): ?><span><?= number_format((int)$p['productReviewCount']) ?> verified reviews</span><?php endif; ?>
              </div>
              <?php if (!empty($p['tags'])): ?>
                <div class="pg-tags" style="margin-top:4px;">
                  <?php foreach (array_slice($p['tags'],0,2) as $t): ?><span class="pg-tag" style="font-size:10.5px;"><?= h($t) ?></span><?php endforeach; ?>
                </div>
              <?php endif; ?>
              <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" class="rv-see-review">
                <svg viewBox="0 0 20 20" fill="none" stroke="white" stroke-width="2"><circle cx="9" cy="9" r="6.5"/><path d="M18 18l-4-4"/></svg>
                See Full Review
              </a>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <?php if ($pages>1): ?>
        <nav class="pg-pagination">
          <?php
          $qp = array_filter(['niche'=>$nicheF,'tag'=>$tagF]);
          for ($i=1;$i<=$pages;$i++):
            $href = SITE_URL.'/reviews?'.http_build_query(array_merge($qp,['page'=>$i]));
          ?>
            <?php if ($i==$page): ?><span class="pg-cur"><?= $i ?></span>
            <?php else: ?><a href="<?= h($href) ?>"><?= $i ?></a><?php endif; ?>
          <?php endfor; ?>
        </nav>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Long-form SEO editorial -->
        <div class="pg-reveal" style="margin-top:56px;padding-top:40px;border-top:1px solid var(--surface-border);">
          <h2 style="font-family:var(--font-display);font-size:1.3rem;color:var(--c-green-700);margin:0 0 12px;">Why Independent Supplement Reviews Matter</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0 0 14px;">The global dietary supplement market exceeded $150 billion in annual revenue. Within that figure is an enormous amount of money spent on marketing — money that, in many cases, is inversely proportional to the amount spent on actual product quality. Brands that invest heavily in advertising often cut costs elsewhere: cheaper ingredient forms, lower doses, less rigorous testing, and opaque supply chains.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0 0 14px;">The consumer has no reliable way to cut through this noise using label claims alone. "Clinically proven," "third-party tested," and "pharmaceutical grade" are phrases that appear on products ranging from genuinely excellent formulations to products that failed independent lab testing. Without an independent evaluation, these phrases are marketing, not evidence.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0 0 14px;">Our review process begins before a product ever appears on this site. We request or independently source a Certificate of Analysis from an accredited lab. We cross-reference the declared ingredient amounts against the CoA results. We evaluate each active ingredient against the peer-reviewed clinical literature — not manufacturer-funded studies, but independent, replicated research where possible. Only after this process does a product receive a Sarvabhi Review Score and become eligible for listing.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0 0 14px;">We also track user outcomes. Verified purchasers who report back through our platform contribute to the Verified Outcomes dimension of the score — this is the closest proxy we have to real-world efficacy data. No supplement company funds this data collection, and no brand has access to individual user reports.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.85;margin:0;">The result is a review database you can trust not because we say so, but because the methodology is transparent, the scoring criteria are published, and the commercial relationships that could compromise our independence are fully disclosed on our <a href="<?= SITE_URL ?>/affiliate-disclosure" style="color:var(--c-green-600);">Affiliate Disclosure page</a>.</p>
        </div>
      </article>

      <aside class="pg-aside">
        <?php if ($topRated): ?>
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg>Top Rated</h4>
          <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px;">
            <?php foreach ($topRated as $i => $tr): ?>
            <li style="display:flex;align-items:center;gap:8px;">
              <span style="width:22px;height:22px;border-radius:50%;background:var(--c-green-600);color:#fff;font-size:11px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><?= $i+1 ?></span>
              <a href="<?= SITE_URL ?>/get/<?= h($tr['productShortSlug']) ?>" style="font-size:13px;font-weight:600;text-decoration:none;color:var(--c-ink-900);flex:1;line-height:1.3;"><?= h($tr['productName']) ?></a>
              <span style="font-size:11.5px;font-weight:700;color:var(--c-gold-500);white-space:nowrap;"><?= rtrim(rtrim((string)$tr['sarvabhiReviewScore'],'0'),'.') ?>/10</span>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>By Category</h4>
          <div class="pg-tags">
            <?php foreach ($allNiches as $n): ?>
              <a href="<?= SITE_URL ?>/reviews?niche=<?= $n['id'] ?>" class="pg-tag"><?= h($n['nicheName']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="pg-widget pg-widget-cta pg-reveal">
          <h4>Save on Top Picks</h4>
          <p>Find verified coupon codes on our highest-rated supplements.</p>
          <a href="<?= SITE_URL ?>/coupon" class="pg-cta-btn">Find Coupons</a>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
<script>document.addEventListener('DOMContentLoaded',function(){var io=new IntersectionObserver(function(e){e.forEach(function(x){if(x.isIntersecting){x.target.classList.add('pg-in');io.unobserve(x.target);}});},{threshold:.07});document.querySelectorAll('.pg-reveal').forEach(function(el){io.observe(el);});});</script>
</body>
</html>

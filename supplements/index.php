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
$search   = trim($_GET['q'] ?? '');
$nicheF   = (int)($_GET['niche'] ?? 0);
$tagF     = (int)($_GET['tag'] ?? 0);

// Build WHERE
$conds = ['p.activeStatus = 1'];
$params = [];
if ($search)  { $conds[] = '(p.productName LIKE ? OR p.productTagLine LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($nicheF)  { $conds[] = 'p.productNiche = ?'; $params[] = $nicheF; }
if ($tagF)    { $conds[] = 'pup.usedForId = ?'; }
$join  = $tagF ? 'JOIN product_usedfor_pivot pup ON p.id = pup.productId' : 'LEFT JOIN product_usedfor_pivot pup ON p.id = pup.productId';
$where = 'WHERE ' . implode(' AND ', $conds);
if ($tagF) $params[] = $tagF;

$countSql = "SELECT COUNT(DISTINCT p.id) FROM product_table p $join $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = (int)ceil($total / $perPage);
$offset = ($page - 1) * $perPage;

$sql = "SELECT DISTINCT p.*, n.nicheName, n.nicheSlug
        FROM product_table p
        LEFT JOIN niche_table n ON p.productNiche = n.id
        $join $where
        ORDER BY p.sarvabhiReviewScore DESC, p.clickCount DESC
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Attach tags
$prodIds = array_column($products, 'id');
$tagMap = [];
if ($prodIds) {
    $in = implode(',', array_fill(0, count($prodIds), '?'));
    $ts = $pdo->prepare("SELECT pup.productId, uf.productUsedFor, uf.slug FROM product_usedfor_pivot pup JOIN productUsedFor_table uf ON pup.usedForId=uf.id WHERE pup.productId IN ($in)");
    $ts->execute($prodIds);
    foreach ($ts->fetchAll() as $r) $tagMap[$r['productId']][] = $r;
}
foreach ($products as &$p) $p['tags'] = $tagMap[$p['id']] ?? [];
unset($p);

$allNiches = get_all_niches();
$allTags   = get_all_tags();

$metaTitle = ($search ? "\"$search\" Supplements — " : '') . 'All Reviewed Supplements | ' . $siteName;
$metaDesc  = 'Browse ' . $total . '+ independently reviewed supplements. Filter by health category or goal. Every product ranked by the Sarvabhi Review Score — lab-tested, unbiased, no pay-to-rank.';
$canonical = SITE_URL . '/supplements' . ($page > 1 ? '?page=' . $page : '');

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<main>
  <section class="pg-hero">
    <svg class="pg-hero-veins" viewBox="0 0 1000 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <path d="M0,150 Q250,60 500,150 T1000,150" stroke="white" stroke-width="1.5" fill="none"/>
    </svg>
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>Supplements</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg>Full Database</div>
      <h1>Every Supplement, Independently Reviewed</h1>
      <p class="pg-hero-sub">Our complete database of lab-tested, Sarvabhi Score-ranked supplements. Use the filters below to narrow by category, health goal, or keyword. No sponsored placements — rank order reflects quality, not advertising spend.</p>
      <div class="pg-hero-stats">
        <div class="pg-hero-stat"><span class="num"><?= $total ?></span><span class="lbl">Supplements<?= ($search || $nicheF || $tagF) ? ' Found' : ' Reviewed' ?></span></div>
        <div class="pg-hero-stat"><span class="num"><?= count($allNiches) ?></span><span class="lbl">Categories</span></div>
        <div class="pg-hero-stat"><span class="num"><?= count($allTags) ?></span><span class="lbl">Health Goals</span></div>
      </div>
    </div>
  </section>

  <div class="pg-container">
    <div class="pg-main">
      <article>
        <!-- Filter bar -->
        <form method="GET" action="<?= SITE_URL ?>/supplements" class="sp-filter-bar pg-reveal">
          <div>
            <label for="sp-q">Search</label>
            <input type="search" id="sp-q" name="q" value="<?= h($search) ?>" placeholder="Product name or keyword…">
          </div>
          <div>
            <label for="sp-niche">Category</label>
            <select id="sp-niche" name="niche">
              <option value="">All Categories</option>
              <?php foreach ($allNiches as $n): ?>
                <option value="<?= $n['id'] ?>" <?= $nicheF == $n['id'] ? 'selected' : '' ?>><?= h($n['nicheName']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="sp-tag">Health Goal</label>
            <select id="sp-tag" name="tag">
              <option value="">All Goals</option>
              <?php foreach ($allTags as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $tagF == $t['id'] ? 'selected' : '' ?>><?= h($t['productUsedFor']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="sp-filter-btn">Filter</button>
          <?php if ($search || $nicheF || $tagF): ?>
            <a href="<?= SITE_URL ?>/supplements" class="sp-clear">✕ Clear</a>
          <?php endif; ?>
        </form>

        <?php if ($products): ?>
        <p style="font-size:13px;color:var(--c-ink-500);margin-bottom:20px;"><?= $total ?> product<?= $total != 1 ? 's' : '' ?> — page <?= $page ?> of <?= $pages ?></p>
        <div class="sp-grid">
          <?php foreach ($products as $i => $p): ?>
          <div class="sp-card pg-reveal" style="transition-delay:<?= min($i * 30, 200) ?>ms;">
            <div class="sp-card-img">
              <?php if ($p['productFeaturedImage']): ?>
                <img src="<?= UPLOAD_URL . '/' . h($p['productFeaturedImage']) ?>" alt="<?= h($p['productName']) ?>" loading="lazy">
              <?php else: ?>
                <div class="sp-noimg"><svg viewBox="0 0 24 24" width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg></div>
              <?php endif; ?>
              <?php if ($p['sarvabhiReviewScore'] !== null): ?>
                <span class="sp-score-badge"><svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg><?= rtrim(rtrim((string)$p['sarvabhiReviewScore'],'0'),'.') ?>/10</span>
              <?php endif; ?>
              <?php if ($p['liveOffer']): ?><span class="sp-offer-ribbon"><?= h($p['liveOffer']) ?></span><?php endif; ?>
            </div>
            <div class="sp-card-body">
              <?php if ($p['nicheName']): ?><span class="sp-card-niche"><?= h($p['nicheName']) ?></span><?php endif; ?>
              <h3><?= h($p['productName']) ?></h3>
              <?php if ($p['productTagLine']): ?><p class="sp-card-tagline"><?= h($p['productTagLine']) ?></p><?php endif; ?>
              <div class="sp-card-meta">
                <?php if ($p['productPrice'] !== null): ?><span class="price">$<?= number_format((float)$p['productPrice'], 2) ?></span><?php endif; ?>
                <?php if ($p['productRating'] !== null): ?>
                  <span class="rating"><svg viewBox="0 0 20 20"><path d="M10 1l2.6 5.8L19 7.6l-4.5 4.2L15.8 18 10 14.7 4.2 18l1.3-6.2L1 7.6l6.4-.8z"/></svg><?= rtrim(rtrim((string)$p['productRating'],'0'),'.') ?>/5</span>
                <?php endif; ?>
                <?php if ($p['productReviewCount']): ?><span><?= number_format((int)$p['productReviewCount']) ?> reviews</span><?php endif; ?>
              </div>
              <?php if (!empty($p['tags'])): ?>
              <div class="sp-card-tags">
                <?php foreach (array_slice($p['tags'], 0, 2) as $t): ?>
                  <span class="pg-tag" style="font-size:10.5px;"><?= h($t['productUsedFor']) ?></span>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
              <div class="sp-card-btns">
                <?php $detailLink = !empty($p['productEducationalPageLink']) ? $p['productEducationalPageLink'] : SITE_URL . '/get/' . h($p['productShortSlug']); ?>
                <a href="<?= h($detailLink) ?>" class="sp-btn-detail" <?= !empty($p['productEducationalPageLink']) ? 'target="_blank" rel="noopener"' : '' ?>>
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" width="12" height="12"><circle cx="10" cy="10" r="7.5"/><path d="M10 13.5v.01M10 6.5a2 2 0 011.8 2.9c-.3.6-1 .9-1.4 1.4-.3.4-.4.7-.4 1.2"/></svg>
                  View Detail
                </a>
                <?php if (!empty($p['productBuyLink'])): ?>
                <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" class="sp-btn-official" target="_blank" rel="noopener sponsored">
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" width="12" height="12"><path d="M13 3H5a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-8l-4-4z"/><path d="M13 3v4h4"/></svg>
                  Official Site
                </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <nav class="pg-pagination" aria-label="Supplement pages">
          <?php
          $qp = array_filter(['q'=>$search,'niche'=>$nicheF,'tag'=>$tagF]);
          for ($i = 1; $i <= $pages; $i++):
            $href = SITE_URL . '/supplements?' . http_build_query(array_merge($qp, ['page'=>$i]));
          ?>
            <?php if ($i == $page): ?>
              <span class="pg-cur"><?= $i ?></span>
            <?php else: ?>
              <a href="<?= h($href) ?>"><?= $i ?></a>
            <?php endif; ?>
          <?php endfor; ?>
        </nav>
        <?php endif; ?>

        <?php else: ?>
          <div style="text-align:center;padding:72px 0;color:var(--c-ink-500);">
            <p style="font-size:1.1rem;font-weight:600;">No supplements found.</p>
            <a href="<?= SITE_URL ?>/supplements" style="margin-top:16px;display:inline-block;color:var(--c-green-600);font-weight:700;">Clear filters</a>
          </div>
        <?php endif; ?>

        <!-- SEO content -->
        <div class="pg-reveal" style="margin-top:56px;padding-top:40px;border-top:1px solid var(--surface-border);">
          <h2 style="font-family:var(--font-display);font-size:1.3rem;color:var(--c-green-700);margin:0 0 12px;">Our Review Standard</h2>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 14px;">Every supplement in this database has been evaluated using the Sarvabhi Review Score — a composite metric covering five dimensions: ingredient quality (sourcing, form, bioavailability), dose accuracy (does the label match the evidence?), third-party testing compliance, value for money, and aggregated user outcome data from verified purchasers.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0 0 14px;">Products that fail to meet our minimum threshold on any dimension are not listed. This means the database you're browsing contains only supplements that have demonstrably cleared a meaningful quality bar — not simply the most-advertised products on the market.</p>
          <p style="font-size:14.5px;color:var(--c-ink-700);line-height:1.8;margin:0;">We update scores quarterly as new third-party lab data, clinical research, and user reports become available. Our affiliate disclosure page details how we handle commercial relationships — we never accept payment to alter a product's score or ranking position.</p>
        </div>
      </article>

      <aside class="pg-aside">
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>Categories</h4>
          <div class="pg-tags">
            <?php foreach ($allNiches as $n): ?>
              <a href="<?= SITE_URL ?>/supplements?niche=<?= $n['id'] ?>" class="pg-tag" style="<?= $nicheF == $n['id'] ? 'background:var(--c-green-500);color:#fff;border-color:var(--c-green-500);' : '' ?>"><?= h($n['nicheName']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M3 3h7l7 7-7 7-7-7V3z"/></svg>Health Goals</h4>
          <div class="pg-tags">
            <?php foreach ($allTags as $t): ?>
              <a href="<?= SITE_URL ?>/supplements?tag=<?= $t['id'] ?>" class="pg-tag" style="<?= $tagF == $t['id'] ? 'background:var(--c-green-500);color:#fff;border-color:var(--c-green-500);' : '' ?>"><?= h($t['productUsedFor']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="pg-widget pg-widget-cta pg-reveal">
          <h4>Exclusive Offers</h4>
          <p>Find verified discount codes on every supplement we review.</p>
          <a href="<?= SITE_URL ?>/coupon" class="pg-cta-btn">Browse Coupons</a>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
<script>document.addEventListener('DOMContentLoaded',function(){var io=new IntersectionObserver(function(e){e.forEach(function(x){if(x.isIntersecting){x.target.classList.add('pg-in');io.unobserve(x.target);}});},{threshold:.07,rootMargin:'0px 0px -30px 0px'});document.querySelectorAll('.pg-reveal').forEach(function(el){io.observe(el);});});</script>
</body>
</html>

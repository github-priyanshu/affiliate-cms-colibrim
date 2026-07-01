<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$pdo      = db();
$siteName = setting('site_name') ?: SITE_NAME;
$q        = trim($_GET['q'] ?? '');

$products = [];
$niches   = [];
$tags     = [];
$total    = 0;

if ($q !== '') {
    $like = '%' . $q . '%';

    // Products
    $stmt = $pdo->prepare(
        "SELECT p.*, n.nicheName, n.nicheSlug
         FROM product_table p
         LEFT JOIN niche_table n ON p.productNiche = n.id
         WHERE p.activeStatus = 1
           AND (p.productName LIKE ? OR p.productTagLine LIKE ?
                OR p.productDescription LIKE ? OR p.productShortSlug LIKE ?)
         ORDER BY p.sarvabhiReviewScore DESC, p.clickCount DESC
         LIMIT 20"
    );
    $stmt->execute([$like, $like, $like, $like]);
    $products = $stmt->fetchAll();

    // Niches
    $stmt = $pdo->prepare(
        "SELECT n.*, COUNT(p.id) as productCount
         FROM niche_table n
         LEFT JOIN product_table p ON p.productNiche = n.id AND p.activeStatus = 1
         WHERE n.activeStatus = 1
           AND (n.nicheName LIKE ? OR n.nicheTagLine LIKE ? OR n.nicheDetail LIKE ?)
         GROUP BY n.id ORDER BY productCount DESC LIMIT 6"
    );
    $stmt->execute([$like, $like, $like]);
    $niches = $stmt->fetchAll();

    // Tags / Goals
    $stmt = $pdo->prepare(
        "SELECT t.*, COUNT(p.usedForId) as productCount
         FROM productUsedFor_table t
         LEFT JOIN product_usedfor_pivot p ON t.id = p.usedForId
         WHERE t.productUsedFor LIKE ?
         GROUP BY t.id ORDER BY productCount DESC LIMIT 6"
    );
    $stmt->execute([$like]);
    $tags = $stmt->fetchAll();

    $total = count($products) + count($niches) + count($tags);
}

$metaTitle = $q ? 'Search results for "' . h($q) . '" | ' . $siteName : 'Search Supplements, Categories & Goals | ' . $siteName;
$metaDesc  = $q ? 'Showing ' . $total . ' results for "' . $q . '" across supplements, categories, and health goals on ' . $siteName . '.' : 'Search our full database of independently reviewed supplements, health categories, and goal-based solutions.';
$canonical = SITE_URL . '/search' . ($q ? '?q=' . urlencode($q) : '');

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<main>
  <!-- Hero / Search bar -->
  <section class="pg-hero">
    <svg class="pg-hero-veins" viewBox="0 0 1000 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <path d="M0,150 Q250,60 500,150 T1000,150" stroke="white" stroke-width="1.5" fill="none"/>
      <path d="M0,220 Q300,100 600,220 T1000,80" stroke="white" stroke-width="1" fill="none"/>
    </svg>
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb">
        <a href="<?= SITE_URL ?>/">Home</a>
        <svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg>
        <span>Search</span>
      </nav>
      <div class="pg-hero-eyebrow">
        <svg viewBox="0 0 20 20" fill="none" stroke="white" stroke-width="2" width="13" height="13">
          <circle cx="9" cy="9" r="6.5"/><path d="M18 18l-4-4" stroke-linecap="round"/>
        </svg>
        Search
      </div>
      <h1><?= $q ? 'Results for "<em style="font-style:normal;background:linear-gradient(90deg,#f0c040,#edd9a0);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">' . h($q) . '</em>"' : 'Search Everything' ?></h1>

      <!-- Search form -->
      <form action="<?= SITE_URL ?>/search" method="GET" style="display:flex;gap:8px;max-width:560px;margin-top:24px;">
        <input type="search" name="q" value="<?= h($q) ?>"
               placeholder="Search products, categories, health goals…"
               autofocus autocomplete="off"
               style="flex:1;padding:13px 20px;border:none;border-radius:999px;font-size:15px;font-family:var(--font-body);outline:none;color:var(--c-ink-900);">
        <button type="submit"
                style="background:#fff;color:var(--c-green-700);border:none;border-radius:999px;padding:13px 26px;font-size:14.5px;font-weight:800;cursor:pointer;transition:background .15s;white-space:nowrap;">
          Search
        </button>
      </form>

      <?php if ($q): ?>
        <p style="margin-top:16px;font-size:14px;color:rgba(255,255,255,.7);">
          <?= $total ?> result<?= $total !== 1 ? 's' : '' ?> found
          <?php if ($total): ?> — across products, categories, and health goals<?php endif; ?>
        </p>
      <?php endif; ?>
    </div>
  </section>

  <div class="pg-container" style="padding:48px 24px 80px;">

    <?php if ($q === ''): ?>
    <!-- Empty state: show popular tags and niches -->
    <div style="text-align:center;padding:20px 0 48px;">
      <p style="font-size:15px;color:var(--c-ink-500);margin-bottom:32px;">Enter a keyword above to search our full database of reviewed supplements, categories, and health goals.</p>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:40px;">
      <div>
        <h2 style="font-family:var(--font-display);font-size:1.2rem;color:var(--c-green-700);margin:0 0 16px;">Popular Categories</h2>
        <div class="pg-tags">
          <?php foreach (get_all_niches() as $n): ?>
            <a href="<?= SITE_URL ?>/niche/<?= h($n['nicheSlug']) ?>/" class="pg-tag"><?= h($n['nicheName']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div>
        <h2 style="font-family:var(--font-display);font-size:1.2rem;color:var(--c-green-700);margin:0 0 16px;">Popular Health Goals</h2>
        <div class="pg-tags">
          <?php foreach (get_all_tags() as $t): ?>
            <a href="<?= SITE_URL ?>/tag/<?= h($t['slug']) ?>/" class="pg-tag"><?= h($t['productUsedFor']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <?php elseif ($total === 0): ?>
    <!-- No results -->
    <div style="text-align:center;padding:60px 0;">
      <div style="width:72px;height:72px;border-radius:50%;background:var(--c-paper-100);border:1.5px solid var(--surface-border);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="var(--c-green-300)" stroke-width="1.5" width="32" height="32"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4-4"/><path d="M11 8v6M8 11h6"/></svg>
      </div>
      <h2 style="font-family:var(--font-display);font-size:1.4rem;color:var(--c-ink-900);margin:0 0 10px;">No results for "<?= h($q) ?>"</h2>
      <p style="font-size:14.5px;color:var(--c-ink-500);margin:0 0 28px;max-width:48ch;margin-left:auto;margin-right:auto;">Try a shorter or different keyword, or browse by category or health goal below.</p>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        <a href="<?= SITE_URL ?>/supplements" style="background:var(--c-green-600);color:#fff;font-weight:700;font-size:14px;padding:11px 24px;border-radius:999px;text-decoration:none;">Browse All Supplements</a>
        <a href="<?= SITE_URL ?>/categories" style="background:transparent;color:var(--c-green-700);font-weight:700;font-size:14px;padding:10px 24px;border-radius:999px;text-decoration:none;border:1.5px solid var(--c-green-200);">View Categories</a>
      </div>
    </div>

    <!-- Show popular tags/niches as fallback -->
    <div style="margin-top:48px;padding-top:40px;border-top:1px solid var(--surface-border);">
      <h3 style="font-family:var(--font-display);font-size:1.1rem;color:var(--c-green-700);margin:0 0 14px;">You might be looking for…</h3>
      <div class="pg-tags">
        <?php foreach (get_all_niches() as $n): ?>
          <a href="<?= SITE_URL ?>/niche/<?= h($n['nicheSlug']) ?>/" class="pg-tag"><?= h($n['nicheName']) ?></a>
        <?php endforeach; ?>
        <?php foreach (get_all_tags() as $t): ?>
          <a href="<?= SITE_URL ?>/tag/<?= h($t['slug']) ?>/" class="pg-tag"><?= h($t['productUsedFor']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php else: ?>
    <!-- Results -->
    <div style="display:grid;grid-template-columns:1fr 300px;gap:48px;align-items:start;">
      <div>

        <!-- Niches section -->
        <?php if ($niches): ?>
        <div style="margin-bottom:44px;">
          <h2 style="font-family:var(--font-display);font-size:1.2rem;color:var(--c-ink-900);margin:0 0 16px;display:flex;align-items:center;gap:8px;">
            <svg viewBox="0 0 20 20" fill="var(--c-green-500)" width="18" height="18"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>
            Categories
            <span style="font-size:12px;font-weight:600;background:var(--c-green-100);color:var(--c-green-700);padding:2px 9px;border-radius:999px;"><?= count($niches) ?></span>
          </h2>
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;">
            <?php foreach ($niches as $n): ?>
            <a href="<?= SITE_URL ?>/niche/<?= h($n['nicheSlug']) ?>/"
               style="display:flex;align-items:center;gap:10px;background:var(--surface-card);border:1.5px solid var(--surface-border);border-radius:12px;padding:12px 14px;text-decoration:none;color:var(--c-ink-900);transition:all .18s;box-shadow:var(--shadow-sm);"
               onmouseover="this.style.borderColor='var(--c-green-300)';this.style.transform='translateY(-2px)'"
               onmouseout="this.style.borderColor='var(--surface-border)';this.style.transform=''">
              <?php if ($n['nicheImage']): ?>
                <img src="<?= UPLOAD_URL.'/'.h($n['nicheImage']) ?>" alt="" style="width:36px;height:36px;border-radius:50%;object-fit:cover;flex-shrink:0;">
              <?php else: ?>
                <span style="width:36px;height:36px;border-radius:50%;background:var(--c-green-50);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                  <svg viewBox="0 0 24 24" fill="none" stroke="var(--c-green-500)" stroke-width="1.6" width="18" height="18"><path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg>
                </span>
              <?php endif; ?>
              <span>
                <strong style="display:block;font-size:13.5px;"><?= h($n['nicheName']) ?></strong>
                <span style="font-size:11.5px;color:var(--c-ink-500);"><?= (int)$n['productCount'] ?> products</span>
              </span>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Tags section -->
        <?php if ($tags): ?>
        <div style="margin-bottom:44px;">
          <h2 style="font-family:var(--font-display);font-size:1.2rem;color:var(--c-ink-900);margin:0 0 16px;display:flex;align-items:center;gap:8px;">
            <svg viewBox="0 0 20 20" fill="var(--c-green-500)" width="18" height="18"><path d="M3 3h7l7 7-7 7-7-7V3z"/></svg>
            Health Goals
            <span style="font-size:12px;font-weight:600;background:var(--c-green-100);color:var(--c-green-700);padding:2px 9px;border-radius:999px;"><?= count($tags) ?></span>
          </h2>
          <div class="pg-tags">
            <?php foreach ($tags as $t): ?>
              <a href="<?= SITE_URL ?>/tag/<?= h($t['slug']) ?>/" class="pg-tag" style="font-size:13px;padding:6px 14px;">
                <?= h($t['productUsedFor']) ?>
                <span style="opacity:.7;">(<?= (int)$t['productCount'] ?>)</span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Products section -->
        <?php if ($products): ?>
        <div>
          <h2 style="font-family:var(--font-display);font-size:1.2rem;color:var(--c-ink-900);margin:0 0 16px;display:flex;align-items:center;gap:8px;">
            <svg viewBox="0 0 20 20" fill="var(--c-green-500)" width="18" height="18"><path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg>
            Supplements
            <span style="font-size:12px;font-weight:600;background:var(--c-green-100);color:var(--c-green-700);padding:2px 9px;border-radius:999px;"><?= count($products) ?></span>
          </h2>
          <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($products as $p): ?>
            <div style="background:var(--surface-card);border:1.5px solid var(--surface-border);border-radius:14px;overflow:hidden;display:grid;grid-template-columns:88px 1fr;box-shadow:var(--shadow-sm);transition:all .18s;"
                 onmouseover="this.style.borderColor='var(--c-green-200)';this.style.transform='translateX(4px)'"
                 onmouseout="this.style.borderColor='var(--surface-border)';this.style.transform=''">
              <!-- Image -->
              <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" style="display:block;background:var(--c-paper-100);height:88px;display:flex;align-items:center;justify-content:center;">
                <?php if ($p['productFeaturedImage']): ?>
                  <img src="<?= UPLOAD_URL.'/'.h($p['productFeaturedImage']) ?>" alt="<?= h($p['productName']) ?>" style="width:88px;height:88px;object-fit:contain;padding:10px;" loading="lazy">
                <?php else: ?>
                  <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="var(--c-green-200)" stroke-width="1.5"><path d="M12 2c-1 3-4 4-4 8a4 4 0 008 0c0-4-3-5-4-8z"/><path d="M12 14v8"/></svg>
                <?php endif; ?>
              </a>
              <!-- Body -->
              <div style="padding:12px 16px;display:flex;align-items:center;gap:12px;justify-content:space-between;flex-wrap:wrap;">
                <div style="flex:1;min-width:0;">
                  <?php if ($p['nicheName']): ?>
                    <span style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--c-green-600);"><?= h($p['nicheName']) ?></span>
                  <?php endif; ?>
                  <h3 style="font-family:var(--font-display);font-size:1rem;font-weight:700;margin:2px 0 4px;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" style="color:var(--c-ink-900);text-decoration:none;"><?= h($p['productName']) ?></a>
                  </h3>
                  <div style="display:flex;gap:10px;flex-wrap:wrap;font-size:12px;color:var(--c-ink-500);">
                    <?php if ($p['sarvabhiReviewScore'] !== null): ?>
                      <span style="color:var(--c-gold-500);font-weight:700;">★ <?= rtrim(rtrim((string)$p['sarvabhiReviewScore'],'0'),'.') ?>/10</span>
                    <?php endif; ?>
                    <?php if ($p['productPrice'] !== null): ?>
                      <span style="font-weight:700;color:var(--c-green-700);">$<?= number_format((float)$p['productPrice'],2) ?></span>
                    <?php endif; ?>
                    <?php if ($p['liveOffer']): ?>
                      <span style="background:var(--grad-clay);color:#fff;padding:1px 8px;border-radius:999px;font-size:10.5px;font-weight:700;"><?= h($p['liveOffer']) ?></span>
                    <?php endif; ?>
                  </div>
                </div>
                <div style="display:flex;gap:7px;flex-shrink:0;">
                  <?php if (!empty($p['productEducationalPageLink'])): ?>
                    <a href="<?= h($p['productEducationalPageLink']) ?>" target="_blank" rel="noopener"
                       style="font-size:12px;font-weight:700;padding:7px 14px;border-radius:999px;border:1.5px solid var(--c-green-200);color:var(--c-green-700);text-decoration:none;transition:all .15s;"
                       onmouseover="this.style.background='var(--c-green-50)'" onmouseout="this.style.background=''">
                      View Detail
                    </a>
                  <?php endif; ?>
                  <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>"
                     style="font-size:12px;font-weight:700;padding:7px 14px;border-radius:999px;background:var(--c-green-600);color:#fff;text-decoration:none;transition:background .15s;"
                     onmouseover="this.style.background='var(--c-green-700)'" onmouseout="this.style.background='var(--c-green-600)'">
                    Buy Now
                  </a>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <?php if (count($products) >= 20): ?>
            <div style="margin-top:20px;text-align:center;">
              <a href="<?= SITE_URL ?>/supplements?q=<?= urlencode($q) ?>"
                 style="display:inline-flex;align-items:center;gap:6px;font-size:13.5px;font-weight:700;color:var(--c-green-700);text-decoration:none;padding:10px 22px;border:1.5px solid var(--c-green-200);border-radius:999px;">
                See all supplement results for "<?= h($q) ?>"
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M5 3l6 5-6 5"/></svg>
              </a>
            </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>

      </div>

      <!-- Sidebar -->
      <aside style="position:sticky;top:84px;display:flex;flex-direction:column;gap:20px;">
        <div class="pg-widget">
          <h4><svg viewBox="0 0 20 20" fill="none" stroke="var(--c-green-500)" stroke-width="2" width="16" height="16"><circle cx="9" cy="9" r="6.5"/><path d="M18 18l-4-4"/></svg>Refine Search</h4>
          <form action="<?= SITE_URL ?>/search" method="GET" style="display:flex;flex-direction:column;gap:8px;">
            <input type="search" name="q" value="<?= h($q) ?>"
                   style="width:100%;padding:10px 14px;border:1.5px solid var(--surface-border);border-radius:10px;font-size:13.5px;font-family:var(--font-body);outline:none;"
                   placeholder="New search…">
            <button type="submit" style="background:var(--c-green-600);color:#fff;border:none;border-radius:10px;padding:10px;font-size:13.5px;font-weight:700;cursor:pointer;">Search</button>
          </form>
        </div>
        <div class="pg-widget">
          <h4><svg viewBox="0 0 20 20" fill="var(--c-green-500)" width="16" height="16"><path d="M3 3h6v6H3V3zm8 0h6v6h-6V3zM3 11h6v6H3v-6zm8 0h6v6h-6v-6z"/></svg>All Categories</h4>
          <div class="pg-tags">
            <?php foreach (get_all_niches() as $n): ?>
              <a href="<?= SITE_URL ?>/niche/<?= h($n['nicheSlug']) ?>/" class="pg-tag"><?= h($n['nicheName']) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="pg-widget pg-widget-cta">
          <h4>Find by Goal</h4>
          <p>Use our Supplement Finder to match products to your exact health objective.</p>
          <a href="<?= SITE_URL ?>/#finder-heading" class="pg-cta-btn">Open Finder</a>
        </div>
      </aside>
    </div>
    <?php endif; ?>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
</body>
</html>

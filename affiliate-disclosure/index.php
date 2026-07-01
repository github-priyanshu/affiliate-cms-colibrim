<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$siteName  = setting('site_name') ?: SITE_NAME;
$siteHost  = parse_url(SITE_URL, PHP_URL_HOST);
$metaTitle = 'Affiliate Disclosure | ' . $siteName;
$metaDesc  = $siteName . ' participates in affiliate marketing programmes. Read our full disclosure — how affiliate relationships work, what we earn, and why they never influence our independent review scores or rankings.';
$canonical = SITE_URL . '/affiliate-disclosure';
$updated   = 'June 2025';

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<main>
  <section class="pg-hero">
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>Affiliate Disclosure</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v4a1 1 0 002 0V5zm-1 8a1 1 0 100 2 1 1 0 000-2z"/></svg>Transparency</div>
      <h1>Affiliate Disclosure</h1>
      <p class="pg-hero-sub">We believe you have a right to know exactly how we earn revenue and whether that revenue could ever influence what we write. This page answers both questions — completely and honestly.</p>
    </div>
  </section>

  <div class="pg-container" style="padding-top:48px;padding-bottom:80px;">
    <div class="pg-main">
      <article class="st-content">
        <p class="st-last-updated">Last updated: <?= $updated ?></p>

        <div class="highlight-box">
          <strong>The short version:</strong> Some links on this site are affiliate links. If you click one and make a purchase, we may earn a commission — at no extra cost to you. This never changes our review scores, rankings, or recommendations. A product earns its position through quality, not through its affiliate arrangement with us.
        </div>

        <h2>What Is an Affiliate Link?</h2>
        <p>An affiliate link is a tracked URL that records when a visitor arrives at a retailer or brand website through our platform. If that visitor makes a purchase, the retailer pays us a referral commission — typically a percentage of the sale value. The price paid by the consumer is identical whether they arrive through an affiliate link or navigate directly to the retailer's site.</p>
        <p>Affiliate marketing is a standard commercial model used by independent review platforms, comparison sites, and health publications worldwide. It is one of the primary ways that independent editorial operations sustain themselves without relying on brand advertising, sponsored content, or paywalls.</p>

        <h2>How We Use Affiliate Revenue</h2>
        <p>Revenue earned through affiliate commissions funds the operational costs of <?= h($siteName) ?> — including third-party laboratory testing fees, expert panel compensation, editorial staff costs, and website infrastructure. Without this revenue, we could not maintain the level of independent product evaluation that distinguishes our reviews from brand-sponsored content.</p>

        <h2>The Firewall Between Commerce and Editorial</h2>
        <p>The most important thing to understand about our affiliate arrangements is what they do <em>not</em> do. Affiliate commissions do not — and cannot — influence:</p>
        <ul>
          <li><strong>Sarvabhi Review Scores.</strong> Scores are calculated using a fixed five-criterion methodology applied consistently to every product. No brand can pay to improve its score.</li>
          <li><strong>Ranking order.</strong> Products are ranked by score. A product with a higher commission rate but a lower score will appear below a product with a lower commission rate and a higher score.</li>
          <li><strong>Inclusion in the database.</strong> Products must pass our minimum scoring threshold to be listed, regardless of whether an affiliate arrangement exists with the brand.</li>
          <li><strong>Exclusion from the database.</strong> We do not remove a product from our database because it earns us no commission. Conversely, we do not keep a product listed that has failed our re-evaluation standards, even if it is a high-earning affiliate partner.</li>
        </ul>

        <h2>Which Links Are Affiliate Links?</h2>
        <p>On <?= h($siteName) ?>, the following link types are typically affiliate links:</p>
        <ul>
          <li>"Buy Now" buttons on product cards and review pages.</li>
          <li>"Official Site" buttons that link to a brand's direct website.</li>
          <li>"Claim Offer" buttons on our Coupon Finder pages.</li>
          <li>Short redirect links using our <code>/get/</code> URL structure.</li>
        </ul>
        <p>Links to clinical research databases, government health resources, and third-party lab verification services are <strong>not</strong> affiliate links.</p>

        <h2>Our Affiliate Partners</h2>
        <p>We work with a range of supplement retailers and direct-to-consumer supplement brands through their affiliate programmes. Specific partner relationships are not listed individually here as they change over time — but the disclosure principle applies universally: if a link on this site could earn us a commission, it is an affiliate link, and that relationship is governed by the editorial firewall described above.</p>

        <h2>FTC Compliance</h2>
        <p>In accordance with the United States Federal Trade Commission's guidelines on endorsements and testimonials (16 CFR Part 255), and equivalent disclosure requirements in other jurisdictions, we disclose our affiliate relationships clearly and prominently. This page constitutes our site-wide disclosure. Individual pages containing affiliate links may include additional in-context disclosures.</p>

        <h2>Questions</h2>
        <p>If you have any questions about our affiliate relationships, our editorial independence policy, or any specific commercial arrangement, please contact us at <a href="mailto:editorial@<?= h($siteHost) ?>">editorial@<?= h($siteHost) ?></a> or through our <a href="<?= SITE_URL ?>/contact-us">Contact page</a>. We are committed to full transparency and will answer any reasonable question about how we operate.</p>
      </article>

      <aside class="pg-aside">
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M10 1l2 1 4 1v6c0 5-3 8-6 9-3-1-6-4-6-9V3l4-1z"/></svg>Legal Pages</h4>
          <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;">
            <?php foreach ([['Privacy Policy','privacy-policy'],['Terms of Service','terms-of-service'],['Affiliate Disclosure','affiliate-disclosure'],['Medical Disclaimer','medical-disclaimer']] as $l): ?>
            <li><a href="<?= SITE_URL ?>/<?= $l[1] ?>" style="font-size:13.5px;font-weight:600;color:var(--c-ink-900);text-decoration:none;display:flex;align-items:center;gap:6px;padding:5px 0;border-bottom:1px solid var(--surface-border);"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12"><path d="M5 3l6 5-6 5"/></svg><?= $l[0] ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M10 2a8 8 0 100 16A8 8 0 0010 2zm1 11H9V9h2v4zm0-6H9V5h2v2z"/></svg>More About Us</h4>
          <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;">
            <?php foreach ([['About Us','about-us'],['Our Mission','our-mission'],['Expert Panel','expert-panel']] as $l): ?>
            <li><a href="<?= SITE_URL ?>/<?= $l[1] ?>" style="font-size:13.5px;font-weight:600;color:var(--c-ink-900);text-decoration:none;display:flex;align-items:center;gap:6px;padding:5px 0;border-bottom:1px solid var(--surface-border);"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12"><path d="M5 3l6 5-6 5"/></svg><?= $l[0] ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
</body>
</html>

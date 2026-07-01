<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$siteName  = setting('site_name') ?: SITE_NAME;
$metaTitle = 'About Us — Independent Supplement Reviews | ' . $siteName;
$metaDesc  = 'Learn about ' . $siteName . ' — our mission, editorial independence, review methodology, and the team behind the Sarvabhi Review Score. No sponsored rankings. No conflicts of interest.';
$canonical = SITE_URL . '/about-us';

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
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>About Us</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M10 2a8 8 0 100 16A8 8 0 0010 2zm1 11H9V9h2v4zm0-6H9V5h2v2z"/></svg>Our Story</div>
      <h1>About <?= h($siteName) ?></h1>
      <p class="pg-hero-sub">We built <?= h($siteName) ?> because we were frustrated with the supplement industry's lack of accountability — and equally frustrated with review sites that earn money by promoting the products they claim to evaluate independently. We set out to do it differently.</p>
    </div>
  </section>

  <div class="pg-container">
    <div class="pg-main">
      <article class="st-content">
        <h2>Who We Are</h2>
        <p><?= h($siteName) ?> is an independent supplement review platform staffed by a team of registered nutritionists, sports scientists, biochemists, and experienced health journalists. We do not manufacture supplements, accept payment for product placement, or allow brands to influence our scoring methodology. Our only commercial relationship with the products we review is through standard affiliate arrangements — which are fully disclosed on our <a href="<?= SITE_URL ?>/affiliate-disclosure">Affiliate Disclosure page</a> — and these arrangements have zero influence on a product's Sarvabhi Review Score or ranking position.</p>

        <h2>How We Started</h2>
        <p>The founding team spent years working in health publishing and nutritional research. In that time, we noticed a consistent pattern: the supplements with the largest marketing budgets received the most prominent coverage, regardless of their actual quality. Sponsored content dressed up as editorial reviews. Affiliate-driven "best of" lists where ranking order was determined by commission rate rather than product merit. Influencer promotions with no ingredient scrutiny whatsoever.</p>
        <p>We launched <?= h($siteName) ?> to provide what was missing: a platform where the score a product receives is determined entirely by what is in the bottle — not by who paid for the coverage. The Sarvabhi Review Score system was developed specifically for this purpose: a structured, reproducible, multi-criterion evaluation that any product can be put through, regardless of brand size or advertising budget.</p>

        <h2>What Makes Us Different</h2>
        <div class="highlight-box">
          <strong>Editorial independence is not a policy we adopted — it is the reason we exist.</strong> Every ranking, recommendation, and score on this platform reflects our honest assessment of the evidence. We are aware that some of our conclusions will be unwelcome to certain brands. We consider that a sign that the methodology is working correctly.
        </div>
        <p>Concretely, this means:</p>
        <ul>
          <li>No product can pay to appear in our database or improve its score.</li>
          <li>No brand receives advance knowledge of its evaluation results.</li>
          <li>Our affiliate relationships are disclosed in full and reviewed annually to ensure they do not create conflicts.</li>
          <li>Our scoring criteria are published and applied consistently across all products.</li>
          <li>Products that fail our minimum threshold are not listed — even if they are popular or if we have an affiliate relationship with the brand.</li>
        </ul>

        <h2>Our Review Methodology</h2>
        <p>The Sarvabhi Review Score is a composite metric scored out of 10, assessing five equally weighted dimensions: Ingredient Quality (source, form, bioavailability), Dose Accuracy (does the formula reflect the clinical evidence?), Third-Party Testing Compliance (Certificate of Analysis verification, contaminant screening), Transparency (full label disclosure, Good Manufacturing Practice certification), and Verified Outcomes (confirmed user reports from verified purchasers).</p>
        <p>Every product in our database has been evaluated against all five criteria. Products scoring below 5.0 on any single criterion, or below 6.0 on the composite score, are not listed. This means the floor of our recommendations is substantially higher than the average quality of the supplement market as a whole.</p>

        <h2>Our Commitment to You</h2>
        <p>We commit to maintaining editorial independence, disclosing all commercial relationships, updating scores when new evidence becomes available, and removing products from our database if they fail re-evaluation or if a brand's testing compliance lapses. We believe that transparency and accountability in health information is not optional — it is a responsibility.</p>
        <p>If you have questions about our methodology, our commercial relationships, or any specific review on this platform, we welcome the conversation. You can reach our editorial team through our <a href="<?= SITE_URL ?>/contact-us">Contact page</a>.</p>
      </article>

      <aside class="pg-aside">
        <div class="pg-widget pg-reveal">
          <h4><svg viewBox="0 0 20 20"><path d="M10 2a8 8 0 100 16A8 8 0 0010 2zm1 11H9V9h2v4zm0-6H9V5h2v2z"/></svg>Company</h4>
          <ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px;">
            <?php foreach ([['About Us','about-us'],['Our Mission','our-mission'],['Expert Panel','expert-panel'],['Contact Us','contact-us']] as $l): ?>
            <li><a href="<?= SITE_URL ?>/<?= $l[1] ?>" style="font-size:13.5px;font-weight:600;color:var(--c-ink-900);text-decoration:none;display:flex;align-items:center;gap:6px;padding:5px 0;border-bottom:1px solid var(--surface-border);"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12"><path d="M5 3l6 5-6 5"/></svg><?= $l[0] ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="pg-widget pg-widget-cta pg-reveal">
          <h4>See Our Reviews</h4>
          <p>Browse our full database of independently scored supplements.</p>
          <a href="<?= SITE_URL ?>/reviews" class="pg-cta-btn">View Reviews</a>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
<script>document.addEventListener('DOMContentLoaded',function(){var io=new IntersectionObserver(function(e){e.forEach(function(x){if(x.isIntersecting){x.target.classList.add('pg-in');io.unobserve(x.target);}});},{threshold:.07});document.querySelectorAll('.pg-reveal').forEach(function(el){io.observe(el);});});</script>
</body>
</html>

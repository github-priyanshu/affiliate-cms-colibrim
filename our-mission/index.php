<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$siteName  = setting('site_name') ?: SITE_NAME;
$metaTitle = 'Our Mission — ' . $siteName;
$metaDesc  = 'Our mission is to make independent, evidence-based supplement information accessible to everyone. Read about the principles that guide every review, score, and recommendation we publish.';
$canonical = SITE_URL . '/our-mission';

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
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>Our Mission</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M10 2l2.4 7h7.3l-5.9 4.3 2.3 7L10 16.4 3.9 20.3l2.3-7L.3 9h7.3z"/></svg>Our Mission</div>
      <h1>Making Trustworthy Health Information the Default</h1>
      <p class="pg-hero-sub">We believe that access to independent, evidence-based supplement information should not be a privilege. It should be the standard. Our mission is to make that standard real — one honest review at a time.</p>
    </div>
  </section>

  <div class="pg-container">
    <div class="pg-main">
      <article class="st-content">

        <!-- Mission statement visual -->
        <div style="background:var(--grad-hero);border-radius:20px;padding:36px 40px;margin-bottom:44px;color:#fff;">
          <p style="font-family:var(--font-display);font-size:1.4rem;font-weight:600;line-height:1.4;margin:0;color:#fff;">
            "To give every person the information they need to make confident, evidence-based decisions about their health — free from the distortions of commercial interest, marketing language, and conflicts of interest."
          </p>
          <p style="margin:16px 0 0;font-size:13px;color:rgba(255,255,255,.7);">— <?= h($siteName) ?> Editorial Charter</p>
        </div>

        <h2>The Problem We Are Solving</h2>
        <p>The global supplement market is vast, fast-growing, and largely unpoliced. Brands can make almost any claim they choose — "supports immunity," "boosts energy," "promotes fat loss" — without providing meaningful evidence that the product in question will do any of these things for any specific person. The regulatory framework in most markets requires only that these claims be technically defensible, not that they be meaningfully true at the dose delivered.</p>
        <p>The result is a market that is extraordinarily difficult to navigate. Consumers are left to rely on brand marketing, social media influencers, and review platforms that frequently have financial incentives to promote the products they appear to evaluate. Genuine, independent quality assessment is rare. Our mission is to change that.</p>

        <h2>Our Core Principles</h2>
        <h3>1. Independence, Always</h3>
        <p>No score, ranking, or recommendation on this platform is for sale. We accept affiliate commissions as a standard commercial arrangement, and we disclose every such relationship — but these arrangements have no bearing on how products are evaluated or ranked. A product earns its position on this platform through quality, not through payment.</p>

        <h3>2. Evidence Over Opinion</h3>
        <p>Our evaluations are grounded in peer-reviewed clinical research, third-party laboratory analysis, and structured assessment criteria. We do not rank products based on taste, popularity, or personal preference. We rank them based on whether the evidence supports the claims being made, at the dose being delivered, in the form being used.</p>

        <h3>3. Transparency as a Non-Negotiable</h3>
        <p>Every element of our methodology is published and publicly accessible. Our scoring criteria, the weight assigned to each dimension, the threshold for inclusion, and the conditions under which a product can be removed from our database are all documented. We have nothing to hide about how we work — and we believe that transparency is the only meaningful basis for trust in health information.</p>

        <h3>4. Continuous Improvement</h3>
        <p>The clinical literature evolves. Testing methodologies improve. New evidence emerges that changes our understanding of specific ingredients. Our scores and recommendations are updated quarterly to reflect these developments — we do not publish a review once and leave it unchanged indefinitely. A product that scored well three years ago will be re-evaluated against current evidence.</p>

        <h3>5. Accessibility</h3>
        <p>High-quality supplement information should not be locked behind paywalls or written in language that only specialists can parse. We write for an intelligent general reader: rigorous enough to be useful, clear enough to be understood by anyone. If a recommendation cannot be explained in plain language, it is not yet well-understood well enough to make.</p>

        <div class="highlight-box" style="margin-top:32px;">
          <strong>Our long-term goal</strong> is a supplement market where quality is the primary competitive differentiator — where brands that invest in genuine product quality are rewarded with recognition, and brands that rely on marketing to paper over mediocre formulations are held accountable by informed consumers. We believe that better information is the most powerful driver of that change.
        </div>

        <h2>How You Can Help</h2>
        <p>The most powerful thing you can do is make evidence-based choices — and share good information with people in your life who are navigating the supplement market. If you find our reviews useful, share them. If you find an error, tell us through our <a href="<?= SITE_URL ?>/contact-us">Contact page</a>. If you have purchased a supplement in our database and want to contribute your outcome data to our Verified Outcomes scoring dimension, we welcome that too.</p>
        <p>Better health decisions, made by more people, based on better information — that is what we are here to support.</p>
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
          <h4>Meet Our Experts</h4>
          <p>The qualified professionals behind every review and score.</p>
          <a href="<?= SITE_URL ?>/expert-panel" class="pg-cta-btn">Expert Panel</a>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
<script>document.addEventListener('DOMContentLoaded',function(){var io=new IntersectionObserver(function(e){e.forEach(function(x){if(x.isIntersecting){x.target.classList.add('pg-in');io.unobserve(x.target);}});},{threshold:.07});document.querySelectorAll('.pg-reveal').forEach(function(el){io.observe(el);});});</script>
</body>
</html>

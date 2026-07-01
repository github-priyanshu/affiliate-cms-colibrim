<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$siteName  = setting('site_name') ?: SITE_NAME;
$siteHost  = parse_url(SITE_URL, PHP_URL_HOST);
$metaTitle = 'Medical Disclaimer | ' . $siteName;
$metaDesc  = 'Important medical disclaimer for ' . $siteName . '. Our supplement reviews are for informational purposes only and do not constitute medical advice. Always consult a healthcare professional before beginning any supplementation.';
$canonical = SITE_URL . '/medical-disclaimer';
$updated   = 'June 2025';

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<main>
  <section class="pg-hero">
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>Medical Disclaimer</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v4a1 1 0 002 0V5zm-1 8a1 1 0 100 2 1 1 0 000-2z"/></svg>Important Notice</div>
      <h1>Medical Disclaimer</h1>
      <p class="pg-hero-sub">Please read this disclaimer carefully. It governs all health-related content published on <?= h($siteName) ?> and applies to every review, article, score, and recommendation on this platform.</p>
    </div>
  </section>

  <div class="pg-container" style="padding-top:48px;padding-bottom:80px;">
    <div class="pg-main">
      <article class="st-content">
        <p class="st-last-updated">Last updated: <?= $updated ?></p>

        <div class="warning-box">
          <strong>This website does not provide medical advice.</strong> The content on <?= h($siteName) ?> — including product reviews, health articles, ingredient analyses, and supplement recommendations — is intended for informational and educational purposes only. It is not a substitute for professional medical advice, diagnosis, or treatment. Always seek the guidance of a qualified healthcare provider before making any health-related decision.
        </div>

        <h2>1. Not a Medical Provider</h2>
        <p><?= h($siteName) ?> is an independent supplement review and health information platform. We are not a medical practice, clinic, pharmacy, or licensed healthcare provider. No content published on this Site should be interpreted as constituting a doctor-patient relationship, a clinical recommendation, or a prescription for any product or treatment.</p>
        <p>The editors, contributors, and expert panel members who produce content for this Site — including those who hold medical, nutritional, or scientific qualifications — do not act in a clinical capacity through this platform. Their contributions represent independent editorial assessment, not clinical advice directed at any specific individual.</p>

        <h2>2. Supplements Are Not Medicines</h2>
        <p>Dietary supplements — including vitamins, minerals, herbs, amino acids, and other nutritional products — are not medicines. In most jurisdictions, they are regulated differently from pharmaceutical drugs and are not required to demonstrate clinical efficacy before being brought to market. The presence of a supplement in our database, and any Sarvabhi Review Score assigned to it, reflects our assessment of the product's quality, ingredient integrity, and consistency with existing nutritional research. It does not constitute a claim that the product will produce specific health outcomes for any individual.</p>

        <h2>3. Individual Results Will Vary</h2>
        <p>Human physiology is complex and highly individual. Factors including age, sex, weight, existing health conditions, medications, diet, lifestyle, gut microbiome composition, and genetic variation all influence how an individual responds to any nutritional supplement. A product that produces measurable benefits for one person may produce no effect — or an adverse effect — in another. Nothing published on this Site should be taken as a guarantee that any product will produce specific results for you.</p>

        <h2>4. Drug Interactions and Contraindications</h2>
        <p>Many dietary supplements interact with prescription and over-the-counter medications. Some supplements are contraindicated in individuals with specific health conditions, or during pregnancy or breastfeeding. Our reviews do not provide exhaustive interaction or contraindication information, and nothing on this Site should be relied upon as a comprehensive safety assessment for your specific health situation.</p>
        <p>Before starting any new supplement, you should:</p>
        <ul>
          <li>Consult your doctor or pharmacist, particularly if you take any prescription medications.</li>
          <li>Disclose all supplements you currently take or plan to take to your healthcare provider.</li>
          <li>Exercise particular caution if you are pregnant, breastfeeding, under 18, or managing a chronic health condition.</li>
          <li>Discontinue any supplement immediately and seek medical attention if you experience adverse effects.</li>
        </ul>

        <h2>5. FDA and Regulatory Notice</h2>
        <p>Statements on this website regarding dietary supplements have not been evaluated by the Food and Drug Administration (FDA) or equivalent regulatory bodies in other jurisdictions. The products reviewed on this Site are not intended to diagnose, treat, cure, or prevent any disease. This is a legal requirement that applies to all dietary supplement content — and one we take seriously.</p>

        <h2>6. Emergency Situations</h2>
        <p>If you are experiencing a medical emergency, do not consult this website. Call your local emergency services number immediately. This platform is not equipped to provide urgent medical guidance of any kind.</p>

        <h2>7. Third-Party Research</h2>
        <p>Where we reference clinical studies, peer-reviewed research, or other scientific literature, we provide this information in good faith for educational context. The existence of a clinical study does not mean that its findings are definitive, universally applicable, or that they translate directly to the specific supplement products we review. We encourage readers to examine source research critically and to discuss its relevance to their individual situation with a qualified professional.</p>

        <h2>8. Reliance on Information</h2>
        <p>Your use of any information or materials on this website is entirely at your own risk. It is your responsibility to ensure that any supplements, products, or information available through this website meet your specific requirements. <?= h($siteName) ?> shall not be liable for any health outcomes, adverse events, or other consequences arising from your use of information published on this Site.</p>

        <h2>9. Contact</h2>
        <p>Questions about this disclaimer or the health information on this Site can be directed to <a href="mailto:editorial@<?= h($siteHost) ?>">editorial@<?= h($siteHost) ?></a> or through our <a href="<?= SITE_URL ?>/contact-us">Contact page</a>.</p>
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
        <div class="pg-widget pg-reveal" style="background:var(--c-paper-100);border-color:var(--c-clay-400);">
          <h4 style="color:var(--c-clay-600);">
            <svg viewBox="0 0 20 20" fill="var(--c-clay-500)" width="16" height="16"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v4a1 1 0 002 0V5zm-1 8a1 1 0 100 2 1 1 0 000-2z"/></svg>
            Always Consult a Doctor
          </h4>
          <p style="font-size:13px;color:var(--c-ink-700);line-height:1.65;margin:0;">Before starting any new supplement, consult a qualified healthcare professional — especially if you take medications or have an existing health condition.</p>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
</body>
</html>

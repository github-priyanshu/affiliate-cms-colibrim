<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$siteName  = setting('site_name') ?: SITE_NAME;
$siteHost  = parse_url(SITE_URL, PHP_URL_HOST);
$metaTitle = 'Terms of Service | ' . $siteName;
$metaDesc  = 'Read the Terms of Service for ' . $siteName . '. By using this website you agree to these terms governing your use of our content, reviews, and supplement recommendations.';
$canonical = SITE_URL . '/terms-of-service';
$updated   = 'June 2025';

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<main>
  <section class="pg-hero">
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>Terms of Service</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M9 4H5a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h4v4M10 14L20 4"/></svg>Legal</div>
      <h1>Terms of Service</h1>
      <p class="pg-hero-sub">Please read these terms carefully before using <?= h($siteName) ?>. By accessing our website you agree to be bound by these terms.</p>
    </div>
  </section>

  <div class="pg-container" style="padding-top:48px;padding-bottom:80px;">
    <div class="pg-main">
      <article class="st-content">
        <p class="st-last-updated">Last updated: <?= $updated ?></p>

        <div class="warning-box">
          <strong>Summary:</strong> This website provides independent supplement reviews and health information for educational purposes only. Nothing here constitutes medical advice. Use the information to inform your own decisions, not to replace consultation with a qualified healthcare professional.
        </div>

        <h2>1. Acceptance of Terms</h2>
        <p>By accessing or using <?= h(SITE_URL) ?> ("the Site"), you agree to be bound by these Terms of Service ("Terms") and our <a href="<?= SITE_URL ?>/privacy-policy">Privacy Policy</a>. If you do not agree to these Terms, please do not use the Site. We reserve the right to update these Terms at any time — continued use of the Site after changes are posted constitutes acceptance of the revised Terms.</p>

        <h2>2. Nature of Content</h2>
        <p>The content published on <?= h($siteName) ?> — including product reviews, Sarvabhi Review Scores, ingredient analyses, health articles, and supplement recommendations — is provided for <strong>informational and educational purposes only</strong>. It does not constitute medical advice, diagnosis, or treatment. Nothing on this Site should be interpreted as a substitute for professional medical advice from a qualified healthcare provider.</p>
        <p>Supplement reviews represent the honest assessment of our editorial team at the time of publication. Scores and recommendations may change as new evidence becomes available. We do not guarantee that any product will produce specific health outcomes for any individual.</p>

        <h2>3. Intellectual Property</h2>
        <p>All content on this Site — including text, graphics, logos, icons, images, review scores, and methodology documentation — is the property of <?= h($siteName) ?> or its content contributors and is protected by applicable intellectual property law. You may not reproduce, distribute, modify, create derivative works from, publicly display, or commercially exploit any content from this Site without our express written permission.</p>
        <p>Limited personal, non-commercial use is permitted provided that you retain all copyright and proprietary notices and do not modify the content in any way.</p>

        <h2>4. Affiliate Relationships</h2>
        <p>This Site participates in affiliate marketing programmes. When you click certain links and make a purchase, we may earn a commission. This does not affect the price you pay. Affiliate relationships have no influence on product scores or editorial rankings — all commercial relationships are disclosed in full on our <a href="<?= SITE_URL ?>/affiliate-disclosure">Affiliate Disclosure page</a>.</p>

        <h2>5. Third-Party Links</h2>
        <p>The Site contains links to third-party websites, including supplement retailers, brand sites, and clinical research databases. These links are provided for convenience and informational purposes. We do not endorse, control, or accept responsibility for the content, privacy practices, or availability of any third-party site. Your use of third-party sites is governed by their own terms and privacy policies.</p>

        <h2>6. User Conduct</h2>
        <p>You agree not to use the Site to:</p>
        <ul>
          <li>Submit false, misleading, or fraudulent information through any contact or subscription form.</li>
          <li>Attempt to gain unauthorised access to any part of the Site or its underlying systems.</li>
          <li>Use automated tools (bots, scrapers, crawlers) to extract content from the Site without our written permission.</li>
          <li>Violate any applicable local, national, or international law or regulation.</li>
          <li>Transmit any unsolicited commercial communications or spam.</li>
        </ul>

        <h2>7. Disclaimers and Limitation of Liability</h2>
        <p>The Site is provided on an "as is" and "as available" basis without warranties of any kind, either express or implied. We do not warrant that the Site will be uninterrupted, error-free, or free from viruses or other harmful components.</p>
        <p>To the maximum extent permitted by applicable law, <?= h($siteName) ?> shall not be liable for any indirect, incidental, special, consequential, or punitive damages arising from your use of the Site or reliance on any content published on it — including, without limitation, any health decisions made on the basis of our reviews or recommendations.</p>

        <h2>8. Medical Disclaimer</h2>
        <p>Supplement recommendations, health articles, and any other health-related content on this Site are not intended to and do not constitute medical advice, professional diagnosis, or treatment. Always seek the advice of your physician or other qualified healthcare provider with any questions you have regarding a medical condition or before starting any new supplementation programme. See our full <a href="<?= SITE_URL ?>/medical-disclaimer">Medical Disclaimer</a>.</p>

        <h2>9. Changes to the Site</h2>
        <p>We reserve the right to modify, suspend, or discontinue any part of the Site at any time without notice. We shall not be liable to you or any third party for any modification, suspension, or discontinuation of the Site.</p>

        <h2>10. Governing Law</h2>
        <p>These Terms shall be governed by and construed in accordance with applicable law. Any dispute arising under these Terms shall be subject to the exclusive jurisdiction of the courts of the applicable territory.</p>

        <h2>11. Contact</h2>
        <p>Questions about these Terms should be directed to legal@<?= h($siteHost) ?> or through our <a href="<?= SITE_URL ?>/contact-us">Contact page</a>.</p>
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
        <div class="pg-widget pg-widget-cta pg-reveal">
          <h4>Questions?</h4>
          <p>Our team is happy to clarify anything in these terms.</p>
          <a href="<?= SITE_URL ?>/contact-us" class="pg-cta-btn">Contact Us</a>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
</body>
</html>

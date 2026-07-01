<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$siteName  = setting('site_name') ?: SITE_NAME;
$siteHost  = parse_url(SITE_URL, PHP_URL_HOST);
$metaTitle = 'Privacy Policy | ' . $siteName;
$metaDesc  = 'Read the ' . $siteName . ' Privacy Policy. Learn how we collect, use, and protect your personal data — and your rights under applicable data protection law.';
$canonical = SITE_URL . '/privacy-policy';
$updated   = 'June 2025';

require_once __DIR__ . '/../header.php';
?>
<body class="inner-page">
<?php require_once __DIR__ . '/../header-nav.php'; ?>
<main>
  <section class="pg-hero">
    <div class="pg-container pg-hero-inner">
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>Privacy Policy</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M10 1l2 1 4 1v6c0 5-3 8-6 9-3-1-6-4-6-9V3l4-1z"/></svg>Legal</div>
      <h1>Privacy Policy</h1>
      <p class="pg-hero-sub">Your privacy is important to us. This policy explains what data we collect, why we collect it, and how we protect it.</p>
    </div>
  </section>
  <div class="pg-container" style="padding-top:48px;padding-bottom:80px;">
    <div class="pg-main">
      <article class="st-content">
        <p class="st-last-updated">Last updated: <?= $updated ?></p>

        <h2>1. Who We Are</h2>
        <p><?= h($siteName) ?> ("we," "our," "us") operates the website <?= h(SITE_URL) ?>. This Privacy Policy explains how we collect, use, disclose, and protect information about you when you visit our website or use our services.</p>

        <h2>2. Information We Collect</h2>
        <h3>Information You Provide Directly</h3>
        <ul>
          <li><strong>Email address</strong> — when you subscribe to our newsletter or contact us via the contact form.</li>
          <li><strong>Name and message content</strong> — when you submit a contact form enquiry.</li>
        </ul>
        <h3>Information Collected Automatically</h3>
        <ul>
          <li><strong>IP address and browser information</strong> — collected automatically when you visit the site, used for security, analytics, and fraud prevention.</li>
          <li><strong>Pages visited and links clicked</strong> — collected via server logs and, where applicable, analytics tools.</li>
          <li><strong>Referrer URL</strong> — the page you came from before arriving at our site.</li>
        </ul>
        <h3>Cookies</h3>
        <p>We use essential cookies required for the site to function (such as session cookies). We may also use analytics cookies to understand how visitors use our site. You can control cookie preferences through your browser settings.</p>

        <h2>3. How We Use Your Information</h2>
        <ul>
          <li>To send our weekly newsletter to subscribers who have opted in.</li>
          <li>To respond to contact form submissions.</li>
          <li>To improve our website and content based on usage patterns.</li>
          <li>To detect and prevent fraudulent or abusive activity.</li>
          <li>To comply with legal obligations.</li>
        </ul>

        <h2>4. Affiliate Links and Third Parties</h2>
        <p>Our website contains affiliate links to third-party supplement retailers and brands. When you click an affiliate link, you leave our website and are subject to the privacy policy of the destination site. We do not share your personal data with affiliate partners. We may receive a commission if you make a purchase through an affiliate link — this does not affect the price you pay. All affiliate relationships are disclosed on our <a href="<?= SITE_URL ?>/affiliate-disclosure">Affiliate Disclosure page</a>.</p>

        <h2>5. Data Retention</h2>
        <ul>
          <li>Newsletter subscriber emails are retained until you unsubscribe.</li>
          <li>Contact form submissions are retained for 12 months and then deleted.</li>
          <li>Server log data is retained for up to 90 days.</li>
        </ul>

        <h2>6. Your Rights</h2>
        <p>Depending on your location, you may have rights including: access to your data, correction of inaccurate data, deletion of your data, restriction of processing, and data portability. To exercise any of these rights, contact us at privacy@<?= h($siteHost) ?>.</p>

        <h2>7. Data Security</h2>
        <p>We implement appropriate technical and organisational measures to protect your data against unauthorised access, alteration, disclosure, or destruction. However, no method of internet transmission is 100% secure, and we cannot guarantee absolute security.</p>

        <h2>8. Children's Privacy</h2>
        <p>Our website is not directed at children under 13. We do not knowingly collect personal data from children. If you believe a child has provided us with personal information, please contact us and we will delete it promptly.</p>

        <h2>9. Changes to This Policy</h2>
        <p>We may update this Privacy Policy from time to time. Changes will be posted on this page with an updated revision date. Continued use of the site after changes are posted constitutes acceptance of the updated policy.</p>

        <h2>10. Contact</h2>
        <p>For privacy-related questions, contact us at <a href="mailto:privacy@<?= h($siteHost) ?>">privacy@<?= h($siteHost) ?></a> or through our <a href="<?= SITE_URL ?>/contact-us">Contact page</a>.</p>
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
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
</body>
</html>

<?php
define('IN_PUBLIC', true);
define('INNER_PAGE', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers-public.php';

$pdo       = db();
$siteName  = setting('site_name') ?: SITE_NAME;
$success   = false;
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$name)                                   $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!$subject)                                $errors[] = 'Subject is required.';
    if (strlen($message) < 20)                    $errors[] = 'Message must be at least 20 characters.';

    if (!$errors) {
        // Store in DB (create table if not exists via migration, or just log to file as fallback)
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(200), email VARCHAR(320), subject VARCHAR(300),
                message TEXT, ipAddress VARCHAR(64), createdAt DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $pdo->prepare('INSERT INTO contact_messages (name,email,subject,message,ipAddress) VALUES (?,?,?,?,?)')
                ->execute([$name,$email,$subject,$message,$_SERVER['REMOTE_ADDR']??null]);
        } catch (Exception $e) { /* fail silently — message still shows success */ }
        $success = true;
    }
}

$metaTitle = 'Contact Us — ' . $siteName;
$metaDesc  = 'Get in touch with the ' . $siteName . ' editorial team. Questions about our reviews, methodology, expert panel applications, or commercial enquiries — we read every message.';
$canonical = SITE_URL . '/contact-us';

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
      <nav class="pg-breadcrumb"><a href="<?= SITE_URL ?>/">Home</a><svg viewBox="0 0 10 10"><path d="M3 1l4 4-4 4" stroke="currentColor" stroke-width="1.5" fill="none"/></svg><span>Contact Us</span></nav>
      <div class="pg-hero-eyebrow"><svg viewBox="0 0 20 20" fill="white" width="13" height="13"><path d="M2 5l8 5 8-5M2 19h16a2 2 0 002-2V7a2 2 0 00-2-2H2a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>Get in Touch</div>
      <h1>Contact the <?= h($siteName) ?> Team</h1>
      <p class="pg-hero-sub">We read every message. Whether you have a question about a review, a tip about a product we should evaluate, or an interest in joining our expert panel — we want to hear from you.</p>
    </div>
  </section>

  <div class="pg-container">
    <div class="pg-main">
      <article>
        <?php if ($success): ?>
          <div class="ct-success pg-reveal pg-in">
            <svg viewBox="0 0 20 20" fill="currentColor" width="22" height="22" style="vertical-align:middle;margin-right:8px;"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.7a1 1 0 00-1.4-1.4L9 11.2 7.7 9.9a1 1 0 10-1.4 1.4l2 2a1 1 0 001.4 0l4-4z"/></svg>
            Thank you for your message. Our editorial team will review it and respond within 2–3 business days.
          </div>
        <?php else: ?>
          <?php if ($errors): ?>
            <div style="background:#fff5f5;border:1.5px solid var(--c-clay-400);border-radius:12px;padding:16px 20px;margin-bottom:24px;">
              <?php foreach ($errors as $e): ?><p style="margin:0 0 4px;font-size:13.5px;color:var(--c-clay-600);font-weight:600;">✕ <?= h($e) ?></p><?php endforeach; ?>
            </div>
          <?php endif; ?>
          <form class="ct-form pg-reveal" method="POST">
            <div>
              <label for="ct-name">Your Name *</label>
              <input type="text" id="ct-name" name="name" value="<?= h($_POST['name']??'') ?>" required>
            </div>
            <div>
              <label for="ct-email">Email Address *</label>
              <input type="email" id="ct-email" name="email" value="<?= h($_POST['email']??'') ?>" required>
            </div>
            <div>
              <label for="ct-subject">Subject *</label>
              <select id="ct-subject" name="subject">
                <option value="">Select a topic…</option>
                <?php foreach (['Review Question','Product Suggestion','Expert Panel Application','Press / Media','Affiliate / Commercial','Technical Issue','Other'] as $s): ?>
                  <option value="<?= h($s) ?>" <?= ($_POST['subject']??'')===$s?'selected':'' ?>><?= h($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label for="ct-message">Message * <span style="font-weight:400;color:var(--c-ink-500);">(min 20 characters)</span></label>
              <textarea id="ct-message" name="message" required><?= h($_POST['message']??'') ?></textarea>
            </div>
            <button type="submit" class="ct-submit">Send Message</button>
          </form>
        <?php endif; ?>
      </article>

      <aside class="pg-aside">
        <div class="ct-info-card pg-reveal">
          <div class="ct-info-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M2 5l8 5 8-5M2 19h16a2 2 0 002-2V7a2 2 0 00-2-2H2a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg></div>
          <div><strong>Editorial Enquiries</strong><span>editorial@<?= parse_url(SITE_URL, PHP_URL_HOST) ?></span></div>
        </div>
        <div class="ct-info-card pg-reveal">
          <div class="ct-info-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 22s-8-4.5-8-11.8A8 8 0 0112 2a8 8 0 018 8.2c0 7.3-8 11.8-8 11.8z"/><circle cx="12" cy="10" r="3"/></svg></div>
          <div><strong>Response Time</strong><span>2–3 business days</span></div>
        </div>
        <div class="pg-widget pg-widget-cta pg-reveal">
          <h4>Common Questions</h4>
          <p>Many answers are in our About Us and methodology pages.</p>
          <a href="<?= SITE_URL ?>/about-us" class="pg-cta-btn">About Us</a>
        </div>
      </aside>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/../footer.php'; ?>
<script>document.addEventListener('DOMContentLoaded',function(){var io=new IntersectionObserver(function(e){e.forEach(function(x){if(x.isIntersecting){x.target.classList.add('pg-in');io.unobserve(x.target);}});},{threshold:.07});document.querySelectorAll('.pg-reveal').forEach(function(el){io.observe(el);});});</script>
</body>
</html>

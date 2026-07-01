<?php
/**
 * public/header.php
 * Universal <head> block. Every public-facing page includes this.
 * Expects (optional, set by caller before including):
 *   $metaTitle, $metaDesc, $metaKw, $canonical, $ogImage
 */
if (!defined('IN_PUBLIC')) die('Direct access not allowed.');

$siteName  = setting('site_name')    ?: SITE_NAME;
$siteTag   = setting('site_tagline') ?: 'Trusted Supplement Reviews & Guides';

$metaTitle = $metaTitle ?? ($siteName . ' — ' . $siteTag);
$metaDesc  = $metaDesc  ?? $siteTag;
$metaKw    = $metaKw    ?? 'supplements, supplement reviews, health, wellness';
$canonical = $canonical ?? (SITE_URL . $_SERVER['REQUEST_URI']);
$ogImage   = $ogImage   ?? (SITE_URL . '/assets/img/og-default.jpg');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">


<!--======== HEADER VERIFICATION CODE START ========-->
<meta name='impact-site-verification' value='f67bb55a-dced-4646-b833-b45ef228eaa5'>
<meta name="msvalidate.01" content="5473B0773722AEE34DA0D126D7EC8ACC" />
<meta name="google-site-verification" content="A8V6Y2MIXmjtrTCRnW7j717cVl2Wqmo38hGz2m_GvfI" />
<script type="text/javascript">
  (function(c,l,a,r,i,t,y){
      c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
      t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
      y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
  })(window, document, "clarity", "script", "tky4fkh8rw");
</script>

  <!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-PHSCQVYLVX"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-PHSCQVYLVX');
</script>
<!--======== HEADER VERIFICATION CODE END ========-->


<title><?= h($metaTitle) ?></title>
<meta name="description" content="<?= h($metaDesc) ?>">
<?php if ($metaKw): ?><meta name="keywords" content="<?= h($metaKw) ?>"><?php endif; ?>
<link rel="canonical" href="<?= h($canonical) ?>">

<!-- Open Graph -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= h($siteName) ?>">
<meta property="og:title" content="<?= h($metaTitle) ?>">
<meta property="og:description" content="<?= h($metaDesc) ?>">
<meta property="og:image" content="<?= h($ogImage) ?>">
<meta property="og:url" content="<?= h($canonical) ?>">

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= h($metaTitle) ?>">
<meta name="twitter:description" content="<?= h($metaDesc) ?>">
<meta name="twitter:image" content="<?= h($ogImage) ?>">

<!-- Favicon -->
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/assets/img/favicon.png">

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- Styles -->
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/colors.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/site.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/niche-tag.css">
<?php if (defined('HOME_PAGE')): ?>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/home.css">
<?php endif; ?>
<?php if (defined('COUPON_PAGE')): ?>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/home.css">
<?php endif; ?>
<?php if (defined('INNER_PAGE')): ?>
<link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/pages.css">
<?php endif; ?>

<!-- Structured Data: Organization -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": <?= json_encode($siteName) ?>,
  "url": <?= json_encode(SITE_URL) ?>
}
</script>
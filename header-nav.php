<?php
/**
 * public/header-nav.php
 * Universal site navigation. Included right after <body> opens.
 * Logo placeholder: 200px width. Menu: Health Articles, Supplements,
 * Reviews, Categories, Solutions. Includes a search bar.
 */
if (!defined('IN_PUBLIC')) die('Direct access not allowed.');
$siteName = setting('site_name') ?: SITE_NAME;
?>
<header class="site-nav" id="siteNav">
  <div class="site-nav-inner">
    <a href="<?= SITE_URL ?>/" class="site-logo" aria-label="<?= h($siteName) ?> home">
      <img src="<?= SITE_URL ?>/assets/img/logo.png" alt="<?= h($siteName) ?>" width="200"
           onerror="this.onerror=null;this.src='';this.outerHTML='<span class=\'site-logo-text\'><?= h($siteName) ?></span>'">
    </a>

    <nav class="site-menu" aria-label="Primary">
      <a href="<?= SITE_URL ?>/health-articles">Health Articles</a>
      <a href="<?= SITE_URL ?>/supplements">Supplements</a>
      <a href="<?= SITE_URL ?>/reviews">Reviews</a>
      <a href="<?= SITE_URL ?>/categories">Categories</a>
      <a href="<?= SITE_URL ?>/solutions">Solutions</a>
    </nav>

    <form class="site-search" action="<?= SITE_URL ?>/search" method="GET" role="search">
      <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="9" cy="9" r="6.5"/>
        <path d="M18 18l-4-4" stroke-linecap="round"/>
      </svg>
      <input type="search" name="q" placeholder="Search products, niches, goals…" aria-label="Search" autocomplete="off">
    </form>

    <button class="site-menu-toggle" id="siteMenuToggle" aria-label="Toggle menu" aria-expanded="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18" stroke-linecap="round"/></svg>
    </button>
  </div>

  <!-- Mobile menu panel -->
  <div class="site-menu-mobile" id="siteMenuMobile">
    <a href="<?= SITE_URL ?>/health-articles">Health Articles</a>
    <a href="<?= SITE_URL ?>/supplements">Supplements</a>
    <a href="<?= SITE_URL ?>/reviews">Reviews</a>
    <a href="<?= SITE_URL ?>/categories">Categories</a>
    <a href="<?= SITE_URL ?>/solutions">Solutions</a>
    <form class="site-search site-search-mobile" action="<?= SITE_URL ?>/search" method="GET" role="search">
      <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="9" cy="9" r="6.5"/><path d="M18 18l-4-4" stroke-linecap="round"/>
      </svg>
      <input type="search" name="q" placeholder="Search…" aria-label="Search" autocomplete="off">
    </form>
  </div>
</header>

<script>
(function() {
  var toggle = document.getElementById('siteMenuToggle');
  var mobile = document.getElementById('siteMenuMobile');
  if (toggle && mobile) {
    toggle.addEventListener('click', function() {
      var open = mobile.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }
})();
</script>

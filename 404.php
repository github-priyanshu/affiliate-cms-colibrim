<?php
/**
 * public/404.php
 * Included directly (not routed) when a niche/tag/slug lookup fails.
 */
if (!defined('IN_PUBLIC')) define('IN_PUBLIC', true);
if (!function_exists('db')) require_once __DIR__ . '/config/db.php';
if (!defined('SITE_URL')) require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers-public.php';

$metaTitle = 'Page Not Found | ' . (setting('site_name') ?: SITE_NAME);
$metaDesc  = 'The page you are looking for could not be found.';
require_once __DIR__ . '/header.php';
?>
<body>
<?php require_once __DIR__ . '/header-nav.php'; ?>
<main>
  <div class="error-page">
    <div class="code">404</div>
    <h1>We couldn't find that page</h1>
    <p>It may have been moved, renamed, or no longer exists.</p>
    <a href="<?= SITE_URL ?>/">Back to Home</a>
  </div>
</main>
<?php require_once __DIR__ . '/footer.php'; ?>
</body>
</html>

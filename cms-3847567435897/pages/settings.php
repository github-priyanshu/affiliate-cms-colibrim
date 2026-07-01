<?php
define('IN_CMS', true);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

auth_check();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $keys = ['site_url', 'site_name', 'site_tagline', 'indexnow_token'];
    foreach ($keys as $key) {
        if (isset($_POST[$key])) {
            setting_set($key, trim($_POST[$key]));
        }
    }
    flash_set('success', 'Settings saved.');
    redirect(CMS_URL . '/pages/settings.php');
}

$pageTitle = 'Settings';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <h1><i class="bi bi-gear"></i> Settings</h1>
</div>

<form method="POST">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-7">
      <div class="cms-card">
        <div class="cms-card-title">Site Settings</div>
        <div class="mb-3">
          <label class="form-label">Site URL</label>
          <input type="url" name="site_url" class="form-control" value="<?= h(setting('site_url') ?: SITE_URL) ?>">
          <div class="form-text">No trailing slash. e.g. https://domain.com</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Site Name</label>
          <input type="text" name="site_name" class="form-control" value="<?= h(setting('site_name') ?: SITE_NAME) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Site Tagline</label>
          <input type="text" name="site_tagline" class="form-control" value="<?= h(setting('site_tagline')) ?>">
        </div>
      </div>
    </div>

    <div class="col-md-5">
      <div class="cms-card">
        <div class="cms-card-title"><i class="bi bi-lightning-charge"></i> IndexNow</div>
        <div class="mb-3">
          <label class="form-label">IndexNow Token</label>
          <input type="text" name="indexnow_token" class="form-control font-monospace"
                 value="<?= h(setting('indexnow_token')) ?>"
                 placeholder="e.g. 9f3a1b8c2d7e4f06a5b1c2d3e4f5a6b7">
          <div class="form-text">
            Get your token from <a href="https://www.bing.com/indexnow" target="_blank">Bing IndexNow</a>.
            A token file will be created automatically at <code><?= h(setting('site_url') ?: SITE_URL) ?>/{token}.txt</code>
          </div>
        </div>
        <div class="alert alert-info" style="font-size:12.5px;">
          <i class="bi bi-info-circle"></i>
          After saving, go to <a href="<?= CMS_URL ?>/indexnow-and-sitemap.php">IndexNow &amp; Sitemap</a>
          to ping new URLs and regenerate your sitemap.
        </div>
      </div>

      <div class="cms-card">
        <div class="cms-card-title">Change My Password</div>
        <p style="font-size:12.5px;color:var(--cms-muted);">To change your password, go to <a href="<?= CMS_URL ?>/pages/users.php">Users</a> and edit your account.</p>
      </div>
    </div>
  </div>

  <div class="mt-2 mb-4">
    <button type="submit" class="btn-cms-primary"><i class="bi bi-check-circle"></i> Save Settings</button>
  </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

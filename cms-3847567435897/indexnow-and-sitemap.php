<?php
// cms-3847567435897/indexnow-and-sitemap.php
define('IN_CMS', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/sitemap-api.php';

auth_check();
$pdo = db();

$sitemapResult  = null;
$indexNowResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (isset($_POST['save_token'])) {
        $itoken = trim($_POST['indexnow_token']);

        setting_set('indexnow_token', $itoken);

        $indexNowPath = BASE_PATH. '/' . $itoken . '.txt';
        $written = file_put_contents($indexNowPath, $itoken);

        if ($written !== false) {
            flash_set('success', 'IndexNow token saved successfully.');
        } else {
            flash_set('error', 'Error creating IndexNow token file. Check folder permissions.');
        }
        redirect(CMS_URL . '/indexnow-and-sitemap.php');
    }
    if (isset($_POST['regen_sitemap'])) {
        $sitemapResult = sitemap_generate();
    }

    if (isset($_POST['ping_all'])) {
        $sitemapResult = sitemap_generate();
        $urls = array_column($pdo->query('SELECT url FROM sitemap_table')->fetchAll(), 'url');
        $indexNowResult = indexnow_ping($urls);
    }

    if (isset($_POST['ping_custom'])) {
        $raw  = $_POST['custom_urls'] ?? '';
        $urls = array_filter(array_map('trim', explode("\n", $raw)));
        if ($urls) {
            $indexNowResult = indexnow_ping(array_values($urls));
        } else {
            flash_set('error', 'No URLs entered.');
            redirect(CMS_URL . '/indexnow-and-sitemap.php');
        }
    }
}

$token      = setting('indexnow_token');
$siteUrl    = setting('site_url') ?: SITE_URL;
$totalUrls  = $pdo->query('SELECT COUNT(*) FROM sitemap_table')->fetchColumn();
$recentUrls = $pdo->query('SELECT url, priority FROM sitemap_table ORDER BY updatedAt DESC LIMIT 10')->fetchAll();

$pageTitle = 'IndexNow & Sitemap';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <h1><i class="bi bi-lightning-charge"></i> IndexNow &amp; Sitemap</h1>
  <a href="<?= $siteUrl ?>/sitemap.xml" target="_blank" class="btn-cms-primary" style="background:#0d6efd">
    <i class="bi bi-eye"></i> View sitemap.xml
  </a>
</div>

<?php if ($sitemapResult || $indexNowResult): ?>
<div class="cms-card" style="border-left:4px solid var(--cms-primary);">
  <div class="cms-card-title">Operation Results</div>
  <?php if ($sitemapResult): ?>
    <div class="alert <?= $sitemapResult['success'] ? 'alert-success' : 'alert-danger' ?>">
      <i class="bi bi-diagram-3"></i> <strong>Sitemap:</strong> <?= h($sitemapResult['message']) ?>
    </div>
  <?php endif; ?>
  <?php if ($indexNowResult): ?>
    <div class="alert <?= $indexNowResult['success'] ? 'alert-success' : 'alert-danger' ?>">
      <i class="bi bi-lightning-charge"></i> <strong>IndexNow:</strong> <?= h($indexNowResult['message']) ?>
      <?php if (!empty($indexNowResult['urls'])): ?>
        <br><small><?= count($indexNowResult['urls']) ?> URL(s) submitted.</small>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-md-6">
    <div class="cms-card">
      <div class="cms-card-title"><i class="bi bi-key"></i> IndexNow Token</div>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Your IndexNow API Token</label>
          <input type="text" name="indexnow_token" id="tokenInput" class="form-control font-monospace"
                 value="<?= h($token) ?>" placeholder="Paste your token here…">
          <div class="form-text">
            Token file auto-created at: <code><?= h($siteUrl) ?>/<span id="tokenPreview"><?= h($token ?: '{token}') ?></span>.txt</code>
          </div>
        </div>
        <div class="alert alert-info" style="font-size:12px;">
          <i class="bi bi-info-circle"></i>
          Get a free key at <a href="https://www.indexnow.org/getstarted" target="_blank">indexnow.org</a>.
        </div>
        <button type="submit" name="save_token" value="1" class="btn-cms-primary">
          <i class="bi bi-save"></i> Save Token
        </button>
      </form>
    </div>

    <div class="cms-card">
      <div class="cms-card-title"><i class="bi bi-send"></i> Ping Custom URLs</div>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">URLs to Ping <small class="text-muted">(one per line)</small></label>
          <textarea name="custom_urls" class="form-control font-monospace" rows="6"
            placeholder="https://domain.com/niche/weight-loss/&#10;https://domain.com/product/omega-3/"></textarea>
        </div>
        <button type="submit" name="ping_custom" value="1" class="btn-cms-primary">
          <i class="bi bi-lightning-charge"></i> Ping these URLs
        </button>
      </form>
    </div>
  </div>

  <div class="col-md-6">
    <div class="cms-card">
      <div class="cms-card-title"><i class="bi bi-diagram-3"></i> Sitemap Actions</div>
      <p style="font-size:13px;color:var(--cms-muted);">Total URLs in sitemap: <strong><?= $totalUrls ?></strong></p>
      <div class="d-flex flex-column gap-2">
        <form method="POST">
          <?= csrf_field() ?>
          <button type="submit" name="regen_sitemap" value="1" class="btn-cms-primary w-100">
            <i class="bi bi-arrow-repeat"></i> Regenerate sitemap.xml only
          </button>
        </form>
        <form method="POST">
          <?= csrf_field() ?>
          <button type="submit" name="ping_all" value="1" class="btn-cms-primary w-100"
                  style="background:#198754"
                  onclick="return confirm('Ping ALL <?= $totalUrls ?> URLs to IndexNow?')">
            <i class="bi bi-broadcast"></i> Regenerate + Ping ALL to IndexNow
          </button>
        </form>
      </div>
      <div class="alert alert-warning mt-3" style="font-size:12px;">
        <i class="bi bi-exclamation-triangle"></i>
        Use "Ping ALL" only after major updates. For new pages use "Ping Custom URLs".
      </div>
    </div>

    <div class="cms-card">
      <div class="cms-card-title">Recent Sitemap URLs</div>
      <?php if ($recentUrls): ?>
        <table class="cms-table">
          <thead><tr><th>URL</th><th>Priority</th></tr></thead>
          <tbody>
            <?php foreach ($recentUrls as $u): ?>
            <tr>
              <td style="font-size:12px;word-break:break-all;">
                <a href="<?= h($u['url']) ?>" target="_blank"><?= h($u['url']) ?></a>
              </td>
              <td><?= h($u['priority']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p style="font-size:12px;margin-top:8px;">
          <a href="<?= CMS_URL ?>/pages/sitemap.php">Manage all <?= $totalUrls ?> URLs →</a>
        </p>
      <?php else: ?>
        <p class="text-muted" style="font-size:13px;">No URLs yet. Create niches/products to populate.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.getElementById('tokenInput')?.addEventListener('input', function() {
  document.getElementById('tokenPreview').textContent = this.value || '{token}';
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

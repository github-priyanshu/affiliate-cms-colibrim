<?php
define('IN_CMS', true);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/sitemap-api.php';

auth_check();
$pdo    = db();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (isset($_POST['generate_sitemap'])) {
        $r = sitemap_generate();
        flash_set($r['success'] ? 'success' : 'error', $r['message']);
        redirect(CMS_URL . '/pages/sitemap.php');
    }

    $url    = trim($_POST['url'] ?? '');
    $freq   = $_POST['changefreq'] ?? 'weekly';
    $prio   = (float)($_POST['priority'] ?? 0.5);
    $lastmod = trim($_POST['lastmod'] ?? '') ?: date('Y-m-d');

    if (!$url) { $error = 'URL is required.'; }

    if (!$error) {
        if ($_POST['form_action'] === 'add') {
            try {
                $pdo->prepare('INSERT INTO sitemap_table (url, changefreq, priority, lastmod) VALUES (?,?,?,?)')
                    ->execute([$url, $freq, $prio, $lastmod]);
                sitemap_generate();
                flash_set('success', 'URL added to sitemap.');
                redirect(CMS_URL . '/pages/sitemap.php');
            } catch (PDOException $e) {
                $error = 'URL already exists in sitemap.';
            }
        } else {
            $pdo->prepare('UPDATE sitemap_table SET url=?, changefreq=?, priority=?, lastmod=? WHERE id=?')
                ->execute([$url, $freq, $prio, $lastmod, (int)$_POST['edit_id']]);
            sitemap_generate();
            flash_set('success', 'Sitemap URL updated.');
            redirect(CMS_URL . '/pages/sitemap.php');
        }
    }
}

if ($action === 'delete' && $id) {
    csrf_verify();
    $pdo->prepare('DELETE FROM sitemap_table WHERE id=?')->execute([$id]);
    sitemap_generate();
    flash_set('success', 'URL removed from sitemap.');
    redirect(CMS_URL . '/pages/sitemap.php');
}

$editData = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM sitemap_table WHERE id=?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
    if (!$editData) redirect(CMS_URL . '/pages/sitemap.php');
}

$page    = max(1, (int)($_GET['p'] ?? 1));
$perPage = 25;
$cnt     = $pdo->query('SELECT COUNT(*) FROM sitemap_table')->fetchColumn();
$pg      = paginate($cnt, $perPage, $page);
$urls    = $pdo->query("SELECT * FROM sitemap_table ORDER BY priority DESC, updatedAt DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}")->fetchAll();

$freqOpts = ['always','hourly','daily','weekly','monthly','yearly','never'];
$pageTitle = 'Sitemap URLs';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <h1><i class="bi bi-diagram-3"></i> Sitemap URLs</h1>
  <div class="d-flex gap-2">
    <form method="POST" style="display:inline">
      <?= csrf_field() ?>
      <button type="submit" name="generate_sitemap" value="1" class="btn-cms-primary" style="background:#fd7e14">
        <i class="bi bi-arrow-repeat"></i> Regenerate sitemap.xml
      </button>
    </form>
    <a href="<?= SITE_URL ?>/sitemap.xml" target="_blank" class="btn-cms-primary" style="background:#0d6efd">
      <i class="bi bi-eye"></i> View sitemap.xml
    </a>
    <?php if ($action === 'list'): ?>
      <a href="?action=add" class="btn-cms-primary"><i class="bi bi-plus-circle"></i> Add URL</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($action !== 'list'): ?>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<div class="cms-card" style="max-width:600px;">
  <div class="cms-card-title"><?= $action === 'add' ? 'Add URL' : 'Edit URL' ?></div>
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="form_action" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
    <?php if ($editData): ?><input type="hidden" name="edit_id" value="<?= $editData['id'] ?>"><?php endif; ?>
    <div class="mb-3">
      <label class="form-label">URL *</label>
      <input type="url" name="url" class="form-control" required value="<?= h($editData['url'] ?? '') ?>">
    </div>
    <div class="row g-2">
      <div class="col-sm-4">
        <label class="form-label">Change Freq</label>
        <select name="changefreq" class="form-select">
          <?php foreach ($freqOpts as $f): ?>
            <option value="<?= $f ?>" <?= ($editData['changefreq'] ?? 'weekly') === $f ? 'selected' : '' ?>><?= $f ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label">Priority (0–1)</label>
        <input type="number" name="priority" class="form-control" step="0.1" min="0" max="1"
               value="<?= h($editData['priority'] ?? '0.5') ?>">
      </div>
      <div class="col-sm-4">
        <label class="form-label">Last Modified</label>
        <input type="date" name="lastmod" class="form-control"
               value="<?= h($editData['lastmod'] ?? date('Y-m-d')) ?>">
      </div>
    </div>
    <div class="d-flex gap-2 mt-3">
      <button type="submit" class="btn-cms-primary"><i class="bi bi-check-circle"></i> Save</button>
      <a href="<?= CMS_URL ?>/pages/sitemap.php" class="btn-cms-primary" style="background:#6c757d">Cancel</a>
    </div>
  </form>
</div>
<?php else: ?>

<div class="cms-card">
  <table class="cms-table">
    <thead>
      <tr><th>URL</th><th>Freq</th><th>Priority</th><th>Last Mod</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php if ($urls): foreach ($urls as $u): ?>
      <tr>
        <td style="max-width:380px;word-break:break-all;">
          <a href="<?= h($u['url']) ?>" target="_blank"><?= h($u['url']) ?></a>
        </td>
        <td><?= h($u['changefreq']) ?></td>
        <td><?= h($u['priority']) ?></td>
        <td><?= $u['lastmod'] ?? '—' ?></td>
        <td style="white-space:nowrap;">
          <a href="?action=edit&id=<?= $u['id'] ?>" class="btn-cms-primary btn-cms-sm"><i class="bi bi-pencil"></i></a>
          <a href="?action=delete&id=<?= $u['id'] ?>&csrf_token=<?= csrf_token() ?>"
             class="btn-cms-danger btn-cms-sm" data-confirm="Remove this URL from sitemap?"><i class="bi bi-trash"></i></a>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="5" class="text-center text-muted py-4">No URLs in sitemap yet.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>

  <?php if ($pg['pages'] > 1): ?>
  <div class="cms-pagination">
    <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
      <?php if ($i == $pg['current']): ?>
        <span class="current"><?= $i ?></span>
      <?php else: ?>
        <a href="?p=<?= $i ?>"><?= $i ?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

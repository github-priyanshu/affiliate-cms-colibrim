<?php
define('IN_CMS', true);
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

auth_check();
$pdo    = db();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name      = trim($_POST['slugName'] ?? '');
    $url       = trim($_POST['slugUrl'] ?? '');
    $urldev    = trim($_POST['urldev'] ?? '');
    $shortSlug = trim($_POST['shortSlug'] ?? '') ?: slugify($name);

    if (!$name || !$url) { $error = 'Slug name and URL are required.'; }

    if (!$error) {
        if ($_POST['form_action'] === 'add') {
            try {
                $pdo->prepare('INSERT INTO slug_table (slugName, shortSlug, slugUrl, urldev) VALUES (?,?,?,?)')
                    ->execute([$name, $shortSlug, $url, $urldev]);
                flash_set('success', 'Slug created. Short link: ' . SITE_URL . '/get/' . $shortSlug);
                redirect(CMS_URL . '/pages/slugs.php');
            } catch (PDOException $e) {
                $error = 'That short slug is already in use. Choose a different one.';
            }
        } else {
            try {
                $pdo->prepare('UPDATE slug_table SET slugName=?, shortSlug=?, slugUrl=?, urldev=? WHERE id=?')
                    ->execute([$name, $shortSlug, $url, $urldev, (int)$_POST['edit_id']]);
                flash_set('success', 'Slug updated.');
                redirect(CMS_URL . '/pages/slugs.php');
            } catch (PDOException $e) {
                $error = 'That short slug is already in use. Choose a different one.';
            }
        }
    }
}

if ($action === 'delete' && $id) {
    csrf_verify();
    $pdo->prepare('DELETE FROM slug_table WHERE id=?')->execute([$id]);
    flash_set('success', 'Slug deleted.');
    redirect(CMS_URL . '/pages/slugs.php');
}

$editData = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM slug_table WHERE id=?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
    if (!$editData) redirect(CMS_URL . '/pages/slugs.php');
}

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['p'] ?? 1));
$perPage = 20;
$where   = $search ? 'WHERE slugName LIKE ? OR slugUrl LIKE ? OR shortSlug LIKE ?' : '';
$params  = $search ? ["%$search%", "%$search%", "%$search%"] : [];

$cnt = $pdo->prepare("SELECT COUNT(*) FROM slug_table $where");
$cnt->execute($params);
$pg  = paginate($cnt->fetchColumn(), $perPage, $page);

$stmt = $pdo->prepare("SELECT * FROM slug_table $where ORDER BY createdAt DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$slugs = $stmt->fetchAll();

$pageTitle = $action === 'add' ? 'Add Slug' : ($action === 'edit' ? 'Edit Slug' : 'Slugs');
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($action === 'list'): ?>
<div class="page-header">
  <h1><i class="bi bi-link-45deg"></i> Slug Management <small class="text-muted" style="font-size:13px;font-weight:400;">— short URL shortener (<code>/get/{slug}</code>)</small></h1>
  <a href="?action=add" class="btn-cms-primary"><i class="bi bi-plus-circle"></i> Add Slug</a>
</div>
<div class="alert alert-info" style="font-size:12.5px;">
  <i class="bi bi-info-circle"></i>
  Product short slugs (set on the Products page) redirect via <code><?= SITE_URL ?>/get/{productShortSlug}</code> to the product's Buy Link automatically.
  Use this page only for <strong>custom</strong> short links to arbitrary URLs.
</div>
<div class="cms-card">
  <form method="GET" class="filter-bar">
    <input type="text" name="q" class="form-control" placeholder="Search slugs…" value="<?= h($search) ?>">
    <button type="submit" class="btn-cms-primary"><i class="bi bi-search"></i></button>
    <?php if ($search): ?><a href="?" class="btn-cms-primary" style="background:#6c757d">Clear</a><?php endif; ?>
  </form>
  <table class="cms-table">
    <thead>
      <tr><th>Slug Name</th><th>Short Link</th><th>Destination</th><th>Clicks</th><th>Created</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php if ($slugs): foreach ($slugs as $s): ?>
      <tr>
        <td><strong><?= h($s['slugName']) ?></strong></td>
        <td>
          <a href="<?= SITE_URL ?>/get/<?= h($s['shortSlug']) ?>" target="_blank">
            <code>/get/<?= h($s['shortSlug']) ?></code>
          </a>
        </td>
        <td style="max-width:260px;word-break:break-all;">
          <a href="<?= h($s['slugUrl']) ?>" target="_blank" style="font-size:12px;"><?= h($s['slugUrl']) ?></a>
        </td>
        <td><span class="tag-pill"><?= (int)($s['clickCount'] ?? 0) ?> clicks</span></td>
        <td><?= date('d M Y', strtotime($s['createdAt'])) ?></td>
        <td>
          <a href="?action=edit&id=<?= $s['id'] ?>" class="btn-cms-primary btn-cms-sm"><i class="bi bi-pencil"></i></a>
          <a href="?action=delete&id=<?= $s['id'] ?>&csrf_token=<?= csrf_token() ?>"
             class="btn-cms-danger btn-cms-sm" data-confirm="Delete this slug?"><i class="bi bi-trash"></i></a>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="6" class="text-center text-muted py-4">No custom slugs yet.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<?php else: ?>
<div class="page-header">
  <h1><?= $action === 'add' ? 'Add Slug' : 'Edit Slug' ?></h1>
  <a href="<?= CMS_URL ?>/pages/slugs.php" class="btn-cms-primary" style="background:#6c757d"><i class="bi bi-arrow-left"></i> Back</a>
</div>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<form method="POST">
  <?= csrf_field() ?>
  <input type="hidden" name="form_action" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
  <?php if ($editData): ?><input type="hidden" name="edit_id" value="<?= $editData['id'] ?>"><?php endif; ?>
  <div class="cms-card" style="max-width:600px;">
    <div class="mb-3">
      <label class="form-label">Slug Name *</label>
      <input type="text" name="slugName" class="form-control" required
             data-slug-source="shortSlug"
             value="<?= h($editData['slugName'] ?? '') ?>">
      <div class="form-text">Internal label, e.g. "Black Friday Banner Link"</div>
    </div>
    <div class="mb-3">
      <label class="form-label">Short Slug (used in URL) *</label>
      <input type="text" id="shortSlug" name="shortSlug" class="form-control" required
             value="<?= h($editData['shortSlug'] ?? '') ?>">
      <div class="form-text">Live at: <?= SITE_URL ?>/get/<strong id="shortSlugPreview"><?= h($editData['shortSlug'] ?? '') ?></strong></div>
    </div>
    <div class="mb-3">
      <label class="form-label">Destination URL *</label>
      <input type="url" name="slugUrl" class="form-control" required value="<?= h($editData['slugUrl'] ?? '') ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Dev URL <small class="text-muted">(internal use only, never shown publicly)</small></label>
      <input type="url" name="urldev" class="form-control" value="<?= h($editData['urldev'] ?? '') ?>">
    </div>
    <?php if ($editData): ?>
    <div class="mb-3">
      <label class="form-label">Click Count</label>
      <input type="text" class="form-control" value="<?= (int)($editData['clickCount'] ?? 0) ?>" readonly disabled>
    </div>
    <?php endif; ?>
    <div class="d-flex gap-2">
      <button type="submit" class="btn-cms-primary"><i class="bi bi-check-circle"></i> Save</button>
      <a href="<?= CMS_URL ?>/pages/slugs.php" class="btn-cms-primary" style="background:#6c757d">Cancel</a>
    </div>
  </div>
</form>
<script>
document.getElementById('shortSlug')?.addEventListener('input', function() {
  document.getElementById('shortSlugPreview').textContent = this.value;
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

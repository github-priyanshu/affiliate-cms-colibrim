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
    $name  = trim($_POST['productUsedFor'] ?? '');
    $slug  = trim($_POST['slug'] ?? '') ?: slugify($name);
    $html  = trim($_POST['additionalHTMLText'] ?? '');

    if (!$name) { $error = 'Tag name is required.'; }

    if (!$error) {
        if ($_POST['form_action'] === 'add') {
            try {
                $pdo->prepare('INSERT INTO productUsedFor_table (productUsedFor, slug, additionalHTMLText) VALUES (?,?,?)')
                    ->execute([$name, $slug, $html]);
                flash_set('success', 'Tag "' . $name . '" created.');
                redirect(CMS_URL . '/pages/used-for.php');
            } catch (PDOException $e) {
                $error = 'Tag name or slug already exists.';
            }
        } else {
            try {
                $pdo->prepare('UPDATE productUsedFor_table SET productUsedFor=?, slug=?, additionalHTMLText=? WHERE id=?')
                    ->execute([$name, $slug, $html, (int)$_POST['edit_id']]);
                flash_set('success', 'Tag updated.');
                redirect(CMS_URL . '/pages/used-for.php');
            } catch (PDOException $e) {
                $error = 'Tag name or slug already exists.';
            }
        }
    }
}

if ($action === 'delete' && $id) {
    csrf_verify();
    $pdo->prepare('DELETE FROM productUsedFor_table WHERE id=?')->execute([$id]);
    flash_set('success', 'Tag deleted.');
    redirect(CMS_URL . '/pages/used-for.php');
}

$editData = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM productUsedFor_table WHERE id=?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
    if (!$editData) redirect(CMS_URL . '/pages/used-for.php');
}

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['p'] ?? 1));
$perPage = 20;
$where   = $search ? 'WHERE productUsedFor LIKE ?' : '';
$params  = $search ? ["%$search%"] : [];

$cnt = $pdo->prepare("SELECT COUNT(*) FROM productUsedFor_table $where");
$cnt->execute($params);
$pg  = paginate($cnt->fetchColumn(), $perPage, $page);

$stmt = $pdo->prepare("SELECT t.*, COUNT(p.productId) as usageCount
                        FROM productUsedFor_table t
                        LEFT JOIN product_usedfor_pivot p ON t.id = p.usedForId
                        $where GROUP BY t.id ORDER BY t.productUsedFor LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$tags = $stmt->fetchAll();

$pageTitle = $action === 'add' ? 'Add Tag' : ($action === 'edit' ? 'Edit Tag' : 'Used For Tags');
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($action === 'list'): ?>
<div class="page-header">
  <h1><i class="bi bi-tags"></i> Used For Tags</h1>
  <a href="?action=add" class="btn-cms-primary"><i class="bi bi-plus-circle"></i> Add Tag</a>
</div>

<div class="cms-card">
  <form method="GET" class="filter-bar">
    <input type="text" name="q" class="form-control" placeholder="Search tags…" value="<?= h($search) ?>">
    <button type="submit" class="btn-cms-primary"><i class="bi bi-search"></i></button>
    <?php if ($search): ?><a href="?" class="btn-cms-primary" style="background:#6c757d">Clear</a><?php endif; ?>
  </form>

  <table class="cms-table">
    <thead>
      <tr><th>Tag Name</th><th>Slug</th><th>Used In</th><th>Created</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php if ($tags): foreach ($tags as $t): ?>
      <tr>
        <td><strong><?= h($t['productUsedFor']) ?></strong></td>
        <td><code><?= h($t['slug']) ?></code></td>
        <td><span class="tag-pill"><?= $t['usageCount'] ?> product(s)</span></td>
        <td><?= date('d M Y', strtotime($t['createdAt'])) ?></td>
        <td style="white-space:nowrap;">
          <a href="?action=edit&id=<?= $t['id'] ?>" class="btn-cms-primary btn-cms-sm"><i class="bi bi-pencil"></i></a>
          <a href="?action=delete&id=<?= $t['id'] ?>&csrf_token=<?= csrf_token() ?>"
             class="btn-cms-danger btn-cms-sm"
             data-confirm="Delete tag '<?= h($t['productUsedFor']) ?>'?">
            <i class="bi bi-trash"></i>
          </a>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="5" class="text-center text-muted py-4">No tags found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<?php else: ?>
<div class="page-header">
  <h1><?= $action === 'add' ? '<i class="bi bi-plus-circle"></i> Add Tag' : '<i class="bi bi-pencil"></i> Edit Tag' ?></h1>
  <a href="<?= CMS_URL ?>/pages/used-for.php" class="btn-cms-primary" style="background:#6c757d"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>

<form method="POST">
  <?= csrf_field() ?>
  <input type="hidden" name="form_action" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
  <?php if ($editData): ?><input type="hidden" name="edit_id" value="<?= $editData['id'] ?>"><?php endif; ?>

  <div class="cms-card" style="max-width:600px;">
    <div class="mb-3">
      <label class="form-label">Tag Name *</label>
      <input type="text" name="productUsedFor" class="form-control" required
             data-slug-source="slug"
             value="<?= h($editData['productUsedFor'] ?? '') ?>">
      <div class="form-text">e.g. Weight Loss, Skin Care, Dental Health</div>
    </div>
    <div class="mb-3">
      <label class="form-label">Slug</label>
      <input type="text" id="slug" name="slug" class="form-control"
             value="<?= h($editData['slug'] ?? '') ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Additional HTML (for tag landing page)</label>
      <textarea name="additionalHTMLText" class="form-control auto-height" rows="4"><?= h($editData['additionalHTMLText'] ?? '') ?></textarea>
    </div>
    <div class="d-flex gap-2">
      <button type="submit" class="btn-cms-primary">
        <i class="bi bi-check-circle"></i> <?= $action === 'add' ? 'Create Tag' : 'Update Tag' ?>
      </button>
      <a href="<?= CMS_URL ?>/pages/used-for.php" class="btn-cms-primary" style="background:#6c757d">Cancel</a>
    </div>
  </div>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

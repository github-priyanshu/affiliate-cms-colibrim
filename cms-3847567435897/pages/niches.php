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

// ---- HANDLE POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $nicheName    = trim($_POST['nicheName'] ?? '');
    $nicheSlug    = trim($_POST['nicheSlug'] ?? '') ?: slugify($nicheName);
    $tagLine      = trim($_POST['nicheTagLine'] ?? '');
    $colorTheme   = trim($_POST['nicheColorTheme'] ?? '#2d7a4f');
    $detail       = trim($_POST['nicheDetail'] ?? '');
    $additionalHTML = trim($_POST['nicheAdditionalHTMLText'] ?? '');
    $metaTitle    = trim($_POST['metaTitle'] ?? '');
    $metaDesc     = trim($_POST['metaDescription'] ?? '');
    $metaKw       = trim($_POST['metaKeywords'] ?? '');
    $activeStatus = isset($_POST['activeStatus']) ? 1 : 0;

    if (!$nicheName) { $error = 'Niche name is required.'; }

    if (!$error) {
        // Handle image upload
        $nicheImage = $_POST['existingImage'] ?? '';
        if (!empty($_FILES['nicheImage']['name'])) {
            $uploaded = upload_image($_FILES['nicheImage'], 'niches', $nicheImage ? basename($nicheImage) : null);
            if ($uploaded === false) {
                $error = 'Image upload failed. Max 5MB, jpg/png/webp/gif only.';
            } else {
                $nicheImage = $uploaded;
            }
        }
    }

    if (!$error) {
        if ($_POST['form_action'] === 'add') {
            try {
                $pdo->prepare('INSERT INTO niche_table
                    (nicheName,nicheSlug,nicheTagLine,nicheImage,nicheColorTheme,nicheDetail,
                     nicheAdditionalHTMLText,metaTitle,metaDescription,metaKeywords,activeStatus)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$nicheName,$nicheSlug,$tagLine,$nicheImage,$colorTheme,
                           $detail,$additionalHTML,$metaTitle,$metaDesc,$metaKw,$activeStatus]);
                $newId = $pdo->lastInsertId();

                // Add to sitemap
                $url = SITE_URL . '/niche/' . $nicheSlug . '/';
                sitemap_upsert($url, 'weekly', 0.8);
                sitemap_generate();

                flash_set('success', 'Niche "' . $nicheName . '" created.');
                redirect(CMS_URL . '/pages/niches.php');
            } catch (PDOException $e) {
                $error = 'Slug or name already exists. Use a unique value.';
            }
        } else {
            $editId = (int)$_POST['edit_id'];
            try {
                $pdo->prepare('UPDATE niche_table SET
                    nicheName=?,nicheSlug=?,nicheTagLine=?,nicheImage=?,nicheColorTheme=?,nicheDetail=?,
                    nicheAdditionalHTMLText=?,metaTitle=?,metaDescription=?,metaKeywords=?,activeStatus=?
                    WHERE id=?')
                ->execute([$nicheName,$nicheSlug,$tagLine,$nicheImage,$colorTheme,
                           $detail,$additionalHTML,$metaTitle,$metaDesc,$metaKw,$activeStatus,$editId]);

                $url = SITE_URL . '/niche/' . $nicheSlug . '/';
                sitemap_upsert($url, 'weekly', 0.8);
                sitemap_generate();

                flash_set('success', 'Niche updated.');
                redirect(CMS_URL . '/pages/niches.php');
            } catch (PDOException $e) {
                $error = 'Slug or name already exists. Use a unique value.';
            }
        }
    }
}

// ---- HANDLE DELETE ----
if ($action === 'delete' && $id) {
    csrf_verify();
    $niche = $pdo->prepare('SELECT * FROM niche_table WHERE id=?');
    $niche->execute([$id]);
    $niche = $niche->fetch();
    if ($niche) {
        $pdo->prepare('DELETE FROM niche_table WHERE id=?')->execute([$id]);
        // Remove from sitemap
        sitemap_delete(SITE_URL . '/niche/' . $niche['nicheSlug'] . '/');
        sitemap_generate();
        flash_set('success', 'Niche deleted.');
    }
    redirect(CMS_URL . '/pages/niches.php');
}

// ---- LOAD FOR EDIT ----
$editData = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM niche_table WHERE id=?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
    if (!$editData) redirect(CMS_URL . '/pages/niches.php');
}

// ---- LIST DATA ----
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['p'] ?? 1));
$perPage = 15;

$where  = $search ? 'WHERE nicheName LIKE ? OR nicheTagLine LIKE ?' : '';
$params = $search ? ["%$search%", "%$search%"] : [];

$total  = $pdo->prepare("SELECT COUNT(*) FROM niche_table $where");
$total->execute($params);
$pg     = paginate($total->fetchColumn(), $perPage, $page);

$stmt = $pdo->prepare("SELECT * FROM niche_table $where ORDER BY createdAt DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$niches = $stmt->fetchAll();

$pageTitle = ($action === 'add') ? 'Add Niche' : (($action === 'edit') ? 'Edit Niche' : 'Niches');
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($action === 'list'): ?>
<!-- ==================== LIST ==================== -->
<div class="page-header">
  <h1><i class="bi bi-grid-3x3-gap"></i> Niches</h1>
  <a href="?action=add" class="btn-cms-primary"><i class="bi bi-plus-circle"></i> Add Niche</a>
</div>

<div class="cms-card">
  <form method="GET" class="filter-bar">
    <input type="hidden" name="action" value="list">
    <input type="text" name="q" class="form-control" placeholder="Search niches…" value="<?= h($search) ?>">
    <button type="submit" class="btn-cms-primary"><i class="bi bi-search"></i></button>
    <?php if ($search): ?><a href="?" class="btn-cms-primary" style="background:#6c757d">Clear</a><?php endif; ?>
  </form>

  <table class="cms-table">
    <thead>
      <tr>
        <th>Image</th>
        <th>Name</th>
        <th>Slug</th>
        <th>Color</th>
        <th>Status</th>
        <th>Created</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php if ($niches): ?>
      <?php foreach ($niches as $n): ?>
      <tr>
        <td>
          <?php if ($n['nicheImage']): ?>
            <img src="<?= UPLOAD_URL . '/' . h($n['nicheImage']) ?>" class="thumb" alt="">
          <?php else: ?>
            <div class="thumb" style="background:#e9ecef;display:flex;align-items:center;justify-content:center;"><i class="bi bi-image text-muted"></i></div>
          <?php endif; ?>
        </td>
        <td>
          <strong><?= h($n['nicheName']) ?></strong>
          <?php if ($n['nicheTagLine']): ?><br><small class="text-muted"><?= h($n['nicheTagLine']) ?></small><?php endif; ?>
        </td>
        <td><code><?= h($n['nicheSlug']) ?></code></td>
        <td>
          <span class="color-swatch" style="background:<?= h($n['nicheColorTheme']) ?>"></span>
          <?= h($n['nicheColorTheme']) ?>
        </td>
        <td><?= $n['activeStatus'] ? '<span class="badge-active">Active</span>' : '<span class="badge-inactive">Inactive</span>' ?></td>
        <td><?= date('d M Y', strtotime($n['createdAt'])) ?></td>
        <td style="white-space:nowrap;">
          <a href="?action=edit&id=<?= $n['id'] ?>" class="btn-cms-primary btn-cms-sm"><i class="bi bi-pencil"></i></a>
          <a href="<?= SITE_URL ?>/niche/<?= h($n['nicheSlug']) ?>/" target="_blank" class="btn-cms-primary btn-cms-sm" style="background:#0d6efd"><i class="bi bi-eye"></i></a>
          <a href="?action=delete&id=<?= $n['id'] ?>&csrf_token=<?= csrf_token() ?>"
             class="btn-cms-danger btn-cms-sm"
             data-confirm="Delete niche '<?= h($n['nicheName']) ?>'? Products in this niche will be unlinked.">
            <i class="bi bi-trash"></i>
          </a>
        </td>
      </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="7" class="text-center text-muted py-4">No niches found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>

  <!-- Pagination -->
  <?php if ($pg['pages'] > 1): ?>
  <div class="cms-pagination">
    <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
      <?php if ($i == $pg['current']): ?>
        <span class="current"><?= $i ?></span>
      <?php else: ?>
        <a href="?<?= http_build_query(['q' => $search, 'p' => $i]) ?>"><?= $i ?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php else: ?>
<!-- ==================== ADD / EDIT FORM ==================== -->
<div class="page-header">
  <h1><?= $action === 'add' ? '<i class="bi bi-plus-circle"></i> Add Niche' : '<i class="bi bi-pencil"></i> Edit Niche' ?></h1>
  <a href="<?= CMS_URL ?>/pages/niches.php" class="btn-cms-primary" style="background:#6c757d">
    <i class="bi bi-arrow-left"></i> Back
  </a>
</div>

<?php if ($error): ?>
  <div class="alert alert-danger"><?= h($error) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="form_action" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
  <?php if ($editData): ?><input type="hidden" name="edit_id" value="<?= $editData['id'] ?>"><?php endif; ?>
  <input type="hidden" name="existingImage" value="<?= h($editData['nicheImage'] ?? '') ?>">

  <div class="row g-3">
    <div class="col-md-8">
      <div class="cms-card">
        <div class="cms-card-title">Basic Info</div>
        <div class="mb-3">
          <label class="form-label">Niche Name *</label>
          <input type="text" name="nicheName" class="form-control" required
                 data-slug-source="nicheSlug"
                 value="<?= h($editData['nicheName'] ?? $_POST['nicheName'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Slug *</label>
          <input type="text" id="nicheSlug" name="nicheSlug" class="form-control" required
                 value="<?= h($editData['nicheSlug'] ?? $_POST['nicheSlug'] ?? '') ?>">
          <div class="form-text">URL: <?= SITE_URL ?>/niche/<strong id="slugPreview"><?= h($editData['nicheSlug'] ?? '') ?></strong>/</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Tag Line</label>
          <input type="text" name="nicheTagLine" class="form-control"
                 value="<?= h($editData['nicheTagLine'] ?? $_POST['nicheTagLine'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Detail / Description</label>
          <textarea name="nicheDetail" class="form-control auto-height" rows="5"><?= h($editData['nicheDetail'] ?? $_POST['nicheDetail'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Additional HTML (shown at bottom of niche page)</label>
          <textarea name="nicheAdditionalHTMLText" class="form-control auto-height" rows="4"><?= h($editData['nicheAdditionalHTMLText'] ?? $_POST['nicheAdditionalHTMLText'] ?? '') ?></textarea>
          <div class="form-text">You can use HTML here. It will be rendered as-is on the frontend.</div>
        </div>
      </div>

      <div class="cms-card">
        <div class="cms-card-title">SEO</div>
        <div class="mb-3">
          <label class="form-label">Meta Title <small class="text-muted">(60 chars ideal)</small></label>
          <input type="text" name="metaTitle" class="form-control" maxlength="160"
                 value="<?= h($editData['metaTitle'] ?? $_POST['metaTitle'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Meta Description <small class="text-muted">(160 chars ideal)</small></label>
          <textarea name="metaDescription" class="form-control" rows="2" maxlength="320"><?= h($editData['metaDescription'] ?? $_POST['metaDescription'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Meta Keywords <small class="text-muted">(comma separated)</small></label>
          <input type="text" name="metaKeywords" class="form-control"
                 value="<?= h($editData['metaKeywords'] ?? $_POST['metaKeywords'] ?? '') ?>">
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="cms-card">
        <div class="cms-card-title">Settings</div>
        <div class="mb-3">
          <label class="form-label">Color Theme</label>
          <div class="d-flex align-items-center gap-2">
            <input type="color" id="nicheColorTheme" name="nicheColorTheme"
                   value="<?= h($editData['nicheColorTheme'] ?? '#2d7a4f') ?>" class="form-control form-control-color">
            <span id="nicheColorTheme_label"><?= h($editData['nicheColorTheme'] ?? '#2d7a4f') ?></span>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Status</label>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="activeStatus" name="activeStatus"
                   <?= ($editData['activeStatus'] ?? 1) ? 'checked' : '' ?>>
            <label class="form-check-label" for="activeStatus">Active</label>
          </div>
        </div>
      </div>

      <div class="cms-card">
        <div class="cms-card-title">Niche Image</div>
        <?php if (!empty($editData['nicheImage'])): ?>
          <img src="<?= UPLOAD_URL . '/' . h($editData['nicheImage']) ?>"
               style="width:100%;border-radius:6px;margin-bottom:10px;" alt="">
          <div class="form-text mb-2">Upload new image to replace.</div>
        <?php endif; ?>
        <input type="file" name="nicheImage" class="form-control" accept="image/*">
        <div class="form-text">Max 5MB. JPG, PNG, WEBP, GIF.</div>
      </div>
    </div>
  </div>

  <div class="d-flex gap-2 mt-2 mb-4">
    <button type="submit" class="btn-cms-primary">
      <i class="bi bi-check-circle"></i> <?= $action === 'add' ? 'Create Niche' : 'Update Niche' ?>
    </button>
    <a href="<?= CMS_URL ?>/pages/niches.php" class="btn-cms-primary" style="background:#6c757d">Cancel</a>
  </div>
</form>

<script>
// Live slug preview
document.getElementById('nicheSlug')?.addEventListener('input', function() {
  document.getElementById('slugPreview').textContent = this.value;
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

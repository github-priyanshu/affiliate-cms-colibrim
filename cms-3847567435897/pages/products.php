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

// ---- All niches and tags for dropdowns ----
$allNiches = $pdo->query('SELECT id, nicheName FROM niche_table WHERE activeStatus=1 ORDER BY nicheName')->fetchAll();
$allTags   = $pdo->query('SELECT id, productUsedFor FROM productUsedFor_table ORDER BY productUsedFor')->fetchAll();

// ---- HANDLE POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $data = [
        'productName'              => trim($_POST['productName'] ?? ''),
        'productTagLine'           => trim($_POST['productTagLine'] ?? ''),
        'productNiche'             => (int)($_POST['productNiche'] ?? 0) ?: null,
        'productDescription'       => trim($_POST['productDescription'] ?? ''),
        'productSalesPageLink'     => trim($_POST['productSalesPageLink'] ?? ''),
        'productEducationalPageLink' => trim($_POST['productEducationalPageLink'] ?? ''),
        'productBuyLink'           => trim($_POST['productBuyLink'] ?? ''),
        'productShortSlug'         => trim($_POST['productShortSlug'] ?? ''),
        'sarvabhiReviewScore'      => $_POST['sarvabhiReviewScore'] !== '' ? (float)$_POST['sarvabhiReviewScore'] : null,
        'productPrice'             => $_POST['productPrice'] !== '' ? (float)$_POST['productPrice'] : null,
        'productRating'            => $_POST['productRating'] !== '' ? (float)$_POST['productRating'] : null,
        'productReviewCount'       => (int)($_POST['productReviewCount'] ?? 0),
        'liveOffer'                => trim($_POST['liveOffer'] ?? ''),
        'activeStatus'             => isset($_POST['activeStatus']) ? 1 : 0,
    ];
    $selectedTags = array_map('intval', $_POST['usedForTags'] ?? []);

    if (!$data['productName'])      $error = 'Product name is required.';
    if (!$data['productShortSlug']) {
        $data['productShortSlug'] = slugify($data['productName']);
    }

    if (!$error) {
        // Image
        $featuredImage = $_POST['existingImage'] ?? '';
        if (!empty($_FILES['productFeaturedImage']['name'])) {
            $up = upload_image($_FILES['productFeaturedImage'], 'products', $featuredImage ? basename($featuredImage) : null);
            if ($up === false) { $error = 'Image upload failed.'; }
            else { $featuredImage = $up; }
        }
    }

    if (!$error) {
        if ($_POST['form_action'] === 'add') {
            try {
                $pdo->prepare('INSERT INTO product_table
                    (productName,productTagLine,productNiche,productDescription,productSalesPageLink,
                     productEducationalPageLink,productBuyLink,productShortSlug,sarvabhiReviewScore,
                     productFeaturedImage,productPrice,productRating,productReviewCount,liveOffer,activeStatus)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([
                    $data['productName'], $data['productTagLine'], $data['productNiche'],
                    $data['productDescription'], $data['productSalesPageLink'],
                    $data['productEducationalPageLink'], $data['productBuyLink'],
                    $data['productShortSlug'], $data['sarvabhiReviewScore'],
                    $featuredImage, $data['productPrice'], $data['productRating'],
                    $data['productReviewCount'], $data['liveOffer'], $data['activeStatus']
                ]);
                $newId = (int)$pdo->lastInsertId();
                // Save tags
                saveTags($pdo, $newId, $selectedTags);
                // Sitemap
                sitemap_upsert($data['productEducationalPageLink'], 'weekly', 0.7);
                sitemap_generate();
                flash_set('success', 'Product created.');
                redirect(CMS_URL . '/pages/products.php');
            } catch (PDOException $e) {
                $error = 'Slug already exists or DB error: ' . $e->getMessage();
            }
        } else {
            $editId = (int)$_POST['edit_id'];
            try {
                $pdo->prepare('UPDATE product_table SET
                    productName=?,productTagLine=?,productNiche=?,productDescription=?,productSalesPageLink=?,
                    productEducationalPageLink=?,productBuyLink=?,productShortSlug=?,sarvabhiReviewScore=?,
                    productFeaturedImage=?,productPrice=?,productRating=?,productReviewCount=?,liveOffer=?,activeStatus=?
                    WHERE id=?')
                ->execute([
                    $data['productName'], $data['productTagLine'], $data['productNiche'],
                    $data['productDescription'], $data['productSalesPageLink'],
                    $data['productEducationalPageLink'], $data['productBuyLink'],
                    $data['productShortSlug'], $data['sarvabhiReviewScore'],
                    $featuredImage, $data['productPrice'], $data['productRating'],
                    $data['productReviewCount'], $data['liveOffer'], $data['activeStatus'], $editId
                ]);
                saveTags($pdo, $editId, $selectedTags);
                sitemap_upsert($data['productEducationalPageLink'], 'weekly', 0.7);
                sitemap_generate();
                flash_set('success', 'Product updated.');
                redirect(CMS_URL . '/pages/products.php');
            } catch (PDOException $e) {
                $error = 'Slug already exists or DB error: ' . $e->getMessage();
            }
        }
    }
}

// ---- DELETE ----
if ($action === 'delete' && $id) {
    csrf_verify();
    $p = $pdo->prepare('SELECT productShortSlug FROM product_table WHERE id=?');
    $p->execute([$id]);
    $p = $p->fetch();
    if ($p) {
        $pdo->prepare('DELETE FROM product_table WHERE id=?')->execute([$id]);
        sitemap_delete($p['productEducationalPageLink']);
        sitemap_generate();
        flash_set('success', 'Product deleted.');
    }
    redirect(CMS_URL . '/pages/products.php');
}

// ---- LOAD FOR EDIT ----
$editData    = null;
$editTagIds  = [];
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM product_table WHERE id=?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
    if (!$editData) redirect(CMS_URL . '/pages/products.php');
    $ts = $pdo->prepare('SELECT usedForId FROM product_usedfor_pivot WHERE productId=?');
    $ts->execute([$id]);
    $editTagIds = array_column($ts->fetchAll(), 'usedForId');
}

// ---- TAG SAVE HELPER ----
function saveTags(PDO $pdo, int $productId, array $tagIds): void {
    $pdo->prepare('DELETE FROM product_usedfor_pivot WHERE productId=?')->execute([$productId]);
    if ($tagIds) {
        $stmt = $pdo->prepare('INSERT IGNORE INTO product_usedfor_pivot (productId, usedForId) VALUES (?,?)');
        foreach ($tagIds as $tid) { $stmt->execute([$productId, $tid]); }
    }
}

// ---- LIST DATA ----
$search  = trim($_GET['q'] ?? '');
$nicheF  = (int)($_GET['niche'] ?? 0);
$page    = max(1, (int)($_GET['p'] ?? 1));
$perPage = 15;

$conds  = [];
$params = [];
if ($search) { $conds[] = '(p.productName LIKE ? OR p.productShortSlug LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($nicheF) { $conds[] = 'p.productNiche = ?'; $params[] = $nicheF; }
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$cnt = $pdo->prepare("SELECT COUNT(*) FROM product_table p $where");
$cnt->execute($params);
$pg = paginate($cnt->fetchColumn(), $perPage, $page);

$stmt = $pdo->prepare("SELECT p.*, n.nicheName FROM product_table p
                        LEFT JOIN niche_table n ON p.productNiche = n.id
                        $where ORDER BY p.createdAt DESC LIMIT {$pg['perPage']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Fetch tags for listed products
$prodIds = array_column($products, 'id');
$tagMap  = [];
if ($prodIds) {
    $in  = implode(',', array_fill(0, count($prodIds), '?'));
    $ts  = $pdo->prepare("SELECT pup.productId, uf.productUsedFor
                           FROM product_usedfor_pivot pup
                           JOIN productUsedFor_table uf ON pup.usedForId=uf.id
                           WHERE pup.productId IN ($in)");
    $ts->execute($prodIds);
    foreach ($ts->fetchAll() as $row) {
        $tagMap[$row['productId']][] = $row['productUsedFor'];
    }
}

$pageTitle = ($action === 'add') ? 'Add Product' : (($action === 'edit') ? 'Edit Product' : 'Products');
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($action === 'list'): ?>
<!-- ==================== LIST ==================== -->
<div class="page-header">
  <h1><i class="bi bi-box-seam"></i> Products</h1>
  <a href="?action=add" class="btn-cms-primary"><i class="bi bi-plus-circle"></i> Add Product</a>
</div>

<div class="cms-card">
  <form method="GET" class="filter-bar">
    <input type="hidden" name="action" value="list">
    <input type="text" name="q" class="form-control" placeholder="Search products…" value="<?= h($search) ?>">
    <select name="niche" class="form-select" style="max-width:200px;">
      <option value="">All Niches</option>
      <?php foreach ($allNiches as $n): ?>
        <option value="<?= $n['id'] ?>" <?= $nicheF == $n['id'] ? 'selected' : '' ?>><?= h($n['nicheName']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-cms-primary"><i class="bi bi-search"></i></button>
    <?php if ($search || $nicheF): ?><a href="?" class="btn-cms-primary" style="background:#6c757d">Clear</a><?php endif; ?>
    <span class="ms-auto text-muted" style="font-size:12px;"><?= $pg['total'] ?> product(s)</span>
  </form>

  <table class="cms-table">
    <thead>
      <tr>
        <th>Image</th>
        <th>Product</th>
        <th>Niche</th>
        <th>Tags</th>
        <th>Price</th>
        <th>Score</th>
        <th>Clicks</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php if ($products): foreach ($products as $p): ?>
      <tr>
        <td>
          <?php if ($p['productFeaturedImage']): ?>
            <img src="<?= UPLOAD_URL . '/' . h($p['productFeaturedImage']) ?>" class="thumb" alt="">
          <?php else: ?>
            <div class="thumb" style="background:#e9ecef;display:flex;align-items:center;justify-content:center;"><i class="bi bi-image text-muted"></i></div>
          <?php endif; ?>
        </td>
        <td>
          <strong><?= h($p['productName']) ?></strong><br>
          <code style="font-size:11px"><?= h($p['productShortSlug']) ?></code>
        </td>
        <td><?= h($p['nicheName'] ?? '—') ?></td>
        <td>
          <?php foreach ($tagMap[$p['id']] ?? [] as $tag): ?>
            <span class="tag-pill"><?= h($tag) ?></span>
          <?php endforeach; ?>
        </td>
        <td><?= $p['productPrice'] !== null ? '$' . number_format((float)$p['productPrice'], 2) : '—' ?></td>
        <td><?= $p['sarvabhiReviewScore'] !== null ? '<strong>' . $p['sarvabhiReviewScore'] . '</strong>/10' : '—' ?></td>
        <td><span class="tag-pill"><?= (int)($p['clickCount'] ?? 0) ?> clicks</span></td>
        <td><?= $p['activeStatus'] ? '<span class="badge-active">Active</span>' : '<span class="badge-inactive">Inactive</span>' ?></td>
        <td style="white-space:nowrap;">
          <a href="?action=edit&id=<?= $p['id'] ?>" class="btn-cms-primary btn-cms-sm"><i class="bi bi-pencil"></i></a>
          <a href="<?= SITE_URL ?>/get/<?= h($p['productShortSlug']) ?>" target="_blank" class="btn-cms-primary btn-cms-sm" style="background:#0d6efd" title="Test short link"><i class="bi bi-link-45deg"></i></a>
          <a href="?action=delete&id=<?= $p['id'] ?>&csrf_token=<?= csrf_token() ?>"
             class="btn-cms-danger btn-cms-sm"
             data-confirm="Delete '<?= h($p['productName']) ?>'? This cannot be undone.">
            <i class="bi bi-trash"></i>
          </a>
        </td>
      </tr>
    <?php endforeach; else: ?>
      <tr><td colspan="8" class="text-center text-muted py-4">No products found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>

  <?php if ($pg['pages'] > 1): ?>
  <div class="cms-pagination">
    <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
      <?php if ($i == $pg['current']): ?>
        <span class="current"><?= $i ?></span>
      <?php else: ?>
        <a href="?<?= http_build_query(['q'=>$search,'niche'=>$nicheF,'p'=>$i]) ?>"><?= $i ?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php else: ?>
<!-- ==================== ADD / EDIT FORM ==================== -->
<div class="page-header">
  <h1><?= $action === 'add' ? '<i class="bi bi-plus-circle"></i> Add Product' : '<i class="bi bi-pencil"></i> Edit Product' ?></h1>
  <a href="<?= CMS_URL ?>/pages/products.php" class="btn-cms-primary" style="background:#6c757d">
    <i class="bi bi-arrow-left"></i> Back
  </a>
</div>

<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>

<form method="POST" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="form_action" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
  <?php if ($editData): ?><input type="hidden" name="edit_id" value="<?= $editData['id'] ?>"><?php endif; ?>
  <input type="hidden" name="existingImage" value="<?= h($editData['productFeaturedImage'] ?? '') ?>">

  <div class="row g-3">
    <div class="col-md-8">
      <div class="cms-card">
        <div class="cms-card-title">Basic Info</div>
        <div class="mb-3">
          <label class="form-label">Product Name *</label>
          <input type="text" name="productName" class="form-control" required
                 data-slug-source="productShortSlug"
                 value="<?= h($editData['productName'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Short Slug *</label>
          <input type="text" id="productShortSlug" name="productShortSlug" class="form-control" required
                 value="<?= h($editData['productShortSlug'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Tag Line</label>
          <input type="text" name="productTagLine" class="form-control"
                 value="<?= h($editData['productTagLine'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Description</label>
          <textarea name="productDescription" class="form-control auto-height" rows="6"><?= h($editData['productDescription'] ?? '') ?></textarea>
        </div>
      </div>

      <div class="cms-card">
        <div class="cms-card-title">Links</div>
        <div class="mb-3">
          <label class="form-label">Sales Page Link</label>
          <input type="url" name="productSalesPageLink" class="form-control"
                 value="<?= h($editData['productSalesPageLink'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Educational Page Link</label>
          <input type="url" name="productEducationalPageLink" class="form-control"
                 value="<?= h($editData['productEducationalPageLink'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Buy Link</label>
          <input type="url" name="productBuyLink" class="form-control"
                 value="<?= h($editData['productBuyLink'] ?? '') ?>">
        </div>
      </div>

      <div class="cms-card">
        <div class="cms-card-title">Ratings & Offers</div>
        <div class="row g-3">
          <div class="col-sm-4">
            <label class="form-label">Sarvabhi Review Score <small class="text-muted">(0–10)</small></label>
            <input type="number" name="sarvabhiReviewScore" class="form-control" step="0.1" min="0" max="10"
                   value="<?= h($editData['sarvabhiReviewScore'] ?? '') ?>">
          </div>
          <div class="col-sm-4">
            <label class="form-label">Product Rating <small class="text-muted">(0–5)</small></label>
            <input type="number" name="productRating" class="form-control" step="0.01" min="0" max="5"
                   value="<?= h($editData['productRating'] ?? '') ?>">
          </div>
          <div class="col-sm-4">
            <label class="form-label">Review Count</label>
            <input type="number" name="productReviewCount" class="form-control" min="0"
                   value="<?= h($editData['productReviewCount'] ?? '0') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label">Price ($)</label>
            <input type="number" name="productPrice" class="form-control" step="0.01" min="0"
                   value="<?= h($editData['productPrice'] ?? '') ?>">
          </div>
          <div class="col-sm-6">
            <label class="form-label">Live Offer Text</label>
            <input type="text" name="liveOffer" class="form-control"
                   value="<?= h($editData['liveOffer'] ?? '') ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="cms-card">
        <div class="cms-card-title">Niche & Tags</div>
        <div class="mb-3">
          <label class="form-label">Niche</label>
          <select name="productNiche" class="form-select">
            <option value="">— No Niche —</option>
            <?php foreach ($allNiches as $n): ?>
              <option value="<?= $n['id'] ?>"
                <?= ($editData['productNiche'] ?? null) == $n['id'] ? 'selected' : '' ?>>
                <?= h($n['nicheName']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Used For (Tags)</label>
          <div style="max-height:200px;overflow-y:auto;border:1px solid var(--cms-border);border-radius:6px;padding:10px;">
            <?php foreach ($allTags as $t): ?>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="usedForTags[]"
                       id="tag_<?= $t['id'] ?>" value="<?= $t['id'] ?>"
                       <?= in_array($t['id'], $editTagIds) ? 'checked' : '' ?>>
                <label class="form-check-label" for="tag_<?= $t['id'] ?>">
                  <?= h($t['productUsedFor']) ?>
                </label>
              </div>
            <?php endforeach; ?>
            <?php if (!$allTags): ?>
              <p class="text-muted" style="font-size:12px;">No tags yet. <a href="<?= CMS_URL ?>/pages/used-for.php?action=add">Add tags</a></p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="cms-card">
        <div class="cms-card-title">Featured Image</div>
        <?php if (!empty($editData['productFeaturedImage'])): ?>
          <img src="<?= UPLOAD_URL . '/' . h($editData['productFeaturedImage']) ?>"
               style="width:100%;border-radius:6px;margin-bottom:10px;" alt="">
        <?php endif; ?>
        <input type="file" name="productFeaturedImage" class="form-control" accept="image/*">
        <div class="form-text">Max 5MB. JPG, PNG, WEBP, GIF.</div>
      </div>

      <div class="cms-card">
        <div class="cms-card-title">Status</div>
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" id="activeStatus" name="activeStatus"
                 <?= ($editData['activeStatus'] ?? 1) ? 'checked' : '' ?>>
          <label class="form-check-label" for="activeStatus">Active (visible on frontend)</label>
        </div>
      </div>
    </div>
  </div>

  <div class="d-flex gap-2 mt-2 mb-4">
    <button type="submit" class="btn-cms-primary">
      <i class="bi bi-check-circle"></i> <?= $action === 'add' ? 'Create Product' : 'Update Product' ?>
    </button>
    <a href="<?= CMS_URL ?>/pages/products.php" class="btn-cms-primary" style="background:#6c757d">Cancel</a>
  </div>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
// cms-3847567435897/index.php  — Dashboard
define('IN_CMS', true);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

auth_check();
$pageTitle = 'Dashboard';
$pdo = db();

$stats = [
    'niches'   => $pdo->query('SELECT COUNT(*) FROM niche_table')->fetchColumn(),
    'products' => $pdo->query('SELECT COUNT(*) FROM product_table')->fetchColumn(),
    'active'   => $pdo->query('SELECT COUNT(*) FROM product_table WHERE activeStatus = 1')->fetchColumn(),
    'tags'     => $pdo->query('SELECT COUNT(*) FROM productUsedFor_table')->fetchColumn(),
    'sitemap'  => $pdo->query('SELECT COUNT(*) FROM sitemap_table')->fetchColumn(),
];

$recent = $pdo->query('SELECT p.productName, p.productShortSlug, p.activeStatus, p.createdAt, n.nicheName
                        FROM product_table p
                        LEFT JOIN niche_table n ON p.productNiche = n.id
                        ORDER BY p.createdAt DESC LIMIT 6')->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="stat-cards">
  <div class="stat-card">
    <div class="stat-icon"><i class="bi bi-grid-3x3-gap"></i></div>
    <div class="stat-info"><div class="num"><?= $stats['niches'] ?></div><div class="lbl">Niches</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#0d6efd"><i class="bi bi-box-seam"></i></div>
    <div class="stat-info"><div class="num"><?= $stats['products'] ?></div><div class="lbl">Total Products</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#198754"><i class="bi bi-check-circle"></i></div>
    <div class="stat-info"><div class="num"><?= $stats['active'] ?></div><div class="lbl">Active Products</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#6f42c1"><i class="bi bi-tags"></i></div>
    <div class="stat-info"><div class="num"><?= $stats['tags'] ?></div><div class="lbl">Used-For Tags</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fd7e14"><i class="bi bi-diagram-3"></i></div>
    <div class="stat-info"><div class="num"><?= $stats['sitemap'] ?></div><div class="lbl">Sitemap URLs</div></div>
  </div>
</div>

<div class="cms-card">
  <div class="cms-card-title">Quick Actions</div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <a href="<?= CMS_URL ?>/pages/niches.php?action=add" class="btn-cms-primary"><i class="bi bi-plus-circle"></i> Add Niche</a>
    <a href="<?= CMS_URL ?>/pages/products.php?action=add" class="btn-cms-primary"><i class="bi bi-plus-circle"></i> Add Product</a>
    <a href="<?= CMS_URL ?>/pages/used-for.php?action=add" class="btn-cms-primary"><i class="bi bi-plus-circle"></i> Add Tag</a>
    <a href="<?= CMS_URL ?>/indexnow-and-sitemap.php" class="btn-cms-primary" style="background:#fd7e14"><i class="bi bi-lightning-charge"></i> IndexNow &amp; Sitemap</a>
  </div>
</div>

<div class="cms-card">
  <div class="cms-card-title">Recently Added Products</div>
  <?php if ($recent): ?>
  <table class="cms-table">
    <thead>
      <tr><th>Product</th><th>Niche</th><th>Slug</th><th>Status</th><th>Created</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php foreach ($recent as $r): ?>
      <tr>
        <td><strong><?= h($r['productName']) ?></strong></td>
        <td><?= h($r['nicheName'] ?? '—') ?></td>
        <td><code><?= h($r['productShortSlug']) ?></code></td>
        <td><?= $r['activeStatus'] ? '<span class="badge-active">Active</span>' : '<span class="badge-inactive">Inactive</span>' ?></td>
        <td><?= date('d M Y', strtotime($r['createdAt'])) ?></td>
        <td><a href="<?= CMS_URL ?>/pages/products.php?action=edit&id=<?= $r['id'] ?? '' ?>" class="btn-cms-primary btn-cms-sm"><i class="bi bi-pencil"></i> Edit</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
    <p class="text-muted">No products yet. <a href="<?= CMS_URL ?>/pages/products.php?action=add">Add one →</a></p>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

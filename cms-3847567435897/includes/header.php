<?php
// cms-3847567435897/includes/header.php
if (!defined('IN_CMS')) die('Direct access not allowed.');
$flash = flash_html();
$user  = auth_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= h($pageTitle ?? 'Dashboard') ?> | CMS Admin</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="<?= CMS_URL ?>/assets/css/admin.css">
</head>
<body>

<div class="cms-wrapper">
<nav class="cms-sidebar" id="cmsSidebar">
  <div class="sidebar-brand">
    <i class="bi bi-capsule-pill"></i>
    <span>Supplement<br><small>CMS</small></span>
  </div>
  <ul class="sidebar-nav">
    <li class="nav-label">Main</li>
    <li><a href="<?= CMS_URL ?>/index.php" class="<?= active_nav('index') ?>"><i class="bi bi-speedometer2"></i> Dashboard</a></li>

    <li class="nav-label">Content</li>
    <li><a href="<?= CMS_URL ?>/pages/niches.php" class="<?= active_nav('niches') ?>"><i class="bi bi-grid-3x3-gap"></i> Niches</a></li>
    <li><a href="<?= CMS_URL ?>/pages/products.php" class="<?= active_nav('products') ?>"><i class="bi bi-box-seam"></i> Products</a></li>
    <li><a href="<?= CMS_URL ?>/pages/used-for.php" class="<?= active_nav('used-for') ?>"><i class="bi bi-tags"></i> Used For Tags</a></li>
    <li><a href="<?= CMS_URL ?>/pages/slugs.php" class="<?= active_nav('slugs') ?>"><i class="bi bi-link-45deg"></i> Slugs</a></li>

    <li class="nav-label">SEO & Indexing</li>
    <li><a href="<?= CMS_URL ?>/pages/sitemap.php" class="<?= active_nav('sitemap') ?>"><i class="bi bi-diagram-3"></i> Sitemap URLs</a></li>
    <li><a href="<?= CMS_URL ?>/indexnow-and-sitemap.php" class="<?= active_nav('indexnow-and-sitemap') ?>"><i class="bi bi-lightning-charge"></i> IndexNow &amp; Sitemap</a></li>

    <li class="nav-label">System</li>
    <li><a href="<?= CMS_URL ?>/pages/users.php" class="<?= active_nav('users') ?>"><i class="bi bi-people"></i> Admin Users</a></li>
    <li><a href="<?= CMS_URL ?>/pages/settings.php" class="<?= active_nav('settings') ?>"><i class="bi bi-gear"></i> Settings</a></li>
    <li><a href="<?= CMS_URL ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
  </ul>
</nav>

<div class="cms-main">
  <header class="cms-topbar">
    <button class="sidebar-toggle" onclick="document.getElementById('cmsSidebar').classList.toggle('open')">
      <i class="bi bi-list"></i>
    </button>
    <span class="topbar-title"><?= h($pageTitle ?? 'Dashboard') ?></span>
    <div class="topbar-user">
      <i class="bi bi-person-circle"></i>
      <span><?= h($user['username']) ?></span>
      <span class="badge bg-success ms-1"><?= h($user['role']) ?></span>
    </div>
  </header>
  <div class="cms-content">
    <?= $flash ?>

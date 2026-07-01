<?php
// cms-3847567435897/includes/footer.php
if (!defined('IN_CMS')) die('Direct access not allowed.');
?>
  </div><!-- /.cms-content -->

  <footer class="cms-footer">
    <div class="cms-footer-links">
      <span class="footer-section-label"><i class="bi bi-layout-text-sidebar-reverse"></i> CMS Pages:</span>
      <a href="<?= CMS_URL ?>/index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <a href="<?= CMS_URL ?>/pages/niches.php"><i class="bi bi-grid-3x3-gap"></i> Niches</a>
      <a href="<?= CMS_URL ?>/pages/products.php"><i class="bi bi-box-seam"></i> Products</a>
      <a href="<?= CMS_URL ?>/pages/used-for.php"><i class="bi bi-tags"></i> Used For</a>
      <a href="<?= CMS_URL ?>/pages/slugs.php"><i class="bi bi-link-45deg"></i> Slugs</a>
      <a href="<?= CMS_URL ?>/pages/sitemap.php"><i class="bi bi-diagram-3"></i> Sitemap URLs</a>
      <a href="<?= CMS_URL ?>/indexnow-and-sitemap.php"><i class="bi bi-lightning-charge"></i> IndexNow &amp; Sitemap</a>
      <a href="<?= CMS_URL ?>/pages/users.php"><i class="bi bi-people"></i> Users</a>
      <a href="<?= CMS_URL ?>/pages/settings.php"><i class="bi bi-gear"></i> Settings</a>
    </div>
    <div class="cms-footer-links mt-2">
      <span class="footer-section-label"><i class="bi bi-globe"></i> Frontend:</span>
      <a href="<?= SITE_URL ?>/" target="_blank"><i class="bi bi-house"></i> Home</a>
      <a href="<?= SITE_URL ?>/sitemap.xml" target="_blank"><i class="bi bi-file-code"></i> sitemap.xml</a>
    </div>
    <div class="cms-footer-copy">
      &copy; <?= date('Y') ?> <?= h(setting('site_name') ?: SITE_NAME) ?> &mdash; Admin Panel
    </div>
  </footer>
</div><!-- /.cms-main -->
</div><!-- /.cms-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= CMS_URL ?>/assets/js/admin.js"></script>
</body>
</html>

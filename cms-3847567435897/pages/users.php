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

    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $role     = 'superadmin';
    $isActive = isset($_POST['isActive']) ? 1 : 0;
    $password = $_POST['password'] ?? '';

    if (!$username || !$email) { $error = 'Username and email are required.'; }
    if ($_POST['form_action'] === 'add' && !$password) { $error = 'Password is required for new users.'; }
    if ($password && strlen($password) < 8) { $error = 'Password must be at least 8 characters.'; }

    if (!$error) {
        if ($_POST['form_action'] === 'add') {
            try {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $pdo->prepare('INSERT INTO admin_users (username, email, passwordHash, role, isActive) VALUES (?,?,?,?,?)')
                    ->execute([$username, $email, $hash, $role, $isActive]);
                flash_set('success', 'User created.');
                redirect(CMS_URL . '/pages/users.php');
            } catch (PDOException $e) {
                $error = 'Username or email already exists.';
            }
        } else {
            $editId = (int)$_POST['edit_id'];
            if ($password) {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $pdo->prepare('UPDATE admin_users SET username=?,email=?,passwordHash=?,isActive=? WHERE id=?')
                    ->execute([$username, $email, $hash, $isActive, $editId]);
            } else {
                $pdo->prepare('UPDATE admin_users SET username=?,email=?,isActive=? WHERE id=?')
                    ->execute([$username, $email, $isActive, $editId]);
            }
            flash_set('success', 'User updated.');
            redirect(CMS_URL . '/pages/users.php');
        }
    }
}

if ($action === 'delete' && $id) {
    csrf_verify();
    $me = auth_user();
    if ($id == $me['id']) {
        flash_set('error', 'You cannot delete your own account.');
    } else {
        $pdo->prepare('DELETE FROM admin_users WHERE id=?')->execute([$id]);
        flash_set('success', 'User deleted.');
    }
    redirect(CMS_URL . '/pages/users.php');
}

$editData = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare('SELECT * FROM admin_users WHERE id=?');
    $stmt->execute([$id]);
    $editData = $stmt->fetch();
    if (!$editData) redirect(CMS_URL . '/pages/users.php');
}

$users = $pdo->query('SELECT id, username, email, role, isActive, lastLogin, createdAt FROM admin_users ORDER BY createdAt DESC')->fetchAll();

$pageTitle = 'Admin Users';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($action === 'list'): ?>
<div class="page-header">
  <h1><i class="bi bi-people"></i> Admin Users</h1>
  <a href="?action=add" class="btn-cms-primary"><i class="bi bi-plus-circle"></i> Add User</a>
</div>
<div class="cms-card">
  <table class="cms-table">
    <thead>
      <tr><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><strong><?= h($u['username']) ?></strong></td>
        <td><?= h($u['email']) ?></td>
        <td><span class="tag-pill"><?= h($u['role']) ?></span></td>
        <td><?= $u['isActive'] ? '<span class="badge-active">Active</span>' : '<span class="badge-inactive">Inactive</span>' ?></td>
        <td><?= $u['lastLogin'] ? date('d M Y H:i', strtotime($u['lastLogin'])) : 'Never' ?></td>
        <td>
          <a href="?action=edit&id=<?= $u['id'] ?>" class="btn-cms-primary btn-cms-sm"><i class="bi bi-pencil"></i></a>
          <a href="?action=delete&id=<?= $u['id'] ?>&csrf_token=<?= csrf_token() ?>"
             class="btn-cms-danger btn-cms-sm"
             data-confirm="Delete user '<?= h($u['username']) ?>'?"><i class="bi bi-trash"></i></a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php else: ?>
<div class="page-header">
  <h1><?= $action === 'add' ? 'Add User' : 'Edit User' ?></h1>
  <a href="<?= CMS_URL ?>/pages/users.php" class="btn-cms-primary" style="background:#6c757d"><i class="bi bi-arrow-left"></i> Back</a>
</div>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<form method="POST">
  <?= csrf_field() ?>
  <input type="hidden" name="form_action" value="<?= $action === 'add' ? 'add' : 'edit' ?>">
  <?php if ($editData): ?><input type="hidden" name="edit_id" value="<?= $editData['id'] ?>"><?php endif; ?>
  <div class="cms-card" style="max-width:500px;">
    <div class="mb-3">
      <label class="form-label">Username *</label>
      <input type="text" name="username" class="form-control" required value="<?= h($editData['username'] ?? '') ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Email *</label>
      <input type="email" name="email" class="form-control" required value="<?= h($editData['email'] ?? '') ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Password <?= $action === 'edit' ? '<small class="text-muted">(leave blank to keep current)</small>' : '*' ?></label>
      <input type="password" name="password" class="form-control" <?= $action === 'add' ? 'required' : '' ?> minlength="8">
      <div class="form-text">Minimum 8 characters.</div>
    </div>
    <div class="mb-3">
      <label class="form-label">Role</label>
      <input type="text" class="form-control" value="Super Admin" readonly disabled>
    </div>
    <div class="mb-3">
      <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" id="isActive" name="isActive"
               <?= ($editData['isActive'] ?? 1) ? 'checked' : '' ?>>
        <label class="form-check-label" for="isActive">Active</label>
      </div>
    </div>
    <div class="d-flex gap-2">
      <button type="submit" class="btn-cms-primary"><i class="bi bi-check-circle"></i> Save</button>
      <a href="<?= CMS_URL ?>/pages/users.php" class="btn-cms-primary" style="background:#6c757d">Cancel</a>
    </div>
  </div>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

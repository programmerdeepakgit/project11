<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;

$admin = Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    if (($_POST['action'] ?? '') === 'create') {
        $pass = (string) ($_POST['password'] ?? '');
        if (strlen($pass) < 8) {
            flash('dash', 'Password must be at least 8 characters.', 'danger');
        } else {
            $pdo->prepare("INSERT INTO admins (role_id, login_id, full_name, email, mobile, password_hash, created_by) VALUES (1, ?, ?, ?, ?, ?, ?)")
                ->execute([trim($_POST['login_id']), trim($_POST['full_name']), trim($_POST['email']), trim($_POST['mobile'] ?? ''), password_hash($pass, PASSWORD_DEFAULT), $admin['id']]);
            audit_log('admin', $admin['id'], $admin['name'], 'admin_created', 'admins', (int) $pdo->lastInsertId(), 'Created admin ' . $_POST['login_id']);
            flash('dash', 'New administrator created.', 'success');
        }
    } elseif (($_POST['action'] ?? '') === 'toggle' && (int) $_POST['id'] !== $admin['id']) {
        $pdo->prepare("UPDATE admins SET is_active = NOT is_active WHERE id = ?")->execute([(int) $_POST['id']]);
        flash('dash', 'Admin status updated.', 'info');
    }
    redirect('admin/admins.php');
}

$admins = $pdo->query("SELECT * FROM admins ORDER BY id ASC")->fetchAll();
$activeDash = 'admins';
$dashTitle = 'Administrator Accounts';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card mb-4">
  <h6 class="fw-bold mb-3">Create Additional Administrator</h6>
  <form method="post" class="row g-2">
    <?= Csrf::field() ?><input type="hidden" name="action" value="create">
    <div class="col-md-2"><input type="text" name="login_id" class="form-control form-control-sm" placeholder="Login ID *" required></div>
    <div class="col-md-3"><input type="text" name="full_name" class="form-control form-control-sm" placeholder="Full Name *" required></div>
    <div class="col-md-3"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email *" required></div>
    <div class="col-md-2"><input type="password" name="password" class="form-control form-control-sm" placeholder="Password (8+)*" required minlength="8"></div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Create Admin</button></div>
  </form>
</div>

<div class="prx-stat-card p-0 overflow-hidden">
  <table class="table table-sm small align-middle mb-0">
    <thead class="table-light"><tr><th>Login ID</th><th>Name</th><th>Email</th><th>Last Login</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($admins as $a): ?>
        <tr>
          <td class="fw-bold text-primary"><?= e($a['login_id']) ?></td>
          <td><?= e($a['full_name']) ?></td>
          <td><?= e($a['email']) ?></td>
          <td><?= e($a['last_login_at'] ?: 'Never') ?></td>
          <td>
            <?php if ((int) $a['id'] === $admin['id']): ?>
              <span class="badge bg-success">Current</span>
            <?php else: ?>
              <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm py-0 px-2 btn-<?= $a['is_active']?'success':'secondary' ?>"><?= $a['is_active']?'Active':'Inactive' ?></button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

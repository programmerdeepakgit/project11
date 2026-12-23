<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;

$admin = Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $cur = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $conf = (string) ($_POST['confirm_password'] ?? '');

    $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
    $stmt->execute([$admin['id']]);
    $hash = $stmt->fetchColumn();

    if (!password_verify($cur, (string) $hash)) {
        flash('dash', 'Current password is incorrect.', 'danger');
    } elseif (strlen($new) < 8 || $new !== $conf) {
        flash('dash', 'New password must be at least 8 characters and match confirmation.', 'danger');
    } else {
        $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
        audit_log('admin', $admin['id'], $admin['name'], 'password_changed', 'admins', $admin['id'], 'Admin updated password');
        flash('dash', 'Password updated successfully.', 'success');
    }
    redirect('admin/profile.php');
}

$activeDash = 'profile';
$dashTitle = 'Profile & Security';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card" style="max-width:500px;">
  <h6 class="fw-bold mb-3">Change Administrator Password</h6>
  <form method="post">
    <?= Csrf::field() ?>
    <div class="mb-2"><label class="small">Current Password</label><input type="password" name="current_password" class="form-control form-control-sm" required></div>
    <div class="mb-2"><label class="small">New Password (8+ chars)</label><input type="password" name="new_password" class="form-control form-control-sm" required minlength="8"></div>
    <div class="mb-3"><label class="small">Confirm New Password</label><input type="password" name="confirm_password" class="form-control form-control-sm" required minlength="8"></div>
    <button class="btn btn-sm btn-primary">Update Password</button>
  </form>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

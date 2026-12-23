<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;

$staff = Auth::requireStaff();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $cur = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $conf = (string) ($_POST['confirm_password'] ?? '');

    $stmt = $pdo->prepare("SELECT password_hash FROM staff WHERE id = ?");
    $stmt->execute([$staff['id']]);
    $hash = $stmt->fetchColumn();

    if (!password_verify($cur, (string) $hash)) {
        flash('dash', 'Current password is incorrect.', 'danger');
    } elseif (strlen($new) < 8 || $new !== $conf) {
        flash('dash', 'New password must be at least 8 characters and match confirmation.', 'danger');
    } else {
        $pdo->prepare("UPDATE staff SET password_hash = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $staff['id']]);
        audit_log('staff', $staff['id'], $staff['name'], 'password_changed', 'staff', $staff['id'], 'Staff updated password');
        flash('dash', 'Password updated successfully.', 'success');
    }
    redirect('staff/profile.php');
}

$activeDash = 'profile';
$dashTitle = 'Operator Profile & Password';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card" style="max-width:500px;">
  <p class="small text-muted">Staff Code: <strong><?= e($staff['staff_code']) ?></strong> | Designation: <strong><?= e($staff['designation']) ?></strong></p>
  <h6 class="fw-bold mb-3">Change Password</h6>
  <form method="post">
    <?= Csrf::field() ?>
    <div class="mb-2"><label class="small">Current Password</label><input type="password" name="current_password" class="form-control form-control-sm" required></div>
    <div class="mb-2"><label class="small">New Password (8+ chars)</label><input type="password" name="new_password" class="form-control form-control-sm" required minlength="8"></div>
    <div class="mb-3"><label class="small">Confirm New Password</label><input type="password" name="confirm_password" class="form-control form-control-sm" required minlength="8"></div>
    <button class="btn btn-sm btn-primary">Update Password</button>
  </form>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

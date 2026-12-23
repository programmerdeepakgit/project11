<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;

$admin = Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $act = $_POST['action'] ?? '';
    if ($act === 'create_staff') {
        $seq = (int) $pdo->query("SELECT COUNT(*) + 1 FROM staff")->fetchColumn();
        $code = sprintf('PRX-OP-%03d', $seq);
        $secret = strtoupper(bin2hex(random_bytes(4)));
        $pdo->prepare("INSERT INTO staff (role_id, staff_code, full_name, designation, short_bio, mobile, email, activation_secret_hash, show_on_website, created_by) VALUES (2, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$code, trim($_POST['full_name']), trim($_POST['designation']), trim($_POST['short_bio'] ?? ''), trim($_POST['mobile']), trim($_POST['email'] ?? ''), password_hash($secret, PASSWORD_DEFAULT), !empty($_POST['show_on_website']) ? 1 : 0, $admin['id']]);
        flash('dash', "Staff created! Code: $code | One-Time Activation Secret: $secret (share securely with staff member).", 'success');
    } elseif ($act === 'toggle_staff') {
        $id = (int) $_POST['id'];
        $pdo->prepare("UPDATE staff SET is_active = ?, show_on_website = ? WHERE id = ?")
            ->execute([!empty($_POST['is_active']) ? 1 : 0, !empty($_POST['show_on_website']) ? 1 : 0, $id]);
        flash('dash', 'Staff updated.', 'success');
    }
    redirect('admin/staff.php');
}

$staff = $pdo->query("SELECT * FROM staff WHERE deleted_at IS NULL ORDER BY id DESC")->fetchAll();
$activeDash = 'staff';
$dashTitle = 'Staff & Operator Management';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card mb-4">
  <h6 class="fw-bold mb-3">Create New Operator / Staff Account</h6>
  <form method="post" class="row g-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="create_staff">
    <div class="col-md-3"><input type="text" name="full_name" class="form-control form-control-sm" placeholder="Full Name *" required></div>
    <div class="col-md-2"><input type="text" name="designation" class="form-control form-control-sm" value="Diagnostic Operator" required></div>
    <div class="col-md-2"><input type="tel" name="mobile" class="form-control form-control-sm" placeholder="Mobile *" required></div>
    <div class="col-md-3"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email (optional)"></div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Create Staff</button></div>
    <div class="col-md-8"><input type="text" name="short_bio" class="form-control form-control-sm" placeholder="Short bio (if shown on website)"></div>
    <div class="col-md-4 small d-flex align-items-center"><label><input type="checkbox" name="show_on_website" value="1"> Show on Public Website</label></div>
  </form>
</div>

<div class="prx-stat-card p-0 overflow-hidden">
  <table class="table table-sm align-middle small mb-0">
    <thead class="table-light"><tr><th>Code</th><th>Name</th><th>Designation</th><th>Mobile</th><th>Activated</th><th>Controls</th></tr></thead>
    <tbody>
      <?php foreach ($staff as $st): ?>
        <tr>
          <td class="fw-bold text-primary"><?= e($st['staff_code']) ?></td>
          <td><?= e($st['full_name']) ?></td>
          <td><?= e($st['designation']) ?></td>
          <td><?= e($st['mobile']) ?></td>
          <td><span class="badge bg-<?= $st['is_activated']?'success':'warning text-dark' ?>"><?= $st['is_activated']?'Activated':'Pending Setup' ?></span></td>
          <td>
            <form method="post" class="d-flex gap-2 align-items-center">
              <?= Csrf::field() ?>
              <input type="hidden" name="action" value="toggle_staff">
              <input type="hidden" name="id" value="<?= (int) $st['id'] ?>">
              <label><input type="checkbox" name="is_active" value="1" <?= $st['is_active']?'checked':'' ?>> Active</label>
              <label><input type="checkbox" name="show_on_website" value="1" <?= $st['show_on_website']?'checked':'' ?>> Public</label>
              <button class="btn btn-sm btn-outline-primary py-0 px-2">Update</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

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
        $pdo->prepare("INSERT INTO coupons (code, discount_type, discount_value, max_discount, min_booking_amount, start_date, expiry_date, max_usage, per_patient_limit, is_active) VALUES (?,?,?,?,?,?,?,?,?,1)")
            ->execute([strtoupper(trim($_POST['code'])), $_POST['discount_type'], (float) $_POST['discount_value'], $_POST['max_discount'] !== '' ? (float) $_POST['max_discount'] : null, (float) ($_POST['min_booking_amount'] ?? 0), $_POST['start_date'], $_POST['expiry_date'], $_POST['max_usage'] !== '' ? (int) $_POST['max_usage'] : null, (int) ($_POST['per_patient_limit'] ?? 1)]);
        flash('dash', 'Coupon created.', 'success');
    } elseif (($_POST['action'] ?? '') === 'toggle') {
        $pdo->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?")->execute([(int) $_POST['id']]);
        flash('dash', 'Coupon status toggled.', 'info');
    }
    redirect('admin/coupons.php');
}

$coupons = $pdo->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll();
$activeDash = 'coupons';
$dashTitle = 'Coupon & Discount Management';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card mb-4">
  <h6 class="fw-bold mb-3">Create Coupon</h6>
  <form method="post" class="row g-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="create">
    <div class="col-md-2"><input type="text" name="code" class="form-control form-control-sm text-uppercase" placeholder="Code *" required></div>
    <div class="col-md-2"><select name="discount_type" class="form-select form-select-sm"><option value="percentage">Percentage (%)</option><option value="fixed">Fixed (₹)</option></select></div>
    <div class="col-md-2"><input type="number" step="0.01" name="discount_value" class="form-control form-control-sm" placeholder="Value *" required></div>
    <div class="col-md-2"><input type="number" step="0.01" name="max_discount" class="form-control form-control-sm" placeholder="Max Disc (₹)"></div>
    <div class="col-md-2"><input type="number" step="0.01" name="min_booking_amount" class="form-control form-control-sm" placeholder="Min Bill (₹)" value="0"></div>
    <div class="col-md-2"><input type="number" name="max_usage" class="form-control form-control-sm" placeholder="Max Uses"></div>
    <div class="col-md-3"><label class="small">Start</label><input type="date" name="start_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
    <div class="col-md-3"><label class="small">Expiry</label><input type="date" name="expiry_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="form-control form-control-sm" required></div>
    <div class="col-md-3"><label class="small">Per Patient Limit</label><input type="number" name="per_patient_limit" value="1" class="form-control form-control-sm"></div>
    <div class="col-md-3 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Create Coupon</button></div>
  </form>
</div>

<div class="prx-stat-card p-0 overflow-hidden">
  <table class="table table-sm small align-middle mb-0">
    <thead class="table-light"><tr><th>Code</th><th>Discount</th><th>Min Bill</th><th>Validity</th><th>Used</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($coupons as $c): ?>
        <tr>
          <td class="fw-bold text-primary"><?= e($c['code']) ?></td>
          <td><?= $c['discount_type']==='percentage' ? $c['discount_value'].'%' : format_inr($c['discount_value']) ?></td>
          <td><?= format_inr($c['min_booking_amount']) ?></td>
          <td><?= e($c['start_date']) ?> to <?= e($c['expiry_date']) ?></td>
          <td><?= (int) $c['used_count'] ?> / <?= $c['max_usage'] ?? '∞' ?></td>
          <td>
            <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn-xs btn-sm py-0 px-2 btn-<?= $c['is_active']?'success':'secondary' ?>"><?= $c['is_active']?'Active':'Inactive' ?></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

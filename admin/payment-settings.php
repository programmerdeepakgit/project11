<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Uploader;
use App\Services\PaymentService;

$admin = Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $cur = PaymentService::getSettings();
    $qrPath = $cur['qr_code_image'] ?? null;

    if (!empty($_FILES['qr_code_image']['name'])) {
        $up = Uploader::upload($_FILES['qr_code_image'], UPLOADS_PATH . '/branding', Uploader::imageMimes());
        if ($up['ok']) {
            $qrPath = 'uploads/branding/' . $up['filename'];
        } else {
            flash('dash', $up['error'], 'danger');
            redirect('admin/payment-settings.php');
        }
    }

    $stmt = $pdo->prepare("
        UPDATE payment_settings SET
            upi_enabled = ?, upi_id = ?, payee_name = ?, qr_code_image = ?, payment_instructions = ?,
            full_advance_enabled = ?, partial_advance_enabled = ?, pay_at_collection_enabled = ?,
            advance_type = ?, advance_percentage = ?, advance_fixed_amount = ?, min_advance_amount = ?, cash_enabled = ?
        WHERE id = 1
    ");
    $stmt->execute([
        !empty($_POST['upi_enabled']) ? 1 : 0,
        trim($_POST['upi_id'] ?? '') ?: null,
        trim($_POST['payee_name'] ?? get_setting('business_name')),
        $qrPath,
        trim($_POST['payment_instructions'] ?? ''),
        !empty($_POST['full_advance_enabled']) ? 1 : 0,
        !empty($_POST['partial_advance_enabled']) ? 1 : 0,
        !empty($_POST['pay_at_collection_enabled']) ? 1 : 0,
        $_POST['advance_type'] === 'fixed' ? 'fixed' : 'percentage',
        (float) ($_POST['advance_percentage'] ?? 30),
        (float) ($_POST['advance_fixed_amount'] ?? 200),
        (float) ($_POST['min_advance_amount'] ?? 100),
        !empty($_POST['cash_enabled']) ? 1 : 0,
    ]);
    audit_log('admin', $admin['id'], $admin['name'], 'payment_settings_updated', 'payment_settings', 1, 'Updated UPI & payment rules');
    flash('dash', 'Payment settings saved.', 'success');
    redirect('admin/payment-settings.php');
}

$ps = PaymentService::getSettings();
$activeDash = 'payment-settings';
$dashTitle = 'Payment & UPI Settings (Admin Only)';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card" style="max-width:820px;">
  <form method="post" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="form-check form-switch mb-3">
      <input class="form-check-input" type="checkbox" name="upi_enabled" value="1" id="upiEn" <?= !empty($ps['upi_enabled']) ? 'checked' : '' ?>>
      <label class="form-check-label fw-bold" for="upiEn">Enable Online UPI Payments (Manual UTR Verification)</label>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-md-6"><label class="form-label small fw-semibold">UPI ID (VPA)</label><input type="text" name="upi_id" class="form-control" value="<?= e($ps['upi_id'] ?? '') ?>" placeholder="example@okicici"></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Payee Name</label><input type="text" name="payee_name" class="form-control" value="<?= e($ps['payee_name'] ?? '') ?>"></div>
      <div class="col-md-6">
        <label class="form-label small fw-semibold">Upload UPI QR Code Image</label>
        <input type="file" name="qr_code_image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        <?php if (!empty($ps['qr_code_image'])): ?><img src="<?= e(base_url($ps['qr_code_image'])) ?>" height="80" class="mt-2 rounded border"><?php endif; ?>
      </div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Payment Instructions</label><textarea name="payment_instructions" rows="3" class="form-control"><?= e($ps['payment_instructions'] ?? '') ?></textarea></div>
    </div>
    <hr>
    <div class="row g-3 mb-3">
      <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="full_advance_enabled" value="1" <?= !empty($ps['full_advance_enabled'])?'checked':'' ?>> <label class="small">Full Payment</label></div></div>
      <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="partial_advance_enabled" value="1" <?= !empty($ps['partial_advance_enabled'])?'checked':'' ?>> <label class="small">Partial Advance</label></div></div>
      <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="pay_at_collection_enabled" value="1" <?= !empty($ps['pay_at_collection_enabled'])?'checked':'' ?>> <label class="small">Pay at Collection</label></div></div>
      <div class="col-md-3"><div class="form-check"><input class="form-check-input" type="checkbox" name="cash_enabled" value="1" <?= !empty($ps['cash_enabled'])?'checked':'' ?>> <label class="small">Cash at Desk</label></div></div>
    </div>
    <div class="row g-3">
      <div class="col-md-3"><label class="small">Advance Type</label><select name="advance_type" class="form-select form-select-sm"><option value="percentage" <?= ($ps['advance_type']??'')==='percentage'?'selected':'' ?>>Percentage (%)</option><option value="fixed" <?= ($ps['advance_type']??'')==='fixed'?'selected':'' ?>>Fixed (₹)</option></select></div>
      <div class="col-md-3"><label class="small">Advance %</label><input type="number" step="0.01" name="advance_percentage" class="form-control form-control-sm" value="<?= e($ps['advance_percentage'] ?? 30) ?>"></div>
      <div class="col-md-3"><label class="small">Fixed Advance (₹)</label><input type="number" step="0.01" name="advance_fixed_amount" class="form-control form-control-sm" value="<?= e($ps['advance_fixed_amount'] ?? 200) ?>"></div>
      <div class="col-md-3"><label class="small">Min Advance (₹)</label><input type="number" step="0.01" name="min_advance_amount" class="form-control form-control-sm" value="<?= e($ps['min_advance_amount'] ?? 100) ?>"></div>
    </div>
    <button class="btn btn-primary mt-4 px-4">Save Payment Settings</button>
  </form>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

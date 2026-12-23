<?php
require_once __DIR__ . '/app/bootstrap.php';

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Uploader;
use App\Services\PaymentService;

$apptNo = trim($_GET['appt'] ?? '');
$pin = trim($_GET['pin'] ?? '');
$pdo = Database::pdo();

$stmt = $pdo->prepare("
    SELECT a.*, p.full_name AS patient_name, p.age AS patient_age, p.mobile AS patient_mobile, p.email AS patient_email
    FROM appointments a JOIN patients p ON p.id = a.patient_id
    WHERE a.appointment_number = ? AND a.report_access_pin = ? LIMIT 1
");
$stmt->execute([$apptNo, $pin]);
$appt = $stmt->fetch();

if (!$appt) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$svcStmt = $pdo->prepare("SELECT * FROM appointment_services WHERE appointment_id = ?");
$svcStmt->execute([$appt['id']]);
$services = $svcStmt->fetchAll();

$paySettings = PaymentService::getSettings();
$advanceAmount = PaymentService::calculateAdvance((float) $appt['remaining_amount'], $paySettings);

$subStmt = $pdo->prepare("SELECT * FROM payment_submissions WHERE appointment_id = ? ORDER BY id DESC");
$subStmt->execute([$appt['id']]);
$submissions = $subStmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $option = $_POST['payment_option'] ?? 'full';
    $claimed = ($option === 'advance' && !empty($paySettings['partial_advance_enabled']))
        ? $advanceAmount
        : (float) $appt['remaining_amount'];
    $utr = trim($_POST['utr_number'] ?? '');
    $screenshotFile = null;

    if (!empty($_FILES['screenshot']['name'])) {
        $up = Uploader::upload($_FILES['screenshot'], STORAGE_PATH . '/payments', Uploader::imageMimes());
        if (!$up['ok']) {
            $error = $up['error'];
        } else {
            $screenshotFile = $up['filename'];
        }
    }

    if ($error === '') {
        $res = PaymentService::submitUtrProof((int) $appt['id'], $option, $claimed, $utr, $screenshotFile);
        if ($res['ok']) {
            $success = 'Payment proof submitted! Our operator/admin will verify your UTR and update your receipt shortly.';
            $subStmt->execute([$appt['id']]);
            $submissions = $subStmt->fetchAll();
        } else {
            $error = $res['error'];
        }
    }
}

$upiId = trim((string) ($paySettings['upi_id'] ?? ''));
$payeeName = trim((string) ($paySettings['payee_name'] ?? get_setting('business_name')));
$upiEnabled = !empty($paySettings['upi_enabled']) && $upiId !== '';
$payNowAmt = (float) $appt['remaining_amount'];
$upiLinkFull = $upiEnabled ? 'upi://pay?' . http_build_query([
    'pa' => $upiId,
    'pn' => $payeeName,
    'am' => number_format($payNowAmt, 2, '.', ''),
    'cu' => 'INR',
    'tn' => $appt['appointment_number'],
]) : '';

$pageTitle = 'Booking Confirmed & Payment — ' . $appt['appointment_number'];
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-5">
  <div class="container">
    <div class="alert alert-success border-0 rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <h4 class="fw-bold mb-1">Appointment Registered: <?= e($appt['appointment_number']) ?></h4>
        <p class="mb-0">Patient: <strong><?= e($appt['patient_name']) ?></strong> | Private Report Access PIN: <strong class="badge bg-dark fs-6"><?= e($appt['report_access_pin']) ?></strong> (Save this PIN!)</p>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= e(base_url('receipt.php?appt=' . urlencode($appt['appointment_number']) . '&pin=' . urlencode($appt['report_access_pin']))) ?>" class="btn btn-primary rounded-pill px-4">Download PDF Receipt</a>
        <a href="<?= e(base_url('check-report.php')) ?>" class="btn btn-outline-success rounded-pill px-4">Track Status</a>
      </div>
    </div>

    <?php if ($success): ?><div class="alert alert-info"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="prx-card p-4 h-100">
          <h5 class="fw-bold mb-3">Appointment &amp; Bill Summary</h5>
          <p class="small text-muted mb-2">Date: <strong><?= e(date('d M Y', strtotime($appt['appointment_date']))) ?></strong> | Slot: <strong><?= e($appt['time_slot_label']) ?></strong></p>
          <table class="table table-sm">
            <thead><tr><th>Service</th><th class="text-end">Price</th></tr></thead>
            <tbody>
              <?php foreach ($services as $s): ?>
                <tr><td><?= e($s['service_name']) ?></td><td class="text-end"><?= format_inr($s['unit_price']) ?></td></tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr><th>Subtotal</th><th class="text-end"><?= format_inr($appt['subtotal']) ?></th></tr>
              <?php if ((float) $appt['discount_amount'] > 0): ?>
                <tr class="text-success"><th>Discount (<?= e($appt['coupon_code']) ?>)</th><th class="text-end">- <?= format_inr($appt['discount_amount']) ?></th></tr>
              <?php endif; ?>
              <tr><th>Total Payable</th><th class="text-end"><?= format_inr($appt['total_amount']) ?></th></tr>
              <tr class="text-success"><th>Verified Paid</th><th class="text-end"><?= format_inr($appt['paid_amount']) ?></th></tr>
              <tr class="table-primary"><th>Remaining Balance</th><th class="text-end"><?= format_inr($appt['remaining_amount']) ?></th></tr>
            </tfoot>
          </table>

          <?php if (!empty($submissions)): ?>
            <h6 class="fw-bold mt-4">Payment Submission History</h6>
            <div class="list-group list-group-flush small">
              <?php foreach ($submissions as $sub): ?>
                <div class="list-group-item px-0 d-flex justify-content-between">
                  <span><?= format_inr($sub['claimed_amount']) ?> (UTR: <?= e($sub['utr_number'] ?: 'Screenshot') ?>)</span>
                  <span class="badge bg-<?= $sub['status'] === 'approved' ? 'success' : ($sub['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>"><?= strtoupper($sub['status']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="prx-card p-4 h-100">
          <h5 class="fw-bold mb-3">Payment Options</h5>
          <?php if ((float) $appt['remaining_amount'] <= 0): ?>
            <div class="alert alert-success">This appointment is fully paid and verified!</div>
          <?php elseif (!$upiEnabled): ?>
            <div class="alert alert-warning">
              <strong>Online UPI Payment Not Yet Configured</strong><br>
              <?= nl2br(e($paySettings['payment_instructions'] ?? 'Please pay at the diagnostic centre reception desk.')) ?>
            </div>
          <?php else: ?>
            <div class="p-3 bg-light rounded-3 mb-3 text-center">
              <?php if (!empty($paySettings['qr_code_image'])): ?>
                <img src="<?= e(base_url($paySettings['qr_code_image'])) ?>" alt="UPI QR Code" class="img-fluid rounded mb-2" style="max-height:190px;">
              <?php endif; ?>
              <div class="small">UPI ID: <strong class="text-primary"><?= e($upiId) ?></strong> | Payee: <strong><?= e($payeeName) ?></strong></div>
              <a href="<?= e($upiLinkFull) ?>" class="btn btn-primary rounded-pill btn-sm mt-2 px-4">Pay <?= format_inr($payNowAmt) ?> via UPI App</a>
            </div>
            <?php if (!empty($paySettings['payment_instructions'])): ?>
              <p class="small text-muted"><?= nl2br(e($paySettings['payment_instructions'])) ?></p>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
              <?= Csrf::field() ?>
              <div class="mb-3">
                <label class="form-label fw-semibold">Payment Option</label>
                <select name="payment_option" class="form-select">
                  <?php if (!empty($paySettings['full_advance_enabled'])): ?>
                    <option value="full">Pay Full Remaining Amount (<?= format_inr($appt['remaining_amount']) ?>)</option>
                  <?php endif; ?>
                  <?php if (!empty($paySettings['partial_advance_enabled']) && $advanceAmount < (float) $appt['remaining_amount']): ?>
                    <option value="advance">Pay Advance Amount (<?= format_inr($advanceAmount) ?>)</option>
                  <?php endif; ?>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">UTR / Transaction Reference Number</label>
                <input type="text" name="utr_number" class="form-control" placeholder="12-digit UTR / Ref No.">
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Upload Payment Screenshot</label>
                <input type="file" name="screenshot" class="form-control" accept=".jpg,.jpeg,.png,.webp">
              </div>
              <button class="btn btn-prx-primary w-100">Submit Payment Proof for Verification</button>
              <p class="small text-muted mt-2 mb-0">Payments are verified manually by our operator/admin before marking paid.</p>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

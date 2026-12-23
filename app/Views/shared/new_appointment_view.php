<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Services\AppointmentService;
use App\Services\PaymentService;

$user = Auth::requireAnyAuthenticated();
$pdo = Database::pdo();
$isAdmin = ($user['type'] === 'admin');
$services = $pdo->query("SELECT s.*, sc.name AS cat_name FROM services s JOIN service_categories sc ON sc.id = s.category_id WHERE s.deleted_at IS NULL ORDER BY sc.display_order ASC, s.display_order ASC")->fetchAll();
$slots = $pdo->query("SELECT * FROM time_slots WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $res = AppointmentService::createBooking($_POST, $user['type'], $user['id']);
    if ($res['ok']) {
        $received = (float) ($_POST['received_amount'] ?? 0);
        $method = $_POST['payment_method'] ?? 'cash';
        $ref = trim($_POST['transaction_ref'] ?? '');
        if ($received > 0) {
            PaymentService::recordDirectPayment((int) $res['appointment_id'], $received, $method, $ref, 'Walk-in desk payment', $user['type'], $user['id'], $user['name'], true);
        }
        flash('dash', 'Offline appointment created: ' . $res['appointment_number'], 'success');
        redirect(($isAdmin ? 'admin' : 'staff') . '/appointments.php?id=' . $res['appointment_id']);
    } else {
        flash('dash', $res['error'], 'danger');
    }
}

$activeDash = 'new-appointment';
$dashTitle = 'New Walk-In / Offline Appointment';
require dirname(__DIR__) . '/dashboard_layout_top.php';
?>
<form method="post" class="row g-4">
  <?= Csrf::field() ?>
  <div class="col-lg-7">
    <div class="prx-stat-card mb-4">
      <h6 class="fw-bold mb-3">1. Patient Details</h6>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label small fw-semibold">Patient Name *</label><input type="text" name="patient_name" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Age *</label><input type="number" name="patient_age" class="form-control" min="1" max="120" required></div>
        <div class="col-md-3"><label class="form-label small fw-semibold">Gender</label><select name="gender" class="form-select"><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Mobile *</label><input type="tel" name="patient_mobile" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Email (Optional)</label><input type="email" name="patient_email" class="form-control"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Referring Doctor</label><input type="text" name="referring_doctor" class="form-control"></div>
        <div class="col-md-6"><label class="form-label small fw-semibold">Address</label><input type="text" name="patient_address" class="form-control"></div>
      </div>
    </div>

    <div class="prx-stat-card">
      <h6 class="fw-bold mb-3">2. Select Services</h6>
      <div class="row g-2" style="max-height:260px;overflow-y:auto;">
        <?php foreach ($services as $svc): ?>
          <?php $p = ($svc['show_offer_price'] && $svc['offer_price'] > 0) ? $svc['offer_price'] : $svc['original_price']; ?>
          <div class="col-md-6">
            <label class="border rounded p-2 d-flex justify-content-between small bg-light" style="cursor:pointer;">
              <span><input type="checkbox" name="service_ids[]" value="<?= (int) $svc['id'] ?>" class="form-check-input me-1"> <?= e($svc['name']) ?></span>
              <strong><?= format_inr($p) ?></strong>
            </label>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="prx-stat-card mb-4">
      <h6 class="fw-bold mb-3">3. Schedule &amp; Desk Payment</h6>
      <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" name="is_instant_booking" value="1" id="deskInstant" checked>
        <label class="form-check-label fw-semibold" for="deskInstant">Instant Walk-In (Now)</label>
      </div>
      <div class="row g-2 mb-3">
        <div class="col-6"><label class="small">Date</label><input type="date" name="appointment_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm"></div>
        <div class="col-6">
          <label class="small">Time Slot (if scheduled)</label>
          <select name="time_slot_id" class="form-select form-select-sm">
            <?php foreach ($slots as $sl): ?><option value="<?= (int) $sl['id'] ?>"><?= e($sl['slot_label']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <hr>
      <div class="row g-2 mb-3">
        <div class="col-6"><label class="small fw-semibold">Payment Method</label><select name="payment_method" class="form-select form-select-sm"><option value="cash">Cash</option><option value="upi">UPI</option><option value="other">Other</option></select></div>
        <div class="col-6"><label class="small fw-semibold">Amount Received Now (₹)</label><input type="number" step="0.01" name="received_amount" value="0" class="form-control form-control-sm"></div>
      </div>
      <div class="mb-3"><label class="small">UTR / Reference (if UPI)</label><input type="text" name="transaction_ref" class="form-control form-control-sm"></div>
      <button class="btn btn-primary w-100 py-2 fw-bold">Create Walk-In Appointment &amp; Receipt</button>
    </div>
  </div>
</form>
<?php require dirname(__DIR__) . '/dashboard_layout_bottom.php'; ?>

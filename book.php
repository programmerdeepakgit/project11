<?php
require_once __DIR__ . '/app/bootstrap.php';

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Uploader;
use App\Services\AppointmentService;

$pdo = Database::pdo();
$services = $pdo->query("
    SELECT s.*, sc.name AS cat_name
    FROM services s
    JOIN service_categories sc ON sc.id = s.category_id
    WHERE s.deleted_at IS NULL
    ORDER BY s.is_published DESC, sc.display_order ASC, s.display_order ASC
")->fetchAll();

$instantEnabled = get_setting('instant_booking_enabled', '1') === '1';
$preselectedId = (int) ($_GET['service_id'] ?? 0);
$preDate = trim($_GET['date'] ?? date('Y-m-d'));
$preInstant = !empty($_GET['instant']) && $instantEnabled;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();

    $rxFile = null;
    if (!empty($_FILES['prescription']['name'])) {
        $up = Uploader::upload($_FILES['prescription'], STORAGE_PATH . '/prescriptions', Uploader::documentMimes());
        if (!$up['ok']) {
            $error = 'Prescription upload error: ' . $up['error'];
        } else {
            $rxFile = $up['filename'];
        }
    }

    if ($error === '') {
        $input = $_POST;
        $input['prescription_file'] = $rxFile;
        $res = AppointmentService::createBooking($input, 'patient', null);
        if ($res['ok']) {
            redirect('payment.php?appt=' . urlencode($res['appointment_number']) . '&pin=' . urlencode($res['report_access_pin']));
        } else {
            $error = $res['error'];
        }
    }
}

$pageTitle = 'Book Appointment — ' . get_setting('business_name');
$activeNav = 'book';
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <div class="prx-hero-light p-4 p-lg-5 mb-4">
      <span class="prx-hero-badge-light mb-2"><i data-lucide="calendar-plus" style="width:15px;height:15px"></i>Online Booking</span>
      <h1 class="fw-bold mb-1" style="color:var(--prx-dark);">Book Diagnostic Appointment</h1>
      <p class="text-muted mb-0">Select one or more tests, choose your preferred slot, and receive an instant PDF appointment receipt.</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" id="bookingForm">
      <?= Csrf::field() ?>
      <div class="row g-4">
        <div class="col-lg-8">
          <!-- Step 1: Services -->
          <div class="prx-card p-4 mb-4">
            <h5 class="fw-bold mb-3">1. Select Diagnostic Services</h5>
            <div class="row g-2" style="max-height:320px;overflow-y:auto;">
              <?php foreach ($services as $svc): ?>
                <?php
                  $effPrice = ($svc['show_offer_price'] && $svc['offer_price'] > 0) ? (float) $svc['offer_price'] : (float) $svc['original_price'];
                  $checked = ($preselectedId === (int) $svc['id']) || in_array((int) $svc['id'], array_map('intval', $_POST['service_ids'] ?? []), true);
                ?>
                <div class="col-md-6">
                  <label class="border rounded-3 p-3 d-flex justify-content-between align-items-start gap-2 w-100 bg-light" style="cursor:pointer;">
                    <div class="form-check">
                      <input class="form-check-input svc-check" type="checkbox" name="service_ids[]" value="<?= (int) $svc['id'] ?>" data-price="<?= $effPrice ?>" data-name="<?= e($svc['name']) ?>" <?= $checked ? 'checked' : '' ?>>
                      <span class="fw-semibold d-block"><?= e($svc['name']) ?></span>
                      <span class="small text-muted"><?= e($svc['cat_name']) ?><?= !$svc['is_published'] ? ' • Sample/Unpublished' : '' ?></span>
                    </div>
                    <span class="fw-bold text-primary small text-nowrap"><?= format_inr($effPrice) ?></span>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Step 2: Date & Time -->
          <div class="prx-card p-4 mb-4">
            <h5 class="fw-bold mb-3">2. Appointment Date &amp; Time Slot</h5>
            <?php if ($instantEnabled): ?>
              <div class="form-check form-switch mb-3 p-3 bg-primary-subtle rounded-3">
                <input class="form-check-input ms-0 me-2" type="checkbox" name="is_instant_booking" value="1" id="instantToggle" <?= $preInstant ? 'checked' : '' ?>>
                <label class="form-check-label fw-bold text-primary" for="instantToggle">I am already at the diagnostic centre (Instant Booking)</label>
              </div>
            <?php endif; ?>

            <div id="slotPickerWrap" class="row g-3">
              <div class="col-md-5">
                <label class="form-label fw-semibold">Appointment Date *</label>
                <input type="date" name="appointment_date" id="apptDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= e($_POST['appointment_date'] ?? $preDate) ?>">
              </div>
              <div class="col-md-7">
                <label class="form-label fw-semibold">Available Time Slot *</label>
                <select name="time_slot_id" id="timeSlotSelect" class="form-select">
                  <option value="">Loading slots...</option>
                </select>
                <div id="slotMsg" class="small text-muted mt-1"></div>
              </div>
            </div>
          </div>

          <!-- Step 3: Patient Details -->
          <div class="prx-card p-4">
            <h5 class="fw-bold mb-3">3. Patient Details</h5>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Patient Full Name *</label>
                <input type="text" name="patient_name" class="form-control" value="<?= e($_POST['patient_name'] ?? '') ?>" required>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Age (Years) *</label>
                <input type="number" name="patient_age" class="form-control" min="1" max="120" value="<?= e($_POST['patient_age'] ?? '') ?>" required>
              </div>
              <div class="col-md-3">
                <label class="form-label fw-semibold">Gender</label>
                <select name="gender" class="form-select">
                  <option value="">Select</option>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                  <option value="Other">Other</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Mobile Number (10-digit) *</label>
                <input type="tel" name="patient_mobile" id="patientMobile" class="form-control" placeholder="e.g. 9835455204" value="<?= e($_POST['patient_mobile'] ?? '') ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Email (For Receipt &amp; Report Updates)</label>
                <input type="email" name="patient_email" class="form-control" value="<?= e($_POST['patient_email'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Referring Doctor (Optional)</label>
                <input type="text" name="referring_doctor" class="form-control" value="<?= e($_POST['referring_doctor'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-semibold">Upload Prescription (Optional, PDF/Image)</label>
                <input type="file" name="prescription" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Address (Optional)</label>
                <input type="text" name="patient_address" class="form-control" value="<?= e($_POST['patient_address'] ?? '') ?>">
              </div>
              <div class="col-12">
                <label class="form-label fw-semibold">Reason for Test / Symptoms (Optional)</label>
                <textarea name="reason_for_test" rows="2" class="form-control"><?= e($_POST['reason_for_test'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="consent_accepted" value="1" id="consentCheck" required>
                  <label class="form-check-label small" for="consentCheck">
                    I consent to <?= e(get_setting('business_name')) ?> using my appointment details for diagnostic scheduling, billing, and private report access as per the <a href="<?= e(base_url('privacy-policy.php')) ?>" target="_blank">Privacy Policy</a>.
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Summary Sidebar -->
        <div class="col-lg-4">
          <div class="prx-card p-4 sticky-top" style="top:90px;">
            <h5 class="fw-bold mb-3">Booking Summary</h5>
            <ul id="summaryList" class="list-unstyled small mb-3"></ul>
            <hr>
            <div class="input-group input-group-sm mb-2">
              <input type="text" name="coupon_code" id="couponCode" class="form-control text-uppercase" placeholder="Coupon code">
              <button type="button" id="applyCouponBtn" class="btn btn-outline-primary">Apply</button>
            </div>
            <div id="couponMsg" class="small mb-3"></div>

            <div class="d-flex justify-content-between small mb-1"><span>Subtotal</span><strong id="sumSubtotal">₹0.00</strong></div>
            <div class="d-flex justify-content-between small mb-1 text-success"><span>Discount</span><strong id="sumDiscount">- ₹0.00</strong></div>
            <div class="d-flex justify-content-between fs-5 fw-bold text-primary border-top pt-2 mb-3"><span>Payable Total</span><span id="sumTotal">₹0.00</span></div>

            <button type="submit" class="btn btn-prx-primary w-100 py-2">Confirm &amp; Proceed to Payment</button>
            <p class="small text-muted text-center mt-2 mb-0">Final totals are verified securely on the server.</p>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const checks = document.querySelectorAll('.svc-check');
  const sumList = document.getElementById('summaryList');
  const subEl = document.getElementById('sumSubtotal');
  const discEl = document.getElementById('sumDiscount');
  const totEl = document.getElementById('sumTotal');
  const dateEl = document.getElementById('apptDate');
  const slotEl = document.getElementById('timeSlotSelect');
  const slotMsg = document.getElementById('slotMsg');
  const instantToggle = document.getElementById('instantToggle');
  const slotWrap = document.getElementById('slotPickerWrap');
  let discount = 0;

  function recalc() {
    let sub = 0;
    sumList.innerHTML = '';
    checks.forEach(c => {
      if (c.checked) {
        const p = parseFloat(c.dataset.price || 0);
        sub += p;
        const li = document.createElement('li');
        li.className = 'd-flex justify-content-between mb-1';
        li.innerHTML = `<span>${c.dataset.name}</span><span class="fw-semibold">₹${p.toFixed(2)}</span>`;
        sumList.appendChild(li);
      }
    });
    if (!sumList.children.length) {
      sumList.innerHTML = '<li class="text-muted">No services selected yet.</li>';
    }
    const total = Math.max(0, sub - discount);
    subEl.textContent = '₹' + sub.toFixed(2);
    discEl.textContent = '- ₹' + discount.toFixed(2);
    totEl.textContent = '₹' + total.toFixed(2);
    return sub;
  }

  checks.forEach(c => c.addEventListener('change', () => { discount = 0; recalc(); }));
  recalc();

  async function loadSlots() {
    if (!dateEl || !dateEl.value) return;
    slotEl.innerHTML = '<option value="">Loading...</option>';
    try {
      const res = await fetch('<?= e(base_url('api/slots.php')) ?>?date=' + encodeURIComponent(dateEl.value));
      const data = await res.json();
      slotEl.innerHTML = '';
      if (!data.ok || !data.slots.length) {
        slotEl.innerHTML = '<option value="">No slots available</option>';
        slotMsg.textContent = data.error || 'No slots open for this date.';
      } else {
        slotMsg.textContent = '';
        data.slots.forEach(s => {
          const opt = document.createElement('option');
          opt.value = s.id;
          opt.textContent = s.label + (s.available ? ` (${s.remaining} left)` : ' (Full)');
          opt.disabled = !s.available;
          slotEl.appendChild(opt);
        });
      }
    } catch {
      slotMsg.textContent = 'Unable to load slots.';
    }
  }
  dateEl?.addEventListener('change', loadSlots);
  loadSlots();

  function toggleInstant() {
    if (instantToggle && instantToggle.checked) {
      slotWrap.style.opacity = '0.45';
      slotWrap.style.pointerEvents = 'none';
    } else {
      slotWrap.style.opacity = '1';
      slotWrap.style.pointerEvents = 'auto';
    }
  }
  instantToggle?.addEventListener('change', toggleInstant);
  toggleInstant();

  document.getElementById('applyCouponBtn')?.addEventListener('click', async () => {
    const code = document.getElementById('couponCode').value.trim();
    const sub = recalc();
    const ids = Array.from(checks).filter(c => c.checked).map(c => c.value).join(',');
    const mobile = document.getElementById('patientMobile').value.trim();
    const msg = document.getElementById('couponMsg');
    const fd = new FormData();
    fd.append('code', code);
    fd.append('subtotal', sub);
    fd.append('service_ids', ids);
    fd.append('mobile', mobile);
    const res = await fetch('<?= e(base_url('api/coupon.php')) ?>', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.ok) {
      discount = parseFloat(data.discount || 0);
      msg.className = 'small mb-3 text-success';
      msg.textContent = `Coupon ${data.code} applied! Saved ₹${discount.toFixed(2)}.`;
    } else {
      discount = 0;
      msg.className = 'small mb-3 text-danger';
      msg.textContent = data.error || 'Invalid coupon.';
    }
    recalc();
  });
});
</script>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

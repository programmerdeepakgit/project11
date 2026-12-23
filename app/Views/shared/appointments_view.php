<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Services\PaymentService;
use App\Services\NotificationService;

$user = Auth::requireAnyAuthenticated();
$pdo = Database::pdo();
$isAdmin = ($user['type'] === 'admin');

// Handle POST actions (queue update, status update, direct payment)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $act = $_POST['action'] ?? '';
    $apptId = (int) ($_POST['appointment_id'] ?? 0);

    $chk = $pdo->prepare("SELECT * FROM appointments WHERE id = ?");
    $chk->execute([$apptId]);
    $targetAppt = $chk->fetch();

    if ($targetAppt) {
        if ($targetAppt['is_closed'] && !$isAdmin) {
            flash('dash', 'Closed appointments can only be reopened by an Administrator.', 'danger');
            redirect(($isAdmin ? 'admin' : 'staff') . '/appointments.php?id=' . $apptId);
        }

        if ($act === 'queue_status') {
            $qs = $_POST['queue_status'] ?? 'waiting';
            $pdo->prepare("UPDATE appointment_queue SET queue_status = ?, called_at = IF(?='called', NOW(), called_at), completed_at = IF(?='completed', NOW(), completed_at) WHERE appointment_id = ?")
                ->execute([$qs, $qs, $qs, $apptId]);
            flash('dash', 'Queue status updated.', 'success');
        } elseif ($act === 'appt_status') {
            $newSt = $_POST['appointment_status'] ?? $targetAppt['appointment_status'];
            $note = trim($_POST['note'] ?? '');
            $pdo->prepare("UPDATE appointments SET appointment_status = ?, operator_notes = CONCAT(COALESCE(operator_notes,''), ?) WHERE id = ?")
                ->execute([$newSt, $note ? "\n[" . date('d-m H:i') . " " . $user['name'] . "]: $note" : '', $apptId]);
            $pdo->prepare("INSERT INTO appointment_status_history (appointment_id, old_status, new_status, note, changed_by_type, changed_by_id) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$apptId, $targetAppt['appointment_status'], $newSt, $note, $user['type'], $user['id']]);
            audit_log($user['type'], $user['id'], $user['name'], 'appointment_status_changed', 'appointments', $apptId, "$newSt: $note");
            flash('dash', 'Appointment status updated.', 'success');
        } elseif ($act === 'direct_payment') {
            $amt = (float) ($_POST['amount'] ?? 0);
            $method = $_POST['payment_method'] ?? 'cash';
            $ref = trim($_POST['transaction_ref'] ?? '');
            $notes = trim($_POST['notes'] ?? 'Recorded at centre');
            $sendEmail = !empty($_POST['send_email']);
            $res = PaymentService::recordDirectPayment($apptId, $amt, $method, $ref, $notes, $user['type'], $user['id'], $user['name'], $sendEmail);
            flash('dash', $res['ok'] ? 'Payment recorded & receipt updated.' . (!empty($res['email_sent']) ? ' Email sent!' : '') : $res['error'], $res['ok'] ? 'success' : 'danger');
        }
    }
    redirect(($isAdmin ? 'admin' : 'staff') . '/appointments.php' . ($apptId ? '?id=' . $apptId : ''));
}

// Single appointment detail view
if (!empty($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $pdo->prepare("
        SELECT a.*, p.full_name AS patient_name, p.age AS patient_age, p.gender, p.mobile AS patient_mobile, p.email AS patient_email, p.address AS patient_address,
               q.queue_number, q.queue_status
        FROM appointments a
        JOIN patients p ON p.id = a.patient_id
        LEFT JOIN appointment_queue q ON q.appointment_id = a.id
        WHERE a.id = ? LIMIT 1
    ");
    $stmt->execute([$id]);
    $appt = $stmt->fetch();
    if (!$appt) {
        flash('dash', 'Appointment not found.', 'danger');
        redirect(($isAdmin ? 'admin' : 'staff') . '/appointments.php');
    }

    $services = $pdo->prepare("SELECT * FROM appointment_services WHERE appointment_id = ?");
    $services->execute([$id]);
    $servicesList = $services->fetchAll();

    $payments = $pdo->prepare("SELECT * FROM payments WHERE appointment_id = ? ORDER BY id DESC");
    $payments->execute([$id]);
    $paymentsList = $payments->fetchAll();

    $subs = $pdo->prepare("SELECT * FROM payment_submissions WHERE appointment_id = ? ORDER BY id DESC");
    $subs->execute([$id]);
    $subsList = $subs->fetchAll();

    $hist = $pdo->prepare("SELECT * FROM appointment_status_history WHERE appointment_id = ? ORDER BY id DESC");
    $hist->execute([$id]);
    $histList = $hist->fetchAll();

    $activeDash = 'appointments';
    $dashTitle = 'Appointment: ' . $appt['appointment_number'];
    require dirname(__DIR__) . '/dashboard_layout_top.php';
    ?>
    <div class="mb-3 d-flex justify-content-between flex-wrap gap-2">
      <a href="appointments.php" class="btn btn-sm btn-outline-secondary">&larr; Back to Appointments</a>
      <div class="d-flex gap-2">
        <a href="<?= e(base_url('receipt.php?appt=' . urlencode($appt['appointment_number']))) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Download PDF Receipt</a>
        <a href="reports.php?q=<?= urlencode($appt['appointment_number']) ?>" class="btn btn-sm btn-success">Manage Report</a>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="prx-stat-card mb-4">
          <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
              <h4 class="fw-bold text-primary mb-1"><?= e($appt['appointment_number']) ?> <span class="badge bg-dark ms-1">Queue #<?= (int) $appt['queue_number'] ?></span></h4>
              <div class="small text-muted">PIN: <strong><?= e($appt['report_access_pin']) ?></strong> | Source: <span class="badge bg-info text-dark"><?= strtoupper($appt['booking_source']) ?></span></div>
            </div>
            <span class="badge bg-primary fs-6"><?= strtoupper(str_replace('_', ' ', $appt['appointment_status'])) ?></span>
          </div>
          <div class="row g-2 small">
            <div class="col-md-6"><strong>Patient:</strong> <?= e($appt['patient_name']) ?> (<?= (int) $appt['patient_age'] ?> yrs)</div>
            <div class="col-md-6"><strong>Mobile:</strong> <?= e($appt['patient_mobile']) ?></div>
            <div class="col-md-6"><strong>Email:</strong> <?= e($appt['patient_email'] ?: 'N/A') ?></div>
            <div class="col-md-6"><strong>Date &amp; Slot:</strong> <?= e($appt['appointment_date']) ?> | <?= e($appt['time_slot_label']) ?></div>
            <div class="col-md-6"><strong>Ref. Doctor:</strong> <?= e($appt['referring_doctor'] ?: 'N/A') ?></div>
            <?php if ($appt['prescription_file']): ?>
              <div class="col-md-6"><a href="<?= e(base_url('api/report-download.php?type=prescription&id=' . $appt['id'])) ?>" target="_blank" class="btn btn-xs btn-outline-primary btn-sm">View Prescription</a></div>
            <?php endif; ?>
          </div>
          <hr>
          <h6 class="fw-bold">Selected Services</h6>
          <ul class="small mb-0">
            <?php foreach ($servicesList as $s): ?>
              <li><?= e($s['service_name']) ?> — <strong><?= format_inr($s['unit_price']) ?></strong></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="prx-stat-card">
          <h6 class="fw-bold mb-3">Payment Ledger &amp; Submissions</h6>
          <div class="row g-2 small mb-3">
            <div class="col-4">Total: <strong><?= format_inr($appt['total_amount']) ?></strong></div>
            <div class="col-4 text-success">Paid: <strong><?= format_inr($appt['paid_amount']) ?></strong></div>
            <div class="col-4 text-danger">Remaining: <strong><?= format_inr($appt['remaining_amount']) ?></strong></div>
          </div>
          <?php if (!empty($paymentsList)): ?>
            <table class="table table-sm small">
              <thead><tr><th>Ref</th><th>Method</th><th>Amount</th><th>Date</th></tr></thead>
              <tbody>
                <?php foreach ($paymentsList as $p): ?>
                  <tr><td><?= e($p['payment_ref']) ?></td><td><?= strtoupper($p['payment_method']) ?></td><td class="text-success fw-bold"><?= format_inr($p['amount']) ?></td><td><?= e($p['paid_at']) ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="prx-stat-card mb-4">
          <h6 class="fw-bold mb-3">Update Status &amp; Queue</h6>
          <form method="post" class="d-flex gap-2 mb-3">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="queue_status">
            <input type="hidden" name="appointment_id" value="<?= $id ?>">
            <select name="queue_status" class="form-select form-select-sm">
              <?php foreach (['waiting','called','in_progress','completed','skipped'] as $qs): ?>
                <option value="<?= $qs ?>" <?= $appt['queue_status'] === $qs ? 'selected' : '' ?>>Queue: <?= ucfirst(str_replace('_', ' ', $qs)) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-primary">Update</button>
          </form>

          <form method="post">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="appt_status">
            <input type="hidden" name="appointment_id" value="<?= $id ?>">
            <div class="mb-2">
              <select name="appointment_status" class="form-select form-select-sm">
                <?php foreach (['registered','payment_pending','payment_verified','test_pending','test_completed','report_under_process','report_ready','physical_collection_required','report_delivered','cancelled'] as $st): ?>
                  <option value="<?= $st ?>" <?= $appt['appointment_status'] === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-2"><input type="text" name="note" class="form-control form-control-sm" placeholder="Operator note (optional)"></div>
            <button class="btn btn-sm btn-primary w-100">Save Status</button>
          </form>
        </div>

        <?php if ((float) $appt['remaining_amount'] > 0): ?>
        <div class="prx-stat-card mb-4">
          <h6 class="fw-bold mb-3">Record Direct Payment (Cash / Desk UPI)</h6>
          <form method="post">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="direct_payment">
            <input type="hidden" name="appointment_id" value="<?= $id ?>">
            <div class="row g-2 mb-2">
              <div class="col-6"><input type="number" step="0.01" name="amount" value="<?= e($appt['remaining_amount']) ?>" class="form-control form-control-sm" required></div>
              <div class="col-6">
                <select name="payment_method" class="form-select form-select-sm">
                  <option value="cash">Cash</option>
                  <option value="upi">UPI</option>
                  <option value="other">Other</option>
                </select>
              </div>
            </div>
            <input type="text" name="transaction_ref" class="form-control form-control-sm mb-2" placeholder="UTR / Receipt Ref (optional for cash)">
            <div class="form-check small mb-2">
              <input class="form-check-input" type="checkbox" name="send_email" value="1" id="sendPayMail" checked>
              <label class="form-check-label" for="sendPayMail">Email updated PDF receipt to patient</label>
            </div>
            <button class="btn btn-sm btn-success w-100">Record Payment</button>
          </form>
        </div>
        <?php endif; ?>

        <div class="prx-stat-card">
          <h6 class="fw-bold mb-2">Status Audit History</h6>
          <div class="small" style="max-height:180px;overflow-y:auto;">
            <?php foreach ($histList as $h): ?>
              <div class="border-bottom py-1"><strong><?= e($h['new_status']) ?></strong> <span class="text-muted">(<?= e($h['created_at']) ?>)</span><br><?= e($h['note']) ?></div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <?php
    require dirname(__DIR__) . '/dashboard_layout_bottom.php';
    exit;
}

// List View
$filter = $_GET['filter'] ?? 'all';
$q = trim($_GET['q'] ?? '');
$where = ["1=1"];
$params = [];

if ($filter === 'today') {
    $where[] = "a.appointment_date = CURDATE()";
} elseif ($filter === 'upcoming') {
    $where[] = "a.appointment_date >= CURDATE() AND a.appointment_status NOT IN ('closed','cancelled')";
} elseif ($filter === 'completed') {
    $where[] = "a.appointment_status IN ('report_ready','report_delivered','closed')";
} elseif ($filter === 'cancelled') {
    $where[] = "a.appointment_status = 'cancelled'";
} elseif ($filter === 'online') {
    $where[] = "a.booking_source = 'online'";
} elseif ($filter === 'offline') {
    $where[] = "a.booking_source = 'offline'";
}

if ($q !== '') {
    $where[] = "(a.appointment_number LIKE ? OR p.full_name LIKE ? OR p.mobile LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$sql = "
    SELECT a.*, p.full_name AS patient_name, p.age AS patient_age, p.mobile AS patient_mobile, q.queue_number, q.queue_status,
           (SELECT GROUP_CONCAT(service_name SEPARATOR ', ') FROM appointment_services WHERE appointment_id = a.id) AS services_text
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    LEFT JOIN appointment_queue q ON q.appointment_id = a.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY a.id DESC LIMIT 100
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$activeDash = 'appointments';
$dashTitle = 'Appointments & Queue';
require dirname(__DIR__) . '/dashboard_layout_top.php';
?>
<div class="prx-stat-card mb-4">
  <form class="row g-2 align-items-center" method="get">
    <div class="col-md-4"><input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Search Appointment No, Name, Mobile..."></div>
    <div class="col-md-3">
      <select name="filter" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="all" <?= $filter==='all'?'selected':'' ?>>All Appointments</option>
        <option value="today" <?= $filter==='today'?'selected':'' ?>>Today's Queue</option>
        <option value="upcoming" <?= $filter==='upcoming'?'selected':'' ?>>Upcoming</option>
        <option value="completed" <?= $filter==='completed'?'selected':'' ?>>Completed</option>
        <option value="online" <?= $filter==='online'?'selected':'' ?>>Online Bookings</option>
        <option value="offline" <?= $filter==='offline'?'selected':'' ?>>Offline Walk-ins</option>
        <option value="cancelled" <?= $filter==='cancelled'?'selected':'' ?>>Cancelled</option>
      </select>
    </div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Search</button></div>
    <div class="col-md-3 text-md-end"><a href="new-appointment.php" class="btn btn-sm btn-success">+ New Walk-in Appointment</a></div>
  </form>
</div>

<div class="prx-stat-card overflow-hidden p-0">
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light">
        <tr>
          <th>Q#</th>
          <th>Appt No.</th>
          <th>Patient</th>
          <th>Services</th>
          <th>Date &amp; Time</th>
          <th>Total / Paid</th>
          <th>Source</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="9" class="text-center py-4 text-muted">No appointments found.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td><span class="badge bg-dark">#<?= (int) $r['queue_number'] ?></span></td>
            <td class="fw-bold text-primary"><?= e($r['appointment_number']) ?></td>
            <td><?= e($r['patient_name']) ?> (<?= (int) $r['patient_age'] ?>)<br><span class="text-muted"><?= e($r['patient_mobile']) ?></span></td>
            <td style="max-width:200px;" class="text-truncate"><?= e($r['services_text']) ?></td>
            <td><?= e($r['appointment_date']) ?><br><span class="text-muted"><?= e($r['time_slot_label']) ?></span></td>
            <td><?= format_inr($r['total_amount']) ?><br><span class="text-success">Paid: <?= format_inr($r['paid_amount']) ?></span></td>
            <td><span class="badge bg-light text-dark border"><?= strtoupper($r['booking_source']) ?></span></td>
            <td><span class="badge bg-primary-subtle text-primary"><?= strtoupper(str_replace('_', ' ', $r['appointment_status'])) ?></span></td>
            <td><a href="appointments.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-outline-primary">Open</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__) . '/dashboard_layout_bottom.php'; ?>

<?php
require_once __DIR__ . '/app/bootstrap.php';

use App\Core\Csrf;
use App\Core\Database;

$pdo = Database::pdo();
$error = '';
$appt = null;
$report = null;
$services = [];

$statusLabels = [
    'registered' => 'Appointment Registered',
    'payment_pending' => 'Payment Pending',
    'payment_verified' => 'Payment Verified',
    'test_pending' => 'Test Pending',
    'test_completed' => 'Test Completed',
    'report_under_process' => 'Report Under Process',
    'report_ready' => 'Report Ready',
    'physical_collection_required' => 'Physical Collection Required',
    'report_delivered' => 'Report Delivered',
    'closed' => 'Appointment Closed',
    'cancelled' => 'Cancelled',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $apptNo = strtoupper(trim($_POST['appointment_number'] ?? ''));
    $pin = trim($_POST['access_pin'] ?? '');
    $ip = client_ip();

    // Throttling check
    $maxAttempts = (int) app_config('security.report_max_attempts', 5);
    $mins = (int) app_config('security.report_lockout_minutes', 15);
    $cutoff = date('Y-m-d H:i:s', time() - ($mins * 60));

    $tStmt = $pdo->prepare("SELECT COUNT(*) FROM report_access_logs WHERE ip_address = ? AND action = 'lookup_failed' AND created_at >= ?");
    $tStmt->execute([$ip, $cutoff]);
    if ((int) $tStmt->fetchColumn() >= $maxAttempts) {
        $error = "Too many failed verification attempts. Please wait $mins minutes before trying again.";
    } elseif ($apptNo === '' || $pin === '') {
        $error = 'Please enter both Appointment Number and Report Access PIN.';
    } else {
        $stmt = $pdo->prepare("
            SELECT a.*, p.full_name AS patient_name, p.age AS patient_age, p.mobile AS patient_mobile
            FROM appointments a JOIN patients p ON p.id = a.patient_id
            WHERE a.appointment_number = ? AND a.report_access_pin = ? LIMIT 1
        ");
        $stmt->execute([$apptNo, $pin]);
        $appt = $stmt->fetch();

        if (!$appt) {
            $pdo->prepare("INSERT INTO report_access_logs (appointment_number, ip_address, action, user_agent) VALUES (?, ?, 'lookup_failed', ?)")
                ->execute([$apptNo, $ip, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250)]);
            $error = 'Invalid Appointment Number or Report Access PIN.';
        } else {
            $pdo->prepare("INSERT INTO report_access_logs (appointment_id, appointment_number, ip_address, action, user_agent) VALUES (?, ?, ?, 'lookup_success', ?)")
                ->execute([$appt['id'], $apptNo, $ip, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250)]);

            $_SESSION['report_auth'] = [
                'appointment_id' => (int) $appt['id'],
                'appointment_number' => $appt['appointment_number'],
                'pin' => $pin,
                'expires' => time() + 1800,
            ];

            $sStmt = $pdo->prepare("SELECT * FROM appointment_services WHERE appointment_id = ?");
            $sStmt->execute([$appt['id']]);
            $services = $sStmt->fetchAll();

            $rStmt = $pdo->prepare("SELECT * FROM reports WHERE appointment_id = ? AND is_published = 1 ORDER BY id DESC LIMIT 1");
            $rStmt->execute([$appt['id']]);
            $report = $rStmt->fetch();
        }
    }
}

$pageTitle = 'Check Appointment Status & Download Report — ' . get_setting('business_name');
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-4 py-md-5">
  <div class="container" style="max-width:780px;">
    <div class="prx-hero-light p-4 p-lg-5 text-center mb-4">
      <span class="prx-hero-badge-light mb-2"><i data-lucide="file-lock-2" style="width:15px;height:15px"></i>Private Report Portal</span>
      <h1 class="fw-bold mb-1" style="color:var(--prx-dark);">Check Appointment &amp; Report Status</h1>
      <p class="text-muted mb-0">Enter your Appointment Number and 6-digit Report Access PIN from your receipt.</p>
    </div>

    <div class="prx-card p-4 mb-4">
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="row g-3 align-items-end">
        <?= Csrf::field() ?>
        <div class="col-md-5">
          <label class="form-label fw-semibold">Appointment Number *</label>
          <input type="text" name="appointment_number" class="form-control text-uppercase" placeholder="e.g. PRX-20261223-0001" value="<?= e($_POST['appointment_number'] ?? '') ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Report Access PIN *</label>
          <input type="password" name="access_pin" class="form-control" placeholder="6-digit PIN" value="<?= e($_POST['access_pin'] ?? '') ?>" required>
        </div>
        <div class="col-md-3">
          <button class="btn btn-prx-primary w-100 py-2">Verify &amp; View</button>
        </div>
      </form>
    </div>

    <?php if ($appt): ?>
      <div class="prx-card p-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <h4 class="fw-bold text-primary mb-1"><?= e($appt['appointment_number']) ?></h4>
            <div class="small text-muted">Patient: <strong><?= e($appt['patient_name']) ?></strong> | Date: <?= e(date('d M Y', strtotime($appt['appointment_date']))) ?> (<?= e($appt['time_slot_label']) ?>)</div>
          </div>
          <span class="badge bg-primary fs-6 rounded-pill px-3 py-2"><?= e($statusLabels[$appt['appointment_status']] ?? ucfirst($appt['appointment_status'])) ?></span>
        </div>

        <div class="row g-3 mb-4 small">
          <div class="col-sm-4"><div class="p-3 bg-light rounded-3">Total: <strong><?= format_inr($appt['total_amount']) ?></strong></div></div>
          <div class="col-sm-4"><div class="p-3 bg-light rounded-3 text-success">Verified Paid: <strong><?= format_inr($appt['paid_amount']) ?></strong></div></div>
          <div class="col-sm-4"><div class="p-3 bg-light rounded-3">Remaining: <strong><?= format_inr($appt['remaining_amount']) ?></strong></div></div>
        </div>

        <?php if ($report): ?>
          <div class="alert alert-info border-0 rounded-4 p-4">
            <h6 class="fw-bold mb-2">Report Update</h6>
            <?php if (!empty($report['status_message'])): ?>
              <p class="mb-3"><?= nl2br(e($report['status_message'])) ?></p>
            <?php endif; ?>

            <?php if ($report['report_mode'] === 'pdf' && !empty($report['file_path'])): ?>
              <a href="<?= e(base_url('api/report-download.php?type=report&id=' . $report['id'])) ?>" class="btn btn-success rounded-pill px-4 fw-semibold">
                <i data-lucide="download" style="width:16px;height:16px" class="me-1"></i>Download Report PDF
              </a>
            <?php elseif ($report['report_mode'] === 'external_link' && !empty($report['external_url'])): ?>
              <a href="<?= e($report['external_url']) ?>" target="_blank" rel="noopener" class="btn btn-success rounded-pill px-4 fw-semibold">Open Report Link</a>
            <?php elseif ($report['report_mode'] === 'physical'): ?>
              <div class="fw-semibold text-dark">Your report is ready. Please visit <?= e(get_setting('business_name')) ?> for physical collection.</div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="alert alert-light border">Your diagnostic report has not been uploaded yet. Please check again later.</div>
        <?php endif; ?>

        <div class="d-flex gap-2 mt-3">
          <a href="<?= e(base_url('receipt.php?appt=' . urlencode($appt['appointment_number']) . '&pin=' . urlencode($appt['report_access_pin']))) ?>" class="btn btn-outline-primary rounded-pill btn-sm">Download Receipt PDF</a>
          <?php if ((float) $appt['remaining_amount'] > 0): ?>
            <a href="<?= e(base_url('payment.php?appt=' . urlencode($appt['appointment_number']) . '&pin=' . urlencode($appt['report_access_pin']))) ?>" class="btn btn-outline-success rounded-pill btn-sm">Pay Remaining / Submit UTR</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

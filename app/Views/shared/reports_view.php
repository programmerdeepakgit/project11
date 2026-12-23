<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Uploader;
use App\Core\Validator;
use App\Libraries\EmailTemplates;
use App\Libraries\SmtpMailer;
use App\Services\NotificationService;

$user = Auth::requireAnyAuthenticated();
$pdo = Database::pdo();
$isAdmin = ($user['type'] === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $act = $_POST['action'] ?? '';
    $apptId = (int) ($_POST['appointment_id'] ?? 0);

    $stmt = $pdo->prepare("SELECT a.*, p.full_name AS patient_name, p.email AS patient_email, p.mobile AS patient_mobile FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE a.id = ? LIMIT 1");
    $stmt->execute([$apptId]);
    $appt = $stmt->fetch();

    if ($appt) {
        if ($act === 'save_report') {
            if ($appt['is_closed'] && !$isAdmin) {
                flash('dash', 'Closed appointment cannot be modified by operator.', 'danger');
                redirect(($isAdmin ? 'admin' : 'staff') . '/reports.php');
            }
            $mode = $_POST['report_mode'] ?? 'message';
            $newStatus = $_POST['appointment_status'] ?? 'report_ready';
            $msg = trim($_POST['status_message'] ?? '');
            $extUrl = trim($_POST['external_url'] ?? '');
            $filePath = null;
            $origName = null;

            if ($mode === 'pdf') {
                if (empty($_FILES['report_pdf']['name'])) {
                    flash('dash', 'Please select a PDF file to upload.', 'danger');
                    redirect(($isAdmin ? 'admin' : 'staff') . '/reports.php?q=' . urlencode($appt['appointment_number']));
                }
                $up = Uploader::upload($_FILES['report_pdf'], STORAGE_PATH . '/reports', Uploader::pdfOnlyMimes());
                if (!$up['ok']) {
                    flash('dash', $up['error'], 'danger');
                    redirect(($isAdmin ? 'admin' : 'staff') . '/reports.php?q=' . urlencode($appt['appointment_number']));
                }
                $filePath = $up['filename'];
                $origName = $up['original_name'];
            } elseif ($mode === 'external_link' && !Validator::isValidUrl($extUrl)) {
                flash('dash', 'Please enter a valid http/https external report URL.', 'danger');
                redirect(($isAdmin ? 'admin' : 'staff') . '/reports.php?q=' . urlencode($appt['appointment_number']));
            }

            $pdo->prepare("INSERT INTO reports (appointment_id, report_mode, file_path, original_filename, external_url, status_message, uploaded_by_type, uploaded_by_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$apptId, $mode, $filePath, $origName, $extUrl ?: null, $msg ?: null, $user['type'], $user['id']]);

            $pdo->prepare("UPDATE appointments SET appointment_status = ? WHERE id = ?")->execute([$newStatus, $apptId]);
            $pdo->prepare("INSERT INTO appointment_status_history (appointment_id, old_status, new_status, note, changed_by_type, changed_by_id) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$apptId, $appt['appointment_status'], $newStatus, "Report updated ($mode)", $user['type'], $user['id']]);

            NotificationService::create('all', 'report_updated', 'Report Updated: ' . $appt['appointment_number'], "Status: $newStatus", 'reports.php?q=' . urlencode($appt['appointment_number']));
            audit_log($user['type'], $user['id'], $user['name'], 'report_updated', 'appointments', $apptId, "Mode: $mode, Status: $newStatus");

            $flashMsg = 'Report saved successfully.';
            if (!empty($_POST['send_email_now']) && !empty($appt['patient_email']) && SmtpMailer::isConfigured()) {
                $atts = ($filePath && is_file(STORAGE_PATH . '/reports/' . $filePath))
                    ? [['path' => STORAGE_PATH . '/reports/' . $filePath, 'name' => $appt['appointment_number'] . '-Report.pdf', 'mime' => 'application/pdf']]
                    : [];
                $html = EmailTemplates::reportReady($appt, ucwords(str_replace('_', ' ', $newStatus)), $msg, !empty($atts), $extUrl ?: null);
                $mailRes = SmtpMailer::send($appt['patient_email'], $appt['patient_name'], 'Diagnostic Report Update - ' . $appt['appointment_number'], $html, $atts);
                $flashMsg .= $mailRes['ok'] ? ' Email sent to patient!' : ' (Email error: ' . $mailRes['error'] . ')';
            }
            flash('dash', $flashMsg, 'success');
        } elseif ($act === 'email_latest_report') {
            if (empty($appt['patient_email'])) {
                flash('dash', 'Patient email is not recorded for this appointment.', 'warning');
            } elseif (!SmtpMailer::isConfigured()) {
                flash('dash', 'Gmail SMTP is not configured yet (Admin > Gmail SMTP Settings).', 'warning');
            } else {
                $rStmt = $pdo->prepare("SELECT * FROM reports WHERE appointment_id = ? ORDER BY id DESC LIMIT 1");
                $rStmt->execute([$apptId]);
                $rep = $rStmt->fetch();
                $atts = [];
                if ($rep && $rep['report_mode'] === 'pdf' && !empty($rep['file_path'])) {
                    $p = STORAGE_PATH . '/reports/' . basename($rep['file_path']);
                    if (is_file($p)) {
                        $atts[] = ['path' => $p, 'name' => $appt['appointment_number'] . '-Report.pdf', 'mime' => 'application/pdf'];
                    }
                }
                $html = EmailTemplates::reportReady($appt, ucwords(str_replace('_', ' ', $appt['appointment_status'])), $rep['status_message'] ?? '', !empty($atts), $rep['external_url'] ?? null);
                $mailRes = SmtpMailer::send($appt['patient_email'], $appt['patient_name'], 'Diagnostic Report Ready - ' . $appt['appointment_number'], $html, $atts);
                flash('dash', $mailRes['ok'] ? 'Report email sent to ' . $appt['patient_email'] : 'Email failed: ' . $mailRes['error'], $mailRes['ok'] ? 'success' : 'danger');
            }
        } elseif ($act === 'close_appt') {
            $pdo->prepare("UPDATE appointments SET is_closed = 1, closed_at = NOW(), closed_by_type = ?, closed_by_id = ?, appointment_status = 'closed' WHERE id = ?")
                ->execute([$user['type'], $user['id'], $apptId]);
            audit_log($user['type'], $user['id'], $user['name'], 'appointment_closed', 'appointments', $apptId, 'Appointment closed');
            flash('dash', 'Appointment closed.', 'success');
        } elseif ($act === 'reopen_appt' && $isAdmin) {
            $pdo->prepare("UPDATE appointments SET is_closed = 0, appointment_status = 'report_ready' WHERE id = ?")->execute([$apptId]);
            audit_log($user['type'], $user['id'], $user['name'], 'appointment_reopened', 'appointments', $apptId, trim($_POST['reopen_reason'] ?? 'Reopened by admin'));
            flash('dash', 'Appointment reopened by Admin.', 'info');
        }
    }
    redirect(($isAdmin ? 'admin' : 'staff') . '/reports.php?q=' . urlencode($_GET['q'] ?? ''));
}

$q = trim($_GET['q'] ?? '');
$sql = "
    SELECT a.*, p.full_name AS patient_name, p.mobile AS patient_mobile, p.email AS patient_email,
           (SELECT id FROM reports WHERE appointment_id = a.id ORDER BY id DESC LIMIT 1) AS latest_report_id,
           (SELECT report_mode FROM reports WHERE appointment_id = a.id ORDER BY id DESC LIMIT 1) AS latest_report_mode
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    WHERE a.appointment_status != 'cancelled'
";
$params = [];
if ($q !== '') {
    $sql .= " AND (a.appointment_number LIKE ? OR p.full_name LIKE ? OR p.mobile LIKE ?)";
    $params = ["%$q%", "%$q%", "%$q%"];
}
$sql .= " ORDER BY a.id DESC LIMIT 40";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$activeDash = 'reports';
$dashTitle = 'Reports Management & Patient Updates';
require dirname(__DIR__) . '/dashboard_layout_top.php';
$centreName = get_setting('business_name', 'Prakash Digital X-Ray & Ultrasound');
$portalUrl = base_url('check-report.php');
?>
<div class="prx-stat-card mb-4">
  <form class="d-flex gap-2" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Search Appointment No, Patient Name, or Mobile...">
    <button class="btn btn-sm btn-primary px-4">Search</button>
  </form>
</div>

<?php foreach ($rows as $r): ?>
  <?php
    $waText = "Hello {$r['patient_name']}, your diagnostic report update from {$centreName} for Appointment {$r['appointment_number']} is ready. Check status & download online at: {$portalUrl} using Appointment No: {$r['appointment_number']} and PIN: {$r['report_access_pin']}";
    $waLink = "https://wa.me/91" . preg_replace('/\D/', '', $r['patient_mobile']) . "?text=" . rawurlencode($waText);
  ?>
  <div class="prx-stat-card mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
      <div>
        <h6 class="fw-bold text-primary mb-0"><?= e($r['appointment_number']) ?> — <?= e($r['patient_name']) ?> (<?= e($r['patient_mobile']) ?>)</h6>
        <small class="text-muted">PIN: <strong><?= e($r['report_access_pin']) ?></strong> | Email: <?= e($r['patient_email'] ?: 'Not provided') ?> | Status: <span class="badge bg-primary"><?= strtoupper(str_replace('_', ' ', $r['appointment_status'])) ?></span></small>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <!-- Pre-entered WhatsApp update button -->
        <a href="<?= e($waLink) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success">
          <i data-lucide="message-circle" style="width:14px;height:14px" class="me-1"></i>Send WhatsApp Update
        </a>

        <!-- Email Report + PDF Attachment button -->
        <?php if (!empty($r['patient_email'])): ?>
          <form method="post" class="d-inline">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="email_latest_report">
            <input type="hidden" name="appointment_id" value="<?= (int) $r['id'] ?>">
            <button class="btn btn-sm btn-outline-primary"><i data-lucide="mail" style="width:14px;height:14px" class="me-1"></i>Email Report (+PDF)</button>
          </form>
        <?php endif; ?>

        <?php if ($r['latest_report_id'] && $r['latest_report_mode'] === 'pdf'): ?>
          <a href="<?= e(base_url('api/report-download.php?type=report&id=' . $r['latest_report_id'])) ?>" class="btn btn-sm btn-outline-dark">Download PDF</a>
        <?php endif; ?>

        <?php if (!$r['is_closed']): ?>
          <form method="post" class="d-inline" onsubmit="return confirm('Close this appointment?');">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="close_appt">
            <input type="hidden" name="appointment_id" value="<?= (int) $r['id'] ?>">
            <button class="btn btn-sm btn-outline-secondary">Close</button>
          </form>
        <?php elseif ($isAdmin): ?>
          <form method="post" class="d-inline">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="reopen_appt">
            <input type="hidden" name="appointment_id" value="<?= (int) $r['id'] ?>">
            <button class="btn btn-sm btn-warning text-dark">Reopen (Admin)</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$r['is_closed']): ?>
      <form method="post" enctype="multipart/form-data" class="row g-2 align-items-end bg-light p-3 rounded-3">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="save_report">
        <input type="hidden" name="appointment_id" value="<?= (int) $r['id'] ?>">
        <div class="col-md-2">
          <label class="small fw-semibold">Mode</label>
          <select name="report_mode" class="form-select form-select-sm">
            <option value="pdf">Upload PDF</option>
            <option value="external_link">External Link</option>
            <option value="message">Display Message</option>
            <option value="physical">Physical Collection</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="small fw-semibold">Status</label>
          <select name="appointment_status" class="form-select form-select-sm">
            <option value="report_under_process">Under Process</option>
            <option value="report_ready" selected>Report Ready</option>
            <option value="physical_collection_required">Physical Collection</option>
            <option value="report_delivered">Report Delivered</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="small fw-semibold">PDF File / External URL</label>
          <input type="file" name="report_pdf" accept=".pdf" class="form-control form-control-sm mb-1">
          <input type="url" name="external_url" placeholder="Or external https:// link" class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
          <label class="small fw-semibold">Message for Patient</label>
          <input type="text" name="status_message" class="form-control form-control-sm" placeholder="e.g. Report ready for download / collection">
        </div>
        <div class="col-md-2">
          <div class="form-check small mb-1"><input class="form-check-input" type="checkbox" name="send_email_now" value="1" checked> <label class="form-check-label">Email + PDF</label></div>
          <button class="btn btn-sm btn-primary w-100">Save Report</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/dashboard_layout_bottom.php'; ?>

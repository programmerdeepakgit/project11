<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Database;

Auth::requireStaff();
$pdo = Database::pdo();

$today = date('Y-m-d');
$todayAppts = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE() AND appointment_status != 'cancelled'")->fetchColumn();
$pendingApprovals = (int) $pdo->query("SELECT COUNT(*) FROM payment_submissions WHERE status = 'pending'")->fetchColumn();
$pendingReports = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_status IN ('payment_verified','test_pending','test_completed','report_under_process')")->fetchColumn();

$activeDash = 'home';
$dashTitle = 'Operator Dashboard';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="prx-stat-card"><div class="small text-muted">Today's Appointments</div><div class="fs-2 fw-bold text-primary"><?= $todayAppts ?></div></div></div>
  <div class="col-md-4"><div class="prx-stat-card"><div class="small text-muted">Pending UTR Approvals</div><div class="fs-2 fw-bold text-warning"><?= $pendingApprovals ?></div></div></div>
  <div class="col-md-4"><div class="prx-stat-card"><div class="small text-muted">Reports In Queue</div><div class="fs-2 fw-bold text-info"><?= $pendingReports ?></div></div></div>
</div>

<div class="prx-stat-card">
  <h6 class="fw-bold mb-3">Quick Operator Actions</h6>
  <div class="d-flex flex-wrap gap-2">
    <a href="new-appointment.php" class="btn btn-primary rounded-pill px-4">+ New Walk-In Appointment</a>
    <a href="appointments.php?filter=today" class="btn btn-outline-primary rounded-pill px-4">Today's Queue</a>
    <a href="payment-approvals.php" class="btn btn-outline-warning text-dark rounded-pill px-4">Verify UTR Payments (<?= $pendingApprovals ?>)</a>
    <a href="reports.php" class="btn btn-outline-success rounded-pill px-4">Upload &amp; Send Reports</a>
  </div>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

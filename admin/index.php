<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;

Auth::requireAdmin();
$pdo = Database::pdo();

$period = $_GET['period'] ?? 'month';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

if ($period === 'today') {
    $from = $to = date('Y-m-d');
} elseif ($period === 'yesterday') {
    $from = $to = date('Y-m-d', strtotime('-1 day'));
} elseif ($period === 'week') {
    $from = date('Y-m-d', strtotime('monday this week'));
    $to = date('Y-m-d');
} elseif ($period === 'month') {
    $from = date('Y-m-01');
    $to = date('Y-m-d');
} elseif ($period === 'all') {
    $from = '2000-01-01';
    $to = '2099-12-31';
}

// Appointment KPIs
$aStmt = $pdo->prepare("
    SELECT
      COUNT(*) AS total,
      SUM(CASE WHEN appointment_date = CURDATE() THEN 1 ELSE 0 END) AS today_count,
      SUM(CASE WHEN appointment_status IN ('registered','payment_pending','payment_verified','test_pending','report_under_process') THEN 1 ELSE 0 END) AS pending_count,
      SUM(CASE WHEN appointment_status IN ('report_ready','report_delivered','closed') THEN 1 ELSE 0 END) AS completed_count,
      SUM(CASE WHEN appointment_status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
      COALESCE(SUM(CASE WHEN appointment_status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS booked_value,
      COALESCE(SUM(CASE WHEN appointment_status != 'cancelled' THEN remaining_amount ELSE 0 END), 0) AS remaining_dues
    FROM appointments
    WHERE appointment_date BETWEEN ? AND ?
");
$aStmt->execute([$from, $to]);
$apptStats = $aStmt->fetch();

// Verified Collections
$pStmt = $pdo->prepare("
    SELECT
      COALESCE(SUM(CASE WHEN payment_type='payment' THEN amount WHEN payment_type='adjustment' THEN amount ELSE 0 END), 0) -
      COALESCE(SUM(CASE WHEN payment_type='refund' THEN amount ELSE 0 END), 0) AS verified_revenue
    FROM payments WHERE DATE(paid_at) BETWEEN ? AND ?
");
$pStmt->execute([$from, $to]);
$verifiedRevenue = (float) $pStmt->fetchColumn();

// Expenses
$eStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE deleted_at IS NULL AND expense_date BETWEEN ? AND ?");
$eStmt->execute([$from, $to]);
$totalExpenses = (float) $eStmt->fetchColumn();

$netCash = $verifiedRevenue - $totalExpenses;
$pendingApprovals = (int) $pdo->query("SELECT COUNT(*) FROM payment_submissions WHERE status = 'pending'")->fetchColumn();

// Unpublished samples notice
$unpubDocs = (int) $pdo->query("SELECT COUNT(*) FROM doctors WHERE is_published = 0")->fetchColumn();
$unpubSvcs = (int) $pdo->query("SELECT COUNT(*) FROM services WHERE is_published = 0 AND deleted_at IS NULL")->fetchColumn();

// Chart Data (last 7 days)
$chartStmt = $pdo->query("
    SELECT appointment_date AS d, COUNT(*) AS cnt
    FROM appointments
    WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY appointment_date ORDER BY appointment_date ASC
");
$chartRows = $chartStmt->fetchAll();
$chartLabels = array_column($chartRows, 'd');
$chartCounts = array_map('intval', array_column($chartRows, 'cnt'));

$activeDash = 'home';
$dashTitle = 'Admin Dashboard';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>

<?php if ($unpubDocs > 0 || $unpubSvcs > 0): ?>
  <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <strong>Owner Setup Reminder:</strong> <?= $unpubDocs ?> sample doctor profile(s) and <?= $unpubSvcs ?> service(s) are currently unpublished pending your approval.
    </div>
    <div class="d-flex gap-2">
      <a href="services.php" class="btn btn-sm btn-dark">Approve Services &amp; Prices</a>
      <a href="doctors.php" class="btn btn-sm btn-outline-dark">Edit Doctors</a>
    </div>
  </div>
<?php endif; ?>

<!-- Date Filter Bar -->
<form class="prx-stat-card mb-4 d-flex flex-wrap align-items-end gap-2" method="get">
  <div>
    <label class="form-label small fw-semibold mb-1">Period</label>
    <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="today" <?= $period === 'today' ? 'selected' : '' ?>>Today</option>
      <option value="yesterday" <?= $period === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
      <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>This Week</option>
      <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>This Month</option>
      <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>All Time</option>
      <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Custom Range</option>
    </select>
  </div>
  <div><label class="form-label small fw-semibold mb-1">From</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm"></div>
  <div><label class="form-label small fw-semibold mb-1">To</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm"></div>
  <button class="btn btn-sm btn-primary px-3" onclick="this.form.period.value='custom'">Apply</button>
</form>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="prx-stat-card"><div class="small text-muted">Total Appointments</div><div class="fs-3 fw-bold text-primary"><?= (int) $apptStats['total'] ?></div><div class="small text-muted">Today: <?= (int) $apptStats['today_count'] ?></div></div></div>
  <div class="col-6 col-md-3"><div class="prx-stat-card"><div class="small text-muted">Verified Collections</div><div class="fs-3 fw-bold text-success"><?= format_inr($verifiedRevenue) ?></div><div class="small text-muted">Booked Value: <?= format_inr($apptStats['booked_value']) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="prx-stat-card"><div class="small text-muted">Expenses</div><div class="fs-3 fw-bold text-danger"><?= format_inr($totalExpenses) ?></div><div class="small text-muted">Net Cash: <?= format_inr($netCash) ?></div></div></div>
  <div class="col-6 col-md-3"><div class="prx-stat-card"><div class="small text-muted">Pending UTR Approvals</div><div class="fs-3 fw-bold text-warning"><?= $pendingApprovals ?></div><div class="small text-muted">Patient Dues: <?= format_inr($apptStats['remaining_dues']) ?></div></div></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-4"><div class="prx-stat-card text-center"><div class="small text-muted">Pending</div><div class="fs-4 fw-bold"><?= (int) $apptStats['pending_count'] ?></div></div></div>
  <div class="col-4"><div class="prx-stat-card text-center"><div class="small text-muted">Completed</div><div class="fs-4 fw-bold text-success"><?= (int) $apptStats['completed_count'] ?></div></div></div>
  <div class="col-4"><div class="prx-stat-card text-center"><div class="small text-muted">Cancelled</div><div class="fs-4 fw-bold text-danger"><?= (int) $apptStats['cancelled_count'] ?></div></div></div>
</div>

<div class="prx-stat-card">
  <h6 class="fw-bold mb-3">Appointments Trend (Last 7 Days)</h6>
  <canvas id="prxApptChart" height="95"></canvas>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('prxApptChart');
  if (ctx && typeof Chart !== 'undefined') {
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{ label: 'Appointments', data: <?= json_encode($chartCounts) ?>, backgroundColor: '#1769AA', borderRadius: 8 }]
      },
      options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
  }
});
</script>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

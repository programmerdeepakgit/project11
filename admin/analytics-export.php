<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Database;

Auth::requireAdmin();
$pdo = Database::pdo();

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$svcStmt = $pdo->prepare("
    SELECT aps.service_name, COUNT(*) AS bookings, SUM(aps.unit_price) AS booked_total
    FROM appointment_services aps
    JOIN appointments a ON a.id = aps.appointment_id
    WHERE a.appointment_date BETWEEN ? AND ? AND a.appointment_status != 'cancelled'
    GROUP BY aps.service_name ORDER BY booked_total DESC
");
$svcStmt->execute([$from, $to]);
$svcRows = $svcStmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'services') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="service-revenue-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Service Name', 'Bookings', 'Booked Value (INR)']);
    foreach ($svcRows as $r) fputcsv($out, [$r['service_name'], $r['bookings'], $r['booked_total']]);
    fclose($out);
    exit;
}

$activeDash = 'analytics-export';
$dashTitle = 'Analytics & Financial Exports';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<form class="prx-stat-card mb-4 d-flex flex-wrap gap-2 align-items-end" method="get">
  <div><label class="small">From</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm"></div>
  <div><label class="small">To</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm"></div>
  <button class="btn btn-sm btn-primary">Apply</button>
  <a href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=services" class="btn btn-sm btn-outline-success">Export Service CSV</a>
  <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-dark">Print Report</button>
</form>

<div class="prx-stat-card p-0 overflow-hidden">
  <div class="p-3 border-bottom fw-bold">Service-Wise Bookings &amp; Value</div>
  <table class="table table-sm small mb-0">
    <thead class="table-light"><tr><th>Service</th><th>Count</th><th class="text-end">Booked Value</th></tr></thead>
    <tbody>
      <?php foreach ($svcRows as $r): ?>
        <tr><td><?= e($r['service_name']) ?></td><td><?= (int) $r['bookings'] ?></td><td class="text-end fw-bold"><?= format_inr($r['booked_total']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

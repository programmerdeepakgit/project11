<?php
use App\Core\Auth;
use App\Core\Database;

$user = Auth::requireAnyAuthenticated();
$pdo = Database::pdo();

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$q = trim($_GET['q'] ?? '');

$sql = "
    SELECT pay.*, a.appointment_number, p.full_name AS patient_name, p.mobile AS patient_mobile
    FROM payments pay
    JOIN appointments a ON a.id = pay.appointment_id
    JOIN patients p ON p.id = a.patient_id
    WHERE DATE(pay.paid_at) BETWEEN ? AND ?
";
$params = [$from, $to];
if ($q !== '') {
    $sql .= " AND (a.appointment_number LIKE ? OR pay.transaction_ref LIKE ? OR p.mobile LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
$sql .= " ORDER BY pay.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="payments-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Payment Ref', 'Appointment No', 'Patient', 'Mobile', 'Method', 'UTR/Ref', 'Amount', 'Date']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['payment_ref'], $r['appointment_number'], $r['patient_name'], $r['patient_mobile'], $r['payment_method'], $r['transaction_ref'], $r['amount'], $r['paid_at']]);
    }
    fclose($out);
    exit;
}

$activeDash = 'payments';
$dashTitle = 'Verified Payments Ledger';
require dirname(__DIR__) . '/dashboard_layout_top.php';
?>
<form class="prx-stat-card mb-4 row g-2 align-items-end" method="get">
  <div class="col-md-3"><label class="small">From</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm"></div>
  <div class="col-md-3"><label class="small">To</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm"></div>
  <div class="col-md-3"><label class="small">Search Appt / UTR / Mobile</label><input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm"></div>
  <div class="col-md-3 d-flex gap-2">
    <button class="btn btn-sm btn-primary flex-grow-1">Filter</button>
    <a href="?from=<?= e($from) ?>&to=<?= e($to) ?>&q=<?= urlencode($q) ?>&export=csv" class="btn btn-sm btn-outline-success">CSV</a>
  </div>
</form>

<div class="prx-stat-card p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light"><tr><th>Payment Ref</th><th>Appt No</th><th>Patient</th><th>Method</th><th>UTR / Ref</th><th>Amount</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td class="fw-semibold"><?= e($r['payment_ref']) ?></td>
            <td><a href="appointments.php?id=<?= (int) $r['appointment_id'] ?>"><?= e($r['appointment_number']) ?></a></td>
            <td><?= e($r['patient_name']) ?> (<?= e($r['patient_mobile']) ?>)</td>
            <td><?= strtoupper($r['payment_method']) ?></td>
            <td><?= e($r['transaction_ref'] ?: '—') ?></td>
            <td class="fw-bold text-success"><?= format_inr($r['amount']) ?></td>
            <td><?= e($r['paid_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__) . '/dashboard_layout_bottom.php'; ?>

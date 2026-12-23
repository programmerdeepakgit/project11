<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Services\PaymentService;

$user = Auth::requireAnyAuthenticated();
$pdo = Database::pdo();
$isAdmin = ($user['type'] === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $subId = (int) ($_POST['submission_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $verifiedAmt = (float) ($_POST['verified_amount'] ?? 0);
    $reason = trim($_POST['rejection_reason'] ?? '');
    $notes = trim($_POST['internal_notes'] ?? '');
    $sendEmail = !empty($_POST['send_email']);

    $res = PaymentService::reviewSubmission($subId, $decision, $verifiedAmt, $reason, $notes, $user['type'], $user['id'], $user['name'], $sendEmail);
    if ($res['ok']) {
        $msg = 'Payment submission ' . ($decision === 'approve' ? 'approved' : 'rejected') . '.';
        if (!empty($res['email_sent'])) {
            $msg .= ' Confirmation email + PDF receipt sent to patient!';
        } elseif (!empty($res['email_error'])) {
            $msg .= ' (Email note: ' . $res['email_error'] . ')';
        }
        flash('dash', $msg, 'success');
    } else {
        flash('dash', $res['error'], 'danger');
    }
    redirect(($isAdmin ? 'admin' : 'staff') . '/payment-approvals.php');
}

$statusFilter = $_GET['status'] ?? 'pending';
$stmt = $pdo->prepare("
    SELECT ps.*, a.appointment_number, a.total_amount, a.remaining_amount, p.full_name AS patient_name, p.mobile AS patient_mobile, p.email AS patient_email
    FROM payment_submissions ps
    JOIN appointments a ON a.id = ps.appointment_id
    JOIN patients p ON p.id = a.patient_id
    WHERE ps.status = ?
    ORDER BY ps.id DESC LIMIT 100
");
$stmt->execute([$statusFilter]);
$rows = $stmt->fetchAll();

$activeDash = 'payment-approvals';
$dashTitle = 'Manual UTR & Payment Approvals';
require dirname(__DIR__) . '/dashboard_layout_top.php';
?>
<div class="d-flex gap-2 mb-3">
  <a href="?status=pending" class="btn btn-sm <?= $statusFilter==='pending'?'btn-warning text-dark fw-bold':'btn-outline-secondary' ?>">Pending</a>
  <a href="?status=approved" class="btn btn-sm <?= $statusFilter==='approved'?'btn-success':'btn-outline-secondary' ?>">Approved</a>
  <a href="?status=rejected" class="btn btn-sm <?= $statusFilter==='rejected'?'btn-danger':'btn-outline-secondary' ?>">Rejected</a>
</div>

<div class="prx-stat-card p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light">
        <tr>
          <th>Appt No.</th>
          <th>Patient</th>
          <th>Claimed</th>
          <th>UTR / Screenshot</th>
          <th>Submitted</th>
          <th>Review Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">No <?= e($statusFilter) ?> payment submissions.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td class="fw-bold text-primary"><a href="appointments.php?id=<?= (int) $r['appointment_id'] ?>"><?= e($r['appointment_number']) ?></a></td>
            <td><?= e($r['patient_name']) ?><br><span class="text-muted"><?= e($r['patient_mobile']) ?></span></td>
            <td class="fw-bold"><?= format_inr($r['claimed_amount']) ?></td>
            <td>
              <div>UTR: <strong><?= e($r['utr_number'] ?: 'N/A') ?></strong></div>
              <?php if ($r['screenshot_file']): ?>
                <a href="<?= e(base_url('api/report-download.php?type=payment_proof&id=' . $r['id'])) ?>" target="_blank" class="btn btn-sm btn-outline-info py-0 px-2 mt-1">View Screenshot</a>
              <?php endif; ?>
            </td>
            <td><?= e($r['submitted_at']) ?></td>
            <td>
              <?php if ($r['status'] === 'pending'): ?>
                <form method="post" class="d-flex flex-wrap gap-1 align-items-center">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="submission_id" value="<?= (int) $r['id'] ?>">
                  <input type="number" step="0.01" name="verified_amount" value="<?= e($r['claimed_amount']) ?>" class="form-control form-control-sm" style="width:95px;" title="Verified Amount">
                  <input type="text" name="rejection_reason" class="form-control form-control-sm" style="width:130px;" placeholder="Reject reason">
                  <label class="small me-1"><input type="checkbox" name="send_email" value="1" checked> Email</label>
                  <button name="decision" value="approve" class="btn btn-sm btn-success">Approve</button>
                  <button name="decision" value="reject" class="btn btn-sm btn-outline-danger">Reject</button>
                </form>
              <?php else: ?>
                <span class="badge bg-<?= $r['status']==='approved'?'success':'danger' ?>"><?= strtoupper($r['status']) ?></span>
                <?php if ($r['rejection_reason']): ?><div class="text-muted small"><?= e($r['rejection_reason']) ?></div><?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__) . '/dashboard_layout_bottom.php'; ?>

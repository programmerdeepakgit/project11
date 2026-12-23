<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Database;

Auth::requireAdmin();
$pdo = Database::pdo();
$logs = $pdo->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 150")->fetchAll();

$activeDash = 'audit-logs';
$dashTitle = 'System Audit Logs';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card p-0 overflow-hidden">
  <table class="table table-sm small align-middle mb-0">
    <thead class="table-light"><tr><th>Time</th><th>Actor</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
    <tbody>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td><?= e($l['created_at']) ?></td>
          <td><span class="badge bg-light text-dark border"><?= strtoupper($l['actor_type']) ?></span> <?= e($l['actor_name']) ?></td>
          <td class="fw-semibold"><?= e($l['action']) ?></td>
          <td><?= e($l['details']) ?></td>
          <td class="text-muted"><?= e($l['ip_address']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

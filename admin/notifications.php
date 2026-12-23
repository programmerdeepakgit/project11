<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Services\NotificationService;

Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    if (($_POST['action'] ?? '') === 'mark_all') {
        NotificationService::markAllRead('admin');
        flash('dash', 'All notifications marked read.', 'success');
    }
    redirect('admin/notifications.php');
}

$notifs = $pdo->query("SELECT * FROM notifications ORDER BY id DESC LIMIT 100")->fetchAll();
$activeDash = 'notifications';
$dashTitle = 'Notifications Center';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="d-flex justify-content-end mb-3">
  <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="mark_all"><button class="btn btn-sm btn-outline-primary">Mark All Read</button></form>
</div>
<div class="prx-stat-card p-0 overflow-hidden">
  <div class="list-group list-group-flush">
    <?php foreach ($notifs as $n): ?>
      <a href="<?= e($n['link_url'] ?: '#') ?>" class="list-group-item list-group-item-action <?= $n['is_read'] ? '' : 'bg-light fw-semibold' ?>">
        <div class="d-flex justify-content-between"><span class="text-primary"><?= e($n['title']) ?></span><small class="text-muted"><?= e($n['created_at']) ?></small></div>
        <div class="small text-muted"><?= e($n['message']) ?></div>
      </a>
    <?php endforeach; ?>
  </div>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

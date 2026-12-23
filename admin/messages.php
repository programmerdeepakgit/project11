<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;

$admin = Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $id = (int) $_POST['id'];
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$id]);
    } else {
        $pdo->prepare("UPDATE contact_messages SET status = ?, internal_notes = ? WHERE id = ?")->execute([$_POST['status'], trim($_POST['internal_notes'] ?? ''), $id]);
    }
    redirect('admin/messages.php');
}

$msgs = $pdo->query("SELECT * FROM contact_messages ORDER BY id DESC LIMIT 100")->fetchAll();
$activeDash = 'messages';
$dashTitle = 'Contact Messages';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card p-0 overflow-hidden">
  <table class="table table-sm small align-middle mb-0">
    <thead class="table-light"><tr><th>Sender</th><th>Message</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($msgs as $m): ?>
        <tr>
          <td><strong><?= e($m['name']) ?></strong><br><?= e($m['mobile']) ?> <?= $m['email'] ? '| ' . e($m['email']) : '' ?><br><span class="text-muted"><?= e($m['created_at']) ?></span></td>
          <td style="max-width:340px;"><?= nl2br(e($m['message'])) ?></td>
          <td><span class="badge bg-<?= $m['status']==='unread'?'warning text-dark':'success' ?>"><?= strtoupper($m['status']) ?></span></td>
          <td>
            <form method="post" class="d-flex gap-1">
              <?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
              <select name="status" class="form-select form-select-sm" style="width:105px;">
                <?php foreach (['unread','read','replied','archived'] as $st): ?><option value="<?= $st ?>" <?= $m['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
              </select>
              <input type="text" name="internal_notes" value="<?= e($m['internal_notes']) ?>" class="form-control form-control-sm" placeholder="Note" style="width:120px;">
              <button class="btn btn-sm btn-primary py-0">Save</button>
              <button name="action" value="delete" class="btn btn-sm btn-outline-danger py-0" onclick="return confirm('Delete?');">Del</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

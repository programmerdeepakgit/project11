<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;

$admin = Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $act = $_POST['action'] ?? '';
    if ($act === 'add') {
        $pdo->prepare("INSERT INTO expenses (title, category, amount, expense_date, payment_method, description, added_by) VALUES (?,?,?,?,?,?,?)")
            ->execute([trim($_POST['title']), $_POST['category'], (float) $_POST['amount'], $_POST['expense_date'], $_POST['payment_method'], trim($_POST['description'] ?? ''), $admin['id']]);
        audit_log('admin', $admin['id'], $admin['name'], 'expense_added', 'expenses', (int) $pdo->lastInsertId(), $_POST['title']);
        flash('dash', 'Expense recorded.', 'success');
    } elseif ($act === 'delete') {
        $pdo->prepare("UPDATE expenses SET deleted_at = NOW() WHERE id = ?")->execute([(int) $_POST['id']]);
        flash('dash', 'Expense deleted.', 'info');
    }
    redirect('admin/expenses.php');
}

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE deleted_at IS NULL AND expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC");
$stmt->execute([$from, $to]);
$rows = $stmt->fetchAll();
$totalExp = array_sum(array_column($rows, 'amount'));

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="expenses-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Title', 'Category', 'Amount', 'Date', 'Method', 'Description']);
    foreach ($rows as $r) fputcsv($out, [$r['title'], $r['category'], $r['amount'], $r['expense_date'], $r['payment_method'], $r['description']]);
    fclose($out);
    exit;
}

$cats = ['Electricity','Rent','Staff salary','Equipment maintenance','Consumables','Internet','Marketing','Other'];
$activeDash = 'expenses';
$dashTitle = 'Expense Management (Admin Only)';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card mb-4">
  <h6 class="fw-bold mb-3">Record New Expense</h6>
  <form method="post" class="row g-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="add">
    <div class="col-md-3"><input type="text" name="title" class="form-control form-control-sm" placeholder="Expense Title *" required></div>
    <div class="col-md-2"><select name="category" class="form-select form-select-sm"><?php foreach ($cats as $c): ?><option value="<?= $c ?>"><?= $c ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><input type="number" step="0.01" name="amount" class="form-control form-control-sm" placeholder="Amount (₹)" required></div>
    <div class="col-md-2"><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
    <div class="col-md-2"><select name="payment_method" class="form-select form-select-sm"><option>Cash</option><option>UPI</option><option>Bank Transfer</option></select></div>
    <div class="col-md-1"><button class="btn btn-sm btn-primary w-100">Add</button></div>
    <div class="col-12"><input type="text" name="description" class="form-control form-control-sm" placeholder="Notes / Description (optional)"></div>
  </form>
</div>

<div class="prx-stat-card mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
  <form class="d-flex gap-2 align-items-center" method="get">
    <input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm">
    <input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm">
    <button class="btn btn-sm btn-outline-primary">Filter</button>
    <a href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=csv" class="btn btn-sm btn-outline-success">CSV</a>
  </form>
  <div class="fw-bold text-danger">Total Period Expenses: <?= format_inr($totalExp) ?></div>
</div>

<div class="prx-stat-card p-0 overflow-hidden">
  <table class="table table-sm small align-middle mb-0">
    <thead class="table-light"><tr><th>Date</th><th>Title</th><th>Category</th><th>Method</th><th>Amount</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($r['expense_date']) ?></td>
          <td class="fw-semibold"><?= e($r['title']) ?><br><span class="text-muted"><?= e($r['description']) ?></span></td>
          <td><?= e($r['category']) ?></td>
          <td><?= e($r['payment_method']) ?></td>
          <td class="fw-bold text-danger"><?= format_inr($r['amount']) ?></td>
          <td><form method="post" onsubmit="return confirm('Delete expense?');"><?= Csrf::field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0 px-2">Del</button></form></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

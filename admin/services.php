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
    if ($act === 'save_service') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name']);
        $slug = slugify($name);
        $catId = (int) $_POST['category_id'];
        $orig = (float) $_POST['original_price'];
        $offer = $_POST['offer_price'] !== '' ? (float) $_POST['offer_price'] : null;
        $approved = !empty($_POST['is_price_approved']) ? 1 : 0;
        $pub = !empty($_POST['is_published']) ? 1 : 0;
        $shortDesc = trim($_POST['short_description'] ?? '');
        $prep = trim($_POST['preparation_instructions'] ?? '');

        if ($id > 0) {
            $pdo->prepare("UPDATE services SET category_id=?, name=?, short_description=?, preparation_instructions=?, original_price=?, offer_price=?, is_price_approved=?, is_published=? WHERE id=?")
                ->execute([$catId, $name, $shortDesc, $prep, $orig, $offer, $approved, $pub, $id]);
        } else {
            $pdo->prepare("INSERT INTO services (category_id, name, slug, short_description, preparation_instructions, original_price, offer_price, is_price_approved, is_published) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$catId, $name, $slug . '-' . random_int(10, 99), $shortDesc, $prep, $orig, $offer, $approved, $pub]);
        }
        flash('dash', 'Service saved.', 'success');
    } elseif ($act === 'delete_service') {
        $pdo->prepare("UPDATE services SET deleted_at = NOW(), is_published = 0 WHERE id = ?")->execute([(int) $_POST['id']]);
        flash('dash', 'Service deleted.', 'info');
    }
    redirect('admin/services.php');
}

$categories = $pdo->query("SELECT * FROM service_categories ORDER BY display_order ASC")->fetchAll();
$services = $pdo->query("SELECT s.*, sc.name AS cat_name FROM services s JOIN service_categories sc ON sc.id = s.category_id WHERE s.deleted_at IS NULL ORDER BY s.id DESC")->fetchAll();

$activeDash = 'services';
$dashTitle = 'Services & Owner-Approved Pricing';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card mb-4">
  <h6 class="fw-bold mb-3">Add New Diagnostic Service</h6>
  <form method="post" class="row g-2">
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="save_service">
    <div class="col-md-3"><input type="text" name="name" class="form-control form-control-sm" placeholder="Service Name *" required></div>
    <div class="col-md-2">
      <select name="category_id" class="form-select form-select-sm">
        <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2"><input type="number" step="0.01" name="original_price" class="form-control form-control-sm" placeholder="Price (₹)" required></div>
    <div class="col-md-2"><input type="number" step="0.01" name="offer_price" class="form-control form-control-sm" placeholder="Offer Price (₹)"></div>
    <div class="col-md-3"><input type="text" name="short_description" class="form-control form-control-sm" placeholder="Short description"></div>
    <div class="col-md-6"><input type="text" name="preparation_instructions" class="form-control form-control-sm" placeholder="Preparation instructions (e.g. 6 hrs fasting)"></div>
    <div class="col-md-4 d-flex align-items-center gap-3 small">
      <label><input type="checkbox" name="is_price_approved" value="1" checked> Owner Price Approved</label>
      <label><input type="checkbox" name="is_published" value="1" checked> Publish Now</label>
    </div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Add Service</button></div>
  </form>
</div>

<div class="prx-stat-card p-0 overflow-hidden">
  <div class="table-responsive">
    <table class="table table-sm align-middle small mb-0">
      <thead class="table-light"><tr><th>Service</th><th>Category</th><th>Price / Offer</th><th>Status</th><th>Quick Edit</th></tr></thead>
      <tbody>
        <?php foreach ($services as $s): ?>
          <tr>
            <td class="fw-semibold"><?= e($s['name']) ?></td>
            <td><?= e($s['cat_name']) ?></td>
            <td><?= format_inr($s['original_price']) ?> / <?= $s['offer_price'] ? format_inr($s['offer_price']) : '—' ?></td>
            <td>
              <span class="badge bg-<?= $s['is_published']?'success':'warning text-dark' ?>"><?= $s['is_published']?'Published':'Unpublished' ?></span>
              <span class="badge bg-<?= $s['is_price_approved']?'info text-dark':'secondary' ?>"><?= $s['is_price_approved']?'Approved':'Pending' ?></span>
            </td>
            <td>
              <form method="post" class="d-flex flex-wrap gap-1 align-items-center">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="save_service">
                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                <input type="hidden" name="category_id" value="<?= (int) $s['category_id'] ?>">
                <input type="text" name="name" value="<?= e($s['name']) ?>" class="form-control form-control-sm" style="width:160px;">
                <input type="number" step="0.01" name="original_price" value="<?= e($s['original_price']) ?>" class="form-control form-control-sm" style="width:80px;">
                <input type="number" step="0.01" name="offer_price" value="<?= e($s['offer_price']) ?>" class="form-control form-control-sm" style="width:80px;">
                <label class="small"><input type="checkbox" name="is_price_approved" value="1" <?= $s['is_price_approved']?'checked':'' ?>> Appr</label>
                <label class="small"><input type="checkbox" name="is_published" value="1" <?= $s['is_published']?'checked':'' ?>> Pub</label>
                <button class="btn btn-sm btn-primary py-0 px-2">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

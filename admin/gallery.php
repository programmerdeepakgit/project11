<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Uploader;

$admin = Auth::requireAdmin();
$pdo = Database::pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $act = $_POST['action'] ?? '';
    if ($act === 'add_cat') {
        $name = trim($_POST['name']);
        $pdo->prepare("INSERT INTO gallery_categories (name, slug) VALUES (?, ?)")->execute([$name, slugify($name) . '-' . random_int(10, 99)]);
        flash('dash', 'Gallery category created.', 'success');
    } elseif ($act === 'upload_img') {
        $up = Uploader::upload($_FILES['image'], UPLOADS_PATH . '/gallery', Uploader::imageMimes());
        if ($up['ok']) {
            $path = 'uploads/gallery/' . $up['filename'];
            $catId = (int) $_POST['category_id'];
            $pdo->prepare("INSERT INTO gallery_images (category_id, image_path, caption) VALUES (?, ?, ?)")->execute([$catId, $path, trim($_POST['caption'] ?? '')]);
            $pdo->prepare("UPDATE gallery_categories SET cover_image = COALESCE(cover_image, ?) WHERE id = ?")->execute([$path, $catId]);
            flash('dash', 'Photo uploaded to gallery.', 'success');
        } else {
            flash('dash', $up['error'], 'danger');
        }
    } elseif ($act === 'del_img') {
        $pdo->prepare("DELETE FROM gallery_images WHERE id = ?")->execute([(int) $_POST['id']]);
        flash('dash', 'Photo deleted.', 'info');
    }
    redirect('admin/gallery.php');
}

$cats = $pdo->query("SELECT * FROM gallery_categories ORDER BY display_order ASC")->fetchAll();
$imgs = $pdo->query("SELECT gi.*, gc.name AS cat_name FROM gallery_images gi JOIN gallery_categories gc ON gc.id = gi.category_id ORDER BY gi.id DESC LIMIT 40")->fetchAll();

$activeDash = 'gallery';
$dashTitle = 'Gallery Management';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="row g-4 mb-4">
  <div class="col-md-5">
    <div class="prx-stat-card">
      <h6 class="fw-bold mb-2">Create Category</h6>
      <form method="post" class="d-flex gap-2">
        <?= Csrf::field() ?><input type="hidden" name="action" value="add_cat">
        <input type="text" name="name" class="form-control form-control-sm" placeholder="Category Name" required>
        <button class="btn btn-sm btn-primary">Add</button>
      </form>
    </div>
  </div>
  <div class="col-md-7">
    <div class="prx-stat-card">
      <h6 class="fw-bold mb-2">Upload Centre Photo</h6>
      <form method="post" enctype="multipart/form-data" class="row g-2">
        <?= Csrf::field() ?><input type="hidden" name="action" value="upload_img">
        <div class="col-md-4"><select name="category_id" class="form-select form-select-sm"><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><input type="file" name="image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" required></div>
        <div class="col-md-3"><input type="text" name="caption" class="form-control form-control-sm" placeholder="Caption"></div>
        <div class="col-md-1"><button class="btn btn-sm btn-success w-100">Up</button></div>
      </form>
    </div>
  </div>
</div>

<div class="row g-3">
  <?php foreach ($imgs as $im): ?>
    <div class="col-6 col-md-3">
      <div class="prx-stat-card p-2">
        <img src="<?= e(base_url($im['image_path'])) ?>" class="w-100 rounded mb-2" style="height:140px;object-fit:cover;">
        <div class="small fw-semibold"><?= e($im['cat_name']) ?></div>
        <div class="small text-muted text-truncate mb-2"><?= e($im['caption'] ?: 'No caption') ?></div>
        <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="del_img"><input type="hidden" name="id" value="<?= (int) $im['id'] ?>"><button class="btn btn-sm btn-outline-danger w-100 py-0">Delete</button></form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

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
    if ($act === 'save_mode') {
        $pdo->prepare("INSERT INTO website_settings (setting_key, setting_value, setting_group) VALUES ('doctors_display_mode', ?, 'cms') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([$_POST['doctors_display_mode'] === 'horizontal' ? 'horizontal' : 'grid']);
        flash('dash', 'Doctor display mode updated.', 'success');
    } elseif ($act === 'save_doctor') {
        $id = (int) ($_POST['id'] ?? 0);
        $photoPath = $_POST['existing_photo'] ?? null;
        if (!empty($_FILES['photo']['name'])) {
            $up = Uploader::upload($_FILES['photo'], UPLOADS_PATH . '/doctors', Uploader::imageMimes());
            if ($up['ok']) $photoPath = 'uploads/doctors/' . $up['filename'];
        }
        $pdo->prepare("UPDATE doctors SET name=?, designation=?, specialization=?, experience=?, availability=?, short_intro=?, detailed_intro=?, photo=?, is_sample=0, is_published=? WHERE id=?")
            ->execute([trim($_POST['name']), trim($_POST['designation']), trim($_POST['specialization']), trim($_POST['experience']), trim($_POST['availability']), trim($_POST['short_intro']), trim($_POST['detailed_intro']), $photoPath, !empty($_POST['is_published']) ? 1 : 0, $id]);
        flash('dash', 'Doctor profile updated.', 'success');
    }
    redirect('admin/doctors.php');
}

$doctors = $pdo->query("SELECT * FROM doctors ORDER BY display_order ASC")->fetchAll();
$activeDash = 'doctors';
$dashTitle = 'Doctors Management (4 Sample Profiles)';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="prx-stat-card prx-doctor-settings mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div class="small text-muted">Sample profiles remain unpublished until you enter verified details and check <strong>Publish</strong>.</div>
  <form method="post" class="d-flex gap-2 align-items-center">
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="save_mode">
    <select name="doctors_display_mode" class="form-select form-select-sm">
      <option value="grid" <?= get_setting('doctors_display_mode','grid')==='grid'?'selected':'' ?>>Grid Layout</option>
      <option value="horizontal" <?= get_setting('doctors_display_mode')==='horizontal'?'selected':'' ?>>Horizontal Scroll</option>
    </select>
    <button class="btn btn-sm btn-primary">Save Mode</button>
  </form>
</div>

<?php foreach ($doctors as $d): ?>
  <div class="prx-stat-card prx-doctor-editor mb-3">
    <form method="post" enctype="multipart/form-data" class="row g-3 align-items-end">
      <?= Csrf::field() ?>
      <input type="hidden" name="action" value="save_doctor">
      <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
      <input type="hidden" name="existing_photo" value="<?= e($d['photo']) ?>">
      <div class="col-md-3"><label class="small fw-semibold">Doctor Name</label><input type="text" name="name" value="<?= e($d['name']) ?>" class="form-control form-control-sm" required></div>
      <div class="col-md-3"><label class="small fw-semibold">Designation</label><input type="text" name="designation" value="<?= e($d['designation']) ?>" class="form-control form-control-sm" required></div>
      <div class="col-md-3"><label class="small fw-semibold">Specialization</label><input type="text" name="specialization" value="<?= e($d['specialization']) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-3"><label class="small fw-semibold">Experience</label><input type="text" name="experience" value="<?= e($d['experience']) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-3"><label class="small fw-semibold">Availability</label><input type="text" name="availability" value="<?= e($d['availability']) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-4"><label class="small fw-semibold">Short Intro</label><input type="text" name="short_intro" value="<?= e($d['short_intro']) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-3"><label class="small fw-semibold">Photo</label><input type="file" name="photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
      <div class="col-md-2 d-flex align-items-center gap-3">
        <div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="publishDoctor<?= (int) $d['id'] ?>" name="is_published" value="1" <?= $d['is_published']?'checked':'' ?>><label class="form-check-label small fw-semibold" for="publishDoctor<?= (int) $d['id'] ?>">Publish</label></div>
        <button class="btn btn-sm btn-primary">Save</button>
      </div>
      <div class="col-12"><textarea name="detailed_intro" rows="2" class="form-control form-control-sm" placeholder="Detailed biography..."><?= e($d['detailed_intro']) ?></textarea></div>
    </form>
  </div>
<?php endforeach; ?>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

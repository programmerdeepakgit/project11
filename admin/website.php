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
    if ($act === 'save_cms') {
        $upd = $pdo->prepare("INSERT INTO website_settings (setting_key, setting_value, setting_group) VALUES (?, ?, 'cms') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach (['business_name','tagline','phone_primary','whatsapp_number','email_public','address','opening_hours','about_title','about_text','maps_url'] as $k) {
            if (isset($_POST[$k])) $upd->execute([$k, trim($_POST[$k])]);
        }
        if (!empty($_FILES['logo']['name'])) {
            $up = Uploader::upload($_FILES['logo'], UPLOADS_PATH . '/branding', Uploader::imageMimes());
            if ($up['ok']) $upd->execute(['logo_path', 'uploads/branding/' . $up['filename']]);
        }
        flash('dash', 'Website CMS settings updated.', 'success');
    } elseif ($act === 'add_banner') {
        $imgPath = null;
        if (!empty($_FILES['image']['name'])) {
            $up = Uploader::upload($_FILES['image'], UPLOADS_PATH . '/banners', Uploader::imageMimes());
            if ($up['ok']) $imgPath = 'uploads/banners/' . $up['filename'];
        }
        $pdo->prepare("INSERT INTO banners (title, subtitle, badge_text, cta_primary_text, cta_primary_link, image_path, is_active) VALUES (?,?,?,?,?,?,1)")
            ->execute([trim($_POST['title']), trim($_POST['subtitle']), trim($_POST['badge_text']), trim($_POST['cta_primary_text'] ?: 'Book Appointment'), trim($_POST['cta_primary_link'] ?: 'book.php'), $imgPath]);
        flash('dash', 'Hero banner added.', 'success');
    } elseif ($act === 'del_banner') {
        $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([(int) $_POST['id']]);
        flash('dash', 'Banner removed.', 'info');
    }
    redirect('admin/website.php');
}

$banners = $pdo->query("SELECT * FROM banners ORDER BY display_order ASC, id DESC")->fetchAll();
$activeDash = 'website';
$dashTitle = 'Website Management (CMS)';
require dirname(__DIR__) . '/app/Views/dashboard_layout_top.php';
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="prx-stat-card">
      <h6 class="fw-bold mb-3">Branding, Contact &amp; About Content</h6>
      <form method="post" enctype="multipart/form-data" class="row g-2">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="save_cms">
        <div class="col-md-6"><label class="small fw-semibold">Business Name</label><input type="text" name="business_name" value="<?= e(get_setting('business_name')) ?>" class="form-control form-control-sm"></div>
        <div class="col-md-6"><label class="small fw-semibold">Replace Logo (PNG/JPG/WebP)</label><input type="file" name="logo" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp"></div>
        <div class="col-md-4"><label class="small fw-semibold">Phone</label><input type="text" name="phone_primary" value="<?= e(get_setting('phone_primary')) ?>" class="form-control form-control-sm"></div>
        <div class="col-md-4"><label class="small fw-semibold">WhatsApp (with 91)</label><input type="text" name="whatsapp_number" value="<?= e(get_setting('whatsapp_number')) ?>" class="form-control form-control-sm"></div>
        <div class="col-md-4"><label class="small fw-semibold">Opening Hours</label><input type="text" name="opening_hours" value="<?= e(get_setting('opening_hours')) ?>" class="form-control form-control-sm"></div>
        <div class="col-12"><label class="small fw-semibold">Address</label><input type="text" name="address" value="<?= e(get_setting('address')) ?>" class="form-control form-control-sm"></div>
        <div class="col-12"><label class="small fw-semibold">About Heading</label><input type="text" name="about_title" value="<?= e(get_setting('about_title')) ?>" class="form-control form-control-sm"></div>
        <div class="col-12"><label class="small fw-semibold">About Text</label><textarea name="about_text" rows="3" class="form-control form-control-sm"><?= e(get_setting('about_text')) ?></textarea></div>
        <div class="col-12 mt-2"><button class="btn btn-sm btn-primary px-4">Save Website Content</button></div>
      </form>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="prx-stat-card mb-3">
      <h6 class="fw-bold mb-2">Add Hero Slide</h6>
      <form method="post" enctype="multipart/form-data" class="d-grid gap-2">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="add_banner">
        <input type="text" name="title" class="form-control form-control-sm" placeholder="Headline *" required>
        <input type="text" name="subtitle" class="form-control form-control-sm" placeholder="Subtitle">
        <input type="text" name="badge_text" class="form-control form-control-sm" placeholder="Badge text (e.g. Open 9 AM - 9 PM)">
        <input type="file" name="image" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
        <button class="btn btn-sm btn-success">Add Hero Banner</button>
      </form>
    </div>
    <div class="prx-stat-card">
      <h6 class="fw-bold mb-2">Active Hero Banners</h6>
      <?php foreach ($banners as $b): ?>
        <div class="border-bottom py-2 d-flex justify-content-between align-items-center small">
          <span><?= e($b['title']) ?></span>
          <form method="post"><?= Csrf::field() ?><input type="hidden" name="action" value="del_banner"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><button class="btn btn-sm btn-outline-danger py-0 px-2">Del</button></form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require dirname(__DIR__) . '/app/Views/dashboard_layout_bottom.php'; ?>

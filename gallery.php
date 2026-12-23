<?php
require_once __DIR__ . '/app/bootstrap.php';
use App\Core\Database;

$pdo = Database::pdo();
$catSlug = trim($_GET['category'] ?? '');
$categories = $pdo->query("
    SELECT gc.*, (SELECT COUNT(*) FROM gallery_images gi WHERE gi.category_id = gc.id) AS img_count
    FROM gallery_categories gc WHERE gc.is_active = 1 ORDER BY gc.display_order ASC
")->fetchAll();

$images = [];
$activeCat = null;
if ($catSlug !== '') {
    $cStmt = $pdo->prepare("SELECT * FROM gallery_categories WHERE slug = ? AND is_active = 1 LIMIT 1");
    $cStmt->execute([$catSlug]);
    $activeCat = $cStmt->fetch();
    if ($activeCat) {
        $iStmt = $pdo->prepare("SELECT * FROM gallery_images WHERE category_id = ? ORDER BY display_order ASC, id DESC");
        $iStmt->execute([$activeCat['id']]);
        $images = $iStmt->fetchAll();
    }
}

$pageTitle = 'Centre Gallery — ' . get_setting('business_name');
$activeNav = 'gallery';
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <div class="prx-hero-light p-4 p-lg-5 mb-4">
      <span class="prx-hero-badge-light mb-2"><i data-lucide="images" style="width:15px;height:15px"></i>Photo Gallery</span>
      <h1 class="fw-bold mb-1" style="color:var(--prx-dark);">Diagnostic Centre Gallery</h1>
      <p class="text-muted mb-0">Explore our facilities, reception, imaging rooms, and equipment.</p>
    </div>

    <?php if ($activeCat): ?>
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0"><?= e($activeCat['name']) ?></h4>
        <a href="<?= e(base_url('gallery.php')) ?>" class="btn btn-sm btn-prx-glass px-3">&larr; All Categories</a>
      </div>

      <?php if (empty($images)): ?>
        <div class="prx-card p-5 text-center text-muted">No photos uploaded in this category yet.</div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($images as $img): ?>
            <div class="col-6 col-md-4 col-lg-3">
              <div class="prx-card overflow-hidden prx-gallery-item" role="button" data-src="<?= e(base_url($img['image_path'])) ?>" data-caption="<?= e($img['caption']) ?>">
                <img src="<?= e(base_url($img['image_path'])) ?>" loading="lazy" alt="<?= e($img['caption'] ?: $activeCat['name']) ?>" class="w-100" style="height:200px;object-fit:cover;">
                <?php if ($img['caption']): ?><div class="p-2 small text-muted text-truncate"><?= e($img['caption']) ?></div><?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($categories as $cat): ?>
          <div class="col-sm-6 col-lg-3">
            <a href="<?= e(base_url('gallery.php?category=' . $cat['slug'])) ?>" class="text-decoration-none">
              <div class="prx-card overflow-hidden h-100">
                <img src="<?= e($cat['cover_image'] ? base_url($cat['cover_image']) : base_url('assets/images/hero-diagnostic.svg')) ?>" loading="lazy" alt="<?= e($cat['name']) ?>" class="w-100" style="height:170px;object-fit:cover;">
                <div class="p-3 d-flex justify-content-between align-items-center">
                  <span class="fw-bold text-dark"><?= e($cat['name']) ?></span>
                  <span class="badge bg-primary-subtle text-primary rounded-pill"><?= (int) $cat['img_count'] ?> Photos</span>
                </div>
              </div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<div class="modal fade" id="prxLightboxModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-dark text-white border-0 rounded-4">
      <div class="modal-body p-2 text-center position-relative">
        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal"></button>
        <img id="prxLightboxImg" src="" alt="" class="img-fluid rounded" style="max-height:75vh;">
        <p id="prxLightboxCaption" class="small mt-2 mb-1 text-light"></p>
        <div class="d-flex justify-content-center gap-3 pb-2">
          <button id="prxLbPrev" class="btn btn-sm btn-outline-light px-3">&larr; Prev</button>
          <button id="prxLbNext" class="btn btn-sm btn-outline-light px-3">Next &rarr;</button>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

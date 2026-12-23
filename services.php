<?php
require_once __DIR__ . '/app/bootstrap.php';
use App\Core\Database;

$pdo = Database::pdo();
$catSlug = trim($_GET['category'] ?? '');
$search = trim($_GET['q'] ?? '');

$categories = $pdo->query("SELECT * FROM service_categories WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();

$sql = "SELECT s.*, sc.name AS cat_name, sc.slug AS cat_slug FROM services s JOIN service_categories sc ON sc.id = s.category_id WHERE s.is_published = 1 AND s.deleted_at IS NULL";
$params = [];
if ($catSlug !== '') {
    $sql .= " AND sc.slug = ?";
    $params[] = $catSlug;
}
if ($search !== '') {
    $sql .= " AND (s.name LIKE ? OR s.short_description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY s.display_order ASC, s.id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

$pageTitle = 'Diagnostic Services — ' . get_setting('business_name');
$activeNav = 'services';
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <div class="prx-hero-light p-4 p-lg-5 mb-4">
      <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>">Home</a></li>
          <li class="breadcrumb-item active">Services</li>
        </ol>
      </nav>
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-2">
        <div>
          <h1 class="fw-bold mb-1" style="color:var(--prx-dark);">Diagnostic Services</h1>
          <p class="text-muted mb-0">Browse CT Scan, Ultrasound, Digital X-Ray &amp; Pathology services.</p>
        </div>
        <form class="d-flex gap-2" method="get">
          <?php if ($catSlug): ?><input type="hidden" name="category" value="<?= e($catSlug) ?>"><?php endif; ?>
          <input type="search" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Search test or scan...">
          <button class="btn btn-prx-primary px-4">Search</button>
        </form>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
      <a href="<?= e(base_url('services.php')) ?>" class="btn btn-sm <?= $catSlug === '' ? 'btn-prx-primary' : 'btn-prx-glass' ?>">All Categories</a>
      <?php foreach ($categories as $c): ?>
        <a href="<?= e(base_url('services.php?category=' . $c['slug'])) ?>" class="btn btn-sm <?= $catSlug === $c['slug'] ? 'btn-prx-primary' : 'btn-prx-glass' ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if (empty($services)): ?>
      <div class="prx-card p-5 text-center">
        <h5 class="fw-bold">No Published Services Found in This View</h5>
        <p class="text-muted mb-3">The centre owner approves and publishes individual test prices from the Admin Panel. You can still book an appointment or contact our reception.</p>
        <a href="<?= e(base_url('book.php')) ?>" class="btn btn-prx-primary px-4">Book Appointment &rarr;</a>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($services as $svc): ?>
          <div class="col-md-6 col-lg-4">
            <div class="prx-card p-4 h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="prx-icon-box"><i data-lucide="<?= e($svc['icon'] ?: 'activity') ?>" style="width:22px;height:22px"></i></div>
                <span class="badge bg-light text-primary rounded-pill"><?= e($svc['cat_name']) ?></span>
              </div>
              <h5 class="fw-bold"><?= e($svc['name']) ?></h5>
              <p class="small text-muted flex-grow-1"><?= e($svc['short_description']) ?></p>
              <div class="mb-3">
                <?php if ($svc['is_price_approved']): ?>
                  <?php if ($svc['show_offer_price'] && $svc['offer_price'] > 0): ?>
                    <span class="fs-5 fw-bold text-primary"><?= format_inr($svc['offer_price']) ?></span>
                    <?php if ($svc['show_original_price'] && $svc['original_price'] > $svc['offer_price']): ?>
                      <span class="small text-muted text-decoration-line-through ms-1"><?= format_inr($svc['original_price']) ?></span>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="fs-5 fw-bold text-primary"><?= format_inr($svc['original_price']) ?></span>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="badge bg-warning-subtle text-dark">Price on Confirmation</span>
                <?php endif; ?>
              </div>
              <div class="d-flex gap-2">
                <a href="<?= e(base_url('book.php?service_id=' . $svc['id'])) ?>" class="btn btn-sm btn-prx-primary flex-grow-1">Book Now</a>
                <a href="<?= e(base_url('services/' . $svc['slug'] . '.php')) ?>" class="btn btn-sm btn-prx-glass">Details</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

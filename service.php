<?php
require_once __DIR__ . '/app/bootstrap.php';
use App\Core\Database;

$slug = trim($_GET['slug'] ?? '');
$pdo = Database::pdo();
$stmt = $pdo->prepare("SELECT s.*, sc.name AS cat_name FROM services s JOIN service_categories sc ON sc.id = s.category_id WHERE s.slug = ? AND s.is_published = 1 AND s.deleted_at IS NULL LIMIT 1");
$stmt->execute([$slug]);
$svc = $stmt->fetch();

if (!$svc) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$pageTitle = $svc['name'] . ' — ' . get_setting('business_name');
$activeNav = 'services';
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-5">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= e(base_url('services.php')) ?>">Services</a></li>
        <li class="breadcrumb-item active"><?= e($svc['name']) ?></li>
      </ol>
    </nav>

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="prx-card p-4 p-lg-5">
          <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-2"><?= e($svc['cat_name']) ?></span>
          <h1 class="fw-bold mb-3"><?= e($svc['name']) ?></h1>
          <?php if (!empty($svc['image'])): ?>
            <img src="<?= e(base_url($svc['image'])) ?>" alt="<?= e($svc['name']) ?>" class="img-fluid rounded-4 mb-4 w-100" style="max-height:340px;object-fit:cover;">
          <?php endif; ?>
          <p class="lead text-muted"><?= nl2br(e($svc['description'] ?: $svc['short_description'])) ?></p>

          <?php if (!empty($svc['preparation_instructions'])): ?>
            <div class="alert alert-info border-0 mt-4">
              <h6 class="fw-bold"><i data-lucide="info" style="width:16px;height:16px" class="me-1"></i>Preparation Instructions</h6>
              <p class="mb-0 small"><?= nl2br(e($svc['preparation_instructions'])) ?></p>
            </div>
          <?php endif; ?>

          <?php if (!empty($svc['important_notes'])): ?>
            <div class="alert alert-light border mt-3">
              <h6 class="fw-bold">Important Notes</h6>
              <p class="mb-0 small text-muted"><?= nl2br(e($svc['important_notes'])) ?></p>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="prx-card p-4 sticky-top" style="top:90px;">
          <h5 class="fw-bold mb-3">Book This Test</h5>
          <div class="mb-3">
            <?php if ($svc['is_price_approved']): ?>
              <?php if ($svc['show_offer_price'] && $svc['offer_price'] > 0): ?>
                <div class="fs-3 fw-bold text-primary"><?= format_inr($svc['offer_price']) ?></div>
                <?php if ($svc['show_original_price'] && $svc['original_price'] > $svc['offer_price']): ?>
                  <div class="small text-muted text-decoration-line-through">Original: <?= format_inr($svc['original_price']) ?></div>
                <?php endif; ?>
              <?php else: ?>
                <div class="fs-3 fw-bold text-primary"><?= format_inr($svc['original_price']) ?></div>
              <?php endif; ?>
            <?php else: ?>
              <div class="badge bg-warning-subtle text-dark">Owner Price Pending</div>
            <?php endif; ?>
          </div>
          <a href="<?= e(base_url('book.php?service_id=' . $svc['id'])) ?>" class="btn btn-prx-primary w-100 py-2 mb-2">Book Appointment Now</a>
          <a href="tel:<?= e(get_setting('phone_primary', '9835455204')) ?>" class="btn btn-outline-primary rounded-pill w-100">Call <?= e(get_setting('phone_primary', '9835455204')) ?></a>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

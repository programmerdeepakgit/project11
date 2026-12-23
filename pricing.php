<?php
require_once __DIR__ . '/app/bootstrap.php';
use App\Core\Database;

$pdo = Database::pdo();
$services = $pdo->query("SELECT s.*, sc.name AS cat_name FROM services s JOIN service_categories sc ON sc.id = s.category_id WHERE s.is_published = 1 AND s.is_price_approved = 1 AND s.deleted_at IS NULL ORDER BY sc.display_order ASC, s.display_order ASC")->fetchAll();

$pageTitle = 'Transparent Diagnostic Pricing — ' . get_setting('business_name');
$activeNav = 'pricing';
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <div class="prx-hero-light p-4 p-lg-5 mb-4">
      <span class="prx-hero-badge-light mb-2"><i data-lucide="badge-indian-rupee" style="width:15px;height:15px"></i>Transparent Rates</span>
      <h1 class="fw-bold mb-1" style="color:var(--prx-dark);">Owner-Approved Service Pricing</h1>
      <p class="text-muted mb-0">Clear diagnostic rates for CT Scan, Ultrasound, Digital X-Ray, and Pathology.</p>
    </div>

    <?php if (empty($services)): ?>
      <div class="prx-card p-5 text-center">
        <h5 class="fw-bold">Pricing List Pending Owner Approval</h5>
        <p class="text-muted mb-3">Our owner-approved price list is being finalized. Please call <strong><?= e(get_setting('phone_primary', '9835455204')) ?></strong> for exact test charges.</p>
        <a href="tel:<?= e(get_setting('phone_primary', '9835455204')) ?>" class="btn btn-prx-primary px-4">Call Centre</a>
      </div>
    <?php else: ?>
      <div class="prx-card overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Category</th>
                <th>Service / Test Name</th>
                <th>Original Price</th>
                <th>Offer Price</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($services as $s): ?>
                <tr>
                  <td><span class="badge bg-primary-subtle text-primary rounded-pill"><?= e($s['cat_name']) ?></span></td>
                  <td class="fw-semibold"><?= e($s['name']) ?></td>
                  <td><?= $s['show_original_price'] ? format_inr($s['original_price']) : '—' ?></td>
                  <td class="fw-bold text-success"><?= ($s['show_offer_price'] && $s['offer_price'] > 0) ? format_inr($s['offer_price']) : format_inr($s['original_price']) ?></td>
                  <td class="text-end"><a href="<?= e(base_url('book.php?service_id=' . $s['id'])) ?>" class="btn btn-sm btn-prx-primary px-3">Book &rarr;</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

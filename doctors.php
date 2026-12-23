<?php
require_once __DIR__ . '/app/bootstrap.php';
use App\Core\Database;

$pdo = Database::pdo();
$doctors = $pdo->query("SELECT * FROM doctors WHERE is_published = 1 AND is_active = 1 ORDER BY display_order ASC")->fetchAll();
$staff = $pdo->query("SELECT * FROM staff WHERE show_on_website = 1 AND is_active = 1 AND deleted_at IS NULL ORDER BY display_order ASC")->fetchAll();
$docMode = get_setting('doctors_display_mode', 'grid');

$pageTitle = 'Doctors & Specialists — ' . get_setting('business_name');
$activeNav = 'doctors';
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <div class="prx-hero-light prx-doctors-hero p-4 p-lg-5 mb-5">
      <span class="prx-hero-badge-light mb-2"><i data-lucide="stethoscope" style="width:15px;height:15px"></i>Medical Specialists</span>
      <h1 class="fw-bold mb-1" style="color:var(--prx-dark);">Doctors &amp; Specialists</h1>
      <p class="text-muted mb-0">Experienced medical specialists associated with <?= e(get_setting('business_name')) ?>.</p>
    </div>

    <?php if (empty($doctors)): ?>
      <div class="prx-card p-5 text-center">
        <h5 class="fw-bold">Doctor Profiles Pending Publication</h5>
        <p class="text-muted mb-0">Verified doctor profiles are published by the centre owner from the Admin Panel.</p>
      </div>
    <?php else: ?>
      <div class="<?= $docMode === 'horizontal' ? 'prx-doctors-scroll' : 'row g-4' ?>">
        <?php foreach ($doctors as $doc): ?>
          <div class="<?= $docMode === 'horizontal' ? '' : 'col-sm-6 col-lg-3' ?>">
            <div class="prx-card prx-doctor-card p-4 h-100 text-center">
              <img src="<?= e($doc['photo'] ? base_url($doc['photo']) : base_url('assets/images/placeholder-doctor.svg')) ?>" alt="<?= e($doc['name']) ?>" class="prx-doc-avatar mb-3">
              <h5 class="fw-bold mb-1"><?= e($doc['name']) ?></h5>
              <div class="small text-primary fw-semibold mb-2"><?= e($doc['designation']) ?></div>
              <p class="small text-muted mb-3"><?= e($doc['short_intro']) ?></p>
              <a href="<?= e(base_url('doctor.php?slug=' . $doc['slug'])) ?>" class="btn btn-sm btn-prx-primary w-100">View Profile &rarr;</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($staff)): ?>
      <hr class="my-5">
      <h2 class="fw-bold mb-4 text-center">Our Diagnostic Team</h2>
      <div class="row g-4 justify-content-center">
        <?php foreach ($staff as $st): ?>
          <div class="col-sm-6 col-md-3">
            <div class="prx-card p-4 text-center h-100">
              <img src="<?= e($st['photo'] ? base_url($st['photo']) : base_url('assets/images/placeholder-doctor.svg')) ?>" alt="<?= e($st['full_name']) ?>" class="prx-doc-avatar mb-2" style="width:96px;height:96px;">
              <h6 class="fw-bold mb-0"><?= e($st['full_name']) ?></h6>
              <div class="small text-primary mb-2"><?= e($st['designation']) ?></div>
              <p class="small text-muted mb-0"><?= e($st['short_bio']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

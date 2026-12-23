<?php
require_once __DIR__ . '/app/bootstrap.php';
use App\Core\Database;

$slug = trim($_GET['slug'] ?? '');
$pdo = Database::pdo();
$stmt = $pdo->prepare("SELECT * FROM doctors WHERE slug = ? AND is_published = 1 AND is_active = 1 LIMIT 1");
$stmt->execute([$slug]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$qStmt = $pdo->prepare("SELECT * FROM doctor_qualifications WHERE doctor_id = ?");
$qStmt->execute([$doc['id']]);
$quals = $qStmt->fetchAll();

$cStmt = $pdo->prepare("SELECT * FROM doctor_certifications WHERE doctor_id = ?");
$cStmt->execute([$doc['id']]);
$certs = $cStmt->fetchAll();

$pageTitle = $doc['name'] . ' — ' . get_setting('business_name');
$activeNav = 'doctors';
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-5">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= e(base_url('doctors.php')) ?>">Doctors</a></li>
        <li class="breadcrumb-item active"><?= e($doc['name']) ?></li>
      </ol>
    </nav>

    <div class="prx-card p-4 p-lg-5">
      <!-- Mobile: photo first (order-1 order-lg-2); Desktop: info left (order-2 order-lg-1), photo right -->
      <div class="row g-4 align-items-start">
        <div class="col-lg-4 order-1 order-lg-2 text-center">
          <img src="<?= e($doc['photo'] ? base_url($doc['photo']) : base_url('assets/images/placeholder-doctor.svg')) ?>" alt="<?= e($doc['name']) ?>" class="img-fluid rounded-4 shadow-sm w-100" style="max-height:360px;object-fit:cover;">
          <a href="<?= e(base_url('book.php')) ?>" class="btn btn-prx-primary w-100 mt-3">Book Appointment</a>
        </div>
        <div class="col-lg-8 order-2 order-lg-1">
          <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-2"><?= e($doc['designation']) ?></span>
          <h1 class="fw-bold mb-2"><?= e($doc['name']) ?></h1>
          <div class="d-flex flex-wrap gap-3 small text-muted mb-4">
            <?php if ($doc['specialization']): ?><span><strong>Specialization:</strong> <?= e($doc['specialization']) ?></span><?php endif; ?>
            <?php if ($doc['experience']): ?><span><strong>Experience:</strong> <?= e($doc['experience']) ?></span><?php endif; ?>
            <?php if ($doc['availability']): ?><span><strong>Availability:</strong> <?= e($doc['availability']) ?></span><?php endif; ?>
          </div>

          <h5 class="fw-bold">Introduction</h5>
          <p class="text-muted"><?= nl2br(e($doc['detailed_intro'] ?: $doc['short_intro'])) ?></p>

          <?php if (!empty($quals)): ?>
            <h5 class="fw-bold mt-4">Qualifications</h5>
            <ul class="list-group list-group-flush mb-3">
              <?php foreach ($quals as $q): ?>
                <li class="list-group-item px-0"><?= e($q['qualification']) ?> <?= $q['institution'] ? '— ' . e($q['institution']) : '' ?> <?= $q['year'] ? '(' . e($q['year']) . ')' : '' ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <?php if (!empty($certs)): ?>
            <h5 class="fw-bold mt-4">Certifications</h5>
            <ul class="list-group list-group-flush">
              <?php foreach ($certs as $c): ?>
                <li class="list-group-item px-0"><?= e($c['certification']) ?> <?= $c['issuer'] ? '— ' . e($c['issuer']) : '' ?> <?= $c['year'] ? '(' . e($c['year']) . ')' : '' ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

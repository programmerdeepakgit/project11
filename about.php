<?php
require_once __DIR__ . '/app/bootstrap.php';
$pageTitle = 'About Us — ' . get_setting('business_name');
$activeNav = 'about';
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <div class="prx-hero-light p-4 p-lg-5 mb-5">
      <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>">Home</a></li>
          <li class="breadcrumb-item active">About Us</li>
        </ol>
      </nav>
      <span class="prx-hero-badge-light my-2"><i data-lucide="building-2" style="width:15px;height:15px"></i>About Our Centre</span>
      <h1 class="fw-bold mb-2" style="color:var(--prx-dark);"><?= e(get_setting('about_title', 'Prakash Digital X-Ray & Ultrasound')) ?></h1>
      <p class="lead text-muted mb-0"><?= e(get_setting('about_text')) ?></p>
    </div>

    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <div class="prx-card p-4 p-lg-5">
          <h4 class="fw-bold text-primary mb-3">Our Core Diagnostic Modalities</h4>
          <div class="d-grid gap-3">
            <div class="d-flex gap-3 align-items-start">
              <div class="prx-icon-box flex-shrink-0"><i data-lucide="scan" style="width:20px;height:20px"></i></div>
              <div><strong>Digital X-Ray:</strong><br><span class="small text-muted">Clear radiographic imaging for chest, spine, orthopedic and general diagnostics.</span></div>
            </div>
            <div class="d-flex gap-3 align-items-start">
              <div class="prx-icon-box flex-shrink-0"><i data-lucide="waves" style="width:20px;height:20px"></i></div>
              <div><strong>Ultrasound / Sonography:</strong><br><span class="small text-muted">Abdominal, pelvic, obstetric, and targeted sonography services.</span></div>
            </div>
            <div class="d-flex gap-3 align-items-start">
              <div class="prx-icon-box flex-shrink-0"><i data-lucide="cpu" style="width:20px;height:20px"></i></div>
              <div><strong>CT Scan:</strong><br><span class="small text-muted">Cross-sectional computed tomography investigations.</span></div>
            </div>
            <div class="d-flex gap-3 align-items-start">
              <div class="prx-icon-box flex-shrink-0"><i data-lucide="flask-conical" style="width:20px;height:20px"></i></div>
              <div><strong>Pathology:</strong><br><span class="small text-muted">Routine and preventive blood, urine, and clinical laboratory tests.</span></div>
            </div>
          </div>
          <div class="mt-4 d-flex gap-2 flex-wrap">
            <a href="<?= e(base_url('book.php')) ?>" class="btn btn-prx-primary px-4">Book Appointment &rarr;</a>
            <a href="<?= e(base_url('contact.php')) ?>" class="btn btn-prx-glass px-4">Contact &amp; Map</a>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="prx-about-frame">
          <img src="<?= e(base_url('assets/images/hero-diagnostic.svg')) ?>" alt="About Prakash Diagnostic" class="img-fluid rounded-4 w-100">
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

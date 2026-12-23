<?php
require_once __DIR__ . '/app/bootstrap.php';
$pageTitle = 'Privacy Policy — ' . get_setting('business_name');
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-5">
  <div class="container" style="max-width:860px;">
    <div class="prx-card p-4 p-lg-5">
      <h1 class="fw-bold mb-3">Privacy Policy</h1>
      <p class="text-muted">Effective Date: <?= date('F Y') ?></p>
      <p><?= e(get_setting('business_name')) ?> respects patient confidentiality and handles appointment, payment, and diagnostic report information strictly for healthcare service delivery and billing.</p>
      <h5 class="fw-bold mt-4">1. Information Collected</h5>
      <p>We collect patient name, age, mobile number, optional email/address, referring doctor, and diagnostic service selections solely to schedule tests, verify payments, and deliver medical reports.</p>
      <h5 class="fw-bold mt-4">2. Report Security &amp; Access</h5>
      <p>Medical reports are stored in private non-public directories and are accessible only via authenticated appointment number and report access PIN verification.</p>
      <h5 class="fw-bold mt-4">3. Data Retention &amp; Deletion</h5>
      <p>Patients may request correction or deletion of contact records in accordance with applicable Indian digital privacy laws by contacting our centre desk at <?= e(get_setting('phone_primary', '9835455204')) ?>.</p>
    </div>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

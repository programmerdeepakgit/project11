<?php
require_once __DIR__ . '/app/bootstrap.php';
$pageTitle = 'Terms & Conditions — ' . get_setting('business_name');
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-5">
  <div class="container" style="max-width:860px;">
    <div class="prx-card p-4 p-lg-5">
      <h1 class="fw-bold mb-3">Terms &amp; Conditions</h1>
      <p>By booking an appointment with <?= e(get_setting('business_name')) ?>, you agree to the following terms:</p>
      <ul>
        <li>Appointment slots are subject to diagnostic equipment and specialist availability.</li>
        <li>UPI payments submitted online are marked verified only after manual confirmation by an authorized centre operator or administrator.</li>
        <li>Remaining balances, if any, must be settled prior to physical or digital report collection.</li>
        <li>Keep your Appointment Number and Report Access PIN confidential.</li>
      </ul>
    </div>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>

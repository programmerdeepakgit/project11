<?php
$centreName = get_setting('business_name', 'Prakash Digital X-Ray & Ultrasound');
$address = get_setting('address', 'Beside Kotak Mahindra Bank, Opposite Sushil Plaza, B Sector, Phulwari Sharif, Patna, Bihar 801505.');
$phone = get_setting('phone_primary', '9835455204');
$whatsapp = get_setting('whatsapp_number', '919835455204');
$hours = get_setting('opening_hours', '9:00 AM – 9:00 PM');
$devName = get_setting('developer_credit_name', 'Programmer_Deepak');
$devUrl = get_setting('developer_credit_url', 'https://prodeepak.free.nf');
$mapsUrl = get_setting('maps_url', 'https://www.google.com/maps/place/Prakash+Digital+X-Ray+%26+Ultrasound/@25.5782826,85.0788108');
?>
<footer class="prx-footer pt-5 pb-4 mt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="bg-white d-inline-block rounded-3 p-2 mb-3">
          <img src="<?= e(base_url(get_setting('logo_path', 'assets/images/logo.svg'))) ?>" alt="<?= e($centreName) ?>" height="36">
        </div>
        <p class="small mb-3">Serving Phulwari Sharif, Patna with Digital X-Ray, Ultrasound / Sonography, CT Scan, and Pathology diagnostics with secure online report access.</p>
        <div class="d-flex gap-2">
          <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-pill">Google Maps</a>
          <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success rounded-pill">WhatsApp</a>
        </div>
      </div>

      <div class="col-6 col-lg-2">
        <h6 class="mb-3">Quick Links</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(base_url('index.php')) ?>">Home</a></li>
          <li><a href="<?= e(base_url('about.php')) ?>">About Us</a></li>
          <li><a href="<?= e(base_url('services.php')) ?>">Services</a></li>
          <li><a href="<?= e(base_url('doctors.php')) ?>">Doctors</a></li>
          <li><a href="<?= e(base_url('gallery.php')) ?>">Gallery</a></li>
          <li><a href="<?= e(base_url('check-report.php')) ?>">Check Report</a></li>
        </ul>
      </div>

      <div class="col-6 col-lg-3">
        <h6 class="mb-3">Contact Details</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><strong class="text-white">Address:</strong> <?= e($address) ?></li>
          <li><strong class="text-white">Phone:</strong> <a href="tel:<?= e($phone) ?>"><?= e($phone) ?></a></li>
          <li><strong class="text-white">Hours:</strong> <?= e($hours) ?></li>
        </ul>
      </div>

      <div class="col-lg-3">
        <h6 class="mb-3">Subscribe for Updates</h6>
        <p class="small mb-2">Receive centre announcements and health updates.</p>
        <form id="prxNewsletterForm" action="<?= e(base_url('api/newsletter.php')) ?>" method="post">
          <?= \App\Core\Csrf::field() ?>
          <div class="input-group input-group-sm mb-2">
            <input type="email" name="email" class="form-control" placeholder="Email address">
            <button class="btn btn-primary" type="submit">Join</button>
          </div>
          <input type="text" name="mobile" class="form-control form-control-sm" placeholder="Mobile (optional)">
          <div id="prxNewsletterMsg"></div>
        </form>
      </div>
    </div>

    <hr class="border-secondary my-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small gap-2">
      <div>&copy; <?= date('Y') ?> <?= e($centreName) ?>. All rights reserved.</div>
      <div class="d-flex gap-3">
        <a href="<?= e(base_url('privacy-policy.php')) ?>">Privacy Policy</a>
        <a href="<?= e(base_url('terms.php')) ?>">Terms &amp; Conditions</a>
        <a href="<?= e(base_url('admin/login.php')) ?>">Admin</a>
        <a href="<?= e(base_url('staff/login.php')) ?>">Staff</a>
      </div>
      <div>Made with care by <a href="<?= e($devUrl) ?>" target="_blank" rel="noopener" class="text-info fw-semibold"><?= e($devName) ?></a></div>
    </div>
  </div>
</footer>

<!-- Floating Action Buttons -->
<div class="prx-float-actions">
  <button id="prxScrollTop" class="prx-float-btn bg-primary" style="display:none;" title="Scroll to top"><i data-lucide="arrow-up" style="width:20px;height:20px"></i></button>
  <a href="tel:<?= e($phone) ?>" class="prx-float-btn bg-info text-white" title="Call Centre"><i data-lucide="phone" style="width:20px;height:20px"></i></a>
  <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="prx-float-btn bg-success" title="WhatsApp Us"><i data-lucide="message-circle" style="width:20px;height:20px"></i></a>
</div>

<!-- Mobile Sticky CTA -->
<div class="prx-mobile-sticky-cta d-md-none">
  <a href="<?= e(base_url('book.php')) ?>" class="btn btn-prx-primary flex-grow-1 btn-sm">Book Appointment</a>
  <a href="<?= e(base_url('check-report.php')) ?>" class="btn btn-outline-primary rounded-pill btn-sm px-3">Report</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>

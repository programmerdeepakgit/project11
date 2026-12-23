<?php
require_once __DIR__ . '/app/bootstrap.php';

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Services\NotificationService;

$sent = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValid();
    $name = trim($_POST['name'] ?? '');
    $mobile = Validator::normalizeMobile($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || $message === '') {
        $error = 'Please enter your name and message.';
    } elseif (!Validator::isIndianMobile($mobile)) {
        $error = 'Please enter a valid 10-digit Indian mobile number.';
    } elseif (!Validator::isValidEmail($email)) {
        $error = 'Please enter a valid email address.';
    } else {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, mobile, email, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $mobile, $email ?: null, $message]);
        NotificationService::create('admin', 'contact_message', "New Contact Message from $name", "$mobile: " . mb_substr($message, 0, 80), 'messages.php');
        $sent = true;
    }
}

$phone = get_setting('phone_primary', '9835455204');
$whatsapp = get_setting('whatsapp_number', '919835455204');
$emailPublic = get_setting('email_public', '');
$address = get_setting('address', 'Beside Kotak Mahindra Bank, Opposite Sushil Plaza, B Sector, Phulwari Sharif, Patna, Bihar 801505.');
$hours = get_setting('opening_hours', '9:00 AM – 9:00 PM');
$mapsUrl = get_setting('maps_url', 'https://www.google.com/maps/place/Prakash+Digital+X-Ray+%26+Ultrasound/@25.5782826,85.0788108');
$lat = get_setting('maps_lat', '25.5782826');
$lng = get_setting('maps_lng', '85.0788108');

$pageTitle = 'Contact Us — ' . get_setting('business_name');
$activeNav = 'contact';
require __DIR__ . '/app/Views/layout_header.php';
?>
<section class="py-4 py-md-5">
  <div class="container">
    <div class="prx-hero-light p-4 p-lg-5 mb-4">
      <span class="prx-hero-badge-light mb-2"><i data-lucide="map-pin" style="width:15px;height:15px"></i>Get In Touch</span>
      <h1 class="fw-bold mb-1" style="color:var(--prx-dark);">Contact Us</h1>
      <p class="text-muted mb-0">Reach out for appointments, test preparation, or directions to our Phulwari Sharif centre.</p>
    </div>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="prx-card p-4 h-100">
          <h5 class="fw-bold mb-3">Send Us a Message</h5>
          <?php if ($sent): ?>
            <div class="alert alert-success">Thank you! Your message has been received. Our team will contact you shortly.</div>
          <?php endif; ?>
          <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
          <?php endif; ?>
          <form method="post">
            <?= Csrf::field() ?>
            <div class="mb-3">
              <label class="form-label fw-semibold">Full Name *</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Mobile Number *</label>
              <input type="tel" name="mobile" class="form-control" placeholder="10-digit mobile" required>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Email (Optional)</label>
              <input type="email" name="email" class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Message / Query *</label>
              <textarea name="message" rows="4" class="form-control" required></textarea>
            </div>
            <button class="btn btn-prx-primary w-100 py-2">Submit Message &rarr;</button>
          </form>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="prx-card p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <h5 class="fw-bold mb-3">Centre Contact &amp; Directions</h5>
            <div class="d-grid gap-3 mb-4">
              <div><strong>Address:</strong><br><span class="text-muted"><?= e($address) ?></span></div>
              <div><strong>Opening Hours:</strong><br><span class="text-muted"><?= e($hours) ?></span></div>
              <div><strong>Phone:</strong><br><a href="tel:<?= e($phone) ?>" class="fw-bold fs-5"><?= e($phone) ?></a></div>
              <?php if ($emailPublic): ?>
                <div><strong>Email:</strong><br><a href="mailto:<?= e($emailPublic) ?>"><?= e($emailPublic) ?></a></div>
              <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2 mb-4">
              <a href="tel:<?= e($phone) ?>" class="btn btn-prx-primary px-4">Call Now</a>
              <a href="https://wa.me/<?= e($whatsapp) ?>" target="_blank" rel="noopener" class="btn btn-success px-4">WhatsApp</a>
              <a href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener" class="btn btn-prx-glass px-4">Google Maps</a>
            </div>
          </div>
          <div class="rounded-4 overflow-hidden border">
            <iframe
              title="Prakash Digital X-Ray & Ultrasound Location"
              src="https://maps.google.com/maps?q=<?= e($lat) ?>,<?= e($lng) ?>&z=16&output=embed"
              width="100%" height="230" style="border:0;" loading="lazy"></iframe>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/app/Views/layout_footer.php'; ?>
